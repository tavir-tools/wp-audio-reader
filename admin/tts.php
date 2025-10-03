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
    $defaults = wp_audio_reader_get_default_tts_rules();

    $sentence_default = implode( ' ', $defaults['sentence_endings'] );
    $abbrev_default_lines = array();
    foreach ( $defaults['abbreviation_replacements'] as $from => $to ) {
        $abbrev_default_lines[] = $from . ' => ' . $to;
    }
    $abbrev_default = implode( "\n", $abbrev_default_lines );
    $exclude_default = implode( ', ', $defaults['exclude_selectors'] );
    $regex_default_lines = array();
    foreach ( $defaults['regex_filters'] as $rule ) {
        $pattern = '/' . ( $rule['pattern'] ?? '' ) . '/' . ( $rule['flags'] ?? '' );
        $regex_default_lines[] = $pattern . ' => ' . ( $rule['replacement'] ?? '' );
    }
    $regex_default = implode( "\n", $regex_default_lines );

    // defaults
    if (empty($opts['tts_lang'])) $opts['tts_lang'] = 'en-US';
    if (!isset($opts['tts_rate'])) $opts['tts_rate'] = 1.0;
    if (!isset($opts['tts_pitch'])) $opts['tts_pitch'] = 1.0;
    if (!isset($opts['tts_volume'])) $opts['tts_volume'] = 1.0;
    if (empty($opts['tts_test'])) $opts['tts_test'] = '';

    $sentence_value = array_key_exists( 'sentence_endings', $opts ) ? $opts['sentence_endings'] : $sentence_default;
    $abbrev_value   = array_key_exists( 'abbreviation_replacements', $opts ) ? $opts['abbreviation_replacements'] : $abbrev_default;
    $exclude_value  = array_key_exists( 'exclude_selectors', $opts ) ? $opts['exclude_selectors'] : $exclude_default;
    if ( ! array_key_exists( 'regex_filters', $opts ) && ! empty( $opts['filters'] ) ) {
        $opts['regex_filters'] = $opts['filters'];
    }
    $regex_value    = array_key_exists( 'regex_filters', $opts ) ? $opts['regex_filters'] : $regex_default;

    $quick_example_en = __( 'The quick brown fox jumps over the lazy dog.', 'wp-audio-reader' );
    $quick_example_hu = __( 'Árvíztűrő tükörfúrógép.', 'wp-audio-reader' );

    ?>
    <div class="wrap" id="top">
        <h1><?php echo esc_html__( 'TTS Settings', 'wp-audio-reader' ); ?></h1>
        <form method="post" action="options.php" id="wp-audio-reader-tts-form">
            <?php settings_fields( 'wp_audio_reader_tts_group' ); ?>
            <table class="form-table">

                <!-- === TTS Language === -->
                <tr><th colspan="2"><h2><?php echo esc_html__( 'TTS Language', 'wp-audio-reader' ); ?></h2></th></tr>
                <tr>
                    <th><?php echo esc_html__( 'Primary Language', 'wp-audio-reader' ); ?></th>
                    <td>
                        <select name="wp_audio_reader_tts[tts_lang]">
                            <option value="en-US" <?php selected($opts['tts_lang'],'en-US'); ?>><?php echo esc_html__( 'English – US (en-US)', 'wp-audio-reader' ); ?></option>
                            <option value="en-GB" <?php selected($opts['tts_lang'],'en-GB'); ?>><?php echo esc_html__( 'English – UK (en-GB)', 'wp-audio-reader' ); ?></option>
                            <option value="hu-HU" <?php selected($opts['tts_lang'],'hu-HU'); ?>><?php echo esc_html__( 'Hungarian (hu-HU)', 'wp-audio-reader' ); ?></option>
                        </select>
                        <br>
                        <input type="text" name="wp_audio_reader_tts[tts_lang_custom]"
                               value="<?php echo esc_attr($opts['tts_lang_custom'] ?? ''); ?>"
                               placeholder="<?php echo esc_attr__( 'e.g. de-DE', 'wp-audio-reader' ); ?>">
                        <p class="description"><?php echo esc_html__( 'Primary TTS language (choose from dropdown or custom code).', 'wp-audio-reader' ); ?></p>
                    </td>
                </tr>

                <!-- === Voice & Test === -->
                <tr><th colspan="2"><h2><?php echo esc_html__( 'Voice & Playback Test', 'wp-audio-reader' ); ?></h2></th></tr>
                <tr>
                    <th><?php echo esc_html__( 'TTS Test Sentence', 'wp-audio-reader' ); ?></th>
                    <td>
                        <input type="text" name="wp_audio_reader_tts[tts_test]" 
                               value="<?php echo esc_attr($opts['tts_test']); ?>" 
                               class="regular-text" style="width:60%;" 
                               placeholder="">
                        <br><br>
                        <select id="wp-audio-reader-tts-test-voice" style="min-width:360px;">
                            <option value=""><?php echo esc_html__( '(Default browser voice)', 'wp-audio-reader' ); ?></option>
                        </select>
                        <button type="button" class="button" id="wp-audio-reader-tts-test-play" style="margin-left:8px;">
                            <?php echo esc_html__( 'Play', 'wp-audio-reader' ); ?>
                        </button>
                        <p class="description">
                            <?php echo esc_html__( 'Enter a sentence, pick a voice and play.', 'wp-audio-reader' ); ?><br>
                            <strong><?php echo esc_html__( 'English example:', 'wp-audio-reader' ); ?></strong> <?php echo esc_html( $quick_example_en ); ?><br>
                            <strong><?php echo esc_html__( 'Hungarian example:', 'wp-audio-reader' ); ?></strong> <?php echo esc_html( $quick_example_hu ); ?>
                        </p>
                    </td>
                </tr>

                <!-- === Rate / Pitch / Volume === -->
                <tr>
                    <th><?php echo esc_html__( 'Rate / Pitch / Volume', 'wp-audio-reader' ); ?></th>
                    <td>
                        <label><?php echo esc_html__( 'Rate', 'wp-audio-reader' ); ?>:
                            <input type="number" step="0.1" min="0.5" max="2.0"
                                   id="wp-audio-reader-tts-rate"
                                   name="wp_audio_reader_tts[tts_rate]"
                                   value="<?php echo esc_attr($opts['tts_rate']); ?>">
                            <button type="button" class="button wp-audio-reader-reset-tts" data-target="rate"><?php echo esc_html__( 'Reset', 'wp-audio-reader' ); ?></button>
                        </label>
                        <br><br>
                        <label><?php echo esc_html__( 'Pitch', 'wp-audio-reader' ); ?>:
                            <input type="number" step="0.1" min="0.5" max="2.0"
                                   id="wp-audio-reader-tts-pitch"
                                   name="wp_audio_reader_tts[tts_pitch]"
                                   value="<?php echo esc_attr($opts['tts_pitch']); ?>">
                            <button type="button" class="button wp-audio-reader-reset-tts" data-target="pitch"><?php echo esc_html__( 'Reset', 'wp-audio-reader' ); ?></button>
                        </label>
                        <br><br>
                        <label><?php echo esc_html__( 'Volume', 'wp-audio-reader' ); ?>:
                            <input type="number" step="0.1" min="0" max="1.0"
                                   id="wp-audio-reader-tts-volume"
                                   name="wp_audio_reader_tts[tts_volume]"
                                   value="<?php echo esc_attr($opts['tts_volume']); ?>">
                            <button type="button" class="button wp-audio-reader-reset-tts" data-target="volume"><?php echo esc_html__( 'Reset', 'wp-audio-reader' ); ?></button>
                        </label>
                        <p class="description">
                            <?php echo esc_html__( 'Rate = speed, Pitch = tone, Volume = loudness.', 'wp-audio-reader' ); ?>
                        </p>
                    </td>
                </tr>

                <!-- === TTS Rules === -->
                <tr><th colspan="2"><h2><?php echo esc_html__( 'TTS Rules', 'wp-audio-reader' ); ?></h2></th></tr>
                <tr>
                    <th scope="row"><label for="wp-audio-reader-sentence-endings"><?php echo esc_html__( 'Sentence segmentation rules', 'wp-audio-reader' ); ?></label></th>
                    <td>
                        <textarea id="wp-audio-reader-sentence-endings" name="wp_audio_reader_tts[sentence_endings]" rows="2" style="width:100%;font-family:monospace;" data-default="<?php echo esc_attr( $sentence_default ); ?>"><?php echo esc_textarea( $sentence_value ); ?></textarea>
                        <p class="description"><?php echo esc_html__( 'List the punctuation marks that end a sentence (separate by spaces or commas). Leave empty to fall back to the default set (. ! ? … : ;). Numbers like 3.3 are treated as decimals, not sentence endings.', 'wp-audio-reader' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="wp-audio-reader-abbreviation-rules"><?php echo esc_html__( 'Abbreviation replacements', 'wp-audio-reader' ); ?></label></th>
                    <td>
                        <textarea id="wp-audio-reader-abbreviation-rules" name="wp_audio_reader_tts[abbreviation_replacements]" rows="6" style="width:100%;font-family:monospace;" data-default="<?php echo esc_attr( $abbrev_default ); ?>"><?php echo esc_textarea( $abbrev_value ); ?></textarea>
                        <p class="description"><?php echo esc_html__( 'Expand abbreviations before playback. One rule per line, for example: "pl. => például". Leave empty to keep the built-in defaults.', 'wp-audio-reader' ); ?></p>
                        <pre><code>pl. => például
kb. => körülbelül
stb. => és a többi</code></pre>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="wp-audio-reader-exclude-selectors"><?php echo esc_html__( 'Exclude selectors', 'wp-audio-reader' ); ?></label></th>
                    <td>
                        <textarea id="wp-audio-reader-exclude-selectors" name="wp_audio_reader_tts[exclude_selectors]" rows="4" style="width:100%;font-family:monospace;" data-default="<?php echo esc_attr( $exclude_default ); ?>"><?php echo esc_textarea( $exclude_value ); ?></textarea>
                        <p class="description"><?php echo esc_html__( 'Comma or newline separated CSS selectors removed from the article clone before speech (e.g. table of contents, sidebars). Leave empty to use the safe defaults.', 'wp-audio-reader' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="wp-audio-reader-regex-rules"><?php echo esc_html__( 'Regex filters', 'wp-audio-reader' ); ?></label></th>
                    <td>
                        <textarea id="wp-audio-reader-regex-rules" name="wp_audio_reader_tts[regex_filters]" rows="6" style="width:100%;font-family:monospace;" data-default="<?php echo esc_attr( $regex_default ); ?>"><?php echo esc_textarea( $regex_value ); ?></textarea>
                        <p class="description"><?php echo esc_html__( 'Advanced replacements using regular expressions. Use the format "/pattern/ => replacement" (flags allowed). Leave empty if unsure.', 'wp-audio-reader' ); ?></p>
                        <pre><code>/\d+V/ => <?php echo esc_html__( 'volt', 'wp-audio-reader' ); ?>
/\d+mg/ => <?php echo esc_html__( 'milligram', 'wp-audio-reader' ); ?>
/km\/h/ => <?php echo esc_html__( 'kilometers per hour', 'wp-audio-reader' ); ?>
/Dr\./ => <?php echo esc_html__( 'Doctor', 'wp-audio-reader' ); ?></code></pre>
                        <button type="button" class="button button-secondary wp-audio-reader-reset-rules"><?php echo esc_html__( 'Reset to defaults', 'wp-audio-reader' ); ?></button>
                        <p class="description"><?php echo esc_html__( 'Restores the standard sentence, abbreviation, selector and regex rules.', 'wp-audio-reader' ); ?></p>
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
    register_setting( 'wp_audio_reader_tts_group', 'wp_audio_reader_tts', array(
        'sanitize_callback' => 'wp_audio_reader_sanitize_tts_options',
    ) );
});

function wp_audio_reader_sanitize_tts_options( $input ) {
    $output = array();

    $output['tts_lang'] = isset( $input['tts_lang'] ) ? sanitize_text_field( $input['tts_lang'] ) : '';
    $output['tts_lang_custom'] = isset( $input['tts_lang_custom'] ) ? sanitize_text_field( $input['tts_lang_custom'] ) : '';
    $output['tts_test'] = isset( $input['tts_test'] ) ? sanitize_text_field( $input['tts_test'] ) : '';

    $output['tts_rate'] = isset( $input['tts_rate'] ) ? floatval( $input['tts_rate'] ) : 1.0;
    if ( $output['tts_rate'] < 0.5 ) $output['tts_rate'] = 0.5;
    if ( $output['tts_rate'] > 2.0 ) $output['tts_rate'] = 2.0;

    $output['tts_pitch'] = isset( $input['tts_pitch'] ) ? floatval( $input['tts_pitch'] ) : 1.0;
    if ( $output['tts_pitch'] < 0.5 ) $output['tts_pitch'] = 0.5;
    if ( $output['tts_pitch'] > 2.0 ) $output['tts_pitch'] = 2.0;

    $output['tts_volume'] = isset( $input['tts_volume'] ) ? floatval( $input['tts_volume'] ) : 1.0;
    if ( $output['tts_volume'] < 0.0 ) $output['tts_volume'] = 0.0;
    if ( $output['tts_volume'] > 1.0 ) $output['tts_volume'] = 1.0;

    $output['sentence_endings'] = isset( $input['sentence_endings'] ) ? sanitize_textarea_field( $input['sentence_endings'] ) : '';
    $output['abbreviation_replacements'] = isset( $input['abbreviation_replacements'] ) ? sanitize_textarea_field( $input['abbreviation_replacements'] ) : '';
    $output['exclude_selectors'] = isset( $input['exclude_selectors'] ) ? sanitize_textarea_field( $input['exclude_selectors'] ) : '';
    $output['regex_filters'] = isset( $input['regex_filters'] ) ? sanitize_textarea_field( $input['regex_filters'] ) : '';

    return $output;
}

// enqueue script
add_action('admin_enqueue_scripts', function($hook){
    if (isset($_GET['page']) && $_GET['page']==='wp_audio_reader_tts') {
        wp_enqueue_script(
            'wp-audio-reader-tts',
            WP_AUDIO_READER_URL.'admin/tts.js',
            array('jquery', 'wp-i18n'),
            '1.36', // 1.36 updated
            true
        );
        wp_set_script_translations( 'wp-audio-reader-tts', 'wp-audio-reader', WP_AUDIO_READER_PATH . 'languages' );
    }
});
