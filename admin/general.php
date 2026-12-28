<?php
/**
 * WP Audio Reader - Admin General Settings
 *
 * Version: 4.2
 * Source: https://www.tavir.hu/wp-audio-reader
 * Author: TavIR (Robert Cseh)
 * Date: 2026-07-03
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

    $base_path = isset( $input['base_path'] ) ? trim( (string) $input['base_path'] ) : '';
    if ( '' !== $base_path && preg_match( '#^https?://#i', $base_path ) ) {
        $base_path = esc_url_raw( $base_path );
    } else {
        $base_path = sanitize_text_field( $base_path );
    }
    $output['base_path'] = $base_path;
    $output['media_url'] = isset( $input['media_url'] ) ? esc_url_raw( $input['media_url'] ) : admin_url( 'upload.php' );

    $auto_insert_mode = isset( $input['auto_insert_mode'] ) ? sanitize_key( $input['auto_insert_mode'] ) : 'shortcode_only';
    $allowed_auto_modes = array( 'shortcode_only', 'all', 'selected' );
    $output['auto_insert_mode'] = in_array( $auto_insert_mode, $allowed_auto_modes, true ) ? $auto_insert_mode : 'shortcode_only';

    $insert_position = isset( $input['insert_position'] ) ? sanitize_key( $input['insert_position'] ) : 'shortcode_only';
    $allowed_positions = array( 'shortcode_only', 'after_title', 'before_content', 'after_content' );
    $output['insert_position'] = in_array( $insert_position, $allowed_positions, true ) ? $insert_position : 'shortcode_only';

    $public_types = get_post_types( array( 'public' => true ), 'names' );
    $selected_types = isset( $input['auto_post_types'] ) && is_array( $input['auto_post_types'] ) ? array_map( 'sanitize_key', $input['auto_post_types'] ) : array();
    $selected_types = array_values( array_intersect( $selected_types, $public_types ) );
    $output['auto_post_types'] = ! empty( $selected_types ) ? $selected_types : array( 'post', 'page' );

    $output['chapters_enabled'] = ! empty( $input['chapters_enabled'] ) ? 1 : 0;
    $output['enable_remote_probing'] = ! empty( $input['enable_remote_probing'] ) ? 1 : 0;
    $output['audio_schema_enabled'] = ! empty( $input['audio_schema_enabled'] ) ? 1 : 0;
    $output['media_session_enabled'] = ! empty( $input['media_session_enabled'] ) ? 1 : 0;
    $output['keyboard_shortcuts_enabled'] = ! empty( $input['keyboard_shortcuts_enabled'] ) ? 1 : 0;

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

    $fallback_global = isset( $input['fallback_global'] ) ? esc_url_raw( $input['fallback_global'] ) : '';
    if ( '' !== $fallback_global && ! preg_match( '/\.(mp3|wav|ogg|aac|m4a)(\?|#|$)/i', $fallback_global ) ) {
        $fallback_global = '';
    }
    $output['fallback_global'] = $fallback_global;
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

    // --- default fallback values (backward compatibility) ---
    if ( empty($opts['base_mode']) ) $opts['base_mode'] = 'uploads';
    if ( empty($opts['media_url']) ) $opts['media_url'] = admin_url('upload.php');
    if ( empty($opts['missing_policy']) ) $opts['missing_policy'] = 'mp3_only';
    if ( empty($opts['fallback_order']) ) $opts['fallback_order'] = 'disabled';
    if ( empty($opts['auto_insert_mode']) ) $opts['auto_insert_mode'] = 'shortcode_only';
    if ( empty($opts['insert_position']) ) $opts['insert_position'] = 'shortcode_only';
    if ( empty($opts['auto_post_types']) || ! is_array( $opts['auto_post_types'] ) ) $opts['auto_post_types'] = array( 'post', 'page' );
    if ( !isset($opts['chapters_enabled']) ) $opts['chapters_enabled'] = 0;
    if ( !isset($opts['enable_remote_probing']) ) $opts['enable_remote_probing'] = 0;
    if ( !isset($opts['audio_schema_enabled']) ) $opts['audio_schema_enabled'] = 1;
    if ( !isset($opts['media_session_enabled']) ) $opts['media_session_enabled'] = 1;
    if ( !isset($opts['keyboard_shortcuts_enabled']) ) $opts['keyboard_shortcuts_enabled'] = 1;
    $post_type_objects = get_post_types( array( 'public' => true ), 'objects' );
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
    // --- list available error sounds ---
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
                <li><a href="<?php echo esc_url( admin_url( 'admin.php?page=wp_audio_reader_settings' ) ); ?>"><?php echo esc_html__( 'General Settings', 'wp-audio-reader' ); ?></a> - <?php echo esc_html__( 'Paths, defaults, floating player presentation, and playback policies.', 'wp-audio-reader' ); ?></li>
                <li><a href="<?php echo esc_url( admin_url( 'admin.php?page=wp_audio_reader_tts' ) ); ?>"><?php echo esc_html__( 'TTS Settings', 'wp-audio-reader' ); ?></a> - <?php echo esc_html__( 'Configure voices, language rules, skip counts, and shared speed presets.', 'wp-audio-reader' ); ?></li>
                <li><a href="<?php echo esc_url( admin_url( 'admin.php?page=wp_audio_reader_logs' ) ); ?>"><?php echo esc_html__( 'Logs', 'wp-audio-reader' ); ?></a> - <?php echo esc_html__( 'Review admin activity, user playback events, downloads, and retention policies.', 'wp-audio-reader' ); ?></li>
                <li><a href="<?php echo esc_url( admin_url( 'admin.php?page=wp_audio_reader_help' ) ); ?>"><?php echo esc_html__( 'Help', 'wp-audio-reader' ); ?></a> - <?php echo esc_html__( 'Reference regex, selectors, trimming rules, and multilingual quick tips.', 'wp-audio-reader' ); ?></li>
            </ul>
        </div>
        <form method="post" action="options.php" id="wp-audio-reader-general-form">
            <?php settings_fields( 'wp_audio_reader_general_group' ); ?>
            <table class="form-table">

                <!-- === Base settings === -->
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
                        <p><label><input type="checkbox" name="wp_audio_reader_general[enable_remote_probing]" value="1" <?php checked(!empty($opts['enable_remote_probing'])); ?>> <?php echo esc_html__( 'Enable remote audio probing for HTTP(S) custom base paths', 'wp-audio-reader' ); ?></label></p>
                        <p class="description"><?php echo esc_html__( 'Advanced/risky: remote base paths trigger server-side HEAD/GET probes. Keep this enabled only for trusted hosts.', 'wp-audio-reader' ); ?></p>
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

                <!-- === Display and insertion === -->
                <tr><th colspan="2"><h2><?php echo esc_html__( 'Display and insertion', 'wp-audio-reader' ); ?></h2></th></tr>
                <tr>
                    <th><?php echo esc_html__( 'Auto insert mode', 'wp-audio-reader' ); ?></th>
                    <td>
                        <label><input type="radio" name="wp_audio_reader_general[auto_insert_mode]" value="shortcode_only" <?php checked($opts['auto_insert_mode'], 'shortcode_only'); ?>> <?php echo esc_html__( 'Shortcode only', 'wp-audio-reader' ); ?></label><br>
                        <label><input type="radio" name="wp_audio_reader_general[auto_insert_mode]" value="all" <?php checked($opts['auto_insert_mode'], 'all'); ?>> <?php echo esc_html__( 'Every singular public post/page/CPT', 'wp-audio-reader' ); ?></label><br>
                        <label><input type="radio" name="wp_audio_reader_general[auto_insert_mode]" value="selected" <?php checked($opts['auto_insert_mode'], 'selected'); ?>> <?php echo esc_html__( 'Selected post types only', 'wp-audio-reader' ); ?></label>
                        <p class="description"><?php echo esc_html__( 'If the [audio_reader] shortcode is already present, the player is not inserted again.', 'wp-audio-reader' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php echo esc_html__( 'Auto insert post types', 'wp-audio-reader' ); ?></th>
                    <td>
                        <?php foreach ( $post_type_objects as $type => $obj ) : ?>
                            <label style="display:inline-block;margin-right:1rem;margin-bottom:0.35rem;"><input type="checkbox" name="wp_audio_reader_general[auto_post_types][]" value="<?php echo esc_attr( $type ); ?>" <?php checked( in_array( $type, $opts['auto_post_types'], true ) ); ?>> <?php echo esc_html( $obj->labels->singular_name ?: $type ); ?></label>
                        <?php endforeach; ?>
                        <p class="description"><?php echo esc_html__( 'Used when Auto insert mode is set to selected post types.', 'wp-audio-reader' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php echo esc_html__( 'Player placement', 'wp-audio-reader' ); ?></th>
                    <td>
                        <select name="wp_audio_reader_general[insert_position]">
                            <option value="shortcode_only" <?php selected($opts['insert_position'], 'shortcode_only'); ?>><?php echo esc_html__( 'Shortcode-only', 'wp-audio-reader' ); ?></option>
                            <option value="after_title" <?php selected($opts['insert_position'], 'after_title'); ?>><?php echo esc_html__( 'After title / before content', 'wp-audio-reader' ); ?></option>
                            <option value="before_content" <?php selected($opts['insert_position'], 'before_content'); ?>><?php echo esc_html__( 'Before content', 'wp-audio-reader' ); ?></option>
                            <option value="after_content" <?php selected($opts['insert_position'], 'after_content'); ?>><?php echo esc_html__( 'After content', 'wp-audio-reader' ); ?></option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th><?php echo esc_html__( 'Frontend enhancements', 'wp-audio-reader' ); ?></th>
                    <td>
                        <label><input type="checkbox" name="wp_audio_reader_general[chapters_enabled]" value="1" <?php checked(!empty($opts['chapters_enabled'])); ?>> <?php echo esc_html__( 'Show H2/H3 chapter jump list in the floating panel', 'wp-audio-reader' ); ?></label><br>
                        <label><input type="checkbox" name="wp_audio_reader_general[audio_schema_enabled]" value="1" <?php checked(!empty($opts['audio_schema_enabled'])); ?>> <?php echo esc_html__( 'Output AudioObject JSON-LD when an MP3 source is available', 'wp-audio-reader' ); ?></label><br>
                        <label><input type="checkbox" name="wp_audio_reader_general[media_session_enabled]" value="1" <?php checked(!empty($opts['media_session_enabled'])); ?>> <?php echo esc_html__( 'Enable Media Session API metadata and lock-screen controls', 'wp-audio-reader' ); ?></label><br>
                        <label><input type="checkbox" name="wp_audio_reader_general[keyboard_shortcuts_enabled]" value="1" <?php checked(!empty($opts['keyboard_shortcuts_enabled'])); ?>> <?php echo esc_html__( 'Enable keyboard shortcuts while the player has focus', 'wp-audio-reader' ); ?></label>
                        <p class="description"><?php echo esc_html__( 'Keyboard shortcuts: Space or Enter toggles playback, Left/Right seek or skip, Escape closes the floating or TTS setup panel.', 'wp-audio-reader' ); ?></p>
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

                <!-- === Player defaults (shared) === -->
                <tr><th colspan="2"><h2><?php echo esc_html__( 'Player defaults', 'wp-audio-reader' ); ?></h2></th></tr>
                <tr>
                    <th><?php echo esc_html__( 'Default Volume', 'wp-audio-reader' ); ?></th>
                    <td>
                        <input type="number" name="wp_audio_reader_general[default_volume]" value="<?php echo esc_attr($opts['default_volume']); ?>" min="0" max="100"> %
                        <p class="description"><?php echo esc_html__( 'Initial player volume (0-100%).', 'wp-audio-reader' ); ?></p>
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
                        <p class="description"><?php echo esc_html__( 'Choose what appears in the floating player title bar.', 'wp-audio-reader' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php echo esc_html__( 'Custom title text', 'wp-audio-reader' ); ?></th>
                    <td>
                        <input type="text" name="wp_audio_reader_general[floating_title_custom_text]" value="<?php echo esc_attr( $opts['floating_title_custom_text'] ); ?>" class="regular-text" placeholder="Audio Reader - {title}">
                        <p class="description"><?php echo esc_html__( 'Use this when "Custom text" mode is selected. Available tokens: {title}, {author}, {date}, {plugin}, {custom}.', 'wp-audio-reader' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><label for="wp-audio-reader-floating-title-length"><?php echo esc_html__( 'Floating player title length', 'wp-audio-reader' ); ?></label></th>
                    <td>
                        <input type="number" id="wp-audio-reader-floating-title-length" name="wp_audio_reader_general[floating_title_length]" value="<?php echo esc_attr( $opts['floating_title_length'] ); ?>" min="20" max="120" />
                        <p class="description"><?php echo esc_html__( 'Number of title characters to display before truncation or scrolling activates (20-120).', 'wp-audio-reader' ); ?></p>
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
                        <p class="description"><?php echo esc_html__( 'Choose how long titles behave: truncate, scroll left/right, or disable the effect entirely.', 'wp-audio-reader' ); ?></p>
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

                <!-- === Fallback and Debug === -->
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
        wp_enqueue_script(
            'wp-audio-reader-general',
            WP_AUDIO_READER_URL.'admin/general.js',
            array('jquery', 'wp-i18n'),
            WP_AUDIO_READER_VERSION,
            true
        );
        wp_set_script_translations( 'wp-audio-reader-general', 'wp-audio-reader', WP_AUDIO_READER_PATH . 'languages' );
    }
});










