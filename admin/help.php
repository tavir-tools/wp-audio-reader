<?php
/*
 * Admin – Help
 * Version: 0.6
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function wp_audio_reader_render_help_page() {
    ?>
    <div class="wrap">
        <h1><?php echo esc_html__( 'Audio Reader – Help', 'wp-audio-reader' ); ?></h1>

        <ul class="subsubsub" style="margin-bottom:1.5em;">
            <li><a href="#help-en"><?php echo esc_html__( 'English', 'wp-audio-reader' ); ?></a> |</li>
            <li><a href="#help-hu"><?php echo esc_html__( 'Magyar', 'wp-audio-reader' ); ?></a></li>
        </ul>

        <div class="notice notice-error" style="border-left-color:#d63638;">
            <p><strong><?php echo esc_html__( '⚠ Invalid regex or exclude selector may break playback. Reset to defaults if broken.', 'wp-audio-reader' ); ?></strong></p>
        </div>

        <div id="help-en" style="margin-top:2em;">
            <h2><?php echo esc_html__( 'English', 'wp-audio-reader' ); ?></h2>
            <p><?php echo esc_html__( 'Configure the Text-to-Speech (TTS) rules under Audio Reader → TTS Settings. Each textarea accepts one entry per line and falls back to safe defaults when left empty.', 'wp-audio-reader' ); ?></p>

            <h3><?php echo esc_html__( 'Sentence segmentation rules', 'wp-audio-reader' ); ?></h3>
            <p><?php echo esc_html__( 'List the punctuation marks that end a sentence (for example: . ! ? … : ;). Separate them with spaces or commas. Numbers such as 3.3 or 12.5 stay together, so the decimal point is not treated as a sentence break.', 'wp-audio-reader' ); ?></p>

            <h3><?php echo esc_html__( 'Abbreviation replacements', 'wp-audio-reader' ); ?></h3>
            <p><?php echo esc_html__( 'Use one rule per line in the format "pl. => például". These replacements expand common abbreviations before playback, which is useful for Hungarian texts: e.g. "pl." becomes "például" and "stb." becomes "és a többi".', 'wp-audio-reader' ); ?></p>

            <h3><?php echo esc_html__( 'Exclude selectors', 'wp-audio-reader' ); ?></h3>
            <p><?php echo esc_html__( 'Enter CSS selectors (comma or newline separated) that should be removed from the cloned article before speech. Typical examples include navigation bars, sidebars, related post widgets, or table-of-contents blocks.', 'wp-audio-reader' ); ?></p>

            <h3><?php echo esc_html__( 'Regex filters', 'wp-audio-reader' ); ?></h3>
            <p><?php echo esc_html__( 'Advanced clean-up uses the syntax "/pattern/ => replacement". Example: "/km\\/h/ => kilometers per hour" converts speed abbreviations, while "/(\\d{4})\\.(\\d{2})\\.(\\d{2})/ => $1-$2-$3" rewrites dates from 2024.01.20 to 2024-01-20.', 'wp-audio-reader' ); ?></p>

            <h3><?php echo esc_html__( 'Examples and Guidance', 'wp-audio-reader' ); ?></h3>
            <p><?php echo esc_html__( 'Regex (regular expressions) describe complex text patterns. Wrap the pattern in forward slashes such as "/pattern/" and link the replacement with the "=>" arrow. Test each rule slowly and roll back to defaults if anything sounds broken.', 'wp-audio-reader' ); ?></p>
            <p><?php echo esc_html__( 'Escape literal dots as "\." because an unescaped dot matches any character. Invalid or unclosed patterns are skipped and noted in the debug log so playback can continue.', 'wp-audio-reader' ); ?></p>
            <p><?php echo esc_html__( 'Syntax reminder: /pattern/ => replacement. Examples: /Dr\./ => Doctor keeps the title dot safe, /\d+V/ => volt expands voltages, and /km\/h/ => kilometers per hour rewrites speed units.', 'wp-audio-reader' ); ?></p>

            <h4><?php echo esc_html__( 'Sentence splitting examples', 'wp-audio-reader' ); ?></h4>
            <ul>
                <li><?php echo esc_html__( '"The fox jumps. The dog sleeps." → 2 sentences', 'wp-audio-reader' ); ?></li>
                <li><?php echo esc_html__( '"Value is 3.3 meters." → 1 sentence (dot after number is not end)', 'wp-audio-reader' ); ?></li>
            </ul>

            <h4><?php echo esc_html__( 'Abbreviation mapping examples', 'wp-audio-reader' ); ?></h4>
            <pre><code><?php echo esc_html__( "pl. => például\nkb. => körülbelül\nstb. => és a többi", 'wp-audio-reader' ); ?></code></pre>

            <h4><?php echo esc_html__( 'Regex mapping examples', 'wp-audio-reader' ); ?></h4>
            <pre><code><?php echo esc_html__( "/\\d+V/ => volt\n/km\/h/ => kilometers per hour\n/etc\./ => et cetera\n/Dr\\./ => Doctor", 'wp-audio-reader' ); ?></code></pre>

            <h4><?php echo esc_html__( 'Practical replacements', 'wp-audio-reader' ); ?></h4>
            <ul>
                <li><?php echo esc_html__( 'Numbers and units: 230V → 230 volt, 120 km/h → 120 kilometers per hour', 'wp-audio-reader' ); ?></li>
                <li><?php echo esc_html__( 'Medical units: 5mg → 5 milligrams', 'wp-audio-reader' ); ?></li>
                <li><?php echo esc_html__( 'Common abbreviations: etc. → et cetera, pl. → például, stb. → és a többi, Dr. → Doctor', 'wp-audio-reader' ); ?></li>
            </ul>

            <h4><?php echo esc_html__( 'Exclude selector examples', 'wp-audio-reader' ); ?></h4>
            <p><?php echo esc_html__( 'Use selectors such as .sidebar, .related-posts, #comments to remove these blocks before playback. Matching DOM elements are stripped so the narration focuses on the main article.', 'wp-audio-reader' ); ?></p>
            <p><?php echo esc_html__( 'Invalid selectors or aggressive removal may hide required content. Review the page after updating the list.', 'wp-audio-reader' ); ?></p>
        </div>

        <div id="help-hu" style="margin-top:2em;">
            <h2><?php echo esc_html__( 'Magyar', 'wp-audio-reader' ); ?></h2>
            <p><?php echo esc_html__( 'A TTS szabályok az Audio Reader → TTS Settings oldalon állíthatók be. A mezők soronként várják a bejegyzéseket, és üresen hagyva automatikusan a biztonságos alapértelmezésre esnek vissza.', 'wp-audio-reader' ); ?></p>

            <h3><?php echo esc_html__( 'Mondatbontási szabályok', 'wp-audio-reader' ); ?></h3>
            <p><?php echo esc_html__( 'Sorold fel, mely írásjelek zárják le a mondatot (például: . ! ? … : ;). Szóközzel vagy vesszővel elválasztva add meg őket. A 3.3 vagy 12.5 formátumú tizedestörtek együtt maradnak, a pont nem számít mondatzárónak.', 'wp-audio-reader' ); ?></p>

            <h3><?php echo esc_html__( 'Rövidítés bővítések', 'wp-audio-reader' ); ?></h3>
            <p><?php echo esc_html__( 'Egy sor = egy szabály, például: "pl. => például". A bővítések a felolvasás előtt cserélik le a rövidítéseket: a "pl." → "például", a "stb." → "és a többi".', 'wp-audio-reader' ); ?></p>

            <h3><?php echo esc_html__( 'Kizárandó szelektorok', 'wp-audio-reader' ); ?></h3>
            <p><?php echo esc_html__( 'Adj meg CSS szelektorokat (vesszővel vagy új sorral elválasztva), amelyeket a rendszer eltávolít a klónozott cikkből felolvasás előtt. Tipikus példák: navigációs menü, oldalsáv, kapcsolódó cikkek vagy tartalomjegyzék.', 'wp-audio-reader' ); ?></p>

            <h3><?php echo esc_html__( 'Regex szűrők', 'wp-audio-reader' ); ?></h3>
            <p><?php echo esc_html__( 'Haladó tisztítás a "/pattern/ => csere" formátummal. Példa: "/km\\/h/ => kilométer per óra" az egységeket írja át, míg "/(\\d{4})\\.(\\d{2})\\.(\\d{2})/ => $1-$2-$3" a 2024.01.20 dátumot alakítja 2024-01-20 formára.', 'wp-audio-reader' ); ?></p>

            <h3><?php echo esc_html__( 'Példák és útmutató', 'wp-audio-reader' ); ?></h3>
            <p><?php echo esc_html__( 'A reguláris kifejezések (regex) összetett mintákat írnak le. Mindig perjelekkel határozd meg a mintát, például "/minta/", majd a "=>" nyíllal add meg a cserét. Lépésenként tesztelj, és ha gond adódik, állítsd vissza az alapértelmezett beállításokat.', 'wp-audio-reader' ); ?></p>
            <p><?php echo esc_html__( 'Ha egy pontot szó szerint szeretnél keresni, használd a "\." formát, mert az egyszerű pont bármilyen karakterrel egyezik. A hibás vagy le nem zárt minták kimaradnak, és figyelmeztetés jelenhet meg a naplóban.', 'wp-audio-reader' ); ?></p>
            <p><?php echo esc_html__( 'Formátum emlékeztető: /minta/ => csere. Példák: /Dr\./ => Doctor a "Dr." rövidítést bővíti, /\d+V/ => volt a feszültségeket írja át, míg /km\/h/ => kilométer per óra a sebességmértékegységet fejti ki.', 'wp-audio-reader' ); ?></p>

            <h4><?php echo esc_html__( 'Mondatbontási példák', 'wp-audio-reader' ); ?></h4>
            <ul>
                <li><?php echo esc_html__( '"The fox jumps. The dog sleeps." → 2 mondat', 'wp-audio-reader' ); ?></li>
                <li><?php echo esc_html__( '"Value is 3.3 meters." → 1 mondat (a szám utáni pont nem lezárás)', 'wp-audio-reader' ); ?></li>
            </ul>

            <h4><?php echo esc_html__( 'Rövidítés példa beállítások', 'wp-audio-reader' ); ?></h4>
            <pre><code><?php echo esc_html__( "pl. => például\nkb. => körülbelül\nstb. => és a többi", 'wp-audio-reader' ); ?></code></pre>

            <h4><?php echo esc_html__( 'Regex példa beállítások', 'wp-audio-reader' ); ?></h4>
            <pre><code><?php echo esc_html__( "/\\d+V/ => volt\n/km\/h/ => kilométer per óra\n/etc\./ => et cetera\n/Dr\\./ => Doctor", 'wp-audio-reader' ); ?></code></pre>

            <h4><?php echo esc_html__( 'Gyakorlati cserék', 'wp-audio-reader' ); ?></h4>
            <ul>
                <li><?php echo esc_html__( 'Számok és mértékegységek: 230V → 230 volt, 120 km/h → 120 kilométer per óra', 'wp-audio-reader' ); ?></li>
                <li><?php echo esc_html__( 'Orvosi egységek: 5mg → 5 milligramm', 'wp-audio-reader' ); ?></li>
                <li><?php echo esc_html__( 'Gyakori rövidítések: stb. → és a többi, Dr. → Doctor, Mr. → Mister', 'wp-audio-reader' ); ?></li>
            </ul>

            <h4><?php echo esc_html__( 'Kizárandó szelektor példák', 'wp-audio-reader' ); ?></h4>
            <p><?php echo esc_html__( 'Használj olyan szelektorokat, mint a .sidebar, .related-posts, #comments, hogy ezek a blokkok ne kerüljenek felolvasásra. A találó DOM elemeket a rendszer eltávolítja, így a hang a fő tartalomra koncentrál.', 'wp-audio-reader' ); ?></p>
            <p><?php echo esc_html__( 'A hibás szelektorok vagy túl szigorú szabályok fontos tartalmat rejthetnek el, ezért módosítás után ellenőrizd az oldalt.', 'wp-audio-reader' ); ?></p>
        </div>
    </div>
    <?php
}
