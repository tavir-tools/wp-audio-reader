<?php 
/*
 * Admin – General settings
 * Version: 2.48
 *
 * Changelog:
 * - v1.36:
 *           - Verzió frissítve a TTS külön admin fülre bontása után.
 *           - Script enqueue dinamikus verzióval (filemtime).
 * - v1.34b: (JAVÍTÁS)
 *           - TTS Test Sentence select (#wp-audio-reader-tts-test-voice) alapértelmezett opcióval feltöltve.
 *           - ID-k egységesítve a general.js logikával (#wp-audio-reader-tts-test-voice, #wp-audio-reader-tts-test-play).
 *           - Script enqueue verzió frissítve 1.34b-re (cache elkerülés).
 * - v1.34: TTS Voice mező eltávolítva (gépenként eltérő, nincs értelme).
 *          Új mező a TTS Test Sentence részhez: <select> a gépen elérhető hangokhoz
 *          + Play gomb (választható voice-szal).
 * - v1.33: Új "Play" gomb a TTS Test Sentence mezőhöz (#wp-audio-reader-tts-test).
 * - v1.32: TTS nyelv/hang beállítások bővítése:
 *          - Nyelv választó (hu-HU, en-US, en-GB + szabad szöveges).
 *          - Új mező: TTS Test Sentence (mintamondat) → hangpróbához.
 * - v1.31: Admin UI bővítve: player defaults, MP3 specifikus és TTS specifikus konfiguráció.
 *          - Új mezők: default volume, autoplay, skip times, TTS language/rate/pitch/skip rules
 *          - Minden mezőhöz részletes leírás (description)
 *          - Szakaszokra bontva, navigációs linkekkel (⬆ vissza a tetejére / ⬅ előző szakasz)
 * - v1.30: TTS logika admin beállításainak integrációja (missing_policy, tts_enabled).
 * - v1.29: Nincs MP3 esetén döntési logika (TTS/fallback/error).
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function wp_audio_reader_register_general_settings() {
    register_setting(
        'wp_audio_reader_general_group',
        'wp_audio_reader_general',
        array(
            'sanitize_callback' => 'wp_audio_reader_sanitize_general_options',
        )
    );
}
add_action( 'admin_init', 'wp_audio_reader_register_general_settings' );

function wp_audio_reader_sanitize_general_options( $input ) {
    $output = array();

    $base_mode = isset( $input['base_mode'] ) ? $input['base_mode'] : 'uploads';
    $allowed_modes = array( 'uploads', 'uploads_audio', 'custom' );
    $output['base_mode'] = in_array( $base_mode, $allowed_modes, true ) ? $base_mode : 'uploads';

    $output['base_path'] = isset( $input['base_path'] ) ? sanitize_text_field( $input['base_path'] ) : '';
    $output['media_url'] = isset( $input['media_url'] ) ? esc_url_raw( $input['media_url'] ) : admin_url( 'upload.php' );

    $output['tts_enabled'] = ! empty( $input['tts_enabled'] ) ? 1 : 0;

    $missing_policy = isset( $input['missing_policy'] ) ? $input['missing_policy'] : 'mp3_only';
    $allowed_missing = array( 'mp3_only', 'tts_error', 'tts_hide', 'error_only' );
    $output['missing_policy'] = in_array( $missing_policy, $allowed_missing, true ) ? $missing_policy : 'mp3_only';

    $fallback_order = isset( $input['fallback_order'] ) ? $input['fallback_order'] : 'disabled';
    $allowed_fallback = array( 'disabled', 'before_tts', 'after_tts' );
    $output['fallback_order'] = in_array( $fallback_order, $allowed_fallback, true ) ? $fallback_order : 'disabled';

    $output['default_volume'] = isset( $input['default_volume'] )
        ? max( 0, min( 100, intval( $input['default_volume'] ) ) )
        : 90;

    $output['autoplay'] = ! empty( $input['autoplay'] ) ? 1 : 0;

    $output['mp3_skip'] = isset( $input['mp3_skip'] )
        ? max( 1, min( 120, intval( $input['mp3_skip'] ) ) )
        : 10;

    if ( isset( $input['tts_volume'] ) ) {
        $output['tts_volume'] = max( 0.0, min( 1.0, round( floatval( $input['tts_volume'] ), 1 ) ) );
    }

    if ( isset( $input['tts_rate'] ) ) {
        $rate = max( 0.5, min( 2.0, floatval( $input['tts_rate'] ) ) );
        $output['tts_rate'] = round( $rate, 1 );
    }

    if ( isset( $input['tts_pitch'] ) ) {
        $pitch = max( 0.5, min( 2.0, floatval( $input['tts_pitch'] ) ) );
        $output['tts_pitch'] = round( $pitch, 1 );
    }

    $output['fallback_global'] = isset( $input['fallback_global'] ) ? esc_url_raw( $input['fallback_global'] ) : '';
    $output['debug'] = ! empty( $input['debug'] ) ? 1 : 0;

    $allowed_title_modes = array( 'none', 'plugin', 'title', 'author_date', 'custom' );
    $title_mode = isset( $input['floating_title_mode'] ) ? sanitize_text_field( $input['floating_title_mode'] ) : 'title';
    if ( ! in_array( $title_mode, $allowed_title_modes, true ) ) {
        $title_mode = 'title';
    }
    $output['floating_title_mode'] = $title_mode;

    $allowed_behaviors = array( 'truncate', 'scroll_left', 'scroll_right', 'none' );
    $behavior = isset( $input['floating_title_behavior'] ) ? sanitize_text_field( $input['floating_title_behavior'] ) : 'truncate';
    if ( ! in_array( $behavior, $allowed_behaviors, true ) ) {
        $behavior = 'truncate';
    }
    $output['floating_title_behavior'] = $behavior;

    $length = isset( $input['floating_title_length'] ) ? intval( $input['floating_title_length'] ) : 40;
    if ( $length < 20 ) {
        $length = 20;
    } elseif ( $length > 120 ) {
        $length = 120;
    }
    $output['floating_title_length'] = $length;

    $output['floating_title_custom_text'] = isset( $input['floating_title_custom_text'] )
        ? sanitize_text_field( $input['floating_title_custom_text'] )
        : '';

    return $output;
}

function wp_audio_reader_render_general_page() {
    $opts = get_option( 'wp_audio_reader_general', array() );

    // --- alap default értékek (backward kompatibilitás) ---
    if ( empty($opts['base_mode']) ) $opts['base_mode'] = 'uploads';
    if ( empty($opts['media_url']) ) $opts['media_url'] = admin_url('upload.php');
    if ( empty($opts['missing_policy']) ) $opts['missing_policy'] = 'mp3_only';
    if ( empty($opts['fallback_order']) ) $opts['fallback_order'] = 'disabled';
    if ( !isset($opts['tts_enabled']) ) $opts['tts_enabled'] = 0;
    if ( !isset($opts['default_volume']) ) $opts['default_volume'] = 90;
    if ( !isset($opts['autoplay']) ) $opts['autoplay'] = 0;
    if ( !isset($opts['mp3_skip']) ) $opts['mp3_skip'] = 10;
    if ( !isset($opts['tts_skip']) ) $opts['tts_skip'] = 1; // mondat
    if ( empty($opts['tts_lang']) ) $opts['tts_lang'] = 'en-US';
    if ( !isset($opts['tts_rate']) ) $opts['tts_rate'] = 1.0;
    if ( !isset($opts['tts_pitch']) ) $opts['tts_pitch'] = 1.0;
    $allowed_title_modes = array( 'none', 'plugin', 'title', 'author_date', 'custom' );
    if ( empty( $opts['floating_title_mode'] ) || ! in_array( $opts['floating_title_mode'], $allowed_title_modes, true ) ) {
        $opts['floating_title_mode'] = 'title';
    }
    $allowed_behaviors = array( 'truncate', 'scroll_left', 'scroll_right', 'none' );
    if ( empty( $opts['floating_title_behavior'] ) || ! in_array( $opts['floating_title_behavior'], $allowed_behaviors, true ) ) {
        $opts['floating_title_behavior'] = 'truncate';
    }
    if ( ! isset( $opts['floating_title_custom_text'] ) ) {
        $opts['floating_title_custom_text'] = '';
    }
    if ( ! isset( $opts['floating_title_length'] ) ) {
        $opts['floating_title_length'] = 40;
    } else {
        $opts['floating_title_length'] = max( 20, min( 120, intval( $opts['floating_title_length'] ) ) );
    }
    // --- error hangok listázása ---
    $error_dir = WP_AUDIO_READER_PATH . 'assets/sound/error/';
    $error_url = WP_AUDIO_READER_URL  . 'assets/sound/error/';
    $error_files = array();
    if (is_dir($error_dir)) {
        foreach (scandir($error_dir) as $f) {
            if (preg_match('/\.(mp3|wav|ogg|aac|m4a)$/i', $f)) {
                $name = preg_replace('/\.[^.]+$/','',$f);
                $error_files[] = array(
                    'file' => $f,
                    'name' => ucfirst(str_replace(array('-','_'),' ',$name)),
                    'url'  => $error_url.$f
                );
            }
        }
    }
    ?>
    <div class="wrap" id="top">
        <?php wp_audio_reader_admin_header( 'general' ); ?>
        <h1><?php echo esc_html__( 'General Settings', 'wp-audio-reader' ); ?></h1>
        <div class="wp-audio-reader-admin-overview">
            <p class="description"><?php echo esc_html__( 'Control the global defaults for MP3 sources, fallbacks, autoplay, and floating player behaviour before fine-tuning TTS voices or log retention on the dedicated subpages.', 'wp-audio-reader' ); ?></p>
            <ul>
                <li><a href="<?php echo esc_url( admin_url( 'admin.php?page=wp_audio_reader_settings' ) ); ?>"><?php echo esc_html__( 'General Settings', 'wp-audio-reader' ); ?></a> — <?php echo esc_html__( 'Paths, defaults, floating player presentation, and playback policies.', 'wp-audio-reader' ); ?></li>
                <li><a href="<?php echo esc_url( admin_url( 'admin.php?page=wp_audio_reader_tts' ) ); ?>"><?php echo esc_html__( 'TTS Settings', 'wp-audio-reader' ); ?></a> — <?php echo esc_html__( 'Configure voices, language rules, skip counts, and shared speed presets.', 'wp-audio-reader' ); ?></li>
                <li><a href="<?php echo esc_url( admin_url( 'admin.php?page=wp_audio_reader_logs' ) ); ?>"><?php echo esc_html__( 'Logs', 'wp-audio-reader' ); ?></a> — <?php echo esc_html__( 'Review admin activity, user playback events, downloads, and retention policies.', 'wp-audio-reader' ); ?></li>
                <li><a href="<?php echo esc_url( admin_url( 'admin.php?page=wp_audio_reader_help' ) ); ?>"><?php echo esc_html__( 'Help', 'wp-audio-reader' ); ?></a> — <?php echo esc_html__( 'Reference regex, selectors, trimming rules, and multilingual quick tips.', 'wp-audio-reader' ); ?></li>
            </ul>
        </div>
        <form method="post" action="options.php" id="wp-audio-reader-general-form">
            <?php settings_fields( 'wp_audio_reader_general_group' ); ?>
            <table class="form-table">

                <!-- === Alap beállítások === -->
                <tr><th colspan="2"><h2><?php echo esc_html__( 'General Options', 'wp-audio-reader' ); ?></h2></th></tr>
                <tr>
                    <th><?php echo esc_html__( 'Audio Path Mode', 'wp-audio-reader' ); ?></th>
                    <td>
                        <label><input type="radio" name="wp_audio_reader_general[base_mode]" value="uploads" <?php checked($opts['base_mode'], 'uploads'); ?>> <?php echo esc_html__( 'Directly in /uploads/', 'wp-audio-reader' ); ?></label><br>
                        <label><input type="radio" name="wp_audio_reader_general[base_mode]" value="uploads_audio" <?php checked($opts['base_mode'], 'uploads_audio'); ?>> <?php echo esc_html__( 'In /uploads/audio/ subfolder', 'wp-audio-reader' ); ?></label><br>
                        <label><input type="radio" name="wp_audio_reader_general[base_mode]" value="custom" <?php checked($opts['base_mode'], 'custom'); ?>> <?php echo esc_html__( 'Custom path (set below)', 'wp-audio-reader' ); ?></label>
                        <p class="description"><?php echo esc_html__( 'Choose where the plugin looks for MP3 files (uploads, uploads/audio, or a custom path).', 'wp-audio-reader' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php echo esc_html__( 'Custom Base Path', 'wp-audio-reader' ); ?></th>
                    <td>
                        <input type="text" name="wp_audio_reader_general[base_path]" value="<?php echo esc_attr($opts['base_path'] ?? ''); ?>" class="regular-text" placeholder="<?php echo esc_attr__( 'e.g. https://example.com/uploads/', 'wp-audio-reader' ); ?>">
                        <p class="description"><?php echo esc_html__( 'If "Custom" is selected above, enter the base URL here.', 'wp-audio-reader' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php echo esc_html__( 'Media Library / File Manager URL', 'wp-audio-reader' ); ?></th>
                    <td>
                        <input type="text" id="wp-audio-reader-media-url" name="wp_audio_reader_general[media_url]" value="<?php echo esc_attr($opts['media_url']); ?>" class="regular-text" style="width:60%;">
                        <a href="<?php echo esc_url($opts['media_url']); ?>" target="_blank" class="button"><?php echo esc_html__( 'Open', 'wp-audio-reader' ); ?></a>
                        <button type="button" class="button" id="wp-audio-reader-reset-media-url"><?php echo esc_html__( 'Reset to default', 'wp-audio-reader' ); ?></button>
                        <p class="description"><?php echo esc_html__( 'URL of the admin media library (opens the library in a new tab).', 'wp-audio-reader' ); ?></p>
                    </td>
                </tr>

                <!-- === MP3/TTS logika === -->
                <tr><th colspan="2"><h2><?php echo esc_html__( 'MP3 / TTS logic', 'wp-audio-reader' ); ?></h2></th></tr>
                <tr>
                    <th><?php echo esc_html__( 'TTS Enabled', 'wp-audio-reader' ); ?></th>
                    <td>
                        <label><input type="checkbox" name="wp_audio_reader_general[tts_enabled]" value="1" <?php checked(!empty($opts['tts_enabled'])); ?>> <?php echo esc_html__( 'Enable TTS when there is no MP3.', 'wp-audio-reader' ); ?></label>
                        <p class="description"><?php echo esc_html__( 'When enabled, the system attempts text-to-speech if no MP3 is available.', 'wp-audio-reader' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php echo esc_html__( 'Missing MP3 Policy', 'wp-audio-reader' ); ?></th>
                    <td>
                        <label><input type="radio" name="wp_audio_reader_general[missing_policy]" value="mp3_only" <?php checked($opts['missing_policy'], 'mp3_only'); ?>> <?php echo esc_html__( 'MP3 only (hide the player if missing)', 'wp-audio-reader' ); ?></label><br>
                        <label><input type="radio" name="wp_audio_reader_general[missing_policy]" value="tts_error" <?php checked($opts['missing_policy'], 'tts_error'); ?>> <?php echo esc_html__( 'Try TTS, play the error sound if it fails', 'wp-audio-reader' ); ?></label><br>
                        <label><input type="radio" name="wp_audio_reader_general[missing_policy]" value="tts_hide" <?php checked($opts['missing_policy'], 'tts_hide'); ?>> <?php echo esc_html__( 'Try TTS, hide the player if it fails', 'wp-audio-reader' ); ?></label><br>
                        <label><input type="radio" name="wp_audio_reader_general[missing_policy]" value="error_only" <?php checked($opts['missing_policy'], 'error_only'); ?>> <?php echo esc_html__( 'Skip TTS and immediately play the error sound', 'wp-audio-reader' ); ?></label>
                        <p class="description"><?php echo esc_html__( 'Choose what should happen when an MP3 file is missing.', 'wp-audio-reader' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php echo esc_html__( 'Fallback Audio Order', 'wp-audio-reader' ); ?></th>
                    <td>
                        <select name="wp_audio_reader_general[fallback_order]">
                            <option value="disabled" <?php selected($opts['fallback_order'],'disabled'); ?>><?php echo esc_html__( 'Disabled', 'wp-audio-reader' ); ?></option>
                            <option value="before_tts" <?php selected($opts['fallback_order'],'before_tts'); ?>><?php echo esc_html__( 'Fallback before TTS', 'wp-audio-reader' ); ?></option>
                            <option value="after_tts" <?php selected($opts['fallback_order'],'after_tts'); ?>><?php echo esc_html__( 'Fallback after TTS', 'wp-audio-reader' ); ?></option>
                        </select>
                        <p class="description"><?php echo esc_html__( 'Use the fallback audio before or after TTS if one is provided.', 'wp-audio-reader' ); ?></p>
                    </td>
                </tr>

                <!-- === Player defaults (közös) === -->
                <tr><th colspan="2"><h2><?php echo esc_html__( 'Player defaults', 'wp-audio-reader' ); ?></h2></th></tr>
                <tr>
                    <th><?php echo esc_html__( 'Default Volume', 'wp-audio-reader' ); ?></th>
                    <td>
                        <input type="number" name="wp_audio_reader_general[default_volume]" value="<?php echo esc_attr($opts['default_volume']); ?>" min="0" max="100"> %
                        <p class="description"><?php echo esc_html__( 'Initial player volume (0–100%).', 'wp-audio-reader' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php echo esc_html__( 'Autoplay', 'wp-audio-reader' ); ?></th>
                    <td>
                        <label><input type="checkbox" name="wp_audio_reader_general[autoplay]" value="1" <?php checked(!empty($opts['autoplay'])); ?>> <?php echo esc_html__( 'Start playing automatically', 'wp-audio-reader' ); ?></label>
                        <p class="description"><?php echo esc_html__( 'When enabled, playback starts as soon as the page loads.', 'wp-audio-reader' ); ?></p>
                    </td>
                </tr>

                <!-- === Floating player === -->
                <tr><th colspan="2"><h2><?php echo esc_html__( 'Floating player title', 'wp-audio-reader' ); ?></h2></th></tr>
                <tr>
                    <th><?php echo esc_html__( 'Floating player title display mode', 'wp-audio-reader' ); ?></th>
                    <td>
                        <select name="wp_audio_reader_general[floating_title_mode]">
                            <option value="none" <?php selected( $opts['floating_title_mode'], 'none' ); ?>><?php echo esc_html__( 'None', 'wp-audio-reader' ); ?></option>
                            <option value="plugin" <?php selected( $opts['floating_title_mode'], 'plugin' ); ?>><?php echo esc_html__( 'Plugin name only', 'wp-audio-reader' ); ?></option>
                            <option value="title" <?php selected( $opts['floating_title_mode'], 'title' ); ?>><?php echo esc_html__( 'Page title', 'wp-audio-reader' ); ?></option>
                            <option value="author_date" <?php selected( $opts['floating_title_mode'], 'author_date' ); ?>><?php echo esc_html__( 'Author + date', 'wp-audio-reader' ); ?></option>
                            <option value="custom" <?php selected( $opts['floating_title_mode'], 'custom' ); ?>><?php echo esc_html__( 'Custom text', 'wp-audio-reader' ); ?></option>
                        </select>
                        <p class="description"><?php echo esc_html__( 'Choose what should appear in the floating player title bar.', 'wp-audio-reader' ); ?></p>
                        <p class="description"><?php echo esc_html__( 'Válaszd ki, mi jelenjen meg a lebegő lejátszó címsorában.', 'wp-audio-reader' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php echo esc_html__( 'Custom title text', 'wp-audio-reader' ); ?></th>
                    <td>
                        <input type="text" name="wp_audio_reader_general[floating_title_custom_text]" value="<?php echo esc_attr( $opts['floating_title_custom_text'] ); ?>" class="regular-text" placeholder="Audio Reader – {title}">
                        <p class="description"><?php echo esc_html__( 'Used when “Custom text” is selected. Placeholders: {title}, {author}, {date}, {plugin}, {custom}.', 'wp-audio-reader' ); ?></p>
                        <p class="description"><?php echo esc_html__( '“Custom text” módnál használható. A fenti változók érhetők el: {title}, {author}, {date}, {plugin}, {custom}.', 'wp-audio-reader' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><label for="wp-audio-reader-floating-title-length"><?php echo esc_html__( 'Floating player title length', 'wp-audio-reader' ); ?></label></th>
                    <td>
                        <input type="number" id="wp-audio-reader-floating-title-length" name="wp_audio_reader_general[floating_title_length]" value="<?php echo esc_attr( $opts['floating_title_length'] ); ?>" min="20" max="120" />
                        <p class="description"><?php echo esc_html__( 'Maximum number of characters to display before truncation or scrolling applies (20–120).', 'wp-audio-reader' ); ?></p>
                        <p class="description"><?php echo esc_html__( 'Ennyi karakter jelenjen meg a címben, mielőtt a levágás vagy a görgetés életbe lép (20–120).', 'wp-audio-reader' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php echo esc_html__( 'Title behavior', 'wp-audio-reader' ); ?></th>
                    <td>
                        <select name="wp_audio_reader_general[floating_title_behavior]">
                            <option value="truncate" <?php selected( $opts['floating_title_behavior'], 'truncate' ); ?>><?php echo esc_html__( 'Truncate', 'wp-audio-reader' ); ?></option>
                            <option value="scroll_left" <?php selected( $opts['floating_title_behavior'], 'scroll_left' ); ?>><?php echo esc_html__( 'Scroll Left', 'wp-audio-reader' ); ?></option>
                            <option value="scroll_right" <?php selected( $opts['floating_title_behavior'], 'scroll_right' ); ?>><?php echo esc_html__( 'Scroll Right', 'wp-audio-reader' ); ?></option>
                            <option value="none" <?php selected( $opts['floating_title_behavior'], 'none' ); ?>><?php echo esc_html__( 'None', 'wp-audio-reader' ); ?></option>
                        </select>
                        <p class="description"><?php echo esc_html__( 'Choose how long titles behave: truncate to the limit, scroll left or right, or disable special effects.', 'wp-audio-reader' ); ?></p>
                        <p class="description"><?php echo esc_html__( 'Válaszd ki, hogyan viselkedjenek a hosszú címek: levágás, balra/jobbra futtatás vagy hatás kikapcsolása.', 'wp-audio-reader' ); ?></p>
                    </td>
                </tr>

                <!-- === MP3 specifikus === -->
                <tr><th colspan="2"><h2><?php echo esc_html__( 'MP3-specific settings', 'wp-audio-reader' ); ?></h2></th></tr>
                <tr>
                    <th><?php echo esc_html__( 'Skip Time (seconds)', 'wp-audio-reader' ); ?></th>
                    <td>
                        <input type="number" name="wp_audio_reader_general[mp3_skip]" value="<?php echo esc_attr($opts['mp3_skip']); ?>" min="1" max="120">
                        <p class="description"><?php echo esc_html__( 'Skip interval in seconds for forward/back jumps (e.g. 10s).', 'wp-audio-reader' ); ?></p>
                    </td>
                </tr>

                <!-- === Fallback és Debug === -->
                <tr><th colspan="2"><h2><?php echo esc_html__( 'Fallback and debug', 'wp-audio-reader' ); ?></h2></th></tr>
                <tr>
                    <th><?php echo esc_html__( 'Global Fallback URL', 'wp-audio-reader' ); ?></th>
                    <td>
                        <input type="text" id="wp-audio-reader-fallback" name="wp_audio_reader_general[fallback_global]" value="<?php echo esc_attr($opts['fallback_global'] ?? ''); ?>" class="regular-text" style="width:60%;">
                        <button type="button" class="button" id="wp-audio-reader-fallback-test"><?php echo esc_html__( 'Play', 'wp-audio-reader' ); ?></button>
                        <div id="wp-audio-reader-fallback-error" style="color:#c00;margin-top:4px;"></div>
                        <p class="description"><?php echo esc_html__( 'Global fallback audio URL if nothing else is available.', 'wp-audio-reader' ); ?></p>
                        <?php if ($error_files): ?>
                            <p>
                            <?php foreach ($error_files as $ef): ?>
                                <button type="button" class="button wp-audio-reader-errorpick" data-url="<?php echo esc_attr($ef['url']); ?>"><?php echo esc_html($ef['name']); ?></button>
                            <?php endforeach; ?>
                            </p>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <th><?php echo esc_html__( 'Debug Mode', 'wp-audio-reader' ); ?></th>
                    <td>
                        <label><input type="checkbox" name="wp_audio_reader_general[debug]" value="1" <?php checked(!empty($opts['debug'])); ?>> <?php echo esc_html__( 'Display errors and the decision tree on the frontend', 'wp-audio-reader' ); ?></label>
                        <p class="description"><?php echo esc_html__( 'Recommended for development. Reveals why the player selects a given audio source.', 'wp-audio-reader' ); ?></p>
                    </td>
                </tr>
            </table>
            <?php submit_button(); ?>
        </form>
    </div>
    <?php
}

// enqueue admin js
add_action('admin_enqueue_scripts', function($hook){
    $page = isset($_GET['page']) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';
    if (in_array($page, array('wp_audio_reader', 'wp_audio_reader_settings'), true)) {
        $general_script = wp_audio_reader_get_asset_metadata( 'admin/general.js' );
        if ( ! $general_script['exists'] ) {
            return;
        }

        wp_enqueue_script(
            'wp-audio-reader-general',
            $general_script['url'],
            array('jquery', 'wp-i18n'),
            $general_script['version'],
            true
        );
        wp_set_script_translations( 'wp-audio-reader-general', 'wp-audio-reader', WP_AUDIO_READER_PATH . 'languages' );
    }
});
