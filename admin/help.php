<?php
/*
 * Admin – Help
 * Version: 0.7
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function wp_audio_reader_render_help_page() {
    $help_en = <<<'HTML'
<section id="help-en" class="wp-audio-reader-help-section">
    <h2>English</h2>
    <p>Configure every Text-to-Speech (TTS) rule under <strong>Audio Reader → TTS Settings</strong>. Each textarea accepts one entry per line, trims empty values, and falls back to the safe defaults shown below whenever you leave a field blank.</p>
    <div class="notice notice-warning" role="alert" aria-live="assertive">
        <p><strong>⚠ Incorrect regex or selector may break playback. Use Reset to defaults if broken.</strong></p>
    </div>
    <h3>Sentence segmentation</h3>
    <p>Only list punctuation marks that end a sentence. The player keeps decimals like <code>3.3</code> together, so the dot inside a number never splits the sentence.</p>
    <pre><code>The fox jumps. The dog sleeps.
→ 2 sentences

Value is 3.3 meters.
→ not split</code></pre>
    <p>Recommended default list:</p>
    <pre><code>. ! ? … : ;</code></pre>
    <h3>Abbreviation replacements</h3>
    <p>Write one rule per line in the format <code>abbr. =&gt; replacement</code>. These replacements run before speech so the voice reads natural words instead of truncated letters.</p>
    <pre><code>etc. =&gt; et cetera
pl. =&gt; például
kb. =&gt; körülbelül
stb. =&gt; és a többi
Dr. =&gt; Doctor
Mr. =&gt; Mister</code></pre>
    <h3>Regex replacements</h3>
    <p>Use the format <code>/pattern/ =&gt; replacement</code>. Escape literal dots with <code>\.</code> because an unescaped dot matches any character. Keep the <code>g</code> flag so every match is replaced.</p>
    <pre><code>/\d+V/ =&gt; volt
/\d+mg/ =&gt; milligram
/km\/h/ =&gt; kilometers per hour
/Dr\./ =&gt; Doctor</code></pre>
    <p>Tip: <code>/Dr\./</code> needs <code>\.</code> to match the dot in <code>Dr.</code> exactly. Without the backslash the dot would match any trailing character.</p>
    <h3>Exclude selectors</h3>
    <p>Comma- or newline-separated CSS selectors remove clutter from the cloned article before playback. Start with the defaults and add site-specific widgets if necessary.</p>
    <pre><code>.sidebar
.related-posts
#comments</code></pre>
    <p>Leave fields empty and press <strong>Reset to defaults</strong> on the TTS screen whenever playback breaks or you want to start fresh.</p>
    <p class="wp-audio-reader-back-top"><a href="#wp-audio-reader-help-top">Back to top ↑</a></p>
</section>
HTML;

    $help_hu = <<<'HTML'
<section id="help-hu" class="wp-audio-reader-help-section">
    <h2>Magyar</h2>
    <p>A TTS szabályok az <strong>Audio Reader → TTS Settings</strong> menüpont alatt érhetők el. Minden szövegmező soronként várja a bejegyzéseket, az üres sorokat figyelmen kívül hagyja, és ha üresen hagyod a mezőt, automatikusan visszatér a biztonságos alapértékekhez.</p>
    <div class="notice notice-warning" role="alert" aria-live="assertive">
        <p><strong>⚠ Hibás regex vagy szelektor tönkreteheti a lejátszást. Ha gond van, kattints a Reset to defaults gombra.</strong></p>
    </div>
    <h3>Mondatbontás</h3>
    <p>Csak azokat az írásjeleket sorold fel, amelyek valóban mondatzárók. A tizedesek (például <code>3.3</code>) együtt maradnak, a pont nem választja szét őket.</p>
    <pre><code>A róka ugrik. A kutya alszik.
→ 2 mondat

A mérés eredménye 3.3 méter.
→ nem vágja ketté</code></pre>
    <p>Ajánlott alaplista:</p>
    <pre><code>. ! ? … : ;</code></pre>
    <h3>Rövidítések bővítése</h3>
    <p>Soronként add meg a szabályokat <code>rövidítés =&gt; teljes alak</code> formátumban. Így a felolvasó természetes szavakat mond, nem betűket.</p>
    <pre><code>etc. =&gt; et cetera
pl. =&gt; például
kb. =&gt; körülbelül
stb. =&gt; és a többi
Dr. =&gt; Doctor
Mr. =&gt; Mister</code></pre>
    <h3>Regex cserék</h3>
    <p>Használd a <code>/minta/ =&gt; csere</code> formátumot. A pontot mindig <code>\.</code>-ként írd, különben bármilyen karakterre illeszkedik. A <code>g</code> kapcsoló gondoskodik róla, hogy minden találat kicserélődjön.</p>
    <pre><code>/\d+V/ =&gt; volt
/\d+mg/ =&gt; milligram
/km\/h/ =&gt; kilometers per hour
/Dr\./ =&gt; Doctor</code></pre>
    <p>Példa: a <code>/Dr\./</code> minta pontosan a <code>Dr.</code> rövidítést találja meg; a pont előtti backslash szükséges.</p>
    <h3>Kizárandó szelektorok</h3>
    <p>A vesszővel vagy új sorral elválasztott CSS szelektorok segítségével eltávolíthatod az oldalsávot és egyéb zavaró blokkokat, mielőtt a felolvasás elkezdődik.</p>
    <pre><code>.oldalsáv
.kapcsolodo-cikkek
#hozzaszolasok</code></pre>
    <p>Ha bármi elromlik, töröld a mezők tartalmát és használd a <strong>Reset to defaults</strong> gombot a TTS beállításoknál.</p>
    <p class="wp-audio-reader-back-top"><a href="#wp-audio-reader-help-top">Vissza a tetejére ↑</a></p>
</section>
HTML;

    ?>
    <div class="wrap">
        <h1><?php echo esc_html__( 'Audio Reader – Help', 'wp-audio-reader' ); ?></h1>

        <div id="wp-audio-reader-help-top" class="wp-audio-reader-help-top"></div>
        <nav class="wp-audio-reader-help-nav" aria-label="<?php echo esc_attr__( 'Help section shortcuts', 'wp-audio-reader' ); ?>">
            <a href="#help-en">[English]</a> |
            <a href="#help-hu">[Magyar]</a>
        </nav>

        <div class="wp-audio-reader-help-sections">
            <?php echo wp_kses_post( $help_en ); ?>
            <?php echo wp_kses_post( $help_hu ); ?>
        </div>
    </div>
    <?php
}
