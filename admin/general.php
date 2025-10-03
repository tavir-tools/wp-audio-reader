<?php 
/*
 * Admin – General settings
 * Version: 1.36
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
    register_setting( 'wp_audio_reader_general_group', 'wp_audio_reader_general' );
}
add_action( 'admin_init', 'wp_audio_reader_register_general_settings' );

function wp_audio_reader_render_general_page() {
    $opts = get_option( 'wp_audio_reader_general', array() );
    $tts_opts = get_option( 'wp_audio_reader_tts', array() );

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
    if ( empty($opts['tts_test']) ) $opts['tts_test'] = '';

    $quick_rate  = isset( $tts_opts['tts_rate'] ) ? max( 0.5, min( 2.0, (float) $tts_opts['tts_rate'] ) ) : 1.0;
    $quick_pitch = isset( $tts_opts['tts_pitch'] ) ? max( 0.5, min( 2.0, (float) $tts_opts['tts_pitch'] ) ) : 1.0;

    if ( isset( $opts['tts_volume'] ) ) {
        $quick_volume = max( 0.0, min( 1.0, (float) $opts['tts_volume'] ) );
    } else {
        $quick_volume = max( 0, min( 100, (int) $opts['default_volume'] ) ) / 100;
    }
    $quick_example_en = __( 'The quick brown fox jumps over the lazy dog.', 'wp-audio-reader' );
    $quick_example_hu = __( 'Árvíztűrő tükörfúrógép.', 'wp-audio-reader' );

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
        <h1><?php echo esc_html__( 'General Settings', 'wp-audio-reader' ); ?></h1>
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

                <!-- === MP3 specifikus === -->
                <tr><th colspan="2"><h2><?php echo esc_html__( 'MP3-specific settings', 'wp-audio-reader' ); ?></h2></th></tr>
                <tr>
                    <th><?php echo esc_html__( 'Skip Time (seconds)', 'wp-audio-reader' ); ?></th>
                    <td>
                        <input type="number" name="wp_audio_reader_general[mp3_skip]" value="<?php echo esc_attr($opts['mp3_skip']); ?>" min="1" max="120">
                        <p class="description"><?php echo esc_html__( 'Skip interval in seconds for forward/back jumps (e.g. 10s).', 'wp-audio-reader' ); ?></p>
                    </td>
                </tr>

                <!-- === Quick TTS test === -->
                <tr><th colspan="2"><h2><?php echo esc_html__( 'Quick TTS test', 'wp-audio-reader' ); ?></h2></th></tr>
                <tr>
                    <th><?php echo esc_html__( 'TTS Test Sentence', 'wp-audio-reader' ); ?></th>
                    <td>
                        <input type="text" name="wp_audio_reader_general[tts_test]" value="<?php echo esc_attr($opts['tts_test']); ?>" class="regular-text" style="width:60%;" placeholder="">
                        <br><br>
                        <select id="wp-audio-reader-tts-test-voice" style="min-width:360px;">
                            <option value=""><?php echo esc_html__( '(Default browser voice)', 'wp-audio-reader' ); ?></option>
                        </select>
                        <button type="button" class="button" id="wp-audio-reader-tts-test-play" style="margin-left:8px;">
                            <?php echo esc_html__( 'Play', 'wp-audio-reader' ); ?>
                        </button>
                        <br><br>
                        <label><?php echo esc_html__( 'Rate', 'wp-audio-reader' ); ?>:
                            <input type="number" step="0.1" min="0.5" max="2.0" id="wp-audio-reader-tts-rate" value="<?php echo esc_attr( $quick_rate ); ?>">
                            <button type="button" class="button wp-audio-reader-reset-tts" data-target="rate"><?php echo esc_html__( 'Reset', 'wp-audio-reader' ); ?></button>
                        </label>
                        <br><br>
                        <label><?php echo esc_html__( 'Pitch', 'wp-audio-reader' ); ?>:
                            <input type="number" step="0.1" min="0.5" max="2.0" id="wp-audio-reader-tts-pitch" value="<?php echo esc_attr( $quick_pitch ); ?>">
                            <button type="button" class="button wp-audio-reader-reset-tts" data-target="pitch"><?php echo esc_html__( 'Reset', 'wp-audio-reader' ); ?></button>
                        </label>
                        <br><br>
                        <label><?php echo esc_html__( 'Volume', 'wp-audio-reader' ); ?>:
                            <input type="number" step="0.1" min="0" max="1.0" id="wp-audio-reader-tts-volume" value="<?php echo esc_attr( $quick_volume ); ?>">
                            <button type="button" class="button wp-audio-reader-reset-tts" data-target="volume"><?php echo esc_html__( 'Reset', 'wp-audio-reader' ); ?></button>
                        </label>
                        <p class="description">
                            <?php echo esc_html__( 'Select an available TTS voice from the dropdown, then press "Play" to hear the test sentence with that voice.', 'wp-audio-reader' ); ?><br>
                            <strong><?php echo esc_html__( 'English example:', 'wp-audio-reader' ); ?></strong> <?php echo esc_html( $quick_example_en ); ?><br>
                            <strong><?php echo esc_html__( 'Hungarian example:', 'wp-audio-reader' ); ?></strong> <?php echo esc_html( $quick_example_hu ); ?>
                        </p>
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
    if (isset($_GET['page']) && $_GET['page']==='wp_audio_reader') {
        wp_enqueue_script(
            'wp-audio-reader-general',
            WP_AUDIO_READER_URL.'admin/general.js',
            array('jquery', 'wp-i18n'),
            filemtime(WP_AUDIO_READER_PATH.'admin/general.js'),
            true
        );
        wp_set_script_translations( 'wp-audio-reader-general', 'wp-audio-reader', WP_AUDIO_READER_PATH . 'languages' );
    }
});
