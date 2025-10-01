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
    if (empty($opts['tts_lang'])) $opts['tts_lang'] = 'hu-HU';
    if (!isset($opts['tts_rate'])) $opts['tts_rate'] = 1.0;
    if (!isset($opts['tts_pitch'])) $opts['tts_pitch'] = 1.0;
    if (!isset($opts['tts_volume'])) $opts['tts_volume'] = 1.0;
    if (empty($opts['tts_test'])) $opts['tts_test'] = '';
    if (empty($opts['filters'])) $opts['filters'] = "";
    if (empty($opts['sentence_rules'])) $opts['sentence_rules'] = "smart_rules"; // 1.36 default changed to smart_rules

    ?>
    <div class="wrap" id="top">
        <h1><?php _e( 'TTS Settings', 'wp-audio-reader' ); ?></h1>
        <form method="post" action="options.php" id="wp-audio-reader-tts-form">
            <?php settings_fields( 'wp_audio_reader_tts_group' ); ?>
            <table class="form-table">

                <!-- === TTS Language === -->
                <tr><th colspan="2"><h2><?php _e('TTS Language','wp-audio-reader'); ?></h2></th></tr>
                <tr>
                    <th><?php _e('Primary Language','wp-audio-reader'); ?></th>
                    <td>
                        <select name="wp_audio_reader_tts[tts_lang]">
                            <option value="hu-HU" <?php selected($opts['tts_lang'],'hu-HU'); ?>>Magyar (hu-HU)</option>
                            <option value="en-US" <?php selected($opts['tts_lang'],'en-US'); ?>>English – US (en-US)</option>
                            <option value="en-GB" <?php selected($opts['tts_lang'],'en-GB'); ?>>English – UK (en-GB)</option>
                        </select>
                        <br>
                        <input type="text" name="wp_audio_reader_tts[tts_lang_custom]" 
                               value="<?php echo esc_attr($opts['tts_lang_custom'] ?? ''); ?>" 
                               placeholder="e.g. de-DE">
                        <p class="description"><?php _e('Primary TTS language (choose from dropdown or custom code).','wp-audio-reader'); ?></p>
                    </td>
                </tr>

                <!-- === Voice & Test === -->
                <tr><th colspan="2"><h2><?php _e('Voice & Playback Test','wp-audio-reader'); ?></h2></th></tr>
                <tr>
                    <th><?php _e('TTS Test Sentence','wp-audio-reader'); ?></th>
                    <td>
                        <input type="text" name="wp_audio_reader_tts[tts_test]" 
                               value="<?php echo esc_attr($opts['tts_test']); ?>" 
                               class="regular-text" style="width:60%;" 
                               placeholder="">
                        <br><br>
                        <select id="wp-audio-reader-tts-test-voice" style="min-width:360px;">
                            <option value=""><?php _e('(Default browser voice)','wp-audio-reader'); ?></option>
                        </select>
                        <button type="button" class="button" id="wp-audio-reader-tts-test-play" style="margin-left:8px;">
                            <?php _e('Play','wp-audio-reader'); ?>
                        </button>
                        <p class="description">
                            <?php _e('Enter a sentence, pick a voice and play.','wp-audio-reader'); ?><br>
                            <strong>HU:</strong> Ez egy TTS hang tesztszöveg: árvíztűrő ütvefúrógép.<br>
                            <strong>EN:</strong> This is a TTS voice test sentence: the quick brown fox jumps over the lazy dog.
                        </p>
                    </td>
                </tr>

                <!-- === Rate / Pitch / Volume === -->
                <tr>
                    <th><?php _e('Rate / Pitch / Volume','wp-audio-reader'); ?></th>
                    <td>
                        <label>Rate: 
                            <input type="number" step="0.1" min="0.5" max="2.0" 
                                   id="wp-audio-reader-tts-rate" 
                                   name="wp_audio_reader_tts[tts_rate]" 
                                   value="<?php echo esc_attr($opts['tts_rate']); ?>">
                            <button type="button" class="button wp-audio-reader-reset-tts" data-target="rate">Reset</button>
                        </label>
                        <br><br>
                        <label>Pitch: 
                            <input type="number" step="0.1" min="0.5" max="2.0" 
                                   id="wp-audio-reader-tts-pitch" 
                                   name="wp_audio_reader_tts[tts_pitch]" 
                                   value="<?php echo esc_attr($opts['tts_pitch']); ?>">
                            <button type="button" class="button wp-audio-reader-reset-tts" data-target="pitch">Reset</button>
                        </label>
                        <br><br>
                        <label>Volume: 
                            <input type="number" step="0.1" min="0" max="1.0" 
                                   id="wp-audio-reader-tts-volume" 
                                   name="wp_audio_reader_tts[tts_volume]" 
                                   value="<?php echo esc_attr($opts['tts_volume']); ?>">
                            <button type="button" class="button wp-audio-reader-reset-tts" data-target="volume">Reset</button>
                        </label>
                        <p class="description">
                            <?php _e('Rate = speed, Pitch = tone, Volume = loudness.','wp-audio-reader'); ?>
                        </p>
                    </td>
                </tr>

                <!-- === Regex Filters === -->
                <tr><th colspan="2"><h2><?php _e('Regex Filters','wp-audio-reader'); ?></h2></th></tr>
                <tr>
                    <th><?php _e('Custom Filters','wp-audio-reader'); ?></th>
                    <td>
                        <textarea name="wp_audio_reader_tts[filters]" rows="8" style="width:100%;font-family:monospace;"><?php 
                            echo esc_textarea($opts['filters']); 
                        ?></textarea>
                        <p class="description">
                            <?php _e('One rule per line: <code>pattern => replacement</code>.','wp-audio-reader'); ?><br>
                            <code>/\d+V/ => volt</code><br>
                            <code>/km\/h/ => kilometers per hour</code>
                        </p>
                    </td>
                </tr>

                <!-- === Sentence Segmentation === -->
                <tr><th colspan="2"><h2><?php _e('Sentence Segmentation','wp-audio-reader'); ?></h2></th></tr>
                <tr>
                    <th><?php _e('Segmentation Rules','wp-audio-reader'); ?></th>
                    <td>
                        <select name="wp_audio_reader_tts[sentence_rules]">
                            <option value="smart_rules" <?php selected($opts['sentence_rules'],'smart_rules'); ?>><?php _e('Smart Rules (., !, ?, … + space or HTML)','wp-audio-reader'); ?></option>
                            <option value="period_space" <?php selected($opts['sentence_rules'],'period_space'); ?>><?php _e('Simple dot + space','wp-audio-reader'); ?></option>
                            <option value="custom" <?php selected($opts['sentence_rules'],'custom'); ?>><?php _e('Custom regex','wp-audio-reader'); ?></option>
                        </select>
                        <p class="description">
                            <?php _e('Smart Rules detect end of sentences with . ! ? … followed by space or HTML. If a dot is followed by a digit, it is not considered an end of sentence.','wp-audio-reader'); ?>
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
