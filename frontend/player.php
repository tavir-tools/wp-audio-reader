<?php
/*
 * Frontend Player
 * Version: 2.49.r3
 *
 * Changelog:
 * - v2.11: TTS setup panel adds a test sentence button plus Firefox warning.
 * - v2.10: TTS language selector (HU/EN/All) with responsive voice list display.
 * - v2.01: TTS setup panel refined:
 *          - Voice and Pitch in one row
 *          - Pitch slider endpoints (0.5 and 2.0) displayed alongside
 *          - Language row removed (moved to debug section)
 * - v2.0: Extended TTS setup panel and debug experience.
 *         Added a ⚙ setup icon in the embedded player (TTS only)
 *         opening a floating panel (voice selector, pitch, language, debug).
 * - v1.30: Added the TTS branch. When MP3 is absent and settings allow it,
 *          the player renders with a data-tts="1" attribute.
 *          Debug mode highlights the "tts_attempt" decision path.
 * - v1.29: Introduced missing MP3 handling logic:
 *          - New admin options: tts_enabled, missing_policy, fallback_order
 *          - Decision tree: MP3 → Fallback (before) → TTS → Fallback (after) → Error/Hide
 *          - Debug mode shows the chosen branch and missing asset
 * - v1.22: Supermini UI fix: hide the title entirely and only show ⇆ and ✕ once.
 * - v1.21: Supermini UI redesigned without a title bar and a three-row layout (⇆/X, rewind/forward, play/mute).
 * - v1.20: Added supermini mode (play/pause, rewind/forward, mute).
 * - v1.15: Main player progress and time combined in a single row, floating player scales on desktop.
 * - v1.14: Added mini mute button and responsive fixes for the floating layout.
 * - v1.13: Floating player became responsive with mouse dragging support.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

// HEAD probe to verify file availability
if ( ! function_exists('wp_audio_reader_url_exists') ) {
    function wp_audio_reader_url_exists( $url ) {
        $resp = wp_remote_head( $url, array( 'timeout' => 5, 'redirection' => 3 ) );
        if ( is_wp_error($resp) ) return false;
        $code = wp_remote_retrieve_response_code($resp);
        return ($code >= 200 && $code < 400);
    }
}

add_shortcode( 'audio_reader', function($atts){
    global $post;
    if ( ! $post ) return '';

    $general    = get_option( 'wp_audio_reader_general', array() );
    $appearance = get_option( 'wp_audio_reader_appearance', array() );
    $tts_opts   = get_option( 'wp_audio_reader_tts', array() );
//    $multilang  = get_option( 'wp_audio_reader_multilang', array() );

    $atts = shortcode_atts(array(
        'tts'      => $general['tts_enabled'] ?? 0,
        'missing'  => $general['missing_policy'] ?? 'mp3_only',
        'fallback' => $general['fallback_order'] ?? 'disabled',
    ), $atts, 'audio_reader');

    $locale = get_locale();
    if ( function_exists( 'pll_current_language' ) ) {
        $locale = pll_current_language();
    } elseif ( defined('ICL_LANGUAGE_CODE') ) {
        $locale = ICL_LANGUAGE_CODE;
    }

    $slug      = $post->post_name;
    $player_id = 'war-player-' . $post->ID;

    // --- Step 0: search for MP3 ---
    $base_mode = $general['base_mode'] ?? 'uploads';
    $base_path = $general['base_path'] ?? '';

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
                $try = trailingslashit($base_path).$slug.'.'.$ext;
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
                $source_type = $mime_map[$ext] ?? 'audio/mpeg';
                $decision    = 'mp3';
                break;
            }
        }
    }

    // --- Step 1: fallback before_tts ---
    if (empty($source_url) && $atts['fallback']==='before_tts') {
            $source_url   = $general['fallback_global'];
            $decision     = 'fallback_before_tts';        
    }

    // --- Step 2: TTS branch ---
    if (empty($source_url) && $atts['tts'] && in_array($atts['missing'], ['tts_error','tts_hide'])) {
        $decision = 'tts_attempt';
        $is_tts   = true;
        // nincs URL, a frontend fogja kezelni
    }

    // --- Step 3: fallback after_tts ---
    if (empty($source_url) && !$is_tts && $atts['fallback']==='after_tts') {
            $source_url   = $general['fallback_global'];
            $decision     = 'fallback_after_tts';
    }

    // --- Step 3.1 / 3.2: Error / Hide ---
    if (empty($source_url) && !$is_tts) {
        if ($atts['missing']==='tts_error' || $atts['missing']==='error_only') {
            if (!empty($general['fallback_global'])) {
                $source_url = $general['fallback_global'];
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
        'data-post-id="' . esc_attr( $post->ID ) . '"',
        'data-volume="' . esc_attr( $volume_value ) . '"',
        'data-mp3-default-volume="' . esc_attr( $mp3_volume ) . '"',
        'data-mp3-skip="' . esc_attr( $mp3_skip ) . '"',
        'data-speed-steps="' . esc_attr( implode( ',', $speed_steps_attr ) ) . '"',
    );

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

    $rew_text = $is_tts ? '⏪' : '«' . $mp3_skip_label;
    $fwd_text = $is_tts ? '⏩' : $mp3_skip_label . '»';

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
            $floating_title_text = trim( implode( ' – ', $parts ) );
            break;
        case 'custom':
            $template = '' !== trim( $custom_template ) ? $custom_template : '{plugin}';
            $floating_title_text = trim( strtr( $template, $replacement_tokens ) );
            break;
        case 'title':
        default:
            $parts = array_filter( array( $base_tokens['{plugin}'], $base_tokens['{title}'] ) );
            $floating_title_text = trim( implode( ' – ', $parts ) );
            break;
    }

    $title_classes = array( 'war-float-title', 'war-title-behavior-' . sanitize_html_class( $floating_behavior ) );
    if ( '' === $floating_title_text ) {
        $title_classes[] = 'war-title-hidden';
    }
    $floating_title_class = implode( ' ', array_filter( $title_classes ) );

    ob_start(); ?>
    <div <?php echo implode( ' ', $root_attrs ); ?>>

        <?php if (!$is_tts): ?>
        <audio class="war-audio" preload="<?php echo esc_attr($preload); ?>">
            <source src="<?php echo esc_url($source_url); ?>"<?php echo $source_type ? ' type="'.esc_attr($source_type).'"' : ''; ?>>
            <?php echo esc_html__( 'Your browser does not support the audio element.', 'wp-audio-reader' ); ?>
        </audio>
        <?php endif; ?>

        <!-- MINI UI -->
        <div class="war-mini">
            <button type="button" class="war-btn war-btn-play" aria-pressed="false" title="<?php echo esc_attr( $button_labels['play_pause'] ); ?>" aria-label="<?php echo esc_attr( $button_labels['play_pause'] ); ?>">▶</button>
            <button type="button" class="war-btn war-btn-mute" title="<?php echo esc_attr( $button_labels['mute'] ); ?>" aria-label="<?php echo esc_attr( $button_labels['mute'] ); ?>">🔊</button>
            <input type="range" class="war-progress" value="0" min="0" max="100" step="0.1" title="<?php echo esc_attr( $button_labels['progress'] ); ?>" aria-label="<?php echo esc_attr( $button_labels['progress'] ); ?>">
            <span class="war-time"><?php echo esc_html__( '--:-- / --:--', 'wp-audio-reader' ); ?></span>
            <?php if ($is_tts): ?>
                <!-- v2.0: TTS setup ikon -->
                <button type="button" class="war-btn war-btn-setup" title="<?php echo esc_attr( $button_labels['setup'] ); ?>" aria-label="<?php echo esc_attr( $button_labels['setup'] ); ?>">⚙</button>
            <?php endif; ?>
            <button type="button" class="war-btn war-btn-more" title="<?php echo esc_attr( $button_labels['more'] ); ?>" aria-label="<?php echo esc_attr( $button_labels['more'] ); ?>">ⓘ</button>
        </div>

        <!-- FLOATING PANEL -->
        <div class="war-float" aria-hidden="true">
            <header>
                <strong class="<?php echo esc_attr( $floating_title_class ); ?>"><span class="war-float-title-text"><?php echo esc_html( $floating_title_text ); ?></span></strong>
                <button type="button" class="war-float-toggle" title="<?php echo esc_attr( $button_labels['toggle'] ); ?>" aria-label="<?php echo esc_attr( $button_labels['toggle'] ); ?>">⇆</button>
                <button type="button" class="war-float-close" title="<?php echo esc_attr( $button_labels['close'] ); ?>" aria-label="<?php echo esc_attr( $button_labels['close'] ); ?>">✕</button>
            </header>
            <div class="controls">
                <button type="button" class="war-btn war-btn-play" aria-pressed="false" title="<?php echo esc_attr( $button_labels['play_pause'] ); ?>" aria-label="<?php echo esc_attr( $button_labels['play_pause'] ); ?>">▶</button>
                <button type="button" class="war-btn war-btn-rew" title="<?php echo esc_attr( $button_labels['rewind'] ); ?>" aria-label="<?php echo esc_attr( $button_labels['rewind'] ); ?>"><?php echo esc_html( $rew_text ); ?></button>
                <button type="button" class="war-btn war-btn-fwd" title="<?php echo esc_attr( $button_labels['forward'] ); ?>" aria-label="<?php echo esc_attr( $button_labels['forward'] ); ?>"><?php echo esc_html( $fwd_text ); ?></button>
                <button type="button" class="war-btn war-btn-speed" title="<?php echo esc_attr( $button_labels['speed'] ); ?>" aria-label="<?php echo esc_attr( $button_labels['speed'] ); ?>">1×</button>
                <button type="button" class="war-btn war-btn-mute" title="<?php echo esc_attr( $button_labels['mute'] ); ?>" aria-label="<?php echo esc_attr( $button_labels['mute'] ); ?>">🔊</button>
            </div>
            <div class="bottom">
                <input type="range" class="war-progress" value="0" min="0" max="100" step="0.1" title="<?php echo esc_attr( $button_labels['progress'] ); ?>" aria-label="<?php echo esc_attr( $button_labels['progress'] ); ?>">
                <span class="war-time"><?php echo esc_html__( '--:-- / --:--', 'wp-audio-reader' ); ?></span>
                <input type="range" class="war-volume" min="0" max="1" step="0.01" value="<?php echo esc_attr($volume_value); ?>" title="<?php echo esc_attr( $button_labels['volume'] ); ?>" aria-label="<?php echo esc_attr( $button_labels['volume'] ); ?>">
            </div>
            <div class="war-supermini" style="display:none;">
                <div class="sm-mid">
                    <button type="button" class="war-btn war-btn-rew" title="<?php echo esc_attr( $button_labels['rewind'] ); ?>" aria-label="<?php echo esc_attr( $button_labels['rewind'] ); ?>"><?php echo esc_html( $rew_text ); ?></button>
                    <button type="button" class="war-btn war-btn-fwd" title="<?php echo esc_attr( $button_labels['forward'] ); ?>" aria-label="<?php echo esc_attr( $button_labels['forward'] ); ?>"><?php echo esc_html( $fwd_text ); ?></button>
                </div>
                <div class="sm-bottom">
                    <button type="button" class="war-btn war-btn-play" aria-pressed="false" title="<?php echo esc_attr( $button_labels['play_pause'] ); ?>" aria-label="<?php echo esc_attr( $button_labels['play_pause'] ); ?>">▶</button>
                    <button type="button" class="war-btn war-btn-mute" title="<?php echo esc_attr( $button_labels['mute'] ); ?>" aria-label="<?php echo esc_attr( $button_labels['mute'] ); ?>">🔊</button>
                </div>
            </div>
        </div>

        <?php if ($is_tts): ?>
                    <!-- v2.01: TTS Setup Panel refactored -->
        <div class="war-tts-setup" style="display:none;" data-test-sentence="<?php echo esc_attr__( 'The quick brown fox jumps over the lazy dog.', 'wp-audio-reader' ); ?>">
            <div class="war-tts-line">
                <label class="war-tts-voice"><?php echo esc_html__( 'Voice', 'wp-audio-reader' ); ?>:
                    <select id="war-tts-voice"></select>
                </label>
                <label class="war-tts-lang"><?php echo esc_html__( 'Language', 'wp-audio-reader' ); ?>:
                    <select id="war-tts-lang">
                        <option value="all"><?php echo esc_html__( 'All languages', 'wp-audio-reader' ); ?></option>
                        <option value="hu"><?php echo esc_html__( 'Hungarian voices', 'wp-audio-reader' ); ?></option>
                        <option value="en"><?php echo esc_html__( 'English voices', 'wp-audio-reader' ); ?></option>
                    </select>
                </label>
                <label class="war-tts-pitch">
                    <span class="war-tts-label war-tts-pitch-label"><?php echo esc_html( $pitch_label_text ); ?></span>:
                    <span class="min">0.5</span>
                    <input type="range" id="war-tts-pitch" min="0.5" max="2.0" step="0.1" value="<?php echo esc_attr( $tts_pitch ); ?>" title="<?php echo esc_attr( number_format_i18n( $tts_pitch, 1 ) ); ?>" aria-valuetext="<?php echo esc_attr( number_format_i18n( $tts_pitch, 1 ) ); ?>">
                    <span class="max">2.0</span>
                </label>
                <label class="war-tts-rate">
                    <span class="war-tts-label war-tts-rate-label"><?php echo esc_html( $rate_label_text ); ?></span>:
                    <span class="min">0.5</span>
                    <input type="range" id="war-tts-rate" min="0.5" max="3.0" step="0.1" value="<?php echo esc_attr( $tts_rate ); ?>" title="<?php echo esc_attr( number_format_i18n( $tts_rate, 1 ) ); ?>" aria-valuetext="<?php echo esc_attr( number_format_i18n( $tts_rate, 1 ) ); ?>">
                    <span class="max">3.0</span>
                </label>
            </div>
            <div class="war-tts-test">
                <button type="button" class="war-tts-test-btn" title="<?php echo esc_attr__( 'Play test sentence', 'wp-audio-reader' ); ?>" aria-label="<?php echo esc_attr__( 'Play test sentence', 'wp-audio-reader' ); ?>"><?php echo esc_html__( 'Play test sentence', 'wp-audio-reader' ); ?></button>
                <span class="war-tts-test-sample">„<?php echo esc_html__( 'This is a TTS test sentence: The quick brown fox jumps over the lazy dog.', 'wp-audio-reader' ); ?>”</span>
            </div>
            <p class="war-tts-warning" role="alert" style="display:none;">
                <?php echo esc_html__( 'In Firefox or unsupported browsers, the TTS voice may not be audible.', 'wp-audio-reader' ); ?>
            </p>
            <?php if ($debug): ?>
                <div class="war-tts-debug"><em><?php echo esc_html__( 'TTS debug info will appear here…', 'wp-audio-reader' ); ?></em></div>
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
