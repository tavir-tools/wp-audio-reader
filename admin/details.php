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
        <li><?php echo esc_html__( '2.44: Log folders now allow direct access (no .htaccess), admin saves record field-level before → after values, and user telemetry logs playback durations with hourly alert throttling.', 'wp-audio-reader' ); ?><br><?php echo esc_html__( '2.44: A naplókönyvtárak immár közvetlenül elérhetők (.htaccess nélkül), az admin mentések mezőszintű előtte/utána értékeket rögzítenek, a felhasználói napló pedig hallgatási időket mér óránként egyszeri riasztással.', 'wp-audio-reader' ); ?></li>
        <li><?php echo esc_html__( '2.42: Admin log viewer gains reliable filtering, 10–1000 entry pagination, and cache flush audit entries.', 'wp-audio-reader' ); ?><br><?php echo esc_html__( '2.42: Az admin naplónéző megbízható szűrést, 10–1000 soros lapozást és cache ürítés naplózást kapott.', 'wp-audio-reader' ); ?></li>
        <li><?php echo esc_html__( '2.42: Frontend TTS sliders display numeric tooltips, and documentation links sit below the bilingual selectors.', 'wp-audio-reader' ); ?><br><?php echo esc_html__( '2.42: A frontend TTS csúszkák számszerű tooltipet mutatnak, a GitHub dokumentációs hivatkozás a kétnyelvű választó alatt jelenik meg.', 'wp-audio-reader' ); ?></li>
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
        <li><?php echo esc_html__( '2.44: Removed .htaccess shielding from logs, enforced admin change logging per field, hourly alert cooldowns, and playback duration summaries for MP3/TTS pages.', 'wp-audio-reader' ); ?><br><?php echo esc_html__( '2.44: Kikerült a naplókból a .htaccess védelem, minden mező mentése naplózásra kerül, az értesítések óránként egyszer küldhetők, a felhasználói napló pedig MP3/TTS oldalakon lejátszási időt összesít.', 'wp-audio-reader' ); ?></li>
        <li><?php echo esc_html__( '2.42: Admin log pagination defaults to 10 entries, filtering reads archived files, and cache flushes are recorded.', 'wp-audio-reader' ); ?><br><?php echo esc_html__( '2.42: Az admin napló alapértelmezett lapmérete 10 bejegyzés, a szűrők az archív fájlokat is feldolgozzák, és a cache ürítések naplózódnak.', 'wp-audio-reader' ); ?></li>
        <li><?php echo esc_html__( '2.42: User log telemetry captures play/pause/stop/close events with total playback time per session.', 'wp-audio-reader' ); ?><br><?php echo esc_html__( '2.42: A felhasználói napló rögzíti a lejátszás/szünet/stop/bezárás eseményeket és az összesített hallgatási időt.', 'wp-audio-reader' ); ?></li>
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
