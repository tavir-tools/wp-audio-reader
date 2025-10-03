<?php
/*
 * Admin – Help
 * Version: 0.7
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function wp_audio_reader_render_help_page() {
    $help_en = <<<'HTML'
<p>Configure the Text-to-Speech (TTS) rules under Audio Reader → TTS Settings. Each textarea accepts one entry per line and falls back to safe defaults when left empty.</p>
<h3>Sentence segmentation rules</h3>
<p>List the punctuation marks that end a sentence (for example: . ! ? … : ;). Separate them with spaces or commas. Numbers such as 3.3 or 12.5 stay together, so the decimal point is not treated as a sentence break.</p>
<pre><code>Sentence endings:
. ! ? … : ;
</code></pre>
<h3>Abbreviation replacements</h3>
<p>Use one rule per line in the format "pl. =&gt; például". These replacements expand common abbreviations before playback and prevent robotic pronunciation.</p>
<pre><code>pl. =&gt; például
etc. =&gt; et cetera
stb. =&gt; és a többi
</code></pre>
<h3>Regex filters</h3>
<p>Advanced clean-up uses the syntax "/pattern/ =&gt; replacement". Example: "/km\/h/ =&gt; kilometers per hour" converts speed abbreviations, while "/(\d{4})\.(\d{2})\.(\d{2})/ =&gt; $1-$2-$3" rewrites dates from 2024.01.20 to 2024-01-20.</p>
<h3>Exclude selectors</h3>
<p>Enter CSS selectors (comma or newline separated) that should be removed from the cloned article before speech. Typical examples include navigation bars, sidebars, related post widgets, or table-of-contents blocks.</p>
<pre><code>.sidebar
.related-posts
#comments
nav.site-navigation
</code></pre>
<section>
    <h3>Examples &amp; Guidance</h3>
    <p>Follow these beginner-friendly patterns to avoid the most common mistakes when preparing content for the player.</p>
    <h4>Sentence splitting basics</h4>
    <p>Decimals stay within the same sentence. The ending list should contain punctuation only, not numbers. If you hear "3.3" read as two sentences, paste the punctuation list exactly as shown.</p>
    <pre><code>Input text:
The report lists 3.3 km. The narrator should keep it as one sentence.

Recommended rule:
. ! ? … : ;
</code></pre>
    <h4>Abbreviation replacement samples</h4>
    <p>Expand frequent short forms so the spoken output sounds natural. Enter each abbreviation exactly as it appears on the site.</p>
    <pre><code>pl. =&gt; például
kb. =&gt; körülbelül
stb. =&gt; és a többi
etc. =&gt; et cetera
</code></pre>
    <h4>Regex filters explained</h4>
    <p>Escape literal dots with <code>\.</code>; otherwise the dot matches any character. Always wrap the pattern with forward slashes and keep the <code>g</code> flag for global replacements.</p>
    <pre><code>/etc\./ =&gt; et cetera  (wrong: /etc./ would match "etca")
/Dr\.\b/ =&gt; Doctor
/km\/h/ =&gt; kilometers per hour
</code></pre>
    <h4>Exclude selector ideas</h4>
    <p>Remove clutter like sidebars, related posts, or comment sections so only the article body remains. Paste one selector per line if that feels clearer.</p>
    <pre><code>.sidebar
.related-posts
#comments
aside.widget-area
</code></pre>
    <h4>Reset to defaults</h4>
    <p>Use the reset button in TTS Settings if playback breaks. The default rules restore sensible punctuation, abbreviation, and exclusion settings so you can start over safely.</p>
    <pre><code>Sentence endings:
. ! ? … : ;

Abbreviations:
pl. =&gt; például
kb. =&gt; körülbelül
stb. =&gt; és a többi

Regex filters:
[leave blank unless you need advanced replacements]

Exclude selectors:
.ez-toc-container
.sidebar
.related-posts
#comments
</code></pre>
</section>
HTML;

    $help_hu = <<<'HTML'
<p>A TTS szabályok az Audio Reader → TTS Settings oldalon állíthatók be. A mezők soronként várják a bejegyzéseket, és üresen hagyva automatikusan a biztonságos alapértelmezésre esnek vissza.</p>
<h3>Mondatbontási szabályok</h3>
<p>Sorold fel, mely írásjelek zárják le a mondatot (például: . ! ? … : ;). Szóközzel vagy vesszővel elválasztva add meg őket. A 3.3 vagy 12.5 formátumú tizedestörtek együtt maradnak, a pont nem számít mondatzárónak.</p>
<pre><code>Mondatvégi írásjelek:
. ! ? … : ;
</code></pre>
<h3>Rövidítés bővítések</h3>
<p>Egy sor = egy szabály, például: "pl. =&gt; például". A bővítések a felolvasás előtt cserélik le a rövidítéseket, így természetesebb lesz a hang.</p>
<pre><code>pl. =&gt; például
stb. =&gt; és a többi
kb. =&gt; körülbelül
etc. =&gt; et cetera
</code></pre>
<h3>Kizárandó szelektorok</h3>
<p>Adj meg CSS szelektorokat (vesszővel vagy új sorral elválasztva), amelyeket a rendszer eltávolít a klónozott cikkből felolvasás előtt. Tipikus példák: navigációs menü, oldalsáv, kapcsolódó cikkek vagy tartalomjegyzék.</p>
<pre><code>.sidebar
.related-posts
#comments
nav.site-navigation
</code></pre>
<h3>Regex szűrők</h3>
<p>Haladó tisztítás a "/pattern/ =&gt; csere" formátummal. Példa: "/km\/h/ =&gt; kilométer per óra" az egységeket írja át, míg "/(\d{4})\.(\d{2})\.(\d{2})/ =&gt; $1-$2-$3" a 2024.01.20 dátumot alakítja 2024-01-20 formára.</p>
<section>
    <h3>Példák és magyarázatok</h3>
    <p>Ezek a minták segítenek az első beállításoknál, és megmutatják, hogyan kerüld el a tipikus hibákat.</p>
    <h4>Mondatbontás lépésről lépésre</h4>
    <p>A tizedes pont nem mondatzáró. Csak az írásjeleket sorold fel, a számok maradjanak ki. Ha a 3.3-at kettévágja a felolvasó, egészítsd ki az alábbi listát.</p>
    <pre><code>Szövegrész:
Az eredmény 3.3 volt. A felolvasás ne törje ketté.

Javasolt szabály:
. ! ? … : ;
</code></pre>
    <h4>Rövidítések kibővítése</h4>
    <p>Így hangzik természetesen a felolvasás, mert a rövidítések teljes szavakká alakulnak. Pontosan úgy írd be, ahogy az oldalon szerepel.</p>
    <pre><code>pl. =&gt; például
stb. =&gt; és a többi
kb. =&gt; körülbelül
etc. =&gt; et cetera
</code></pre>
    <h4>Regex magyarázat</h4>
    <p>A <code>\.</code> rész a pontot szó szerint keresi. Ha kihagyod a backslash-t, a pont bármilyen karakterre illeszkedik. A mintát mindig <code>/</code> jelek közé írd, és hagyd meg a <code>g</code> kapcsolót az összes találat cseréjéhez.</p>
    <pre><code>/etc\./ =&gt; et cetera  (a /etc./ túl tág találat lenne)
/Dr\.\b/ =&gt; Doktor
/km\/h/ =&gt; kilométer per óra
</code></pre>
    <h4>Kizárandó elemek</h4>
    <p>Távolítsd el az oldalsávot, kapcsolódó cikkeket vagy a hozzászólásokat, hogy a fő tartalom maradjon. Ha szeretnéd, írhatod őket külön sorba is.</p>
    <pre><code>.sidebar
.related-posts
#comments
aside.widget-area
</code></pre>
    <h4>Visszaállítás alapértékekre</h4>
    <p>Ha a felolvasás hibás lesz, használd a TTS Settings oldalon a reset gombot. Az alapbeállítások biztonságos kiindulópontot adnak, így tisztán kezdheted újra.</p>
    <pre><code>Mondatvégek:
. ! ? … : ;

Rövidítések:
pl. =&gt; például
kb. =&gt; körülbelül
stb. =&gt; és a többi

Regex szűrők:
[hagyd üresen, amíg nincs szükség haladó cserékre]

Kizárások:
.ez-toc-container
.sidebar
.related-posts
#comments
</code></pre>
</section>
HTML;

    ?>
    <div class="wrap">
        <h1><?php echo esc_html__( 'Audio Reader – Help', 'wp-audio-reader' ); ?></h1>

        <div class="notice notice-error" style="border-left-color:#d63638;">
            <p><strong><?php echo esc_html__( '⚠ Invalid regex or exclude selector may break playback. Reset to defaults if broken.', 'wp-audio-reader' ); ?></strong></p>
        </div>

        <div class="wp-audio-reader-help-columns" style="display:flex;gap:2rem;flex-wrap:nowrap;align-items:flex-start;">
            <div id="help-en" class="wp-audio-reader-help-column" style="flex:0 0 50%;max-width:50%;min-width:320px;">
                <h2><?php echo esc_html__( 'English', 'wp-audio-reader' ); ?></h2>
                <?php echo wp_kses_post( $help_en ); ?>
            </div>
            <div id="help-hu" class="wp-audio-reader-help-column" style="flex:0 0 50%;max-width:50%;min-width:320px;">
                <h2><?php echo esc_html__( 'Magyar', 'wp-audio-reader' ); ?></h2>
                <?php echo wp_kses_post( $help_hu ); ?>
            </div>
        </div>
    </div>
    <?php
}
