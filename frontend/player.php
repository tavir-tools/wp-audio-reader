<?php
/**
 * WP Audio Reader - Frontend Player
 *
 * Version: 4.2
 * Source: https://www.tavir.hu/wp-audio-reader
 * Author: TavIR (Robert Cseh)
 * Date: 2026-07-03
 */
if ( ! defined( 'ABSPATH' ) ) exit;

// Probe audio URLs without downloading full media files.
if ( ! function_exists( 'wp_audio_reader_url_exists' ) ) {
    function wp_audio_reader_url_exists( $url ) {
        $url = esc_url_raw( $url );
        if ( '' === $url || ! wp_http_validate_url( $url ) ) {
            return false;
        }

        $resp = wp_remote_head( $url, array( 'timeout' => 5, 'redirection' => 3 ) );
        if ( ! is_wp_error( $resp ) ) {
            $code = (int) wp_remote_retrieve_response_code( $resp );
            if ( $code >= 200 && $code < 400 ) {
                return true;
            }
            if ( ! in_array( $code, array( 0, 403, 405, 501 ), true ) ) {
                return false;
            }
        }

        $resp = wp_remote_get(
            $url,
            array(
                'timeout'             => 5,
                'redirection'         => 3,
                'limit_response_size' => 1,
                'headers'             => array( 'Range' => 'bytes=0-0' ),
            )
        );
        if ( is_wp_error( $resp ) ) {
            return false;
        }

        $code = (int) wp_remote_retrieve_response_code( $resp );
        return ( $code >= 200 && $code < 400 );
    }
}

if ( ! function_exists( 'wp_audio_reader_audio_mime_type_from_url' ) ) {
    function wp_audio_reader_audio_mime_type_from_url( $url, $default = 'audio/mpeg' ) {
        $path = wp_parse_url( (string) $url, PHP_URL_PATH );
        $ext  = strtolower( pathinfo( (string) $path, PATHINFO_EXTENSION ) );
        $map  = array(
            'mp3' => 'audio/mpeg',
            'm4a' => 'audio/mp4',
            'aac' => 'audio/aac',
            'wav' => 'audio/wav',
            'ogg' => 'audio/ogg',
        );

        return isset( $map[ $ext ] ) ? $map[ $ext ] : $default;
    }
}

if ( ! function_exists( 'wp_audio_reader_shortcode_bool' ) ) {
    function wp_audio_reader_shortcode_bool( $value, $default = false ) {
        if ( is_bool( $value ) ) {
            return $value;
        }
        if ( null === $value || '' === $value ) {
            return $default;
        }

        $normalized = strtolower( trim( (string) $value ) );
        if ( in_array( $normalized, array( '1', 'true', 'yes', 'on', 'enabled', 'enable', 'igen', 'be' ), true ) ) {
            return true;
        }
        if ( in_array( $normalized, array( '0', 'false', 'no', 'off', 'disabled', 'disable', 'nem', 'ki' ), true ) ) {
            return false;
        }

        return $default;
    }
}
add_shortcode( 'audio_reader', function($atts){
    global $post;
    static $instance = 0;
    if ( ! $post ) return '';
    $GLOBALS['wp_audio_reader_shortcode_rendered'] = true;
    if ( function_exists( 'wp_audio_reader_enqueue_frontend_assets_now' ) ) {
        wp_audio_reader_enqueue_frontend_assets_now();
    }
    $instance++;

    $general    = get_option( 'wp_audio_reader_general', array() );
    $appearance = get_option( 'wp_audio_reader_appearance', array() );
    $tts_opts   = get_option( 'wp_audio_reader_tts', array() );
//    $multilang  = get_option( 'wp_audio_reader_multilang', array() );

    $atts = shortcode_atts(array(
        'tts'      => $general['tts_enabled'] ?? 0,
        'missing'  => $general['missing_policy'] ?? 'mp3_only',
        'fallback' => $general['fallback_order'] ?? 'disabled',
        'chapters' => '',
        'h2h3'     => '',
    ), $atts, 'audio_reader');

    $chapters_attr = '' !== (string) $atts['chapters'] ? $atts['chapters'] : $atts['h2h3'];
    $chapters_enabled = wp_audio_reader_shortcode_bool( $chapters_attr, false );

    $locale = get_locale();
    if ( function_exists( 'pll_current_language' ) ) {
        $locale = pll_current_language();
    } elseif ( defined('ICL_LANGUAGE_CODE') ) {
        $locale = ICL_LANGUAGE_CODE;
    }

    $slug      = $post->post_name;
    $player_id = 'war-player-' . $post->ID . '-' . $instance;

    // --- Step 0: search for MP3 ---
    $base_mode = $general['base_mode'] ?? 'uploads';
    $base_path = $general['base_path'] ?? '';
    $enable_remote_probing = ! empty( $general['enable_remote_probing'] );

    $extensions = array('mp3','m4a','aac');
    $mime_map   = array('mp3'=>'audio/mpeg','m4a'=>'audio/mp4','aac'=>'audio/aac');

    $source_url  = '';
    $source_type = 'audio/mpeg';
    $tried       = [];
    $debug       = !empty($general['debug']);
    $decision    = 'none';
    $is_tts      = false;

    foreach ($extensions as $ext) {
        if ( $base_mode === 'uploads' ) {
            $try = content_url('uploads/'.$slug.'.'.$ext);

        } elseif ( $base_mode === 'uploads_audio' ) {
            $try = content_url('uploads/audio/'.$slug.'.'.$ext);

        } elseif ( $base_mode === 'custom' && !empty($base_path) ) {
            if ( preg_match('#^https?://#', $base_path) ) {
                $try = $enable_remote_probing ? trailingslashit($base_path).$slug.'.'.$ext : '';
            } elseif ( substr($base_path,0,1)==='/' ) {
                $try = home_url( trailingslashit($base_path).$slug.'.'.$ext );
            } else {
                $try = content_url( trim($base_path,'/').'/'.$slug.'.'.$ext );
            }
        } else {
            $try = '';
        }

        if ($try) {
            $tried[] = $try;
            if ( wp_audio_reader_url_exists($try) ) {
                $source_url  = $try;
                $source_type = wp_audio_reader_audio_mime_type_from_url( $source_url, $mime_map[$ext] ?? 'audio/mpeg' );
                $decision    = 'mp3';
                break;
            }
        }
    }

    // --- Step 1: fallback before_tts ---
    if ( empty( $source_url ) && 'before_tts' === $atts['fallback'] && ! empty( $general['fallback_global'] ) ) {
        $source_url = esc_url_raw( $general['fallback_global'] );
        $source_type = wp_audio_reader_audio_mime_type_from_url( $source_url );
        $decision   = 'fallback_before_tts';
    }

    // --- Step 2: TTS branch ---
    if (empty($source_url) && $atts['tts'] && in_array($atts['missing'], ['tts_error','tts_hide'])) {
        $decision = 'tts_attempt';
        $is_tts   = true;
        // nincs URL, a frontend fogja kezelni
    }

    // --- Step 3: fallback after_tts ---
    if ( empty( $source_url ) && ! $is_tts && 'after_tts' === $atts['fallback'] && ! empty( $general['fallback_global'] ) ) {
        $source_url = esc_url_raw( $general['fallback_global'] );
        $source_type = wp_audio_reader_audio_mime_type_from_url( $source_url );
        $decision   = 'fallback_after_tts';
    }

    // --- Step 3.1 / 3.2: Error / Hide ---
    if (empty($source_url) && !$is_tts) {
        if ($atts['missing']==='tts_error' || $atts['missing']==='error_only') {
            if (!empty($general['fallback_global'])) {
                $source_url = esc_url_raw( $general['fallback_global'] );
                $source_type = wp_audio_reader_audio_mime_type_from_url( $source_url );
                $decision   = 'error_sound';
            } else {
                $decision   = 'error_missing';
            }
        }
        if ($atts['missing']==='tts_hide' || $atts['missing']==='mp3_only') {
            $decision = 'hide_player';
        }
    }

    // --- final output ---
    if (empty($source_url) && !$is_tts) {
        if ($decision==='hide_player') {
            return ''; // hide completely
        }
        $out = '<div style="color:#c00;background:#fee;padding:10px;border:1px solid #caa;">';
        $out .= '<strong>' . esc_html__( 'Error:', 'wp-audio-reader' ) . '</strong> ' . esc_html__( 'No audio source available.', 'wp-audio-reader' ) . '<br>';
        if ($debug) {
            $out .= '<strong>' . esc_html__( 'Decision:', 'wp-audio-reader' ) . '</strong> ' . esc_html($decision) . '<br>';
            $out .= '<strong>' . esc_html__( 'Slug:', 'wp-audio-reader' ) . '</strong> ' . esc_html($slug) . '<br>';
            $out .= '<strong>' . esc_html__( 'Base mode:', 'wp-audio-reader' ) . '</strong> ' . esc_html($base_mode) . '<br>';
            $out .= '<strong>' . esc_html__( 'Base path:', 'wp-audio-reader' ) . '</strong> ' . esc_html($base_path) . '<br>';
            if ($tried) {
                $out .= '<strong>' . esc_html__( 'Tried URLs:', 'wp-audio-reader' ) . '</strong><ul>';
                foreach ($tried as $t) $out .= '<li>'.esc_html($t).'</li>';
                $out .= '</ul>';
            }
        }
        $out .= '</div>';
        return $out;
    }

    // preload + volume
    $preload  = !empty($appearance['preload']) ? $appearance['preload'] : 'metadata';
    $mp3_volume = isset($general['default_volume']) ? max(0, min(100, (int) $general['default_volume'])) / 100 : 0.9;
    $tts_rate   = isset($tts_opts['tts_rate']) ? max(0.5, min(2.0, (float) $tts_opts['tts_rate'])) : 1.0;
    $tts_pitch  = isset($tts_opts['tts_pitch']) ? max(0.5, min(2.0, (float) $tts_opts['tts_pitch'])) : 1.0;
    $mp3_skip   = isset($general['mp3_skip']) ? max(1, min(120, (int) $general['mp3_skip'])) : 10;
    $tts_skip_forward  = wp_audio_reader_normalize_skip_count( $tts_opts['tts_skip_forward_sentences'] ?? null, 1 );
    $tts_skip_backward = wp_audio_reader_normalize_skip_count( $tts_opts['tts_skip_backward_sentences'] ?? null, 1 );
    $speed_steps       = wp_audio_reader_parse_speed_steps( $tts_opts['speed_steps'] ?? '' );
    if ( empty( $speed_steps ) ) {
        $speed_steps = wp_audio_reader_get_default_speed_steps();
    }

    $mp3_skip_label = wp_audio_reader_format_decimal( $mp3_skip, 1 );
    $speed_steps_attr = array_map(
        function ( $speed ) {
            return wp_audio_reader_format_decimal( $speed, 1 );
        },
        $speed_steps
    );

    $pitch_label_text = sprintf( __( 'Pitch (%s)', 'wp-audio-reader' ), wp_audio_reader_format_decimal( $tts_pitch, 2 ) );
    $rate_label_text  = sprintf( __( 'Speed (%s)', 'wp-audio-reader' ), wp_audio_reader_format_decimal( $tts_rate, 2 ) );

    if ( isset( $general['tts_volume'] ) ) {
        $tts_volume = max( 0.0, min( 1.0, (float) $general['tts_volume'] ) );
    } else {
        $tts_volume = $mp3_volume;
    }
    $volume_value = $is_tts ? $tts_volume : $mp3_volume;

    $root_attrs = array(
        'class="wp-audio-reader"',
        'id="' . esc_attr( $player_id ) . '"',
        'tabindex="0"',
        'data-post-id="' . esc_attr( $post->ID ) . '"',
        'data-volume="' . esc_attr( $volume_value ) . '"',
        'data-mp3-default-volume="' . esc_attr( $mp3_volume ) . '"',
        'data-mp3-skip="' . esc_attr( $mp3_skip ) . '"',
        'data-speed-steps="' . esc_attr( implode( ',', $speed_steps_attr ) ) . '"',
        'data-chapters="' . ( $is_tts && $chapters_enabled ? '1' : '0' ) . '"',
        'data-media-session="' . ( ! empty( $general['media_session_enabled'] ) ? '1' : '0' ) . '"',
        'data-keyboard-shortcuts="' . ( ! empty( $general['keyboard_shortcuts_enabled'] ) ? '1' : '0' ) . '"',
        'data-title="' . esc_attr( wp_strip_all_tags( get_the_title( $post ) ) ) . '"',
        'data-artist="' . esc_attr( wp_strip_all_tags( get_bloginfo( 'name' ) ) ) . '"',
    );

    if ( ! $is_tts && ! empty( $source_url ) ) {
        $root_attrs[] = 'data-audio-src="' . esc_url( $source_url ) . '"';
    }

    if ( $is_tts ) {
        $root_attrs[] = 'data-tts="1"';
        $root_attrs[] = 'data-tts-default-rate="' . esc_attr( $tts_rate ) . '"';
        $root_attrs[] = 'data-tts-default-pitch="' . esc_attr( $tts_pitch ) . '"';
        $root_attrs[] = 'data-tts-default-volume="' . esc_attr( $tts_volume ) . '"';
        $root_attrs[] = 'data-tts-skip-forward="' . esc_attr( $tts_skip_forward ) . '"';
        $root_attrs[] = 'data-tts-skip-backward="' . esc_attr( $tts_skip_backward ) . '"';
    }

    $rewind_label = sprintf( esc_html__( 'Skip backward %ss', 'wp-audio-reader' ), $mp3_skip_label );
    $forward_label = sprintf( esc_html__( 'Skip forward %ss', 'wp-audio-reader' ), $mp3_skip_label );

    if ( $is_tts ) {
        $rewind_label = sprintf(
            _n(
                'Skip backward %s sentence',
                'Skip backward %s sentences',
                $tts_skip_backward,
                'wp-audio-reader'
            ),
            number_format_i18n( $tts_skip_backward )
        );
        $forward_label = sprintf(
            _n(
                'Skip forward %s sentence',
                'Skip forward %s sentences',
                $tts_skip_forward,
                'wp-audio-reader'
            ),
            number_format_i18n( $tts_skip_forward )
        );
    }

    $uid = sanitize_html_class( $player_id );
    $tts_voice_id = $uid . '-tts-voice';
    $tts_lang_id  = $uid . '-tts-lang';
    $tts_pitch_id = $uid . '-tts-pitch';
    $tts_rate_id  = $uid . '-tts-rate';
    $tts_chapters_large_id = $uid . '-tts-chapters-large';
    $tts_chapters_small_id = $uid . '-tts-chapters-small';
    $float_id     = $uid . '-floating-panel';
    $setup_id     = $uid . '-tts-setup-panel';
    $mini_progress_id = $uid . '-mini-progress';
    $float_progress_id = $uid . '-float-progress';
    $volume_id    = $uid . '-volume';

    $button_labels = array(
        'play_pause' => esc_attr__( 'Play / Pause', 'wp-audio-reader' ),
        'mute'       => esc_attr__( 'Mute / Unmute', 'wp-audio-reader' ),
        'setup'      => esc_attr__( 'Open TTS setup', 'wp-audio-reader' ),
        'more'       => esc_attr__( 'More details (floating player)', 'wp-audio-reader' ),
        'toggle'     => esc_attr__( 'Toggle compact player mode', 'wp-audio-reader' ),
        'close'      => esc_attr__( 'Close floating player', 'wp-audio-reader' ),
        'rewind'     => $rewind_label,
        'forward'    => $forward_label,
        'speed'      => esc_attr__( 'Change playback speed', 'wp-audio-reader' ),
        'progress'   => esc_attr__( 'Progress bar', 'wp-audio-reader' ),
        'volume'     => esc_attr__( 'Volume control', 'wp-audio-reader' ),
    );

    $rew_text = $is_tts ? '&laquo;' : '&lt;&lt;' . $mp3_skip_label;
    $fwd_text = $is_tts ? '&raquo;' : $mp3_skip_label . '&gt;&gt;';

    $plugin_label = __( 'Audio Reader', 'wp-audio-reader' );
    $floating_mode = $general['floating_title_mode'] ?? 'title';
    $floating_behavior = $general['floating_title_behavior'] ?? 'truncate';
    $floating_custom_template = $general['floating_title_custom_text'] ?? '';

    $allowed_title_modes = array( 'none', 'plugin', 'title', 'author_date', 'custom' );
    if ( ! in_array( $floating_mode, $allowed_title_modes, true ) ) {
        $floating_mode = 'title';
    }

    $allowed_behaviors = array( 'truncate', 'scroll_left', 'scroll_right', 'none' );
    if ( ! in_array( $floating_behavior, $allowed_behaviors, true ) ) {
        $floating_behavior = 'truncate';
    }

    $page_title_text = $post ? wp_strip_all_tags( get_the_title( $post ) ) : '';
    $author_name = $post ? wp_strip_all_tags( get_the_author_meta( 'display_name', $post->post_author ) ) : '';
    $date_label = $post ? wp_strip_all_tags( get_the_date( get_option( 'date_format' ), $post ) ) : '';

    $base_tokens = array(
        '{plugin}' => $plugin_label,
        '{title}'  => $page_title_text,
        '{author}' => $author_name,
        '{date}'   => $date_label,
    );

    $custom_template = is_string( $floating_custom_template ) ? $floating_custom_template : '';
    $custom_processed = trim( strtr( $custom_template, array_merge( $base_tokens, array( '{custom}' => '' ) ) ) );
    $replacement_tokens = array_merge( $base_tokens, array( '{custom}' => $custom_processed ) );

    switch ( $floating_mode ) {
        case 'none':
            $floating_title_text = '';
            break;
        case 'plugin':
            $floating_title_text = trim( $base_tokens['{plugin}'] );
            break;
        case 'author_date':
            $parts = array_filter( array( $base_tokens['{author}'], $base_tokens['{date}'] ) );
            $floating_title_text = trim( implode( ' - ', $parts ) );
            break;
        case 'custom':
            $template = '' !== trim( $custom_template ) ? $custom_template : '{plugin}';
            $floating_title_text = trim( strtr( $template, $replacement_tokens ) );
            break;
        case 'title':
        default:
            $parts = array_filter( array( $base_tokens['{plugin}'], $base_tokens['{title}'] ) );
            $floating_title_text = trim( implode( ' - ', $parts ) );
            break;
    }

    $title_classes = array( 'war-float-title', 'war-title-behavior-' . sanitize_html_class( $floating_behavior ) );
    if ( '' === $floating_title_text ) {
        $title_classes[] = 'war-title-hidden';
    }
    $floating_title_class = implode( ' ', array_filter( $title_classes ) );

    $audio_schema_json = '';
    if ( ! $is_tts && ! empty( $source_url ) && ! empty( $general['audio_schema_enabled'] ) ) {
        $audio_schema = array(
            '@context'       => 'https://schema.org',
            '@type'          => 'AudioObject',
            'name'           => $page_title_text ? $page_title_text : $plugin_label,
            'contentUrl'     => esc_url_raw( $source_url ),
            'encodingFormat' => $source_type ? $source_type : 'audio/mpeg',
            'inLanguage'     => get_locale(),
            'datePublished'  => get_the_date( DATE_W3C, $post ),
            'isPartOf'       => array(
                '@type' => 'WebPage',
                'name'  => $page_title_text,
                'url'   => get_permalink( $post ),
            ),
        );
        if ( $author_name ) {
            $audio_schema['author'] = array(
                '@type' => 'Person',
                'name'  => $author_name,
            );
        }
        $audio_schema_json = wp_json_encode( $audio_schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
    }

    ob_start(); ?>
    <div <?php echo implode( ' ', $root_attrs ); ?>>

        <?php if (!$is_tts): ?>
        <audio class="war-audio" preload="<?php echo esc_attr($preload); ?>">
            <source src="<?php echo esc_url($source_url); ?>"<?php echo $source_type ? ' type="'.esc_attr($source_type).'"' : ''; ?>>
            <?php echo esc_html__( 'Your browser does not support the audio element.', 'wp-audio-reader' ); ?>
        </audio>
        <?php endif; ?>

        <?php if ( $audio_schema_json ) : ?>
            <script type="application/ld+json"><?php echo $audio_schema_json; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></script>
        <?php endif; ?>

        <!-- MINI UI -->
        <div class="war-mini">
            <button type="button" class="war-btn war-btn-play" aria-pressed="false" title="<?php echo esc_attr( $button_labels['play_pause'] ); ?>" aria-label="<?php echo esc_attr( $button_labels['play_pause'] ); ?>">&#9658;</button>
            <button type="button" class="war-btn war-btn-mute" title="<?php echo esc_attr( $button_labels['mute'] ); ?>" aria-label="<?php echo esc_attr( $button_labels['mute'] ); ?>">&#128266;</button>
            <input type="range" id="<?php echo esc_attr( $mini_progress_id ); ?>" class="war-progress" value="0" min="0" max="100" step="0.1" title="<?php echo esc_attr( $button_labels['progress'] ); ?>" aria-label="<?php echo esc_attr( $button_labels['progress'] ); ?>">
            <span class="war-time"><?php echo esc_html__( '--:-- / --:--', 'wp-audio-reader' ); ?></span>
            <?php if ($is_tts): ?>
                <button type="button" class="war-btn war-btn-setup" title="<?php echo esc_attr( $button_labels['setup'] ); ?>" aria-label="<?php echo esc_attr( $button_labels['setup'] ); ?>" aria-expanded="false" aria-controls="<?php echo esc_attr( $setup_id ); ?>">&#9881;</button>
            <?php endif; ?>
            <button type="button" class="war-btn war-btn-more" title="<?php echo esc_attr( $button_labels['more'] ); ?>" aria-label="<?php echo esc_attr( $button_labels['more'] ); ?>" aria-expanded="false" aria-controls="<?php echo esc_attr( $float_id ); ?>">&#9432;</button>
        </div>

        <!-- FLOATING PANEL -->
        <div id="<?php echo esc_attr( $float_id ); ?>" class="war-float" aria-hidden="true">
            <header>
                <strong class="<?php echo esc_attr( $floating_title_class ); ?>"><span class="war-float-title-text"><?php echo esc_html( $floating_title_text ); ?></span></strong>
                <button type="button" class="war-float-toggle" title="<?php echo esc_attr( $button_labels['toggle'] ); ?>" aria-label="<?php echo esc_attr( $button_labels['toggle'] ); ?>" aria-expanded="false" aria-controls="<?php echo esc_attr( $float_id ); ?>">&lt;&gt;</button>
                <button type="button" class="war-float-close" title="<?php echo esc_attr( $button_labels['close'] ); ?>" aria-label="<?php echo esc_attr( $button_labels['close'] ); ?>">&#10005;</button>
            </header>
            <div class="controls">
                <button type="button" class="war-btn war-btn-play" aria-pressed="false" title="<?php echo esc_attr( $button_labels['play_pause'] ); ?>" aria-label="<?php echo esc_attr( $button_labels['play_pause'] ); ?>">&#9658;</button>
                <button type="button" class="war-btn war-btn-rew" title="<?php echo esc_attr( $button_labels['rewind'] ); ?>" aria-label="<?php echo esc_attr( $button_labels['rewind'] ); ?>"><?php echo wp_kses_post( $rew_text ); ?></button>
                <button type="button" class="war-btn war-btn-fwd" title="<?php echo esc_attr( $button_labels['forward'] ); ?>" aria-label="<?php echo esc_attr( $button_labels['forward'] ); ?>"><?php echo wp_kses_post( $fwd_text ); ?></button>
                <button type="button" class="war-btn war-btn-speed" title="<?php echo esc_attr( $button_labels['speed'] ); ?>" aria-label="<?php echo esc_attr( $button_labels['speed'] ); ?>">1&times;</button>
                <button type="button" class="war-btn war-btn-mute" title="<?php echo esc_attr( $button_labels['mute'] ); ?>" aria-label="<?php echo esc_attr( $button_labels['mute'] ); ?>">&#128266;</button>
            </div>
            <div class="bottom">
                <input type="range" id="<?php echo esc_attr( $float_progress_id ); ?>" class="war-progress" value="0" min="0" max="100" step="0.1" title="<?php echo esc_attr( $button_labels['progress'] ); ?>" aria-label="<?php echo esc_attr( $button_labels['progress'] ); ?>">
                <span class="war-time"><?php echo esc_html__( '--:-- / --:--', 'wp-audio-reader' ); ?></span>
                <input type="range" id="<?php echo esc_attr( $volume_id ); ?>" class="war-volume" min="0" max="1" step="0.01" value="<?php echo esc_attr($volume_value); ?>" title="<?php echo esc_attr( $button_labels['volume'] ); ?>" aria-label="<?php echo esc_attr( $button_labels['volume'] ); ?>">
            </div>
            <div class="war-supermini" style="display:none;">
                <div class="sm-mid">
                    <button type="button" class="war-btn war-btn-rew" title="<?php echo esc_attr( $button_labels['rewind'] ); ?>" aria-label="<?php echo esc_attr( $button_labels['rewind'] ); ?>"><?php echo wp_kses_post( $rew_text ); ?></button>
                    <button type="button" class="war-btn war-btn-fwd" title="<?php echo esc_attr( $button_labels['forward'] ); ?>" aria-label="<?php echo esc_attr( $button_labels['forward'] ); ?>"><?php echo wp_kses_post( $fwd_text ); ?></button>
                </div>
                <div class="sm-bottom">
                    <button type="button" class="war-btn war-btn-play" aria-pressed="false" title="<?php echo esc_attr( $button_labels['play_pause'] ); ?>" aria-label="<?php echo esc_attr( $button_labels['play_pause'] ); ?>">&#9658;</button>
                    <button type="button" class="war-btn war-btn-mute" title="<?php echo esc_attr( $button_labels['mute'] ); ?>" aria-label="<?php echo esc_attr( $button_labels['mute'] ); ?>">&#128266;</button>
                </div>
            </div>
        </div>

        <?php if ($is_tts): ?>
                    <!-- v2.01: TTS Setup Panel refactored -->
        <div id="<?php echo esc_attr( $setup_id ); ?>" class="war-tts-setup" style="display:none;" aria-hidden="true" data-test-sentence="<?php echo esc_attr__( 'The quick brown fox jumps over the lazy dog.', 'wp-audio-reader' ); ?>">
            <div class="war-tts-line">
                <label class="war-tts-voice" for="<?php echo esc_attr( $tts_voice_id ); ?>"><?php echo esc_html__( 'Voice', 'wp-audio-reader' ); ?>:</label>
                <select id="<?php echo esc_attr( $tts_voice_id ); ?>" class="war-tts-voice-select"></select>
                <label class="war-tts-lang" for="<?php echo esc_attr( $tts_lang_id ); ?>"><?php echo esc_html__( 'Language', 'wp-audio-reader' ); ?>:</label>
                <select id="<?php echo esc_attr( $tts_lang_id ); ?>" class="war-tts-lang-select">
                    <option value="all"><?php echo esc_html__( 'All languages', 'wp-audio-reader' ); ?></option>
                    <option value="hu"><?php echo esc_html__( 'Hungarian voices', 'wp-audio-reader' ); ?></option>
                    <option value="en"><?php echo esc_html__( 'English voices', 'wp-audio-reader' ); ?></option>
                </select>
                <label class="war-tts-pitch" for="<?php echo esc_attr( $tts_pitch_id ); ?>">
                    <span class="war-tts-label war-tts-pitch-label"><?php echo esc_html( $pitch_label_text ); ?></span>:
                    <span class="min">0.5</span>
                    <input type="range" id="<?php echo esc_attr( $tts_pitch_id ); ?>" class="war-tts-pitch-input" min="0.5" max="2.0" step="0.1" value="<?php echo esc_attr( $tts_pitch ); ?>" title="<?php echo esc_attr( number_format_i18n( $tts_pitch, 1 ) ); ?>" aria-valuetext="<?php echo esc_attr( number_format_i18n( $tts_pitch, 1 ) ); ?>">
                    <span class="max">2.0</span>
                </label>
                <label class="war-tts-rate" for="<?php echo esc_attr( $tts_rate_id ); ?>">
                    <span class="war-tts-label war-tts-rate-label"><?php echo esc_html( $rate_label_text ); ?></span>:
                    <span class="min">0.5</span>
                    <input type="range" id="<?php echo esc_attr( $tts_rate_id ); ?>" class="war-tts-rate-input" min="0.5" max="3.0" step="0.1" value="<?php echo esc_attr( $tts_rate ); ?>" title="<?php echo esc_attr( number_format_i18n( $tts_rate, 1 ) ); ?>" aria-valuetext="<?php echo esc_attr( number_format_i18n( $tts_rate, 1 ) ); ?>">
                    <span class="max">3.0</span>
                </label>
                <div class="war-tts-toggles">
                    <label class="war-tts-chapters" for="<?php echo esc_attr( $tts_chapters_large_id ); ?>">
                        <input type="checkbox" id="<?php echo esc_attr( $tts_chapters_large_id ); ?>" class="war-tts-chapters-large-input" value="1" <?php checked( $chapters_enabled ); ?>>
                        <span><?php echo esc_html__( 'Chapters in large player', 'wp-audio-reader' ); ?></span>
                    </label>
                    <label class="war-tts-chapters" for="<?php echo esc_attr( $tts_chapters_small_id ); ?>">
                        <input type="checkbox" id="<?php echo esc_attr( $tts_chapters_small_id ); ?>" class="war-tts-chapters-small-input" value="1">
                        <span><?php echo esc_html__( 'Chapters in small player', 'wp-audio-reader' ); ?></span>
                    </label>
                </div>
            </div>
            <div class="war-tts-test">
                <button type="button" class="war-tts-test-btn" title="<?php echo esc_attr__( 'Play test sentence', 'wp-audio-reader' ); ?>" aria-label="<?php echo esc_attr__( 'Play test sentence', 'wp-audio-reader' ); ?>"><?php echo esc_html__( 'Play test sentence', 'wp-audio-reader' ); ?></button>
                <span class="war-tts-test-sample">"<?php echo esc_html__( 'This is a TTS test sentence: The quick brown fox jumps over the lazy dog.', 'wp-audio-reader' ); ?>"</span>
            </div>
            <p class="war-tts-warning" role="alert" style="display:none;">
                <?php echo esc_html__( 'In Firefox or unsupported browsers, the TTS voice may not be audible.', 'wp-audio-reader' ); ?>
            </p>
            <?php if ($debug): ?>
                <div class="war-tts-debug"><em><?php echo esc_html__( 'TTS debug info will appear here...', 'wp-audio-reader' ); ?></em></div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if ($debug): ?>
            <div class="war-debug">
                <strong><?php echo esc_html__( 'DEBUG INFO', 'wp-audio-reader' ); ?></strong><br>
                <?php echo esc_html__( 'Slug:', 'wp-audio-reader' ); ?> <?php echo esc_html($slug); ?><br>
                <?php echo esc_html__( 'Decision:', 'wp-audio-reader' ); ?> <?php echo esc_html($decision); ?><br>
                <?php if (!$is_tts): ?>
                    <?php echo esc_html__( 'Source:', 'wp-audio-reader' ); ?> <code><?php echo esc_html($source_url); ?></code><br>
                <?php else: ?>
                    <?php echo esc_html__( 'Source:', 'wp-audio-reader' ); ?> <em><?php echo esc_html__( 'TTS (frontend)', 'wp-audio-reader' ); ?></em><br>
                    <!-- v2.01: Language debug moved here -->
                    <?php echo esc_html__( 'Lang:', 'wp-audio-reader' ); ?> <?php echo esc_html($general['tts_lang'] ?? $locale); ?><br>
                <?php endif; ?>
                <?php if ($tried): ?>
                    <?php echo esc_html__( 'Tried URLs:', 'wp-audio-reader' ); ?><ul><?php foreach ($tried as $t) echo '<li>'.esc_html($t).'</li>'; ?></ul>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
});













