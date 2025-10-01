<?php 
/*
 * Admin – General settings
 * Version: 1.37
 *
 * Changelog:
 * - v1.37:
 *          - Új Log level legördülő az admin naplózás szabályozásához.
 * - v1.36:
 *           - Verzió frissítve a TTS külön admin fülre bontása után.
 *           - Script enqueue dinamikus verzióval (filemtime).
 * - v1.34b: (JAVÍTÁS)
 *           - TTS Test Sentence select (#wp-audio-reader-tts-test-voice) alapértelmezett opcióval feltöltve.
 *           - ID-k egységesítve a general.js logikával (#wp-audio-reader-tts-test-voice, #wp-audio-reader-tts-test-play).
 *           - Script enqueue verzió frissítve 1.34b-re (cache elkerülés).
 * - v1.34: TTS Voice mező eltávolítva (gépenként eltérő, nincs értelme).
 *          Új mező a TTS Test Sentence részhez: <select> a gépen elérhető hangokhoz
 *          + Lejátszás gomb (választható voice-szal).
 * - v1.33: Új "Lejátszás" gomb a TTS Test Sentence mezőhöz (#wp-audio-reader-tts-test).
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

if ( ! function_exists( 'wp_audio_reader_normalize_log_path' ) ) {
    function wp_audio_reader_normalize_log_path( $path, $type = 'usage' ) {
        $default = WP_Audio_Reader_Logger::get_default_log_path( $type );
        $path    = trim( (string) $path );

        if ( '' === $path || '0' === $path ) {
            return $default;
        }

        if ( 0 !== strpos( $path, '/' ) && ! preg_match( '#^[A-Z]:\\\\#i', $path ) ) {
            $path = trailingslashit( WP_CONTENT_DIR ) . ltrim( $path, '/' );
        }

        $normalized = wp_normalize_path( $path );
        $content    = wp_normalize_path( WP_CONTENT_DIR );

        if ( 0 !== strpos( $normalized, $content ) ) {
            return $default;
        }

        return $normalized;
    }
}

if ( ! function_exists( 'wp_audio_reader_sanitize_general_options' ) ) {
    function wp_audio_reader_sanitize_general_options( $input ) {
        $input  = is_array( $input ) ? $input : array();
        $output = array();

        $output['base_mode'] = isset( $input['base_mode'] ) && in_array( $input['base_mode'], array( 'uploads', 'uploads_audio', 'custom' ), true ) ? $input['base_mode'] : 'uploads';
        $output['base_path'] = isset( $input['base_path'] ) ? trim( wp_unslash( $input['base_path'] ) ) : '';
        if ( $output['base_path'] ) {
            $output['base_path'] = esc_url_raw( $output['base_path'] );
        }

        $output['media_url']      = isset( $input['media_url'] ) ? esc_url_raw( $input['media_url'] ) : admin_url( 'upload.php' );
        $output['missing_policy'] = isset( $input['missing_policy'] ) && in_array( $input['missing_policy'], array( 'mp3_only', 'tts_error', 'tts_hide', 'error_only' ), true ) ? $input['missing_policy'] : 'mp3_only';
        $output['fallback_order'] = isset( $input['fallback_order'] ) && in_array( $input['fallback_order'], array( 'disabled', 'before_tts', 'after_tts' ), true ) ? $input['fallback_order'] : 'disabled';
        $output['tts_enabled']    = ! empty( $input['tts_enabled'] ) ? 1 : 0;
        $output['default_volume'] = isset( $input['default_volume'] ) ? max( 0, min( 100, absint( $input['default_volume'] ) ) ) : 90;
        $output['autoplay']       = ! empty( $input['autoplay'] ) ? 1 : 0;
        $output['mp3_skip']       = isset( $input['mp3_skip'] ) ? max( 1, absint( $input['mp3_skip'] ) ) : 10;
        $output['tts_skip']       = isset( $input['tts_skip'] ) ? max( 1, absint( $input['tts_skip'] ) ) : 1;
        $output['tts_lang']       = isset( $input['tts_lang'] ) ? sanitize_text_field( $input['tts_lang'] ) : 'hu-HU';
        $output['tts_rate']       = isset( $input['tts_rate'] ) ? floatval( $input['tts_rate'] ) : 1.0;
        $output['tts_pitch']      = isset( $input['tts_pitch'] ) ? floatval( $input['tts_pitch'] ) : 1.0;
        $output['tts_volume']     = isset( $input['tts_volume'] ) ? floatval( $input['tts_volume'] ) : 1.0;
        $output['tts_test']       = isset( $input['tts_test'] ) ? sanitize_text_field( $input['tts_test'] ) : '';
        $output['fallback_global'] = isset( $input['fallback_global'] ) ? esc_url_raw( $input['fallback_global'] ) : '';

        $log_levels = array( 'off', 'error', 'warning', 'info', 'debug' );
        $output['log_level']       = isset( $input['log_level'] ) && in_array( $input['log_level'], $log_levels, true ) ? $input['log_level'] : 'error';
        $output['admin_log_level'] = isset( $input['admin_log_level'] ) && in_array( $input['admin_log_level'], $log_levels, true ) ? $input['admin_log_level'] : 'info';
        $output['debug']           = ! empty( $input['debug'] ) ? 1 : 0;

        $output['log_path']       = wp_audio_reader_normalize_log_path( $input['log_path'] ?? '', 'usage' );
        $output['admin_log_path'] = wp_audio_reader_normalize_log_path( $input['admin_log_path'] ?? '', 'admin' );

        $output['log_retention']       = isset( $input['log_retention'] ) ? absint( $input['log_retention'] ) : 0;
        $output['admin_log_retention'] = isset( $input['admin_log_retention'] ) ? absint( $input['admin_log_retention'] ) : 0;
        $output['log_privacy']         = isset( $input['log_privacy'] ) && in_array( $input['log_privacy'], array( 'off', 'hash', 'full' ), true ) ? $input['log_privacy'] : 'hash';

        $output['log_alert_enabled']   = ! empty( $input['log_alert_enabled'] ) ? 1 : 0;
        $output['log_alert_threshold'] = isset( $input['log_alert_threshold'] ) ? absint( $input['log_alert_threshold'] ) : 0;
        $output['log_alert_window']    = isset( $input['log_alert_window'] ) ? absint( $input['log_alert_window'] ) : 0;
        $output['log_alert_cooldown']  = isset( $input['log_alert_cooldown'] ) ? absint( $input['log_alert_cooldown'] ) : 0;
        $output['log_alert_recipients'] = isset( $input['log_alert_recipients'] ) ? sanitize_textarea_field( $input['log_alert_recipients'] ) : '';

        return $output;
    }
}

if ( ! function_exists( 'wp_audio_reader_normalize_log_path' ) ) {
    function wp_audio_reader_normalize_log_path( $path, $type = 'usage' ) {
        $default = WP_Audio_Reader_Logger::get_default_log_path( $type );
        $path    = trim( (string) $path );

        if ( '' === $path || '0' === $path ) {
            return $default;
        }

        if ( 0 !== strpos( $path, '/' ) && ! preg_match( '#^[A-Z]:\\#i', $path ) ) {
            $path = trailingslashit( WP_CONTENT_DIR ) . ltrim( $path, '/' );
        }

        $normalized = wp_normalize_path( $path );
        $content    = wp_normalize_path( WP_CONTENT_DIR );

        if ( 0 !== strpos( $normalized, $content ) ) {
            return $default;
        }

        return $normalized;
    }
}

if ( ! function_exists( 'wp_audio_reader_sanitize_general_options' ) ) {
    function wp_audio_reader_sanitize_general_options( $input ) {
        $input  = is_array( $input ) ? $input : array();
        $output = array();

        $output['base_mode'] = isset( $input['base_mode'] ) && in_array( $input['base_mode'], array( 'uploads', 'uploads_audio', 'custom' ), true ) ? $input['base_mode'] : 'uploads';
        $output['base_path'] = isset( $input['base_path'] ) ? trim( wp_unslash( $input['base_path'] ) ) : '';
        if ( $output['base_path'] ) {
            $output['base_path'] = esc_url_raw( $output['base_path'] );
        }

        $output['media_url'] = isset( $input['media_url'] ) ? esc_url_raw( $input['media_url'] ) : admin_url( 'upload.php' );
        $output['missing_policy'] = isset( $input['missing_policy'] ) && in_array( $input['missing_policy'], array( 'mp3_only', 'tts_error', 'tts_hide', 'error_only' ), true ) ? $input['missing_policy'] : 'mp3_only';
        $output['fallback_order'] = isset( $input['fallback_order'] ) && in_array( $input['fallback_order'], array( 'disabled', 'before_tts', 'after_tts' ), true ) ? $input['fallback_order'] : 'disabled';
        $output['tts_enabled']    = ! empty( $input['tts_enabled'] ) ? 1 : 0;
        $output['default_volume'] = isset( $input['default_volume'] ) ? max( 0, min( 100, absint( $input['default_volume'] ) ) ) : 90;
        $output['autoplay']       = ! empty( $input['autoplay'] ) ? 1 : 0;
        $output['mp3_skip']       = isset( $input['mp3_skip'] ) ? max( 1, absint( $input['mp3_skip'] ) ) : 10;
        $output['tts_skip']       = isset( $input['tts_skip'] ) ? max( 1, absint( $input['tts_skip'] ) ) : 1;
        $output['tts_lang']       = isset( $input['tts_lang'] ) ? sanitize_text_field( $input['tts_lang'] ) : 'hu-HU';
        $output['tts_rate']       = isset( $input['tts_rate'] ) ? floatval( $input['tts_rate'] ) : 1.0;
        $output['tts_pitch']      = isset( $input['tts_pitch'] ) ? floatval( $input['tts_pitch'] ) : 1.0;
        $output['tts_volume']     = isset( $input['tts_volume'] ) ? floatval( $input['tts_volume'] ) : 1.0;
        $output['tts_test']       = isset( $input['tts_test'] ) ? sanitize_text_field( $input['tts_test'] ) : '';
        $output['fallback_global'] = isset( $input['fallback_global'] ) ? esc_url_raw( $input['fallback_global'] ) : '';

        $log_levels = array( 'off', 'error', 'warning', 'info', 'debug' );
        $output['log_level']      = isset( $input['log_level'] ) && in_array( $input['log_level'], $log_levels, true ) ? $input['log_level'] : 'error';
        $output['admin_log_level'] = isset( $input['admin_log_level'] ) && in_array( $input['admin_log_level'], $log_levels, true ) ? $input['admin_log_level'] : 'info';
        $output['debug']           = ! empty( $input['debug'] ) ? 1 : 0;

        $output['log_path']        = wp_audio_reader_normalize_log_path( $input['log_path'] ?? '', 'usage' );
        $output['admin_log_path']  = wp_audio_reader_normalize_log_path( $input['admin_log_path'] ?? '', 'admin' );
        $output['log_retention']        = isset( $input['log_retention'] ) ? absint( $input['log_retention'] ) : 0;
        $output['admin_log_retention']  = isset( $input['admin_log_retention'] ) ? absint( $input['admin_log_retention'] ) : 0;
        $output['log_privacy']          = isset( $input['log_privacy'] ) && in_array( $input['log_privacy'], array( 'off', 'hash', 'full' ), true ) ? $input['log_privacy'] : 'hash';
        $output['log_alert_enabled']    = ! empty( $input['log_alert_enabled'] ) ? 1 : 0;
        $output['log_alert_threshold']  = isset( $input['log_alert_threshold'] ) ? absint( $input['log_alert_threshold'] ) : 0;
        $output['log_alert_window']     = isset( $input['log_alert_window'] ) ? absint( $input['log_alert_window'] ) : 0;
        $output['log_alert_cooldown']   = isset( $input['log_alert_cooldown'] ) ? absint( $input['log_alert_cooldown'] ) : 0;
        $output['log_alert_recipients'] = isset( $input['log_alert_recipients'] ) ? sanitize_textarea_field( $input['log_alert_recipients'] ) : '';

        return $output;
    }
}

function wp_audio_reader_register_general_settings() {
    register_setting( 'wp_audio_reader_general_group', 'wp_audio_reader_general', 'wp_audio_reader_sanitize_general_options' );
}
add_action( 'admin_init', 'wp_audio_reader_register_general_settings' );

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
    if ( empty($opts['tts_lang']) ) $opts['tts_lang'] = 'hu-HU';
    if ( !isset($opts['tts_rate']) ) $opts['tts_rate'] = 1.0;
    if ( !isset($opts['tts_pitch']) ) $opts['tts_pitch'] = 1.0;
    if ( !isset($opts['tts_volume']) ) $opts['tts_volume'] = 1.0;
    if ( empty($opts['tts_test']) ) $opts['tts_test'] = '';
    if ( empty($opts['log_level']) ) $opts['log_level'] = 'error';
    if ( empty($opts['log_path']) ) $opts['log_path'] = WP_Audio_Reader_Logger::get_default_log_path( 'usage' );
    if ( empty($opts['admin_log_path']) ) $opts['admin_log_path'] = WP_Audio_Reader_Logger::get_default_log_path( 'admin' );
    if ( empty($opts['log_privacy']) ) $opts['log_privacy'] = 'hash';
    if ( ! isset($opts['log_retention']) ) $opts['log_retention'] = 10;
    if ( ! isset($opts['admin_log_retention']) ) $opts['admin_log_retention'] = 10;
    if ( empty($opts['admin_log_level']) ) $opts['admin_log_level'] = 'info';
    if ( ! isset($opts['log_alert_enabled']) ) $opts['log_alert_enabled'] = 0;
    if ( ! isset($opts['log_alert_threshold']) ) $opts['log_alert_threshold'] = 5;
    if ( ! isset($opts['log_alert_window']) ) $opts['log_alert_window'] = 15;
    if ( ! isset($opts['log_alert_cooldown']) ) $opts['log_alert_cooldown'] = 60;
    if ( ! isset($opts['log_alert_recipients']) ) $opts['log_alert_recipients'] = '';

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
    $default_usage_log = WP_Audio_Reader_Logger::get_default_log_path( 'usage' );
    $default_admin_log = WP_Audio_Reader_Logger::get_default_log_path( 'admin' );
    ?>
    <div class="wrap" id="top">
        <h1><?php _e( 'General Settings', 'wp-audio-reader' ); ?></h1>
        <form method="post" action="options.php" id="wp-audio-reader-general-form">
            <?php settings_fields( 'wp_audio_reader_general_group' ); ?>
            <table class="form-table">

                <!-- === Alap beállítások === -->
                <tr><th colspan="2"><h2><?php _e('Általános beállítások','wp-audio-reader'); ?></h2></th></tr>
                <tr>
                    <th><?php _e( 'Audio Path Mode', 'wp-audio-reader' ); ?></th>
                    <td>
                        <label><input type="radio" name="wp_audio_reader_general[base_mode]" value="uploads" <?php checked($opts['base_mode'], 'uploads'); ?>> <?php _e('Directly in /uploads/', 'wp-audio-reader'); ?></label><br>
                        <label><input type="radio" name="wp_audio_reader_general[base_mode]" value="uploads_audio" <?php checked($opts['base_mode'], 'uploads_audio'); ?>> <?php _e('In /uploads/audio/ subfolder', 'wp-audio-reader'); ?></label><br>
                        <label><input type="radio" name="wp_audio_reader_general[base_mode]" value="custom" <?php checked($opts['base_mode'], 'custom'); ?>> <?php _e('Custom path (set below)', 'wp-audio-reader'); ?></label>
                        <p class="description"><?php _e('Határozza meg, honnan keresi az MP3 fájlokat (uploads, uploads/audio, vagy saját útvonal).', 'wp-audio-reader'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php _e( 'Custom Base Path', 'wp-audio-reader' ); ?></th>
                    <td>
                        <input type="text" name="wp_audio_reader_general[base_path]" value="<?php echo esc_attr($opts['base_path'] ?? ''); ?>" class="regular-text" placeholder="pl. https://domain.hu/uploads/">
                        <p class="description"><?php _e('Ha az előzőnél "custom" van kiválasztva, ide kell írni az elérési URL-t.', 'wp-audio-reader'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php _e( 'Media Library / File Manager URL', 'wp-audio-reader' ); ?></th>
                    <td>
                        <input type="text" id="wp-audio-reader-media-url" name="wp_audio_reader_general[media_url]" value="<?php echo esc_attr($opts['media_url']); ?>" class="regular-text" style="width:60%;">
                        <a href="<?php echo esc_url($opts['media_url']); ?>" target="_blank" class="button"><?php _e('Open','wp-audio-reader'); ?></a>
                        <button type="button" class="button" id="wp-audio-reader-reset-media-url"><?php _e('Reset to default','wp-audio-reader'); ?></button>
                        <p class="description"><?php _e('Az admin felület média URL-je (könyvtár megnyitása).', 'wp-audio-reader'); ?></p>
                    </td>
                </tr>

                <!-- === MP3/TTS logika === -->
                <tr><th colspan="2"><h2><?php _e('MP3 / TTS logika','wp-audio-reader'); ?></h2></th></tr>
                <tr>
                    <th><?php _e( 'TTS Enabled', 'wp-audio-reader' ); ?></th>
                    <td>
                        <label><input type="checkbox" name="wp_audio_reader_general[tts_enabled]" value="1" <?php checked(!empty($opts['tts_enabled'])); ?>> <?php _e('Engedélyezze a TTS-t, ha nincs MP3.', 'wp-audio-reader'); ?></label>
                        <p class="description"><?php _e('Ha be van kapcsolva, a rendszer szövegfelolvasást próbál, ha nincs MP3.', 'wp-audio-reader'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php _e( 'Missing MP3 Policy', 'wp-audio-reader' ); ?></th>
                    <td>
                        <label><input type="radio" name="wp_audio_reader_general[missing_policy]" value="mp3_only" <?php checked($opts['missing_policy'], 'mp3_only'); ?>> <?php _e('Csak MP3 (ha nincs, elrejti a lejátszót)', 'wp-audio-reader'); ?></label><br>
                        <label><input type="radio" name="wp_audio_reader_general[missing_policy]" value="tts_error" <?php checked($opts['missing_policy'], 'tts_error'); ?>> <?php _e('Próbálja TTS-t, ha nem megy → error hang', 'wp-audio-reader'); ?></label><br>
                        <label><input type="radio" name="wp_audio_reader_general[missing_policy]" value="tts_hide" <?php checked($opts['missing_policy'], 'tts_hide'); ?>> <?php _e('Próbálja TTS-t, ha nem megy → elrejti a lejátszót', 'wp-audio-reader'); ?></label><br>
                        <label><input type="radio" name="wp_audio_reader_general[missing_policy]" value="error_only" <?php checked($opts['missing_policy'], 'error_only'); ?>> <?php _e('TTS nélkül → azonnal error hang', 'wp-audio-reader'); ?></label>
                        <p class="description"><?php _e('Meghatározza, hogy mi történjen, ha nincs MP3 fájl.', 'wp-audio-reader'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php _e( 'Fallback Audio Order', 'wp-audio-reader' ); ?></th>
                    <td>
                        <select name="wp_audio_reader_general[fallback_order]">
                            <option value="disabled" <?php selected($opts['fallback_order'],'disabled'); ?>><?php _e('Kikapcsolva', 'wp-audio-reader'); ?></option>
                            <option value="before_tts" <?php selected($opts['fallback_order'],'before_tts'); ?>><?php _e('Fallback TTS előtt', 'wp-audio-reader'); ?></option>
                            <option value="after_tts" <?php selected($opts['fallback_order'],'after_tts'); ?>><?php _e('Fallback TTS után', 'wp-audio-reader'); ?></option>
                        </select>
                        <p class="description"><?php _e('Ha van megadott fallback hang, használja a TTS előtt vagy után.', 'wp-audio-reader'); ?></p>
                    </td>
                </tr>

                <!-- === Player defaults (közös) === -->
                <tr><th colspan="2"><h2><?php _e('Lejátszó alapbeállítások','wp-audio-reader'); ?></h2></th></tr>
                <tr>
                    <th><?php _e( 'Default Volume', 'wp-audio-reader' ); ?></th>
                    <td>
                        <input type="number" name="wp_audio_reader_general[default_volume]" value="<?php echo esc_attr($opts['default_volume']); ?>" min="0" max="100"> %
                        <p class="description"><?php _e('A lejátszó induló hangerőszintje (0–100%).', 'wp-audio-reader'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php _e( 'Autoplay', 'wp-audio-reader' ); ?></th>
                    <td>
                        <label><input type="checkbox" name="wp_audio_reader_general[autoplay]" value="1" <?php checked(!empty($opts['autoplay'])); ?>> <?php _e('Induljon automatikusan lejátszással', 'wp-audio-reader'); ?></label>
                        <p class="description"><?php _e('Ha be van kapcsolva, a lejátszás az oldal betöltésekor indul.', 'wp-audio-reader'); ?></p>
                    </td>
                </tr>

                <!-- === MP3 specifikus === -->
                <tr><th colspan="2"><h2><?php _e('MP3 specifikus beállítások','wp-audio-reader'); ?></h2></th></tr>
                <tr>
                    <th><?php _e( 'Skip Time (seconds)', 'wp-audio-reader' ); ?></th>
                    <td>
                        <input type="number" name="wp_audio_reader_general[mp3_skip]" value="<?php echo esc_attr($opts['mp3_skip']); ?>" min="1" max="120">
                        <p class="description"><?php _e('Előre/hátra ugrás ideje másodpercben (pl. 10s).', 'wp-audio-reader'); ?></p>
                    </td>
                </tr>

                <!-- === TTS gyors teszt === -->
                <tr><th colspan="2"><h2><?php _e('TTS gyors teszt','wp-audio-reader'); ?></h2></th></tr>
                <tr>
                    <th><?php _e( 'TTS Test Sentence', 'wp-audio-reader' ); ?></th>
                    <td>
                        <input type="text" name="wp_audio_reader_general[tts_test]" value="<?php echo esc_attr($opts['tts_test']); ?>" class="regular-text" style="width:60%;" placeholder="">
                        <select id="wp-audio-reader-tts-test-voice" style="min-width: 360px; margin-left: 8px;">
                            <option value=""><?php _e('(Alapértelmezett böngésző hang)','wp-audio-reader'); ?></option>
                        </select>
                        <button type="button" class="button" id="wp-audio-reader-tts-test-play" style="margin-left: 8px;"><?php _e('Lejátszás','wp-audio-reader'); ?></button>
                        <p class="description">
                            <?php _e('Válasszon egy, a gépen elérhető TTS hangot a legördülőből, majd a "Lejátszás" gomb megnyomására a tesztmondat ezzel a hanggal szólal meg. Ha a mező üres, használja az alábbi példákat:','wp-audio-reader'); ?><br>
                            <strong>HU:</strong> Ez egy TTS hang tesztszöveg: árvíztűrő ütvefúrógép.<br>
                            <strong>EN:</strong> This is a TTS voice test sentence: the quick brown fox jumps over the lazy dog.
                        </p>
                    </td>
                </tr>

                <!-- === Fallback és Debug === -->
                <tr><th colspan="2"><h2><?php _e('Fallback és debug','wp-audio-reader'); ?></h2></th></tr>
                <tr>
                    <th><?php _e( 'Global Fallback URL', 'wp-audio-reader' ); ?></th>
                    <td>
                        <input type="text" id="wp-audio-reader-fallback" name="wp_audio_reader_general[fallback_global]" value="<?php echo esc_attr($opts['fallback_global'] ?? ''); ?>" class="regular-text" style="width:60%;">
                        <button type="button" class="button" id="wp-audio-reader-fallback-test"><?php _e('Lejátszás','wp-audio-reader'); ?></button>
                        <div id="wp-audio-reader-fallback-error" style="color:#c00;margin-top:4px;"></div>
                        <p class="description"><?php _e('Globális fallback hang URL-je, ha nincs más elérhető.', 'wp-audio-reader'); ?></p>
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
                    <th><?php _e( 'Log level', 'wp-audio-reader' ); ?></th>
                    <td>
                        <select name="wp_audio_reader_general[log_level]">
                            <?php
                            $log_levels = array(
                                'off'    => __( 'Disabled', 'wp-audio-reader' ),
                                'error'   => __( 'Errors only', 'wp-audio-reader' ),
                                'warning' => __( 'Warnings and above', 'wp-audio-reader' ),
                                'info'    => __( 'Usage info + warnings', 'wp-audio-reader' ),
                                'debug'   => __( 'Full debug (detailed)', 'wp-audio-reader' ),
                            );
                            foreach ($log_levels as $value => $label):
                                ?>
                                <option value="<?php echo esc_attr($value); ?>" <?php selected($opts['log_level'], $value); ?>><?php echo esc_html($label); ?></option>
                                <?php
                            endforeach;
                            ?>
                        </select>
                        <p class="description"><?php _e('Szabályozza, hogy mennyi eseményt írjon a központi naplófájlba (wp-content/uploads/wp-audio-reader-logs/wp-audio-reader.log).', 'wp-audio-reader'); ?></p>
                    </td>
                </tr>
                <tr><th colspan="2"><h2><?php _e('Logging & monitoring','wp-audio-reader'); ?></h2></th></tr>
                <tr>
                    <th><?php _e( 'Usage log path', 'wp-audio-reader' ); ?></th>
                    <td>
                        <input type="text" name="wp_audio_reader_general[log_path]" id="wp-audio-reader-log-path" value="<?php echo esc_attr( $opts['log_path'] ); ?>" class="regular-text" style="width:60%;">
                        <button type="button" class="button wp-audio-reader-log-path-reset" data-target="wp-audio-reader-log-path" data-default="<?php echo esc_attr( $default_usage_log ); ?>"><?php _e('Reset to default','wp-audio-reader'); ?></button>
                        <button type="button" class="button wp-audio-reader-log-path-copy" data-default="<?php echo esc_attr( $default_usage_log ); ?>"><?php _e('Copy default path','wp-audio-reader'); ?></button>
                        <p class="description"><?php printf( esc_html__( 'Default path: %s', 'wp-audio-reader' ), '<code>' . esc_html( $default_usage_log ) . '</code>' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php _e( 'Admin log path', 'wp-audio-reader' ); ?></th>
                    <td>
                        <input type="text" name="wp_audio_reader_general[admin_log_path]" id="wp-audio-reader-admin-log-path" value="<?php echo esc_attr( $opts['admin_log_path'] ); ?>" class="regular-text" style="width:60%;">
                        <button type="button" class="button wp-audio-reader-log-path-reset" data-target="wp-audio-reader-admin-log-path" data-default="<?php echo esc_attr( $default_admin_log ); ?>"><?php _e('Reset to default','wp-audio-reader'); ?></button>
                        <button type="button" class="button wp-audio-reader-log-path-copy" data-default="<?php echo esc_attr( $default_admin_log ); ?>"><?php _e('Copy default path','wp-audio-reader'); ?></button>
                        <p class="description"><?php printf( esc_html__( 'Admin events are stored at: %s', 'wp-audio-reader' ), '<code>' . esc_html( $default_admin_log ) . '</code>' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php _e( 'Usage log retention (files)', 'wp-audio-reader' ); ?></th>
                    <td>
                        <input type="number" name="wp_audio_reader_general[log_retention]" value="<?php echo esc_attr( $opts['log_retention'] ); ?>" min="0" max="100">
                        <p class="description"><?php _e('How many rotated usage log archives to keep (0 disables pruning).', 'wp-audio-reader'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php _e( 'Admin log retention (files)', 'wp-audio-reader' ); ?></th>
                    <td>
                        <input type="number" name="wp_audio_reader_general[admin_log_retention]" value="<?php echo esc_attr( $opts['admin_log_retention'] ); ?>" min="0" max="100">
                        <p class="description"><?php _e('How many admin log archives to keep (0 disables pruning).', 'wp-audio-reader'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php _e( 'Privacy mode', 'wp-audio-reader' ); ?></th>
                    <td>
                        <select name="wp_audio_reader_general[log_privacy]">
                            <?php
                            $privacy_modes = array(
                                'off'  => __( 'Store raw IP + hash', 'wp-audio-reader' ),
                                'hash' => __( 'Store hashed IP only', 'wp-audio-reader' ),
                                'full' => __( 'Full anonymisation (no IP / user agent)', 'wp-audio-reader' ),
                            );
                            foreach ( $privacy_modes as $value => $label ) :
                                ?>
                                <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $opts['log_privacy'], $value ); ?>><?php echo esc_html( $label ); ?></option>
                                <?php
                            endforeach;
                            ?>
                        </select>
                        <p class="description"><?php _e('Controls how visitor identifiers are stored in the usage log.', 'wp-audio-reader'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php _e( 'Admin log level', 'wp-audio-reader' ); ?></th>
                    <td>
                        <select name="wp_audio_reader_general[admin_log_level]">
                            <?php foreach ( $log_levels as $value => $label ) : ?>
                                <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $opts['admin_log_level'], $value ); ?>><?php echo esc_html( $label ); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description"><?php _e('Determines the verbosity of the dedicated admin audit log.', 'wp-audio-reader'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php _e( 'Email alerts', 'wp-audio-reader' ); ?></th>
                    <td>
                        <label><input type="checkbox" name="wp_audio_reader_general[log_alert_enabled]" value="1" <?php checked( ! empty( $opts['log_alert_enabled'] ) ); ?>> <?php _e( 'Send email when too many errors occur', 'wp-audio-reader' ); ?></label>
                        <p class="description"><?php _e('Alerts are based on usage log error-level events.', 'wp-audio-reader'); ?></p>
                        <div style="margin-top:8px;">
                            <label><?php _e( 'Threshold', 'wp-audio-reader' ); ?> <input type="number" name="wp_audio_reader_general[log_alert_threshold]" value="<?php echo esc_attr( $opts['log_alert_threshold'] ); ?>" min="1" max="1000"></label>
                            <label style="margin-left:12px;"><?php _e( 'Window (minutes)', 'wp-audio-reader' ); ?> <input type="number" name="wp_audio_reader_general[log_alert_window]" value="<?php echo esc_attr( $opts['log_alert_window'] ); ?>" min="1" max="1440"></label>
                            <label style="margin-left:12px;"><?php _e( 'Cooldown (minutes)', 'wp-audio-reader' ); ?> <input type="number" name="wp_audio_reader_general[log_alert_cooldown]" value="<?php echo esc_attr( $opts['log_alert_cooldown'] ); ?>" min="5" max="1440"></label>
                        </div>
                        <textarea name="wp_audio_reader_general[log_alert_recipients]" rows="3" style="width:60%;margin-top:8px;"><?php echo esc_textarea( $opts['log_alert_recipients'] ); ?></textarea>
                        <p class="description"><?php _e('Separate multiple email addresses with commas or new lines.', 'wp-audio-reader'); ?></p>
                    </td>
                </tr>

                <tr><th colspan="2"><h2><?php _e('Logging & monitoring','wp-audio-reader'); ?></h2></th></tr>
                <tr>
                    <th><?php _e( 'Usage log path', 'wp-audio-reader' ); ?></th>
                    <td>
                        <input type="text" name="wp_audio_reader_general[log_path]" id="wp-audio-reader-log-path" value="<?php echo esc_attr( $opts['log_path'] ); ?>" class="regular-text" style="width:60%;">
                        <button type="button" class="button wp-audio-reader-log-path-reset" data-target="wp-audio-reader-log-path" data-default="<?php echo esc_attr( $default_usage_log ); ?>"><?php _e('Reset to default','wp-audio-reader'); ?></button>
                        <button type="button" class="button wp-audio-reader-log-path-copy" data-default="<?php echo esc_attr( $default_usage_log ); ?>"><?php _e('Copy default path','wp-audio-reader'); ?></button>
                        <p class="description"><?php printf( esc_html__( 'Default path: %s', 'wp-audio-reader' ), '<code>' . esc_html( $default_usage_log ) . '</code>' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php _e( 'Admin log path', 'wp-audio-reader' ); ?></th>
                    <td>
                        <input type="text" name="wp_audio_reader_general[admin_log_path]" id="wp-audio-reader-admin-log-path" value="<?php echo esc_attr( $opts['admin_log_path'] ); ?>" class="regular-text" style="width:60%;">
                        <button type="button" class="button wp-audio-reader-log-path-reset" data-target="wp-audio-reader-admin-log-path" data-default="<?php echo esc_attr( $default_admin_log ); ?>"><?php _e('Reset to default','wp-audio-reader'); ?></button>
                        <button type="button" class="button wp-audio-reader-log-path-copy" data-default="<?php echo esc_attr( $default_admin_log ); ?>"><?php _e('Copy default path','wp-audio-reader'); ?></button>
                        <p class="description"><?php printf( esc_html__( 'Admin events are stored at: %s', 'wp-audio-reader' ), '<code>' . esc_html( $default_admin_log ) . '</code>' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php _e( 'Usage log retention (files)', 'wp-audio-reader' ); ?></th>
                    <td>
                        <input type="number" name="wp_audio_reader_general[log_retention]" value="<?php echo esc_attr( $opts['log_retention'] ); ?>" min="0" max="100">
                        <p class="description"><?php _e('How many rotated usage log archives to keep (0 disables pruning).', 'wp-audio-reader'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php _e( 'Admin log retention (files)', 'wp-audio-reader' ); ?></th>
                    <td>
                        <input type="number" name="wp_audio_reader_general[admin_log_retention]" value="<?php echo esc_attr( $opts['admin_log_retention'] ); ?>" min="0" max="100">
                        <p class="description"><?php _e('How many admin log archives to keep (0 disables pruning).', 'wp-audio-reader'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php _e( 'Privacy mode', 'wp-audio-reader' ); ?></th>
                    <td>
                        <select name="wp_audio_reader_general[log_privacy]">
                            <?php
                            $privacy_modes = array(
                                'off'  => __( 'Store raw IP + hash', 'wp-audio-reader' ),
                                'hash' => __( 'Store hashed IP only', 'wp-audio-reader' ),
                                'full' => __( 'Full anonymisation (no IP / user agent)', 'wp-audio-reader' ),
                            );
                            foreach ( $privacy_modes as $value => $label ) :
                                ?>
                                <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $opts['log_privacy'], $value ); ?>><?php echo esc_html( $label ); ?></option>
                                <?php
                            endforeach;
                            ?>
                        </select>
                        <p class="description"><?php _e('Controls how visitor identifiers are stored in the usage log.', 'wp-audio-reader'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php _e( 'Admin log level', 'wp-audio-reader' ); ?></th>
                    <td>
                        <select name="wp_audio_reader_general[admin_log_level]">
                            <?php foreach ( $log_levels as $value => $label ) : ?>
                                <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $opts['admin_log_level'], $value ); ?>><?php echo esc_html( $label ); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description"><?php _e('Determines the verbosity of the dedicated admin audit log.', 'wp-audio-reader'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php _e( 'Email alerts', 'wp-audio-reader' ); ?></th>
                    <td>
                        <label><input type="checkbox" name="wp_audio_reader_general[log_alert_enabled]" value="1" <?php checked( ! empty( $opts['log_alert_enabled'] ) ); ?>> <?php _e( 'Send email when too many errors occur', 'wp-audio-reader' ); ?></label>
                        <p class="description"><?php _e('Alerts are based on usage log error-level events.', 'wp-audio-reader'); ?></p>
                        <div style="margin-top:8px;">
                            <label><?php _e( 'Threshold', 'wp-audio-reader' ); ?> <input type="number" name="wp_audio_reader_general[log_alert_threshold]" value="<?php echo esc_attr( $opts['log_alert_threshold'] ); ?>" min="1" max="1000"></label>
                            <label style="margin-left:12px;"><?php _e( 'Window (minutes)', 'wp-audio-reader' ); ?> <input type="number" name="wp_audio_reader_general[log_alert_window]" value="<?php echo esc_attr( $opts['log_alert_window'] ); ?>" min="1" max="1440"></label>
                            <label style="margin-left:12px;"><?php _e( 'Cooldown (minutes)', 'wp-audio-reader' ); ?> <input type="number" name="wp_audio_reader_general[log_alert_cooldown]" value="<?php echo esc_attr( $opts['log_alert_cooldown'] ); ?>" min="5" max="1440"></label>
                        </div>
                        <textarea name="wp_audio_reader_general[log_alert_recipients]" rows="3" style="width:60%;margin-top:8px;"><?php echo esc_textarea( $opts['log_alert_recipients'] ); ?></textarea>
                        <p class="description"><?php _e('Separate multiple email addresses with commas or new lines.', 'wp-audio-reader'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php _e( 'Debug Mode', 'wp-audio-reader' ); ?></th>
                    <td>
                        <label><input type="checkbox" name="wp_audio_reader_general[debug]" value="1" <?php checked(!empty($opts['debug'])); ?>> <?php _e('Hibák és döntési fa megjelenítése a frontendben', 'wp-audio-reader'); ?></label>
                        <p class="description"><?php _e('Fejlesztéshez ajánlott. Megmutatja, hogy miért melyik forrást használja a player.', 'wp-audio-reader'); ?></p>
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
            array('jquery'),
            filemtime(WP_AUDIO_READER_PATH.'admin/general.js'),
            true
        );
    }
});
