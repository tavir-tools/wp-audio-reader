<?php
/*
 * Admin – Help
 * Version: 0.6
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function wp_audio_reader_render_help_page() {
    $help_en = <<<'HTML'
<p>Configure the Text-to-Speech (TTS) rules under Audio Reader → TTS Settings. Each textarea accepts one entry per line and falls back to safe defaults when left empty.</p>
<h3>Sentence segmentation rules</h3>
<p>List the punctuation marks that end a sentence (for example: . ! ? … : ;). Separate them with spaces or commas. Numbers such as 3.3 or 12.5 stay together, so the decimal point is not treated as a sentence break.</p>
<h3>Abbreviation replacements</h3>
<p>Use one rule per line in the format "pl. => például". These replacements expand common abbreviations before playback, which is useful for Hungarian texts: "pl." becomes "például" and "stb." becomes "és a többi".</p>
<h3>Exclude selectors</h3>
<p>Enter CSS selectors (comma or newline separated) that should be removed from the cloned article before speech. Typical examples include navigation bars, sidebars, related post widgets, or table-of-contents blocks.</p>
<h3>Regex filters</h3>
<p>Advanced clean-up uses the syntax "/pattern/ => replacement". Example: "/km\/h/ => kilometers per hour" converts speed abbreviations, while "/(\d{4})\.(\d{2})\.(\d{2})/ => $1-$2-$3" rewrites dates from 2024.01.20 to 2024-01-20.</p>
<h3>Examples and guidance</h3>
<p>Regex (regular expressions) describe complex text patterns. Wrap the pattern in forward slashes such as "/pattern/" and link the replacement with the "=>" arrow. Test each rule slowly and roll back to defaults if anything sounds broken.</p>
<p>Escape literal dots as "\." because an unescaped dot matches any character. Invalid or unclosed patterns are skipped and noted in the debug log so playback can continue.</p>
<p>Syntax reminder: /pattern/ => replacement. Examples: /Dr\./ => Doctor keeps the title dot safe, /\d+V/ => volt expands voltages, and /km\/h/ => kilometers per hour rewrites speed units.</p>
<h4>Sentence splitting examples</h4>
<ul>
  <li>"The fox jumps. The dog sleeps." → 2 sentences</li>
  <li>"Value is 3.3 meters." → 1 sentence (the decimal point is not an ending)</li>
</ul>
<h4>Abbreviation mapping examples</h4>
<pre><code>pl. => például
kb. => körülbelül
stb. => és a többi</code></pre>
<h4>Regex mapping examples</h4>
<pre><code>/\d+V/ => volt
/km\/h/ => kilometers per hour
/etc\./ => et cetera
/Dr\./ => Doctor</code></pre>
<h4>Practical replacements</h4>
<ul>
  <li>Numbers and units: 230V → 230 volt, 120 km/h → 120 kilometers per hour</li>
  <li>Medical units: 5mg → 5 milligrams</li>
  <li>Common abbreviations: etc. → et cetera, pl. → például, stb. → és a többi</li>
</ul>
<h4>Exclude selector examples</h4>
<p>Use selectors such as .sidebar, .related-posts, #comments to remove these blocks before playback. Matching DOM elements are stripped so the narration focuses on the main article.</p>
<p>Invalid selectors or aggressive removal may hide required content. Review the page after updating the list.</p>
HTML;

    $help_hu = <<<'HTML'
<p>A TTS szabályok az Audio Reader → TTS Settings oldalon állíthatók be. A mezők soronként várják a bejegyzéseket, és üresen hagyva automatikusan a biztonságos alapértelmezésre esnek vissza.</p>
<h3>Mondatbontási szabályok</h3>
<p>Sorold fel, mely írásjelek zárják le a mondatot (például: . ! ? … : ;). Szóközzel vagy vesszővel elválasztva add meg őket. A 3.3 vagy 12.5 formátumú tizedestörtek együtt maradnak, a pont nem számít mondatzárónak.</p>
<h3>Rövidítés bővítések</h3>
<p>Egy sor = egy szabály, például: "pl. => például". A bővítések a felolvasás előtt cserélik le a rövidítéseket: a "pl." → "például", a "stb." → "és a többi".</p>
<h3>Kizárandó szelektorok</h3>
<p>Adj meg CSS szelektorokat (vesszővel vagy új sorral elválasztva), amelyeket a rendszer eltávolít a klónozott cikkből felolvasás előtt. Tipikus példák: navigációs menü, oldalsáv, kapcsolódó cikkek vagy tartalomjegyzék.</p>
<h3>Regex szűrők</h3>
<p>Haladó tisztítás a "/pattern/ => csere" formátummal. Példa: "/km\/h/ => kilométer per óra" az egységeket írja át, míg "/(\d{4})\.(\d{2})\.(\d{2})/ => $1-$2-$3" a 2024.01.20 dátumot alakítja 2024-01-20 formára.</p>
<h3>Példák és útmutató</h3>
<p>A reguláris kifejezések (regex) összetett mintákat írnak le. Mindig perjelekkel határozd meg a mintát, például "/minta/", majd a "=>" nyíllal add meg a cserét. Lépésenként tesztelj, és ha gond adódik, állítsd vissza az alapértelmezett beállításokat.</p>
<p>Ha egy pontot szó szerint szeretnél keresni, használd a "\." formát, mert az egyszerű pont bármilyen karakterrel egyezik. A hibás vagy le nem zárt minták kimaradnak, és figyelmeztetés jelenhet meg a naplóban.</p>
<p>Formátum emlékeztető: /minta/ => csere. Példák: /Dr\./ => Doctor a "Dr." rövidítést bővíti, /\d+V/ => volt a feszültségeket írja át, míg /km\/h/ => kilométer per óra a sebességmértékegységet fejti ki.</p>
<h4>Mondatbontási példák</h4>
<ul>
  <li>"The fox jumps. The dog sleeps." → 2 mondat</li>
  <li>"Value is 3.3 meters." → 1 mondat (a szám utáni pont nem lezárás)</li>
</ul>
<h4>Rövidítés példa beállítások</h4>
<pre><code>pl. => például
kb. => körülbelül
stb. => és a többi</code></pre>
<h4>Regex példa beállítások</h4>
<pre><code>/\d+V/ => volt
/km\/h/ => kilométer per óra
/etc\./ => et cetera
/Dr\./ => Doctor</code></pre>
<h4>Gyakorlati cserék</h4>
<ul>
  <li>Számok és mértékegységek: 230V → 230 volt, 120 km/h → 120 kilométer per óra</li>
  <li>Orvosi egységek: 5mg → 5 milligramm</li>
  <li>Gyakori rövidítések: stb. → és a többi, Dr. → Doctor, Mr. → Mister</li>
</ul>
<h4>Kizárandó szelektor példák</h4>
<p>Használj olyan szelektorokat, mint a .sidebar, .related-posts, #comments, hogy ezek a blokkok ne kerüljenek felolvasásra. A találó DOM elemeket a rendszer eltávolítja, így a hang a fő tartalomra koncentrál.</p>
<p>A hibás szelektorok vagy túl szigorú szabályok fontos tartalmat rejthetnek el, ezért módosítás után ellenőrizd az oldalt.</p>
HTML;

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

        <div class="wp-audio-reader-help-columns" style="display:flex;gap:2rem;flex-wrap:wrap;">
            <div id="help-en" class="wp-audio-reader-help-column" style="flex:1 1 320px;">
                <h2><?php echo esc_html__( 'English', 'wp-audio-reader' ); ?></h2>
                <?php echo wp_kses_post( $help_en ); ?>
            </div>
            <div id="help-hu" class="wp-audio-reader-help-column" style="flex:1 1 320px;">
                <h2><?php echo esc_html__( 'Magyar', 'wp-audio-reader' ); ?></h2>
                <?php echo wp_kses_post( $help_hu ); ?>
            </div>
        </div>
    </div>
    <?php
}
