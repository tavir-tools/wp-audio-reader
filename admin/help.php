<?php
/*
 * Admin – Help
 * Version: 2.49.r3
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function wp_audio_reader_render_help_page() {
    $regex_example_lines = wp_audio_reader_get_default_regex_example_lines();
    $regex_examples_text = implode( "\n", $regex_example_lines );
    ob_start();
    ?>
    <section id="english" class="wp-audio-reader-help-section" aria-labelledby="english-heading">
        <h2 id="english-heading"><?php echo esc_html__( 'English', 'wp-audio-reader' ); ?></h2>
        <p><?php echo esc_html__( 'Configure every Text-to-Speech (TTS) rule under Audio Reader → TTS Settings. Each textarea accepts one entry per line, trims empty rows, and the Reset to defaults button restores the safe presets whenever experiments misbehave.', 'wp-audio-reader' ); ?></p>
        <p><?php echo esc_html__( 'Save small edits frequently and keep a copy of your favourite rules locally so you can roll back quickly.', 'wp-audio-reader' ); ?></p>

        <h3 id="help-en-sentence"><?php echo esc_html__( 'Sentence splitting', 'wp-audio-reader' ); ?></h3>
        <p><?php echo esc_html__( 'List only punctuation that should end a sentence. The parser automatically removes duplicates and keeps decimals such as 3.3 or 12.5% intact, so dots inside numbers never split the text.', 'wp-audio-reader' ); ?></p>
        <pre class="wp-audio-reader-help-sample"><code><?php echo esc_html__( "Original: The fox jumps. The dog sleeps.\nResult: 2 sentences\n\nOriginal: Value is 3.3 meters.\nResult: stays one sentence", 'wp-audio-reader' ); ?></code></pre>
        <p><?php echo esc_html__( 'Recommended baseline list (copy into the Sentence segmentation field when unsure):', 'wp-audio-reader' ); ?></p>
        <pre class="wp-audio-reader-help-sample"><code>. ! ? … : ;</code></pre>
        <p class="wp-audio-reader-back-top"><a href="#wp-audio-reader-help-top"><?php echo esc_html__( 'Back to top ↑', 'wp-audio-reader' ); ?></a></p>

        <h3 id="help-en-abbreviations"><?php echo esc_html__( 'Abbreviation replacements', 'wp-audio-reader' ); ?></h3>
        <p><?php echo esc_html__( "Write one rule per line using the format 'abbr. => replacement'. The engine normalises whitespace around the arrow, so 'Dr.=>Doctor' and 'Dr. => Doctor' behave the same.", 'wp-audio-reader' ); ?></p>
        <p><?php echo esc_html__( 'Rules run before playback so the voice reads the expanded text instead of spelling letters. Use full words, keep accents, and add only the abbreviations you actually publish.', 'wp-audio-reader' ); ?></p>
        <pre class="wp-audio-reader-help-sample"><code><?php echo esc_html( implode( "\n", array(
            __( 'etc. => et cetera', 'wp-audio-reader' ),
            __( 'pl. => for example', 'wp-audio-reader' ),
            __( 'kb. => approximately', 'wp-audio-reader' ),
            __( 'stb. => and so on', 'wp-audio-reader' ),
            __( 'Dr. => Doctor', 'wp-audio-reader' ),
            __( 'Mr. => Mister', 'wp-audio-reader' )
        ) ) ); ?></code></pre>
        <p><?php echo esc_html__( 'Copy the block above into the Abbreviation replacements textarea to restore the defaults quickly.', 'wp-audio-reader' ); ?></p>
        <p class="wp-audio-reader-back-top"><a href="#wp-audio-reader-help-top"><?php echo esc_html__( 'Back to top ↑', 'wp-audio-reader' ); ?></a></p>

        <h3 id="help-en-regex"><?php echo esc_html__( 'Regex filters', 'wp-audio-reader' ); ?></h3>
        <p><?php echo esc_html__( 'Advanced cleanup uses the format "/pattern/ => replacement". Escape literal dots with \\., double backslashes inside replacements, and keep patterns as small as possible to avoid deleting whole paragraphs.', 'wp-audio-reader' ); ?></p>
        <p><?php echo esc_html__( 'Test new expressions in an online regex tester first. A typo can stop playback until you press Reset to defaults.', 'wp-audio-reader' ); ?></p>
        <pre class="wp-audio-reader-help-sample"><code><?php echo esc_html( $regex_examples_text ); ?></code></pre>
        <pre class="wp-audio-reader-help-sample"><code><?php echo esc_html( implode( "\n", array(
            '/\\.com\\b/ => dot com',
            '/\\bNo\\.?\\s+([0-9]+)/i => Number $1'
        ) ) ); ?></code></pre>
        <p><?php printf(
            esc_html__( 'Example: %1$s uses %2$s so the dot in %3$s is treated literally. Without the backslash the dot would match any trailing character.', 'wp-audio-reader' ),
            '/Dr\\./',
            '\\.',
            'Dr.'
        ); ?></p>
        <p class="wp-audio-reader-back-top"><a href="#wp-audio-reader-help-top"><?php echo esc_html__( 'Back to top ↑', 'wp-audio-reader' ); ?></a></p>

        <h3 id="help-en-selectors"><?php echo esc_html__( 'Exclude selectors', 'wp-audio-reader' ); ?></h3>
        <p><?php echo esc_html__( 'The plugin clones the article content and removes any nodes matching the selectors before speech begins. Separate selectors with commas or new lines.', 'wp-audio-reader' ); ?></p>
        <p><?php echo esc_html__( 'Start with navigation, sidebars, or call-to-action blocks. Removing a wrapper element trims everything inside it, so verify the article body still plays from start to finish.', 'wp-audio-reader' ); ?></p>
        <pre class="wp-audio-reader-help-sample"><code><?php echo esc_html( implode( "\n", array(
            '.site-header',
            '.ez-toc-container',
            '.sidebar',
            '.related-posts',
            'footer'
        ) ) ); ?></code></pre>
        <pre class="wp-audio-reader-help-sample"><code><?php echo esc_html__( "Before pruning:\narticle\n ├─ header.site-header\n ├─ nav.breadcrumbs\n ├─ div.article-body\n │   ├─ p.intro\n │   └─ div.summary\n └─ footer.site-footer\n\nAfter excluding .site-header, nav, and footer only div.article-body remains for playback.", 'wp-audio-reader' ); ?></code></pre>
        <p class="wp-audio-reader-back-top"><a href="#wp-audio-reader-help-top"><?php echo esc_html__( 'Back to top ↑', 'wp-audio-reader' ); ?></a></p>

        <h3 id="help-en-workflow"><?php echo esc_html__( 'Copy-ready defaults', 'wp-audio-reader' ); ?></h3>
        <p><?php echo esc_html__( 'Use these starter blocks when you need to restore the safe configuration or build your own preset bundle.', 'wp-audio-reader' ); ?></p>
        <p><strong><?php echo esc_html__( 'Sentence endings', 'wp-audio-reader' ); ?>:</strong></p>
        <pre class="wp-audio-reader-help-sample"><code>. ! ? … : ;</code></pre>
        <p><strong><?php echo esc_html__( 'Abbreviation replacements', 'wp-audio-reader' ); ?>:</strong></p>
        <pre class="wp-audio-reader-help-sample"><code><?php echo esc_html( implode( "\n", array(
            __( 'etc. => et cetera', 'wp-audio-reader' ),
            __( 'pl. => for example', 'wp-audio-reader' ),
            __( 'kb. => approximately', 'wp-audio-reader' ),
            __( 'stb. => and so on', 'wp-audio-reader' ),
            __( 'Dr. => Doctor', 'wp-audio-reader' ),
            __( 'Mr. => Mister', 'wp-audio-reader' )
        ) ) ); ?></code></pre>
        <p><strong><?php echo esc_html__( 'Regex filters', 'wp-audio-reader' ); ?>:</strong></p>
        <pre class="wp-audio-reader-help-sample"><code><?php echo esc_html( $regex_examples_text ); ?></code></pre>
        <p><strong><?php echo esc_html__( 'Exclude selectors', 'wp-audio-reader' ); ?>:</strong></p>
        <pre class="wp-audio-reader-help-sample"><code><?php echo esc_html( implode( "\n", array(
            '.ez-toc-container',
            '.wp-audio-reader',
            '.sidebar',
            '.related-posts',
            '#comments'
        ) ) ); ?></code></pre>
        <p><?php echo esc_html__( 'Leave any textarea empty and press Reset to defaults on the TTS Settings page if playback breaks while experimenting.', 'wp-audio-reader' ); ?></p>
        <p class="wp-audio-reader-back-top"><a href="#wp-audio-reader-help-top"><?php echo esc_html__( 'Back to top ↑', 'wp-audio-reader' ); ?></a></p>
    </section>
    <?php
    $help_en = ob_get_clean();

    ob_start();
    ?>
    <section id="magyar" class="wp-audio-reader-help-section" aria-labelledby="magyar-heading">
        <h2 id="magyar-heading"><?php echo esc_html__( 'Hungarian', 'wp-audio-reader' ); ?></h2>
        <p><?php echo esc_html__( 'Ez a rész a fenti tippek magyar alapbeállításokra igazított változata. Minden Text-to-Speech (TTS) szabály az Audio Reader → TTS Settings oldalon állítható. A szövegmezők soronként egy elemet fogadnak, az üres sorokat kihagyják, a Reset to defaults gomb pedig bármikor visszaállítja a biztonságos alapértékeket.', 'wp-audio-reader' ); ?></p>
        <p><?php echo esc_html__( 'A kisebb módosításokat érdemes gyakran menteni, és célszerű biztonsági másolatot tartani a bevált szabályokról.', 'wp-audio-reader' ); ?></p>

        <h3 id="help-hu-sentence"><?php echo esc_html__( 'Mondatfelosztás (magyar alapbeállítás)', 'wp-audio-reader' ); ?></h3>
        <p><?php echo esc_html__( 'Csak azokat az írásjeleket add meg, amelyek valóban mondatvéget jelölnek. A feldolgozó automatikusan kiszűri az ismétlődéseket, és a tizedes számokat (például 3.3 vagy 12.5%) egyben tartja.', 'wp-audio-reader' ); ?></p>
        <pre class="wp-audio-reader-help-sample"><code><?php echo esc_html__( "Eredeti: A róka ugrik. A kutya alszik.\nEredmény: 2 mondat\n\nEredeti: Az érték 3.3 méter.\nEredmény: egy mondat marad", 'wp-audio-reader' ); ?></code></pre>
        <p><?php echo esc_html__( 'Ajánlott alaplista (ha nem vagy biztos benne, másold a Sentence segmentation mezőbe):', 'wp-audio-reader' ); ?></p>
        <pre class="wp-audio-reader-help-sample"><code>. ! ? … : ;</code></pre>
        <p class="wp-audio-reader-back-top"><a href="#wp-audio-reader-help-top"><?php echo esc_html__( 'Back to top ↑', 'wp-audio-reader' ); ?></a></p>

        <h3 id="help-hu-abbreviations"><?php echo esc_html__( 'Rövidítés-cserék (magyar)', 'wp-audio-reader' ); ?></h3>
        <p><?php echo esc_html__( 'Minden szabályt a „rövidítés => feloldás” formában adj meg. A rendszer normalizálja a szóközöket a nyíl körül, ezért a „Dr.=>Doktor” és a „Dr. => Doktor” ugyanúgy működik.', 'wp-audio-reader' ); ?></p>
        <p><?php echo esc_html__( 'A szabályok lejátszás előtt futnak le, így a hang a teljes szavakat olvassa fel. Használj helyes magyar alakokat, és csak a ténylegesen előforduló rövidítéseket add hozzá.', 'wp-audio-reader' ); ?></p>
        <pre class="wp-audio-reader-help-sample"><code><?php echo esc_html( implode( "\n", array(
            __( 'etc. => et cetera', 'wp-audio-reader' ),
            __( 'pl. => for example', 'wp-audio-reader' ),
            __( 'kb. => approximately', 'wp-audio-reader' ),
            __( 'stb. => and so on', 'wp-audio-reader' ),
            __( 'Dr. => Doctor', 'wp-audio-reader' ),
            __( 'Mr. => Mister', 'wp-audio-reader' )
        ) ) ); ?></code></pre>
        <p><?php echo esc_html__( 'Az alapértékek gyors visszaállításához másold be a fenti blokkot az Abbreviation replacements mezőbe.', 'wp-audio-reader' ); ?></p>
        <p class="wp-audio-reader-back-top"><a href="#wp-audio-reader-help-top"><?php echo esc_html__( 'Back to top ↑', 'wp-audio-reader' ); ?></a></p>

        <h3 id="help-hu-regex"><?php echo esc_html__( 'Regex szűrők (magyar)', 'wp-audio-reader' ); ?></h3>
        <p><?php echo esc_html__( 'A haladó tisztítás a „/minta/ => csere” formátumot használja. A pontot literálként \\.-vel kell megadni, a cserében a backslash duplázandó, és érdemes rövid mintákat használni.', 'wp-audio-reader' ); ?></p>
        <p><?php echo esc_html__( 'Az új mintákat először teszteld online regex eszközben. Elírás esetén a lejátszás leállhat, amíg nem nyomod meg a Reset to defaults gombot.', 'wp-audio-reader' ); ?></p>
        <pre class="wp-audio-reader-help-sample"><code><?php echo esc_html( implode( "\n", array(
            '/\d+V/ => ' . __( 'volt', 'wp-audio-reader' ),
            '/\d+mg/ => ' . __( 'milligram', 'wp-audio-reader' ),
            '/km\/h/ => ' . __( 'kilometers per hour', 'wp-audio-reader' ),
            '/Dr\./ => ' . __( 'Doctor', 'wp-audio-reader' )
        ) ) ); ?></code></pre>
        <pre class="wp-audio-reader-help-sample"><code><?php echo esc_html( implode( "\n", array(
            '/\\.com\\b/ => dot com',
            '/\\bNo\\.?\\s+([0-9]+)/i => Number $1'
        ) ) ); ?></code></pre>
        <p><?php printf(
            esc_html__( 'Példa: a %1$s minta %2$s jelölést használ, ezért a %3$s pontja literálként értelmeződik. Backslash nélkül a pont bármely karakterre illeszkedne.', 'wp-audio-reader' ),
            '/Dr\\./',
            '\\.',
            'Dr.'
        ); ?></p>
        <p class="wp-audio-reader-back-top"><a href="#wp-audio-reader-help-top"><?php echo esc_html__( 'Back to top ↑', 'wp-audio-reader' ); ?></a></p>

        <h3 id="help-hu-selectors"><?php echo esc_html__( 'Kizárt szelektorok (magyar minták)', 'wp-audio-reader' ); ?></h3>
        <p><?php echo esc_html__( 'A bővítmény lemásolja a cikk HTML-jét, majd eltávolítja a listázott szelektorokra illeszkedő elemeket. A szelektorokat vesszővel vagy új sorral választhatod el.', 'wp-audio-reader' ); ?></p>
        <p><?php echo esc_html__( 'Első lépésként zárd ki a navigációt, oldalsávot és CTA blokkokat. Ha egy burkolóelemet törölsz, annak gyermekelemei is kiesnek, ezért ellenőrizd a teljes cikk törzsét.', 'wp-audio-reader' ); ?></p>
        <pre class="wp-audio-reader-help-sample"><code><?php echo esc_html( implode( "\n", array(
            '.site-header',
            '.ez-toc-container',
            '.sidebar',
            '.related-posts',
            'footer'
        ) ) ); ?></code></pre>
        <pre class="wp-audio-reader-help-sample"><code><?php echo esc_html__( "Tisztítás előtt:\narticle\n ├─ header.site-header\n ├─ nav.breadcrumbs\n ├─ div.article-body\n │   ├─ p.intro\n │   └─ div.summary\n └─ footer.site-footer\n\nA .site-header, nav és footer kizárása után csak a div.article-body marad lejátszásra.", 'wp-audio-reader' ); ?></code></pre>
        <p class="wp-audio-reader-back-top"><a href="#wp-audio-reader-help-top"><?php echo esc_html__( 'Back to top ↑', 'wp-audio-reader' ); ?></a></p>

        <h3 id="help-hu-workflow"><?php echo esc_html__( 'Másolható alapértékek (magyar)', 'wp-audio-reader' ); ?></h3>
        <p><?php echo esc_html__( 'Az alábbi blokkokkal azonnal visszaállíthatod a biztonságos alapokat, vagy összeállíthatod a saját preset csomagodat.', 'wp-audio-reader' ); ?></p>
        <p><strong><?php echo esc_html__( 'Sentence endings', 'wp-audio-reader' ); ?>:</strong></p>
        <pre class="wp-audio-reader-help-sample"><code>. ! ? … : ;</code></pre>
        <p><strong><?php echo esc_html__( 'Abbreviation replacements', 'wp-audio-reader' ); ?>:</strong></p>
        <pre class="wp-audio-reader-help-sample"><code><?php echo esc_html( implode( "\n", array(
            __( 'etc. => et cetera', 'wp-audio-reader' ),
            __( 'pl. => for example', 'wp-audio-reader' ),
            __( 'kb. => approximately', 'wp-audio-reader' ),
            __( 'stb. => and so on', 'wp-audio-reader' ),
            __( 'Dr. => Doctor', 'wp-audio-reader' ),
            __( 'Mr. => Mister', 'wp-audio-reader' )
        ) ) ); ?></code></pre>
        <p><strong><?php echo esc_html__( 'Regex filters', 'wp-audio-reader' ); ?>:</strong></p>
        <pre class="wp-audio-reader-help-sample"><code><?php echo esc_html( implode( "\n", array(
            '/\d+V/ => ' . __( 'volt', 'wp-audio-reader' ),
            '/\d+mg/ => ' . __( 'milligram', 'wp-audio-reader' ),
            '/km\/h/ => ' . __( 'kilometers per hour', 'wp-audio-reader' ),
            '/Dr\./ => ' . __( 'Doctor', 'wp-audio-reader' )
        ) ) ); ?></code></pre>
        <p><strong><?php echo esc_html__( 'Exclude selectors', 'wp-audio-reader' ); ?>:</strong></p>
        <pre class="wp-audio-reader-help-sample"><code><?php echo esc_html( implode( "\n", array(
            '.ez-toc-container',
            '.wp-audio-reader',
            '.sidebar',
            '.related-posts',
            '#comments'
        ) ) ); ?></code></pre>
        <p><?php echo esc_html__( 'Ha egy kísérleti beállítás hibát okoz, hagyd üresen a problémás mezőt, majd kattints a Reset to defaults gombra a TTS Settings oldalon.', 'wp-audio-reader' ); ?></p>
        <p class="wp-audio-reader-back-top"><a href="#wp-audio-reader-help-top"><?php echo esc_html__( 'Back to top ↑', 'wp-audio-reader' ); ?></a></p>
    </section>
    <?php
    $help_hu = ob_get_clean();

    $doc_url = 'https://github.com/tavir/wp-audio-reader';
    $doc_link_markup = sprintf(
        '<p class="wp-audio-reader-help-doc">%s</p>',
        sprintf(
            /* translators: 1: opening anchor tag, 2: documentation URL, 3: closing anchor tag. */
            esc_html__( 'For detailed documentation, visit the GitHub project page: %1$s%2$s%3$s', 'wp-audio-reader' ),
            '<a href="' . esc_url( $doc_url ) . '" target="_blank" rel="noopener noreferrer">',
            esc_html( $doc_url ),
            '</a>'
        )
    );

    ?>
    <div class="wrap">
        <?php wp_audio_reader_admin_header( 'help' ); ?>
        <h1><?php echo esc_html__( 'Audio Reader – Help', 'wp-audio-reader' ); ?></h1>
        <p><strong><?php echo esc_html__( 'Plugin version:', 'wp-audio-reader' ); ?></strong> <?php echo esc_html( WP_AUDIO_READER_VERSION ); ?></p>
        <p><?php echo esc_html__( 'Használat WordPress oldalon vagy bejegyzésben: illeszd be a [audio_reader] shortcode-ot a tartalomba. A shortcode önmagában is használható, vagy paraméterekkel bővíthető.', 'wp-audio-reader' ); ?></p>
        <p><?php echo esc_html__( 'Elérhető shortcode paraméterek: tts, missing, fallback. Példa: [audio_reader tts=\"1\" missing=\"tts_error\" fallback=\"before_tts\"].', 'wp-audio-reader' ); ?></p>
        <ul>
            <li><code>tts</code> — <?php echo esc_html__( '0 vagy 1. Bekapcsolja (1) vagy kikapcsolja (0) a TTS ágat, ha nincs elérhető audió fájl.', 'wp-audio-reader' ); ?></li>
            <li><code>missing</code> — <?php echo esc_html__( 'Hiányzó fájl kezelése. Támogatott értékek: mp3_only, tts_error, tts_hide, error_only.', 'wp-audio-reader' ); ?></li>
            <li><code>fallback</code> — <?php echo esc_html__( 'Fallback lejátszás sorrendje. Támogatott értékek: disabled, before_tts, after_tts.', 'wp-audio-reader' ); ?></li>
        </ul>

        <div id="wp-audio-reader-help-top" class="wp-audio-reader-help-top">
            <nav class="wp-audio-reader-help-nav" aria-label="<?php echo esc_attr__( 'Help language shortcuts', 'wp-audio-reader' ); ?>">
                <a class="button button-secondary" href="#english">🇬🇧 <?php echo esc_html__( 'English', 'wp-audio-reader' ); ?></a>
                <a class="button button-secondary" href="#magyar">🇭🇺 <?php echo esc_html__( 'Hungarian', 'wp-audio-reader' ); ?></a>
            </nav>
            <?php echo wp_kses_post( $doc_link_markup ); ?>
        </div>
        <style>
            .wp-audio-reader-help-nav { margin-bottom: 1em; display: flex; flex-wrap: wrap; gap: 0.5rem; }
            .wp-audio-reader-help-nav .button { text-decoration: none; }
            .wp-audio-reader-help-doc { margin: 0 0 1.5em; }
            .wp-audio-reader-back-top { margin: 1em 0; text-align: right; }
            .wp-audio-reader-back-top a { text-decoration: none; }
            pre.wp-audio-reader-help-sample {
                background: #f6f7f7;
                border: 1px solid #dcdcde;
                border-radius: 4px;
                padding: 12px;
                overflow: auto;
            }
            pre.wp-audio-reader-help-sample code {
                display: block;
                white-space: pre;
            }
        </style>

        <div class="wp-audio-reader-help-sections">
            <?php echo wp_kses_post( $help_en ); ?>
            <?php echo wp_kses_post( $help_hu ); ?>
        </div>

        <?php echo wp_kses_post( $doc_link_markup ); ?>
    </div>
    <?php
}
