<?php
/*
 * Admin – Help
 * Version: 2.34
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function wp_audio_reader_render_help_page() {
    ob_start();
    ?>
    <section id="help-en" class="wp-audio-reader-help-section" aria-labelledby="help-en-heading">
        <h2 id="help-en-heading"><?php echo esc_html__( 'English', 'wp-audio-reader' ); ?></h2>
        <p><?php echo esc_html__( 'Configure every Text-to-Speech (TTS) rule under Audio Reader → TTS Settings. Each textarea accepts one entry per line, trims empty values, and falls back to the safe defaults below whenever you leave a field blank.', 'wp-audio-reader' ); ?></p>

        <h3 id="help-en-sentence-rules"><?php echo esc_html__( 'Sentence rules', 'wp-audio-reader' ); ?></h3>
        <p><?php echo esc_html__( 'Only list punctuation marks that end a sentence. The player keeps decimals like 3.3 together, so the dot inside a number never splits the sentence.', 'wp-audio-reader' ); ?></p>
        <pre>The fox jumps. The dog sleeps.
→ 2 sentences

Value is 3.3 meters.
→ not split</pre>
        <p><?php echo esc_html__( 'Recommended default list:', 'wp-audio-reader' ); ?></p>
        <pre>. ! ? … : ;</pre>
        <p class="wp-audio-reader-back-top"><a href="#wp-audio-reader-help-top"><?php echo esc_html__( 'Back to top ↑', 'wp-audio-reader' ); ?></a></p>

        <h3 id="help-en-abbreviations"><?php echo esc_html__( 'Abbreviation replacements', 'wp-audio-reader' ); ?></h3>
        <p><?php echo esc_html__( "Write one rule per line in the format 'abbr. => replacement'. These replacements run before speech so the voice reads natural words instead of truncated letters.", 'wp-audio-reader' ); ?></p>
        <pre>etc. => et cetera
pl. => például
kb. => körülbelül
stb. => és a többi
Dr. => Doctor
Mr. => Mister</pre>
        <p class="wp-audio-reader-back-top"><a href="#wp-audio-reader-help-top"><?php echo esc_html__( 'Back to top ↑', 'wp-audio-reader' ); ?></a></p>

        <h3 id="help-en-regex"><?php echo esc_html__( 'Regex replacements', 'wp-audio-reader' ); ?></h3>
        <p><?php echo esc_html__( 'Use the format /pattern/ => replacement. Escape literal dots with \\.', 'wp-audio-reader' ); ?></p>
        <pre>/\d+V/ => volt
/\d+mg/ => milligram
/km\/h/ => kilometers per hour
/Dr\./ => Doctor</pre>
        <p><?php printf(
            esc_html__( 'Tip: %1$s needs %2$s to match the dot in %3$s exactly. Without the backslash the dot would match any trailing character.', 'wp-audio-reader' ),
            '/Dr\\./',
            '\\.',
            'Dr.'
        ); ?></p>
        <p class="wp-audio-reader-back-top"><a href="#wp-audio-reader-help-top"><?php echo esc_html__( 'Back to top ↑', 'wp-audio-reader' ); ?></a></p>

        <h3 id="help-en-exclude"><?php echo esc_html__( 'Exclude selectors', 'wp-audio-reader' ); ?></h3>
        <p><?php echo esc_html__( 'Comma- or newline-separated CSS selectors remove clutter from the cloned article before playback.', 'wp-audio-reader' ); ?></p>
        <pre>.sidebar
.related-posts
#comments</pre>
        <p class="wp-audio-reader-back-top"><a href="#wp-audio-reader-help-top"><?php echo esc_html__( 'Back to top ↑', 'wp-audio-reader' ); ?></a></p>

        <h3 id="help-en-examples"><?php echo esc_html__( 'Examples', 'wp-audio-reader' ); ?></h3>
        <p><?php echo esc_html__( 'Copy-ready snippets for the most common adjustments:', 'wp-audio-reader' ); ?></p>
        <p><strong><?php echo esc_html__( 'Sentence endings', 'wp-audio-reader' ); ?>:</strong></p>
        <pre>. ! ? … : ;</pre>
        <p><strong><?php echo esc_html__( 'Abbreviation replacements', 'wp-audio-reader' ); ?>:</strong></p>
        <pre>etc. => et cetera
pl. => például
kb. => körülbelül
stb. => és a többi
Dr. => Doctor</pre>
        <p><strong><?php echo esc_html__( 'Regex replacements', 'wp-audio-reader' ); ?>:</strong></p>
        <pre>/km\/h/ => kilometers per hour
/\d+V/ => volt
/Dr\./ => Doctor</pre>
        <p><strong><?php echo esc_html__( 'Exclude selectors', 'wp-audio-reader' ); ?>:</strong></p>
        <pre>.sidebar, .related-posts, #comments</pre>
        <p><?php echo esc_html__( 'Leave a field empty and press Reset to defaults on the TTS screen whenever playback breaks or you want to start fresh.', 'wp-audio-reader' ); ?></p>
        <p class="wp-audio-reader-back-top"><a href="#wp-audio-reader-help-top"><?php echo esc_html__( 'Back to top ↑', 'wp-audio-reader' ); ?></a></p>
    </section>
    <?php
    $help_en = ob_get_clean();

    ob_start();
    ?>
    <section id="help-hu" class="wp-audio-reader-help-section" aria-labelledby="help-hu-heading">
        <h2 id="help-hu-heading"><?php echo esc_html__( 'Magyar', 'wp-audio-reader' ); ?></h2>
        <p><?php echo esc_html__( 'A TTS szabályok az Audio Reader → TTS Settings menüpont alatt érhetők el. Minden szövegmező soronként várja a bejegyzéseket, az üres sorokat figyelmen kívül hagyja, és ha üresen hagyod a mezőt, automatikusan visszatér a biztonságos alapértékekhez.', 'wp-audio-reader' ); ?></p>

        <h3 id="help-hu-sentence-rules"><?php echo esc_html__( 'Mondatszabályok', 'wp-audio-reader' ); ?></h3>
        <p><?php echo esc_html__( 'Csak azokat az írásjeleket sorold fel, amelyek valóban mondatzárók. A tizedesek (például 3.3) együtt maradnak, a pont nem választja szét őket.', 'wp-audio-reader' ); ?></p>
        <pre>A róka ugrik. A kutya alszik.
→ 2 mondat

A mérés eredménye 3.3 méter.
→ nem vágja ketté</pre>
        <p><?php echo esc_html__( 'Ajánlott alaplista:', 'wp-audio-reader' ); ?></p>
        <pre>. ! ? … : ;</pre>
        <p class="wp-audio-reader-back-top"><a href="#wp-audio-reader-help-top"><?php echo esc_html__( 'Vissza a tetejére ↑', 'wp-audio-reader' ); ?></a></p>

        <h3 id="help-hu-abbreviations"><?php echo esc_html__( 'Rövidítések bővítése', 'wp-audio-reader' ); ?></h3>
        <p><?php echo esc_html__( "Soronként add meg a szabályokat 'rövidítés => teljes alak' formátumban. Így a felolvasó természetes szavakat mond, nem betűket.", 'wp-audio-reader' ); ?></p>
        <pre>etc. => et cetera
pl. => például
kb. => körülbelül
stb. => és a többi
Dr. => Doctor
Mr. => Mister</pre>
        <p class="wp-audio-reader-back-top"><a href="#wp-audio-reader-help-top"><?php echo esc_html__( 'Vissza a tetejére ↑', 'wp-audio-reader' ); ?></a></p>

        <h3 id="help-hu-regex"><?php echo esc_html__( 'Regex cserék', 'wp-audio-reader' ); ?></h3>
        <p><?php echo esc_html__( 'Használd a /minta/ => csere formátumot. A pontot mindig \\. -ként írd, különben bármilyen karakterre illeszkedik.', 'wp-audio-reader' ); ?></p>
        <pre>/\d+V/ => volt
/\d+mg/ => milligram
/km\/h/ => kilometers per hour
/Dr\./ => Doctor</pre>
        <p><?php printf(
            esc_html__( 'Példa: a %1$s minta pontosan a %3$s rövidítést találja meg; a pont előtti %2$s kötelező.', 'wp-audio-reader' ),
            '/Dr\\./',
            '\\',
            'Dr.'
        ); ?></p>
        <p class="wp-audio-reader-back-top"><a href="#wp-audio-reader-help-top"><?php echo esc_html__( 'Vissza a tetejére ↑', 'wp-audio-reader' ); ?></a></p>

        <h3 id="help-hu-exclude"><?php echo esc_html__( 'Kizárandó szelektorok', 'wp-audio-reader' ); ?></h3>
        <p><?php echo esc_html__( 'A vesszővel vagy új sorral elválasztott CSS szelektorok segítségével eltávolíthatod az oldalsávot és egyéb zavaró blokkokat, mielőtt a felolvasás elkezdődik.', 'wp-audio-reader' ); ?></p>
        <pre>.sidebar
.related-posts
#comments</pre>
        <p class="wp-audio-reader-back-top"><a href="#wp-audio-reader-help-top"><?php echo esc_html__( 'Vissza a tetejére ↑', 'wp-audio-reader' ); ?></a></p>

        <h3 id="help-hu-examples"><?php echo esc_html__( 'Példák', 'wp-audio-reader' ); ?></h3>
        <p><?php echo esc_html__( 'Másolható minták a leggyakoribb beállításokhoz:', 'wp-audio-reader' ); ?></p>
        <p><strong><?php echo esc_html__( 'Mondatzáró írásjelek', 'wp-audio-reader' ); ?>:</strong></p>
        <pre>. ! ? … : ;</pre>
        <p><strong><?php echo esc_html__( 'Rövidítés bővítések', 'wp-audio-reader' ); ?>:</strong></p>
        <pre>etc. => et cetera
pl. => például
kb. => körülbelül
stb. => és a többi
Dr. => Doctor</pre>
        <p><strong><?php echo esc_html__( 'Regex cserék', 'wp-audio-reader' ); ?>:</strong></p>
        <pre>/km\/h/ => kilometers per hour
/\d+V/ => volt
/Dr\./ => Doctor</pre>
        <p><strong><?php echo esc_html__( 'Kizárások', 'wp-audio-reader' ); ?>:</strong></p>
        <pre>.sidebar, .related-posts, #comments</pre>
        <p><?php echo esc_html__( 'Ha bármi elromlik, hagyd üresen a mezőket, majd nyomd meg a Reset to defaults gombot a TTS képernyőn.', 'wp-audio-reader' ); ?></p>
        <p class="wp-audio-reader-back-top"><a href="#wp-audio-reader-help-top"><?php echo esc_html__( 'Vissza a tetejére ↑', 'wp-audio-reader' ); ?></a></p>
    </section>
    <?php
    $help_hu = ob_get_clean();

    ?>
    <div class="wrap">
        <h1><?php echo esc_html__( 'Audio Reader – Help', 'wp-audio-reader' ); ?></h1>

        <div id="wp-audio-reader-help-top" class="wp-audio-reader-help-top"></div>
        <style>
            .wp-audio-reader-help-warning { border: 1px solid #b32d2e; border-left-width: 4px; background: #fef2f2; position: relative; padding-right: 38px; }
            .wp-audio-reader-help-warning p { margin: 0.5em 0; }
            .wp-audio-reader-help-warning .notice-dismiss { position: absolute; top: 8px; right: 8px; }
            .wp-audio-reader-help-warning .notice-dismiss:before { color: #7d1d1f; }
            .wp-audio-reader-back-top { margin: 1em 0; text-align: right; }
            .wp-audio-reader-back-top a { text-decoration: none; }
        </style>
        <nav class="wp-audio-reader-help-nav" aria-label="<?php echo esc_attr__( 'Help section shortcuts', 'wp-audio-reader' ); ?>">
            <a href="#help-en"><?php echo esc_html__( '[English]', 'wp-audio-reader' ); ?></a> |
            <a href="#help-hu"><?php echo esc_html__( '[Magyar]', 'wp-audio-reader' ); ?></a>
        </nav>

        <div class="notice notice-error is-dismissible wp-audio-reader-help-warning" role="alert" aria-live="assertive">
            <p><strong><?php echo esc_html__( '⚠ Incorrect regex or selector may break playback. Use Reset to defaults if broken.', 'wp-audio-reader' ); ?></strong></p>
            <p><strong><?php echo esc_html__( '⚠ Hibás regex vagy szelektor tönkreteheti a lejátszást. Ha gond van, kattints a Reset to defaults gombra.', 'wp-audio-reader' ); ?></strong></p>
            <button type="button" class="notice-dismiss" aria-label="<?php echo esc_attr__( 'Dismiss this notice.', 'wp-audio-reader' ); ?>">
                <span class="screen-reader-text"><?php echo esc_html__( 'Dismiss this notice.', 'wp-audio-reader' ); ?></span>
            </button>
        </div>

        <div class="wp-audio-reader-help-sections">
            <?php echo wp_kses_post( $help_en ); ?>
            <?php echo wp_kses_post( $help_hu ); ?>
        </div>
    </div>
    <?php
}
