<?php 
/*
 * Admin – TTS Settings
 * Version: 2.47
 *
 * Provides detailed configuration for TTS:
 * - Language selection
 * - Rate / Pitch
 * - Sample sentence playback
 * - Regex filters
 * - Sentence segmentation rules
 *
 * Removed in 1.36:
 * - Language & Voice Fallback (moved out)
 * - Debug toggle
 */

if ( ! defined( 'ABSPATH' ) ) exit;

function wp_audio_reader_format_regex_rules_text( $value ) {
    if ( is_array( $value ) ) {
        $lines = array();

        foreach ( $value as $rule ) {
            if ( ! is_array( $rule ) ) {
                $line = trim( (string) $rule );
                if ( '' !== $line ) {
                    $lines[] = $line;
                }
                continue;
            }

            $raw = isset( $rule['raw'] ) ? trim( (string) $rule['raw'] ) : '';
            if ( '' === $raw && isset( $rule['pattern'] ) ) {
                $raw = '/' . (string) $rule['pattern'] . '/';
                if ( ! empty( $rule['flags'] ) && 'g' !== $rule['flags'] ) {
                    $raw .= (string) $rule['flags'];
                }
            }

            if ( '' === $raw ) {
                continue;
            }

            $replacement = isset( $rule['replacement'] ) ? (string) $rule['replacement'] : '';
            $lines[] = $raw . ' => ' . $replacement;
        }

        return implode( "\n", $lines );
    }

    $string = is_string( $value ) ? trim( $value ) : '';
    if ( '' === $string ) {
        return '';
    }

    $parsed = wp_audio_reader_parse_regex_rules( $string, array() );
    if ( empty( $parsed ) ) {
        $segments = preg_split( '/\r?\n/', $string );
        $lines = array();
        foreach ( $segments as $segment ) {
            $line = trim( $segment );
            if ( '' !== $line ) {
                $lines[] = $line;
            }
        }
        return implode( "\n", $lines );
    }

    $lines = array();
    foreach ( $parsed as $rule ) {
        $raw = isset( $rule['raw'] ) ? trim( (string) $rule['raw'] ) : '';
        if ( '' === $raw ) {
            $pattern = isset( $rule['pattern'] ) ? (string) $rule['pattern'] : '';
            $flags   = isset( $rule['flags'] ) ? trim( (string) $rule['flags'] ) : '';
            $raw     = '/' . $pattern . '/';
            if ( '' !== $flags && 'g' !== $flags ) {
                $raw .= $flags;
            }
        }

        if ( '' === $raw ) {
            continue;
        }

        $replacement = isset( $rule['replacement'] ) ? (string) $rule['replacement'] : '';
        $lines[] = $raw . ' => ' . $replacement;
    }

    return implode( "\n", $lines );
}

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
    $regex_example_lines = wp_audio_reader_get_default_regex_example_lines();
    $regex_examples_text = implode( "\n", $regex_example_lines );

    // defaults
    if (empty($opts['tts_lang'])) $opts['tts_lang'] = 'en-US';
    if (!isset($opts['tts_rate'])) $opts['tts_rate'] = 1.0;
    if (!isset($opts['tts_pitch'])) $opts['tts_pitch'] = 1.0;
    if ( ! isset( $opts['tts_skip_forward_sentences'] ) ) {
        $opts['tts_skip_forward_sentences'] = 1;
    }
    if ( ! isset( $opts['tts_skip_backward_sentences'] ) ) {
        $opts['tts_skip_backward_sentences'] = 1;
    }
    $default_speed_steps = wp_audio_reader_get_default_speed_steps();
    if ( empty( $opts['speed_steps'] ) ) {
        $opts['speed_steps'] = wp_audio_reader_format_speed_steps_text( $default_speed_steps );
    } else {
        $parsed_steps      = wp_audio_reader_parse_speed_steps( $opts['speed_steps'], $default_speed_steps );
        $opts['speed_steps'] = wp_audio_reader_format_speed_steps_text( $parsed_steps );
    }

    $opts['tts_rate']  = round( max( 0.5, min( 2.0, (float) $opts['tts_rate'] ) ), 1 );
    $opts['tts_pitch'] = round( max( 0.5, min( 2.0, (float) $opts['tts_pitch'] ) ), 1 );
    if (empty($opts['tts_test'])) $opts['tts_test'] = '';

    $sentence_value = array_key_exists( 'sentence_endings', $opts ) ? $opts['sentence_endings'] : $sentence_default;
    $abbrev_value   = array_key_exists( 'abbreviation_replacements', $opts ) ? $opts['abbreviation_replacements'] : $abbrev_default;
    $exclude_value  = array_key_exists( 'exclude_selectors', $opts ) ? $opts['exclude_selectors'] : $exclude_default;
    if ( ! array_key_exists( 'regex_filters', $opts ) && ! empty( $opts['filters'] ) ) {
        $opts['regex_filters'] = $opts['filters'];
    }
    $regex_value    = array_key_exists( 'regex_filters', $opts ) ? $opts['regex_filters'] : $regex_default;
    $regex_value    = wp_audio_reader_format_regex_rules_text( $regex_value );
    $regex_default  = wp_audio_reader_format_regex_rules_text( $regex_default );

    $quick_example_en = __( 'The quick brown fox jumps over the lazy dog.', 'wp-audio-reader' );
    $quick_example_hu = __( 'Árvíztűrő tükörfúrógép.', 'wp-audio-reader' );

    ?>
    <div class="wrap" id="top">
        <?php wp_audio_reader_admin_header( 'tts' ); ?>
        <h1><?php echo esc_html__( 'TTS Settings', 'wp-audio-reader' ); ?></h1>
        <div class="notice notice-warning is-dismissible wp-audio-reader-tts-warning" role="alert">
            <p><?php echo esc_html__( '⚠ Incorrect regex or selector may break playback. Use Reset to defaults if broken.', 'wp-audio-reader' ); ?></p>
            <p><?php echo esc_html__( '⚠ Hibás regex vagy szelektor tönkreteheti a lejátszást. Ha gond van, kattints a Reset to defaults gombra.', 'wp-audio-reader' ); ?></p>
            <button type="button" class="notice-dismiss" aria-label="<?php echo esc_attr__( 'Dismiss this notice.', 'wp-audio-reader' ); ?>">
                <span class="screen-reader-text"><?php echo esc_html__( 'Dismiss this notice.', 'wp-audio-reader' ); ?></span>
            </button>
        </div>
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

                <!-- === Rate / Pitch === -->
                <tr>
                    <th><?php echo esc_html__( 'Rate / Pitch', 'wp-audio-reader' ); ?></th>
                    <td>
                        <label><?php echo esc_html__( 'Rate', 'wp-audio-reader' ); ?>:
                            <input type="number" step="0.1" min="0.5" max="2.0"
                                   id="wp-audio-reader-tts-rate"
                                   name="wp_audio_reader_tts[tts_rate]"
                                   value="<?php echo esc_attr( wp_audio_reader_format_decimal( $opts['tts_rate'], 1 ) ); ?>">
                            <button type="button" class="button wp-audio-reader-reset-tts" data-target="rate"><?php echo esc_html__( 'Reset', 'wp-audio-reader' ); ?></button>
                        </label>
                        <br><br>
                        <label><?php echo esc_html__( 'Pitch', 'wp-audio-reader' ); ?>:
                            <input type="number" step="0.1" min="0.5" max="2.0"
                                   id="wp-audio-reader-tts-pitch"
                                   name="wp_audio_reader_tts[tts_pitch]"
                                   value="<?php echo esc_attr( wp_audio_reader_format_decimal( $opts['tts_pitch'], 1 ) ); ?>">
                            <button type="button" class="button wp-audio-reader-reset-tts" data-target="pitch"><?php echo esc_html__( 'Reset', 'wp-audio-reader' ); ?></button>
                        </label>
                        <p class="description">
                            <?php echo esc_html__( 'Rate = speed, Pitch = tone. Volume follows the General settings page.', 'wp-audio-reader' ); ?>
                        </p>
                    </td>
                </tr>

                <tr>
                    <th><?php echo esc_html__( 'Skip sentences', 'wp-audio-reader' ); ?></th>
                    <td>
                        <label for="wp-audio-reader-tts-skip-forward"><?php echo esc_html__( 'Skip Forward (sentences)', 'wp-audio-reader' ); ?></label>
                        <input type="number" id="wp-audio-reader-tts-skip-forward" name="wp_audio_reader_tts[tts_skip_forward_sentences]" min="1" max="999" value="<?php echo esc_attr( (int) $opts['tts_skip_forward_sentences'] ); ?>">
                        <br><br>
                        <label for="wp-audio-reader-tts-skip-backward"><?php echo esc_html__( 'Skip Backward (sentences)', 'wp-audio-reader' ); ?></label>
                        <input type="number" id="wp-audio-reader-tts-skip-backward" name="wp_audio_reader_tts[tts_skip_backward_sentences]" min="1" max="999" value="<?php echo esc_attr( (int) $opts['tts_skip_backward_sentences'] ); ?>">
                        <p class="description"><?php echo esc_html__( 'Controls how many sentences are skipped when pressing forward or backward in the TTS player (minimum 1).', 'wp-audio-reader' ); ?></p>
                        <p class="description"><?php echo esc_html__( 'A TTS lejátszó előre- és visszaugró gombjai ennyi mondatot léptetnek (minimum 1).', 'wp-audio-reader' ); ?></p>
                    </td>
                </tr>

                <tr>
                    <th><?php echo esc_html__( 'Available playback speeds', 'wp-audio-reader' ); ?></th>
                    <td>
                        <input type="text" id="wp-audio-reader-tts-speed-steps" name="wp_audio_reader_tts[speed_steps]" value="<?php echo esc_attr( $opts['speed_steps'] ); ?>" class="regular-text" placeholder="0.75, 1.0, 1.25, 1.5, 2.0">
                        <p class="description"><?php echo esc_html__( 'Comma separated playback speed presets (0.5 – 3.0, one decimal). Applies to both MP3 and TTS players.', 'wp-audio-reader' ); ?></p>
                        <p class="description"><?php echo esc_html__( 'Vesszővel elválasztott lejátszási sebességek (0,5 – 3,0; egy tizedesjegy). MP3 és TTS lejátszóra is érvényes.', 'wp-audio-reader' ); ?></p>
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
                        <pre><code><?php echo esc_html( $regex_examples_text ); ?></code></pre>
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
    $output['tts_rate'] = round( $output['tts_rate'], 1 );

    $output['tts_pitch'] = isset( $input['tts_pitch'] ) ? floatval( $input['tts_pitch'] ) : 1.0;
    if ( $output['tts_pitch'] < 0.5 ) $output['tts_pitch'] = 0.5;
    if ( $output['tts_pitch'] > 2.0 ) $output['tts_pitch'] = 2.0;
    $output['tts_pitch'] = round( $output['tts_pitch'], 1 );

    $skip_forward_raw  = isset( $input['tts_skip_forward_sentences'] ) ? sanitize_text_field( $input['tts_skip_forward_sentences'] ) : '';
    $skip_backward_raw = isset( $input['tts_skip_backward_sentences'] ) ? sanitize_text_field( $input['tts_skip_backward_sentences'] ) : '';

    $output['tts_skip_forward_sentences']  = wp_audio_reader_normalize_skip_count( $skip_forward_raw, 1 );
    $output['tts_skip_backward_sentences'] = wp_audio_reader_normalize_skip_count( $skip_backward_raw, 1 );

    $speed_steps_raw = isset( $input['speed_steps'] ) ? sanitize_text_field( $input['speed_steps'] ) : '';
    $speed_steps     = wp_audio_reader_parse_speed_steps( $speed_steps_raw );
    $output['speed_steps'] = wp_audio_reader_format_speed_steps_text( $speed_steps );

    $output['sentence_endings'] = isset( $input['sentence_endings'] ) ? sanitize_textarea_field( $input['sentence_endings'] ) : '';
    $output['abbreviation_replacements'] = isset( $input['abbreviation_replacements'] ) ? sanitize_textarea_field( $input['abbreviation_replacements'] ) : '';
    $output['exclude_selectors'] = isset( $input['exclude_selectors'] ) ? sanitize_textarea_field( $input['exclude_selectors'] ) : '';
    $raw_regex = isset( $input['regex_filters'] ) ? sanitize_textarea_field( $input['regex_filters'] ) : '';
    $output['regex_filters'] = wp_audio_reader_format_regex_rules_text( $raw_regex );

    return $output;
}

// enqueue script
add_action('admin_enqueue_scripts', function($hook){
    if (isset($_GET['page']) && $_GET['page']==='wp_audio_reader_tts') {
        $tts_script = wp_audio_reader_get_asset_metadata( 'admin/tts.js' );
        if ( ! $tts_script['exists'] ) {
            return;
        }

        wp_enqueue_script(
            'wp-audio-reader-tts',
            $tts_script['url'],
            array('jquery', 'wp-i18n'),
            $tts_script['version'],
            true
        );
        wp_set_script_translations( 'wp-audio-reader-tts', 'wp-audio-reader', WP_AUDIO_READER_PATH . 'languages' );
    }
});
