<?php
/*
 * Frontend Player
 * Version: 2.35
 *
 * Changelog:
 * - v2.11: TTS setup panel: tesztmondat gomb + Firefox figyelmeztetés.
 * - v2.10: TTS nyelvválasztó (HU/EN/All) és reszponzív hanglista megjelenítés.
 * - v2.01: TTS setup panel átalakítva:
 *          - Voice és Pitch egy sorban
 *          - Pitch végpontok (0.5 és 2.0) slider mellett
 *          - Language sor eltávolítva (debugba költözött)
 * - v2.0: TTS setup panel és debug kiegészítés.
 *         Új ⚙ setup ikon a beágyazott lejátszóban (csak TTS esetén),
 *         amely megnyit egy külön lebegő panelt (voice selector, pitch, language, debug).
 * - v1.30: TTS ág hozzáadva. Ha nincs MP3 és a beállítás engedi,
 *          akkor a lejátszó data-tts="1" attribútummal jelenik meg.
 *          Debug módban "tts_attempt" decision látható.
 * - v1.29: Bevezetve a hiányzó MP3 kezelés logikája:
 *          - Új admin opciók: tts_enabled, missing_policy, fallback_order
 *          - Döntési fa: MP3 → Fallback (előtte) → TTS → Fallback (utána) → Error/Hide
 *          - Debug módban pontos ág és hiány jelzése a frontendben
 * - v1.22: Supermini UI javítás: címsor teljesen elrejtve, ⇆ és ✕ gomb csak egyszer
 * - v1.21: Szupermini UI átalakítva: címsor nélkül, háromsoros elrendezés (⇆/X, rew/fwd, play/mute).
 * - v1.20: Szupermini mód hozzáadva (play/pause, rew/fwd, mute).
 * - v1.15: Fő lejátszó progress + idő egy sorban, lebegő skálázódik desktop nézetben.
 * - v1.14: Mini mute gomb, lebegő reszponzív fixek.
 * - v1.13: Lebegő reszponzív + egérrel mozgatható.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

// HEAD probe a fájllelérhetőséghez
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

    // --- 0. lépés: MP3 keresés ---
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

    // --- 1. lépés: fallback before_tts ---
    if (empty($source_url) && $atts['fallback']==='before_tts') {
            $source_url   = $general['fallback_global'];
            $decision     = 'fallback_before_tts';        
    }

    // --- 2. lépés: TTS ág ---
    if (empty($source_url) && $atts['tts'] && in_array($atts['missing'], ['tts_error','tts_hide'])) {
        $decision = 'tts_attempt';
        $is_tts   = true;
        // nincs URL, a frontend fogja kezelni
    }

    // --- 3. lépés: fallback after_tts ---
    if (empty($source_url) && !$is_tts && $atts['fallback']==='after_tts') {
            $source_url   = $general['fallback_global'];
            $decision     = 'fallback_after_tts';
    }

    // --- 3.1 / 3.2 lépés: Error / Hide ---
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

    // --- végső kimenet ---
    if (empty($source_url) && !$is_tts) {
        if ($decision==='hide_player') {
            return ''; // teljesen elrejtjük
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
    $tts_skip   = max(0.5, round($mp3_skip / 2, 1));

    $mp3_skip_label = wp_audio_reader_format_decimal( $mp3_skip, 1 );
    $tts_skip_label = wp_audio_reader_format_decimal( $tts_skip, 1 );

    if ( isset( $general['tts_volume'] ) ) {
        $tts_volume = max( 0.0, min( 1.0, (float) $general['tts_volume'] ) );
    } else {
        $tts_volume = $mp3_volume;
    }
    $volume_value = $is_tts ? $tts_volume : $mp3_volume;

    $root_attrs = array(
        'class="wp-audio-reader"',
        'id="' . esc_attr( $player_id ) . '"',
        'data-volume="' . esc_attr( $volume_value ) . '"',
        'data-mp3-default-volume="' . esc_attr( $mp3_volume ) . '"',
        'data-mp3-skip="' . esc_attr( $mp3_skip ) . '"',
    );

    if ( $is_tts ) {
        $root_attrs[] = 'data-tts="1"';
        $root_attrs[] = 'data-tts-default-rate="' . esc_attr( $tts_rate ) . '"';
        $root_attrs[] = 'data-tts-default-pitch="' . esc_attr( $tts_pitch ) . '"';
        $root_attrs[] = 'data-tts-default-volume="' . esc_attr( $tts_volume ) . '"';
        $root_attrs[] = 'data-tts-skip="' . esc_attr( $tts_skip ) . '"';
    }

    $rewind_label = sprintf( esc_html__( 'Skip backward %ss', 'wp-audio-reader' ), $mp3_skip_label );
    $forward_label = sprintf( esc_html__( 'Skip forward %ss', 'wp-audio-reader' ), $mp3_skip_label );

    if ( $is_tts ) {
        $rewind_label = sprintf( esc_html__( 'Skip backward %1$ss (TTS)', 'wp-audio-reader' ), $tts_skip_label );
        $forward_label = sprintf( esc_html__( 'Skip forward %1$ss (TTS)', 'wp-audio-reader' ), $tts_skip_label );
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

        <!-- LEBEGŐ PANEL -->
        <div class="war-float" aria-hidden="true">
            <header>
                <strong class="war-float-title"><?php printf( esc_html__( 'Audio Reader – %s', 'wp-audio-reader' ), esc_html( get_the_title( $post ) ) ); ?></strong>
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
        <!-- v2.01: TTS Setup Panel átalakítva -->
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
                    <?php echo esc_html__( 'Pitch', 'wp-audio-reader' ); ?>:
                    <span class="min">0.5</span>
                    <input type="range" id="war-tts-pitch" min="0.5" max="2.0" step="0.1" value="<?php echo esc_attr( $tts_pitch ); ?>">
                    <span class="max">2.0</span>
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
                    <!-- v2.01: Language debug ide került -->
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
