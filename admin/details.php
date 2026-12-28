<?php
/**
 * WP Audio Reader - Admin Details
 *
 * Version: 4.2
 * Source: https://www.tavir.hu/wp-audio-reader
 * Author: TavIR (Robert Cseh)
 * Date: 2026-07-03
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function wp_audio_reader_get_plugin_details_sections() {
    $description = '';
    ob_start();
    ?>
    <p><?php echo esc_html__( 'WP Audio Reader enhances accessibility by adding floating and embedded audio players with MP3 and TTS support.', 'wp-audio-reader' ); ?></p>
    <p><?php echo esc_html__( 'Hungarian translation: WP Audio Reader provides floating and embedded players with MP3 and TTS support to improve accessibility.', 'wp-audio-reader' ); ?></p>
    <?php
    $description = ob_get_clean();

    ob_start();
    ?>
    <ul>
        <li><?php echo esc_html__( '3.1: Log folders remain protected, admin/user log actions stay capability and nonce guarded, and frontend accessibility now includes focus, Escape close, ARIA state, keyboard shortcuts, Media Session metadata, and AudioObject JSON-LD for MP3 sources.', 'wp-audio-reader' ); ?><br><?php echo esc_html__( 'Hungarian translation: Version 3.1 keeps log folders protected, guards log actions with capability and nonce checks, and adds focus, Escape close, ARIA state, keyboard shortcuts, Media Session metadata, and AudioObject JSON-LD for MP3 sources.', 'wp-audio-reader' ); ?></li>
        <li><?php echo esc_html__( '2.42: Admin log viewer gains reliable filtering, 10-1000 entry pagination, and cache flush audit entries.', 'wp-audio-reader' ); ?><br><?php echo esc_html__( 'Hungarian translation: Version 2.42 adds dependable filtering, 10-1000 entry pagination, and cache flush audit logs to the admin viewer.', 'wp-audio-reader' ); ?></li>
        <li><?php echo esc_html__( '2.42: Frontend TTS sliders display numeric tooltips, and documentation links sit below the bilingual selectors.', 'wp-audio-reader' ); ?><br><?php echo esc_html__( 'Hungarian translation: Version 2.42 shows numeric tooltips on the frontend TTS sliders and places the GitHub documentation link beneath the language selector.', 'wp-audio-reader' ); ?></li>
        <li><?php echo esc_html__( 'Floating player with configurable title, animations, and compact supermini mode.', 'wp-audio-reader' ); ?><br><?php echo esc_html__( 'Hungarian translation: Floating player with configurable title, animations, and a compact supermini mode.', 'wp-audio-reader' ); ?></li>
        <li><?php echo esc_html__( 'MP3 playback with global skip controls and volume defaults.', 'wp-audio-reader' ); ?><br><?php echo esc_html__( 'Hungarian translation: MP3 playback with global skip controls and default volume presets.', 'wp-audio-reader' ); ?></li>
        <li><?php echo esc_html__( 'SpeechSynthesis based TTS fallback with sentence level navigation and setup panel.', 'wp-audio-reader' ); ?><br><?php echo esc_html__( 'Hungarian translation: SpeechSynthesis-based TTS fallback with sentence-level navigation and a setup panel.', 'wp-audio-reader' ); ?></li>
        <li><?php echo esc_html__( 'Admin settings for language rules, skip counts, playback speeds, and global defaults.', 'wp-audio-reader' ); ?><br><?php echo esc_html__( 'Hungarian translation: Admin settings cover language rules, skip counts, playback speeds, and global defaults.', 'wp-audio-reader' ); ?></li>
        <li><?php echo esc_html__( 'Translatable interface with English and Hungarian strings and help hints.', 'wp-audio-reader' ); ?><br><?php echo esc_html__( 'Hungarian translation: Interface texts ship with English and Hungarian strings plus inline help guidance.', 'wp-audio-reader' ); ?></li>
    </ul>
    <?php
    $features = ob_get_clean();

    ob_start();
    ?>
    <p><strong><?php echo esc_html__( 'Version', 'wp-audio-reader' ); ?></strong>: <?php echo esc_html( WP_AUDIO_READER_VERSION ); ?></p>
    <ul>
        <li><?php echo esc_html__( '3.1: Confirmed protected log delivery, tightened accessibility state handling, and added optional schema/Media Session output controlled from General settings.', 'wp-audio-reader' ); ?><br><?php echo esc_html__( 'Hungarian translation: Version 3.1 keeps protected log delivery, improves accessibility state handling, and adds optional schema/Media Session output from General settings.', 'wp-audio-reader' ); ?></li>
        <li><?php echo esc_html__( '2.42: Admin log pagination defaults to 10 entries, filtering reads archived files, and cache flushes are recorded.', 'wp-audio-reader' ); ?><br><?php echo esc_html__( 'Hungarian translation: Version 2.42 keeps the admin log pagination at 10 entries by default, scans archived files during filtering, and records cache flushes.', 'wp-audio-reader' ); ?></li>
        <li><?php echo esc_html__( '2.42: User log telemetry captures play/pause/stop/close events with total playback time per session.', 'wp-audio-reader' ); ?><br><?php echo esc_html__( 'Hungarian translation: Version 2.42 tracks play, pause, stop, and close events with total listening time per session.', 'wp-audio-reader' ); ?></li>
        <li><?php echo esc_html__( '2.36: Independent TTS sentence skip configuration and unified button styling.', 'wp-audio-reader' ); ?><br><?php echo esc_html__( 'Hungarian translation: Version 2.36 adds independent TTS sentence skipping and unified button styling.', 'wp-audio-reader' ); ?></li>
        <li><?php echo esc_html__( '2.36: Global playback speed presets configurable for MP3 and TTS.', 'wp-audio-reader' ); ?><br><?php echo esc_html__( 'Hungarian translation: Version 2.36 introduces global playback speed presets for MP3 and TTS.', 'wp-audio-reader' ); ?></li>
        <li><?php echo esc_html__( '2.36: Floating player title customization with scroll and marquee modes.', 'wp-audio-reader' ); ?><br><?php echo esc_html__( 'Hungarian translation: Version 2.36 lets you customise the floating player title with scroll and marquee modes.', 'wp-audio-reader' ); ?></li>
    </ul>
    <?php
    $changelog = ob_get_clean();

    return array(
        'description' => $description,
        'features'    => $features,
        'changelog'   => $changelog,
    );
}








