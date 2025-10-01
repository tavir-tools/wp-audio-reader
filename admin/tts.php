<?php 
/*
 * Admin – TTS Settings
 * Version: 1.36
 *
 * Provides detailed configuration for TTS:
 * - Language selection
 * - Rate / Pitch / Volume
 * - Sample sentence playback
 * - Regex filters
 * - Sentence segmentation rules
 *
 * Removed in 1.36:
 * - Language & Voice Fallback (moved out)
 * - Debug toggle
 */

if ( ! defined( 'ABSPATH' ) ) exit;

function wp_audio_reader_render_tts_page() {
    $opts = get_option( 'wp_audio_reader_tts', array() );

    // defaults
    if (empty($opts['tts_lang'])) {
        $opts['tts_lang'] = 'en-US';
    }
    if (!isset($opts['tts_rate'])) $opts['tts_rate'] = 1.0;
    if (!isset($opts['tts_pitch'])) $opts['tts_pitch'] = 1.0;
    if (!isset($opts['tts_volume'])) $opts['tts_volume'] = 1.0;
    if (empty($opts['tts_test'])) $opts['tts_test'] = '';
    if (empty($opts['filters'])) $opts['filters'] = "";
    if (empty($opts['sentence_rules'])) $opts['sentence_rules'] = "smart_rules"; // 1.36 default changed to smart_rules

    ?>
    <div class="wrap" id="top">
        <h1><?php esc_html_e( 'TTS Settings', 'wp-audio-reader' ); ?></h1>
        <form method="post" action="options.php" id="wp-audio-reader-tts-form">
            <?php settings_fields( 'wp_audio_reader_tts_group' ); ?>
            <table class="form-table">

                <!-- === TTS Language === -->
                <tr><th colspan="2"><h2><?php esc_html_e( 'TTS Language', 'wp-audio-reader' ); ?></h2></th></tr>
                <tr>
                    <th><?php esc_html_e( 'Primary Language', 'wp-audio-reader' ); ?></th>
                    <td>
                        <select name="wp_audio_reader_tts[tts_lang]">
                            <option value="hu-HU" <?php selected($opts['tts_lang'],'hu-HU'); ?>><?php esc_html_e( 'Hungarian (hu-HU)', 'wp-audio-reader' ); ?></option>
                            <option value="en-US" <?php selected($opts['tts_lang'],'en-US'); ?>><?php esc_html_e( 'English – US (en-US)', 'wp-audio-reader' ); ?></option>
                            <option value="en-GB" <?php selected($opts['tts_lang'],'en-GB'); ?>><?php esc_html_e( 'English – UK (en-GB)', 'wp-audio-reader' ); ?></option>
                        </select>
                        <br>
                        <input type="text" name="wp_audio_reader_tts[tts_lang_custom]"
                               value="<?php echo esc_attr($opts['tts_lang_custom'] ?? ''); ?>"
                               placeholder="<?php esc_attr_e( 'e.g. de-DE', 'wp-audio-reader' ); ?>">
                        <p class="description"><?php esc_html_e( 'Primary TTS language (choose from dropdown or custom code).', 'wp-audio-reader' ); ?></p>
                    </td>
                </tr>

                <!-- === Voice & Test === -->
                <tr><th colspan="2"><h2><?php esc_html_e( 'Voice & Playback Test', 'wp-audio-reader' ); ?></h2></th></tr>
                <tr>
                    <th><?php esc_html_e( 'TTS Test Sentence', 'wp-audio-reader' ); ?></th>
                    <td>
                        <input type="text" name="wp_audio_reader_tts[tts_test]"
                               value="<?php echo esc_attr($opts['tts_test']); ?>"
                               class="regular-text" style="width:60%;"
                               placeholder="">
                        <br><br>
                        <select id="wp-audio-reader-tts-test-voice" style="min-width:360px;">
                            <option value=""><?php esc_html_e( '(Default browser voice)', 'wp-audio-reader' ); ?></option>
                        </select>
                        <button type="button" class="button" id="wp-audio-reader-tts-test-play" style="margin-left:8px;">
                            <?php esc_html_e( 'Play', 'wp-audio-reader' ); ?>
                        </button>
                        <p class="description">
                            <?php echo esc_html__( 'Enter a sentence, pick a voice and play.', 'wp-audio-reader' ); ?><br>
                            <strong><?php esc_html_e( 'HU', 'wp-audio-reader' ); ?>:</strong> <?php echo esc_html__( 'This is a Hungarian TTS voice test sentence: Árvíztűrő ütvefúrógép.', 'wp-audio-reader' ); ?><br>
                            <strong><?php esc_html_e( 'EN', 'wp-audio-reader' ); ?>:</strong> <?php echo esc_html__( 'This is an English TTS voice test sentence: The quick brown fox jumps over the lazy dog.', 'wp-audio-reader' ); ?>
                        </p>
                    </td>
                </tr>

                <!-- === Rate / Pitch / Volume === -->
                <tr>
                    <th><?php esc_html_e( 'Rate / Pitch / Volume', 'wp-audio-reader' ); ?></th>
                    <td>
                        <label><?php esc_html_e( 'Rate', 'wp-audio-reader' ); ?>:
                            <input type="number" step="0.1" min="0.5" max="2.0"
                                   id="wp-audio-reader-tts-rate"
                                   name="wp_audio_reader_tts[tts_rate]"
                                   value="<?php echo esc_attr($opts['tts_rate']); ?>">
                            <button type="button" class="button wp-audio-reader-reset-tts" data-target="rate"><?php esc_html_e( 'Reset', 'wp-audio-reader' ); ?></button>
                        </label>
                        <br><br>
                        <label><?php esc_html_e( 'Pitch', 'wp-audio-reader' ); ?>:
                            <input type="number" step="0.1" min="0.5" max="2.0"
                                   id="wp-audio-reader-tts-pitch"
                                   name="wp_audio_reader_tts[tts_pitch]"
                                   value="<?php echo esc_attr($opts['tts_pitch']); ?>">
                            <button type="button" class="button wp-audio-reader-reset-tts" data-target="pitch"><?php esc_html_e( 'Reset', 'wp-audio-reader' ); ?></button>
                        </label>
                        <br><br>
                        <label><?php esc_html_e( 'Volume', 'wp-audio-reader' ); ?>:
                            <input type="number" step="0.1" min="0" max="1.0"
                                   id="wp-audio-reader-tts-volume"
                                   name="wp_audio_reader_tts[tts_volume]"
                                   value="<?php echo esc_attr($opts['tts_volume']); ?>">
                            <button type="button" class="button wp-audio-reader-reset-tts" data-target="volume"><?php esc_html_e( 'Reset', 'wp-audio-reader' ); ?></button>
                        </label>
                        <p class="description">
                            <?php echo esc_html__( 'Rate = speed, Pitch = tone, Volume = loudness.', 'wp-audio-reader' ); ?>
                        </p>
                    </td>
                </tr>

                <!-- === Regex Filters === -->
                <tr><th colspan="2"><h2><?php esc_html_e( 'Regex Filters', 'wp-audio-reader' ); ?></h2></th></tr>
                <tr>
                    <th><?php esc_html_e( 'Custom Filters', 'wp-audio-reader' ); ?></th>
                    <td>
                        <textarea name="wp_audio_reader_tts[filters]" rows="8" style="width:100%;font-family:monospace;"><?php
                            echo esc_textarea($opts['filters']);
                        ?></textarea>
                        <p class="description">
                            <?php echo wp_kses_post( __( 'One rule per line: <code>pattern => replacement</code>.', 'wp-audio-reader' ) ); ?><br>
                            <code><?php echo esc_html__( '/\d+V/ => volt', 'wp-audio-reader' ); ?></code><br>
                            <code><?php echo esc_html__( '/km\/h/ => kilometers per hour', 'wp-audio-reader' ); ?></code>
                        </p>
                    </td>
                </tr>

                <!-- === Sentence Segmentation === -->
                <tr><th colspan="2"><h2><?php esc_html_e( 'Sentence Segmentation', 'wp-audio-reader' ); ?></h2></th></tr>
                <tr>
                    <th><?php esc_html_e( 'Segmentation Rules', 'wp-audio-reader' ); ?></th>
                    <td>
                        <select name="wp_audio_reader_tts[sentence_rules]">
                            <option value="smart_rules" <?php selected($opts['sentence_rules'],'smart_rules'); ?>><?php esc_html_e( 'Smart Rules (., !, ?, … + space or HTML)', 'wp-audio-reader' ); ?></option>
                            <option value="period_space" <?php selected($opts['sentence_rules'],'period_space'); ?>><?php esc_html_e( 'Simple dot + space', 'wp-audio-reader' ); ?></option>
                            <option value="custom" <?php selected($opts['sentence_rules'],'custom'); ?>><?php esc_html_e( 'Custom regex', 'wp-audio-reader' ); ?></option>
                        </select>
                        <p class="description">
                            <?php echo esc_html__( 'Smart Rules detect end of sentences with . ! ? … followed by space or HTML. If a dot is followed by a digit, it is not considered an end of sentence.', 'wp-audio-reader' ); ?>
                        </p>
                    </td>
                </tr>

            </table>
            <?php submit_button(); ?>
        </form>
    </div>
    <?php
}

// register settings
add_action('admin_init', function(){
    register_setting( 'wp_audio_reader_tts_group', 'wp_audio_reader_tts' );
});

// enqueue script
add_action('admin_enqueue_scripts', function($hook){
    if (isset($_GET['page']) && $_GET['page']==='wp_audio_reader_tts') {
        wp_enqueue_script(
            'wp-audio-reader-tts',
            WP_AUDIO_READER_URL.'admin/tts.js',
            array('jquery'),
            '1.36', // 1.36 updated
            true
        );
    }
});
