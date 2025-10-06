<?php
/**
 * Plugin details modal content.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function wp_audio_reader_get_plugin_details_sections() {
    $description = '';
    ob_start();
    ?>
    <p><?php echo esc_html__( 'WP Audio Reader enhances accessibility by adding floating and embedded audio players with MP3 and TTS support.', 'wp-audio-reader' ); ?></p>
    <?php
    $description = ob_get_clean();

    ob_start();
    ?>
    <ul>
        <li><?php echo esc_html__( '2.44: Log folders now allow direct access (no .htaccess), admin saves record field-level before → after values, and user telemetry logs playback durations with hourly alert throttling.', 'wp-audio-reader' ); ?></li>
        <li><?php echo esc_html__( '2.42: Admin log viewer gains reliable filtering, 10–1000 entry pagination, and cache flush audit entries.', 'wp-audio-reader' ); ?></li>
        <li><?php echo esc_html__( '2.42: Frontend TTS sliders display numeric tooltips, and documentation links sit below the bilingual selectors.', 'wp-audio-reader' ); ?></li>
        <li><?php echo esc_html__( 'Floating player with configurable title, animations, and compact “supermini” mode.', 'wp-audio-reader' ); ?></li>
        <li><?php echo esc_html__( 'MP3 playback with global skip controls and volume defaults.', 'wp-audio-reader' ); ?></li>
        <li><?php echo esc_html__( 'SpeechSynthesis based TTS fallback with sentence level navigation and setup panel.', 'wp-audio-reader' ); ?></li>
        <li><?php echo esc_html__( 'Admin settings for language rules, skip counts, playback speeds, and global defaults.', 'wp-audio-reader' ); ?></li>
        <li><?php echo esc_html__( 'Translatable interface with English and Hungarian strings and help hints.', 'wp-audio-reader' ); ?></li>
    </ul>
    <?php
    $features = ob_get_clean();

    ob_start();
    ?>
    <p><strong><?php echo esc_html__( 'Version', 'wp-audio-reader' ); ?></strong>: <?php echo esc_html( WP_AUDIO_READER_VERSION ); ?></p>
    <ul>
        <li><?php echo esc_html__( '2.44: Removed .htaccess shielding from logs, enforced admin change logging per field, hourly alert cooldowns, and playback duration summaries for MP3/TTS pages.', 'wp-audio-reader' ); ?></li>
        <li><?php echo esc_html__( '2.42: Admin log pagination defaults to 10 entries, filtering reads archived files, and cache flushes are recorded.', 'wp-audio-reader' ); ?></li>
        <li><?php echo esc_html__( '2.42: User log telemetry captures play/pause/stop/close events with total playback time per session.', 'wp-audio-reader' ); ?></li>
        <li><?php echo esc_html__( '2.36: Independent TTS sentence skip configuration and unified button styling.', 'wp-audio-reader' ); ?></li>
        <li><?php echo esc_html__( '2.36: Global playback speed presets configurable for MP3 and TTS.', 'wp-audio-reader' ); ?></li>
        <li><?php echo esc_html__( '2.36: Floating player title customization with scroll and marquee modes.', 'wp-audio-reader' ); ?></li>
    </ul>
    <?php
    $changelog = ob_get_clean();

    return array(
        'description' => $description,
        'features'    => $features,
        'changelog'   => $changelog,
    );
}
