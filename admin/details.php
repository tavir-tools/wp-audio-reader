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
    <p><?php echo esc_html__( 'A WP Audio Reader lebegő és beágyazott lejátszókat biztosít MP3 és TTS támogatással, javítva a hozzáférhetőséget.', 'wp-audio-reader' ); ?></p>
    <?php
    $description = ob_get_clean();

    ob_start();
    ?>
    <ul>
        <li><?php echo esc_html__( '2.41: Comprehensive admin and user logging with filters, pagination, and retention safeguards.', 'wp-audio-reader' ); ?><br><?php echo esc_html__( '2.41: Átfogó admin és felhasználói naplózás szűrőkkel, lapozással és megőrzési védelemmel.', 'wp-audio-reader' ); ?></li>
        <li><?php echo esc_html__( '2.41: Live TTS language switching with shared speed presets and a dedicated rate slider.', 'wp-audio-reader' ); ?><br><?php echo esc_html__( '2.41: Valós idejű TTS nyelvváltás közös sebesség presetekkel és külön sebesség csúszkával.', 'wp-audio-reader' ); ?></li>
        <li><?php echo esc_html__( 'Floating player with configurable title, animations, and compact “supermini” mode.', 'wp-audio-reader' ); ?><br><?php echo esc_html__( 'Lebegő lejátszó konfigurálható címmel, animációval és szupermini nézettel.', 'wp-audio-reader' ); ?></li>
        <li><?php echo esc_html__( 'MP3 playback with global skip controls and volume defaults.', 'wp-audio-reader' ); ?><br><?php echo esc_html__( 'MP3 lejátszás globális ugrásvezérléssel és alapértelmezett hangerővel.', 'wp-audio-reader' ); ?></li>
        <li><?php echo esc_html__( 'SpeechSynthesis based TTS fallback with sentence level navigation and setup panel.', 'wp-audio-reader' ); ?><br><?php echo esc_html__( 'SpeechSynthesis alapú TTS tartalék mondatszintű navigációval és beállítópanellel.', 'wp-audio-reader' ); ?></li>
        <li><?php echo esc_html__( 'Admin settings for language rules, skip counts, playback speeds, and global defaults.', 'wp-audio-reader' ); ?><br><?php echo esc_html__( 'Admin felület nyelvi szabályokkal, léptetési értékekkel, lejátszási sebességekkel és globális alapbeállításokkal.', 'wp-audio-reader' ); ?></li>
        <li><?php echo esc_html__( 'Translatable interface with English and Hungarian strings and help hints.', 'wp-audio-reader' ); ?><br><?php echo esc_html__( 'Angol és magyar fordítások, súgószövegek a felületen.', 'wp-audio-reader' ); ?></li>
    </ul>
    <?php
    $features = ob_get_clean();

    ob_start();
    ?>
    <p><strong><?php echo esc_html__( 'Version', 'wp-audio-reader' ); ?></strong>: <?php echo esc_html( WP_AUDIO_READER_VERSION ); ?></p>
    <ul>
        <li><?php echo esc_html__( '2.41: Comprehensive admin and user logging with filters, pagination, and retention safeguards.', 'wp-audio-reader' ); ?><br><?php echo esc_html__( '2.41: Átfogó admin és felhasználói naplózás szűrőkkel, lapozással és megőrzési védelemmel.', 'wp-audio-reader' ); ?></li>
        <li><?php echo esc_html__( '2.41: Live TTS language switching with shared speed presets and a dedicated rate slider.', 'wp-audio-reader' ); ?><br><?php echo esc_html__( '2.41: Valós idejű TTS nyelvváltás közös sebesség presetekkel és külön sebesség csúszkával.', 'wp-audio-reader' ); ?></li>
        <li><?php echo esc_html__( '2.36: Independent TTS sentence skip configuration and unified button styling.', 'wp-audio-reader' ); ?><br><?php echo esc_html__( '2.36: Önálló TTS mondatléptetés és egységesített gombstílus.', 'wp-audio-reader' ); ?></li>
        <li><?php echo esc_html__( '2.36: Global playback speed presets configurable for MP3 and TTS.', 'wp-audio-reader' ); ?><br><?php echo esc_html__( '2.36: Globálisan állítható lejátszási sebességek MP3-hoz és TTS-hez.', 'wp-audio-reader' ); ?></li>
        <li><?php echo esc_html__( '2.36: Floating player title customization with scroll and marquee modes.', 'wp-audio-reader' ); ?><br><?php echo esc_html__( '2.36: Lebegő lejátszó címsor testreszabása gördüléssel és futószöveggel.', 'wp-audio-reader' ); ?></li>
    </ul>
    <?php
    $changelog = ob_get_clean();

    return array(
        'description' => $description,
        'features'    => $features,
        'changelog'   => $changelog,
    );
}
