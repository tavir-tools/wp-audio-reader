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
<pre><code>Sentence endings:
. ! ? … : ;
</code></pre>
<h3>Abbreviation replacements</h3>
<p>Use one rule per line in the format "pl. => például". These replacements expand common abbreviations before playback and prevent robotic pronunciation.</p>
<pre><code>pl. => például
etc. => et cetera
stb. => és a többi
</code></pre>
<h3>Regex filters</h3>
<p>Advanced clean-up uses the syntax "/pattern/ => replacement". Example: "/km\/h/ => kilometers per hour" converts speed abbreviations, while "/(\d{4})\.(\d{2})\.(\d{2})/ => $1-$2-$3" rewrites dates from 2024.01.20 to 2024-01-20.</p>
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
    <p>Decimals stay within the same sentence. The ending list should contain punctuation only, not numbers.</p>
    <pre><code>Input text:
The report lists 3.3 km. The narrator should keep it as one sentence.

Recommended rule:
. ! ? … : ;
</code></pre>
    <h4>Abbreviation replacement samples</h4>
    <p>Expand frequent short forms so the spoken output sounds natural.</p>
    <pre><code>pl. => például
kb. => körülbelül
stb. => és a többi
etc. => et cetera
</code></pre>
    <h4>Regex filters explained</h4>
    <p>Escape literal dots with <code>\.</code>; otherwise the dot matches any character. Always wrap the pattern with forward slashes.</p>
    <pre><code>/etc\. => et cetera   (wrong: /etc./ would match "etca")
/Dr\. => Doctor
/km\/h/ => kilometers per hour
</code></pre>
    <h4>Exclude selector ideas</h4>
    <p>Remove clutter like sidebars, related posts, or comment sections so only the article body remains.</p>
    <pre><code>.sidebar
.related-posts
#comments
aside.widget-area
</code></pre>
    <h4>Reset to defaults</h4>
    <p>Use the reset button in TTS Settings if playback breaks. The default rules restore sensible punctuation, abbreviation, and exclusion settings.</p>
    <pre><code>Sentence endings:
. ! ? … : ;

Abbreviations:
pl. => például
kb. => körülbelül
stb. => és a többi

Exclude selectors:
.ez-toc-container
.sidebar
.related-posts
#comments
</code></pre>
</section>

<section>
    <h3>Logging, security &amp; privacy</h3>
    <p>The Logs page stores separate admin and user activity. Configure the storage path, monthly retention, and manual tools under Audio Reader → Logs.</p>
    <ul>
        <li><strong>Rotation &amp; retention:</strong> set the maximum file size and months to keep. Use “Rotate now” or “Clean old logs” to run maintenance on demand.</li>
        <li><strong>Security alerts:</strong> suspicious patterns (PHP tags, script blocks, traversal, base64, unsafe regex) trigger a warning, admin notice, and optional email. The rate limit prevents mail floods.</li>
        <li><strong>Privacy:</strong> enable IP anonymization and redact sensitive query parameters (for example <code>token</code> or <code>key</code>) from logged URLs.</li>
        <li><strong>Viewer &amp; downloads:</strong> filter the last 500 lines by level or month, download full files, and delete months you no longer need.</li>
    </ul>
    <p>Use the “Test email alert” button to verify that notifications reach the configured recipients.</p>
</section>

<section class="war-logs-summary">
    <h3>Logging system (since 2.41)</h3>
    <p>Admin and listener activity is written to monthly files (<code>admin-YYYY-MM.log</code>, <code>user-YYYY-MM.log</code>). The user log now records player interactions triggered on the frontend.</p>
    <ul>
        <li><strong>Separate streams:</strong> admin actions (saving settings, changing paths, clearing files) stay in <code>admin.log</code>, while play, pause, volume, speed, toggle, and chapter skip events go to <code>user.log</code>.</li>
        <li><strong>Collected fields:</strong> each entry stores the UTC timestamp, anonymized IP (hash), user role label (guest / subscriber / admin), player ID, event type, and optional value such as the new playback speed.</li>
        <li><strong>Rotation &amp; retention:</strong> logs rotate per month and honour the retention window (default 2 months). Size limits trigger a red banner, an admin.log warning, and—if enabled—an email to the site owner.</li>
        <li><strong>Security:</strong> the plugin protects the directory with <code>.htaccess</code> and <code>index.php</code>, validates absolute paths, blocks traversal attempts, and emails the admin about suspicious injection tries.</li>
    </ul>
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
<p>Egy sor = egy szabály, például: "pl. => például". A bővítések a felolvasás előtt cserélik le a rövidítéseket, így természetesebb lesz a hang.</p>
<pre><code>pl. => például
stb. => és a többi
kb. => körülbelül
etc. => et cetera
</code></pre>
<h3>Kizárandó szelektorok</h3>
<p>Adj meg CSS szelektorokat (vesszővel vagy új sorral elválasztva), amelyeket a rendszer eltávolít a klónozott cikkből felolvasás előtt. Tipikus példák: navigációs menü, oldalsáv, kapcsolódó cikkek vagy tartalomjegyzék.</p>
<pre><code>.sidebar
.related-posts
#comments
nav.site-navigation
</code></pre>
<h3>Regex szűrők</h3>
<p>Haladó tisztítás a "/pattern/ => csere" formátummal. Példa: "/km\/h/ => kilométer per óra" az egységeket írja át, míg "/(\d{4})\.(\d{2})\.(\d{2})/ => $1-$2-$3" a 2024.01.20 dátumot alakítja 2024-01-20 formára.</p>
<section>
    <h3>Példák és magyarázatok</h3>
    <p>Ezek a minták segítenek az első beállításoknál, és megmutatják, hogyan kerüld el a tipikus hibákat.</p>
    <h4>Mondatbontás lépésről lépésre</h4>
    <p>A tizedes pont nem mondatzáró. Csak az írásjeleket sorold fel, a számok maradjanak ki.</p>
    <pre><code>Szövegrész:
Az eredmény 3.3 volt. A felolvasás ne törje ketté.

Javasolt szabály:
. ! ? … : ;
</code></pre>
    <h4>Rövidítések kibővítése</h4>
    <p>Így hangzik természetesen a felolvasás, mert a rövidítések teljes szavakká alakulnak.</p>
    <pre><code>pl. => például
stb. => és a többi
kb. => körülbelül
etc. => et cetera
</code></pre>
    <h4>Regex magyarázat</h4>
    <p>A <code>\.</code> szakasz a pontot szó szerint keresi. Ha kihagyod a backslash-t, a pont bármilyen karakterre illeszkedik.</p>
    <pre><code>/etc\. => et cetera   (a /etc./ túl tág találat lenne)
/Dr\. => Doctor
/km\/h/ => kilométer per óra
</code></pre>
    <h4>Kizárandó elemek</h4>
    <p>Távolítsd el az oldalsávot, kapcsolódó cikkeket vagy a hozzászólásokat, hogy a fő tartalom maradjon.</p>
    <pre><code>.sidebar
    .related-posts
    #comments
    aside.widget-area
    </code></pre>
    <h4>Visszaállítás alapértékekre</h4>
    <p>Ha a felolvasás hibás lesz, használd a TTS Settings oldalon a reset gombot. Az alapbeállítások biztonságos kiindulópontot adnak.</p>
    <pre><code>Mondatvégek:
    . ! ? … : ;
    
    Rövidítések:
    pl. => például
    kb. => körülbelül
    stb. => és a többi
    
    Kizárások:
    .ez-toc-container
    .sidebar
    .related-posts
    #comments
    </code></pre>
</section>

<section>
    <h3>Naplózás, biztonság és adatvédelem</h3>
    <p>A Logs oldal külön admin és felhasználói naplókat kezel. Itt állítható a tárolási útvonal, a havi megőrzés és a kézi karbantartás.</p>
    <ul>
        <li><strong>Rotáció és megőrzés:</strong> add meg a maximális fájlméretet és a megőrzési hónapok számát. A „Rotate now” és „Clean old logs” gomb azonnali karbantartást indít.</li>
        <li><strong>Biztonsági riasztások:</strong> gyanús minták (PHP tagek, script blokkok, könyvtárbejárás, base64, veszélyes regex) figyelmeztetést, piros admin értesítést és – ha engedélyezett – e-mailt küldenek. A riasztás limit megakadályozza a levélszemetet.</li>
        <li><strong>Adatvédelem:</strong> kapcsold be az IP anonimizálást és a kényes lekérdezési paraméterek (például <code>token</code> vagy <code>key</code>) maszkolását a naplókban.</li>
        <li><strong>Nézegető és letöltés:</strong> szűrd az utolsó 500 sort szint vagy hónap szerint, töltsd le a teljes fájlokat, és töröld a már felesleges hónapokat.</li>
    </ul>
    <p>A „Test email alert” gombbal ellenőrizheted, hogy a riasztások eljutnak-e a megadott címekre.</p>
</section>

<section class="war-logs-summary">
    <h3>Napló rendszer (2.41-től)</h3>
    <p>Az adminisztrációs és a hallgatói események havi fájlokba kerülnek (<code>admin-ÉÉÉÉ-HH.log</code>, <code>user-ÉÉÉÉ-HH.log</code>). A felhasználói napló mostantól rögzíti a lejátszó minden gombnyomását a frontendről.</p>
    <ul>
        <li><strong>Külön adatfolyamok:</strong> az admin műveletek (beállítás mentése, útvonal módosítása, napló törlése) az <code>admin.log</code> fájlban maradnak, míg a play/pause, hangerő, sebesség, módváltás és fejezetléptetés események a <code>user.log</code>-ba kerülnek.</li>
        <li><strong>Rögzített mezők:</strong> minden sor tartalmazza az UTC időbélyeget, az anonimizált IP hash értéket, a szerepkör címkét (vendég / előfizető / admin), a lejátszó azonosítóját, az esemény típusát és – ha van – az új értéket (például 1.25× sebesség).</li>
        <li><strong>Rotáció és megőrzés:</strong> a naplók havonta váltanak és betartják a megőrzési ablakot (alapértelmezés 2 hónap). A méretlimit túllépése piros figyelmeztetést, admin.log bejegyzést és – ha engedélyezed – e-mailt küld a webhely tulajdonosának.</li>
        <li><strong>Biztonság:</strong> a bővítmény <code>.htaccess</code> és <code>index.php</code> fájlokkal védi a könyvtárat, csak abszolút útvonalat fogad el, blokkolja a könyvtárbejárási kísérleteket, és e-mailt küld a gyanús próbálkozásokról.</li>
    </ul>
</section>
HTML;

    ?>
    <div class="wrap">
        <h1><?php echo esc_html__( 'Audio Reader – Help', 'wp-audio-reader' ); ?></h1>

        <div class="notice notice-error" style="border-left-color:#d63638;">
            <p><strong><?php echo esc_html__( '⚠ Invalid regex or exclude selector may break playback. Reset to defaults if broken.', 'wp-audio-reader' ); ?></strong></p>
        </div>

        <div class="wp-audio-reader-help-columns" style="display:flex;gap:2rem;flex-wrap:wrap;align-items:flex-start;">
            <div id="help-en" class="wp-audio-reader-help-column" style="flex:1 1 320px;max-width:50%;min-width:320px;">
                <h2><?php echo esc_html__( 'English', 'wp-audio-reader' ); ?></h2>
                <?php echo wp_kses_post( $help_en ); ?>
            </div>
            <div id="help-hu" class="wp-audio-reader-help-column" style="flex:1 1 320px;max-width:50%;min-width:320px;">
                <h2><?php echo esc_html__( 'Magyar', 'wp-audio-reader' ); ?></h2>
                <?php echo wp_kses_post( $help_hu ); ?>
            </div>
        </div>
    </div>
    <?php
}
