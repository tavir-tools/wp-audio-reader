<?php
/**
 * WP Audio Reader - Admin Help
 *
 * Version: 4.2
 * Source: https://www.tavir.hu/wp-audio-reader
 * Author: TavIR (Robert Cseh)
 * Date: 2026-07-03
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function wp_audio_reader_render_help_page() {
    $regex_example_lines = wp_audio_reader_get_default_regex_example_lines();
    $regex_examples_text = implode( "\n", $regex_example_lines );
    ob_start();
    ?>
    <section id="english" class="wp-audio-reader-help-section" aria-labelledby="english-heading">
        <h2 id="english-heading"><?php echo esc_html__( 'English', 'wp-audio-reader' ); ?></h2>
        <p><?php echo esc_html__( 'Configure every Text-to-Speech (TTS) rule under Audio Reader -> TTS Settings. Each textarea accepts one entry per line, trims empty rows, and the Reset to defaults button restores the safe presets whenever experiments misbehave.', 'wp-audio-reader' ); ?></p>
        <p><?php echo esc_html__( 'Save small edits frequently and keep a copy of your favourite rules locally so you can roll back quickly.', 'wp-audio-reader' ); ?></p>

        <h3 id="help-en-sentence"><?php echo esc_html__( 'Sentence splitting', 'wp-audio-reader' ); ?></h3>
        <p><?php echo esc_html__( 'List only punctuation that should end a sentence. The parser automatically removes duplicates and keeps decimals such as 3.3 or 12.5% intact, so dots inside numbers never split the text.', 'wp-audio-reader' ); ?></p>
        <pre class="wp-audio-reader-help-sample"><code><?php echo esc_html__( "Original: The fox jumps. The dog sleeps.\nResult: 2 sentences\n\nOriginal: Value is 3.3 meters.\nResult: stays one sentence", 'wp-audio-reader' ); ?></code></pre>
        <p><?php echo esc_html__( 'Recommended baseline list (copy into the Sentence segmentation field when unsure):', 'wp-audio-reader' ); ?></p>
        <pre class="wp-audio-reader-help-sample"><code>. ! ? ... : ;</code></pre>
        <p class="wp-audio-reader-back-top"><a href="#wp-audio-reader-help-top"><?php echo esc_html__( 'Back to top Ă˘â€ â€', 'wp-audio-reader' ); ?></a></p>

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
        <p class="wp-audio-reader-back-top"><a href="#wp-audio-reader-help-top"><?php echo esc_html__( 'Back to top Ă˘â€ â€', 'wp-audio-reader' ); ?></a></p>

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
        <p class="wp-audio-reader-back-top"><a href="#wp-audio-reader-help-top"><?php echo esc_html__( 'Back to top Ă˘â€ â€', 'wp-audio-reader' ); ?></a></p>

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
        <pre class="wp-audio-reader-help-sample"><code><?php echo esc_html__( "Before pruning:\narticle\n Ă˘â€ťĹ›Ă˘â€ťâ‚¬ header.site-header\n Ă˘â€ťĹ›Ă˘â€ťâ‚¬ nav.breadcrumbs\n Ă˘â€ťĹ›Ă˘â€ťâ‚¬ div.article-body\n Ă˘â€ťâ€š   Ă˘â€ťĹ›Ă˘â€ťâ‚¬ p.intro\n Ă˘â€ťâ€š   Ă˘â€ťâ€ťĂ˘â€ťâ‚¬ div.summary\n Ă˘â€ťâ€ťĂ˘â€ťâ‚¬ footer.site-footer\n\nAfter excluding .site-header, nav, and footer only div.article-body remains for playback.", 'wp-audio-reader' ); ?></code></pre>
        <p class="wp-audio-reader-back-top"><a href="#wp-audio-reader-help-top"><?php echo esc_html__( 'Back to top Ă˘â€ â€', 'wp-audio-reader' ); ?></a></p>

        <h3 id="help-en-workflow"><?php echo esc_html__( 'Copy-ready defaults', 'wp-audio-reader' ); ?></h3>
        <p><?php echo esc_html__( 'Use these starter blocks when you need to restore the safe configuration or build your own preset bundle.', 'wp-audio-reader' ); ?></p>
        <p><strong><?php echo esc_html__( 'Sentence endings', 'wp-audio-reader' ); ?>:</strong></p>
        <pre class="wp-audio-reader-help-sample"><code>. ! ? ... : ;</code></pre>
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
        <p class="wp-audio-reader-back-top"><a href="#wp-audio-reader-help-top"><?php echo esc_html__( 'Back to top Ă˘â€ â€', 'wp-audio-reader' ); ?></a></p>
    </section>
    <?php
    $help_en = ob_get_clean();

    ob_start();
    ?>
    <section id="magyar" class="wp-audio-reader-help-section" aria-labelledby="magyar-heading">
        <h2 id="magyar-heading"><?php echo esc_html__( 'Hungarian', 'wp-audio-reader' ); ?></h2>
        <p><?php echo esc_html__( 'Ez a rÄ‚Â©sz a fenti tippek magyar alapbeallÄ‚Â­tasokra igazÄ‚Â­tott valtozata. Minden Text-to-Speech (TTS) szabaly az Audio Reader -> TTS Settings oldalon allÄ‚Â­thatÄ‚Ĺ‚. A szÄ‚Â¶vegmezÄąâ€k soronkÄ‚Â©nt egy elemet fogadnak, az Ä‚Ä˝res sorokat kihagyjak, a Reset to defaults gomb pedig barmikor visszaallÄ‚Â­tja a biztonsagos alapÄ‚Â©rtÄ‚Â©keket.', 'wp-audio-reader' ); ?></p>
        <p><?php echo esc_html__( 'A kisebb mÄ‚Ĺ‚dosÄ‚Â­tasokat Ä‚Â©rdemes gyakran menteni, Ä‚Â©s cÄ‚Â©lszerÄąÂ± biztonsagi masolatot tartani a bevalt szabalyokrÄ‚Ĺ‚l.', 'wp-audio-reader' ); ?></p>

        <h3 id="help-hu-sentence"><?php echo esc_html__( 'Mondatfelosztas (magyar alapbeallÄ‚Â­tas)', 'wp-audio-reader' ); ?></h3>
        <p><?php echo esc_html__( 'Csak azokat az Ä‚Â­rasjeleket add meg, amelyek valÄ‚Ĺ‚ban mondatvÄ‚Â©get jelÄ‚Â¶lnek. A feldolgozÄ‚Ĺ‚ automatikusan kiszÄąÂ±ri az ismÄ‚Â©tlÄąâ€dÄ‚Â©seket, Ä‚Â©s a tizedes szamokat (pÄ‚Â©ldaul 3.3 vagy 12.5%) egyben tartja.', 'wp-audio-reader' ); ?></p>
        <pre class="wp-audio-reader-help-sample"><code><?php echo esc_html__( "Eredeti: A rÄ‚Ĺ‚ka ugrik. A kutya alszik.\nEredmÄ‚Â©ny: 2 mondat\n\nEredeti: Az Ä‚Â©rtÄ‚Â©k 3.3 mÄ‚Â©ter.\nEredmÄ‚Â©ny: egy mondat marad", 'wp-audio-reader' ); ?></code></pre>
        <p><?php echo esc_html__( 'Ajanlott alaplista (ha nem vagy biztos benne, masold a Sentence segmentation mezÄąâ€be):', 'wp-audio-reader' ); ?></p>
        <pre class="wp-audio-reader-help-sample"><code>. ! ? ... : ;</code></pre>
        <p class="wp-audio-reader-back-top"><a href="#wp-audio-reader-help-top"><?php echo esc_html__( 'Back to top Ă˘â€ â€', 'wp-audio-reader' ); ?></a></p>

        <h3 id="help-hu-abbreviations"><?php echo esc_html__( 'RÄ‚Â¶vidÄ‚Â­tÄ‚Â©s-cserÄ‚Â©k (magyar)', 'wp-audio-reader' ); ?></h3>
        <p><?php echo esc_html__( 'Minden szabÄ‚Ë‡lyt a "rÄ‚Â¶vidÄ‚Â­tÄ‚Â©s => feloldÄ‚Ë‡s" formÄ‚Ë‡ban adj meg. A rendszer normalizÄ‚Ë‡lja a szÄ‚Ĺ‚kÄ‚Â¶zÄ‚Â¶ket a nyÄ‚Â­l kÄ‚Â¶rÄ‚Ä˝l, ezÄ‚Â©rt a "Dr.=>Doktor" Ä‚Â©s a "Dr. => Doktor" ugyanÄ‚Ĺźgy mÄąÂ±kÄ‚Â¶dik.', 'wp-audio-reader' ); ?></p>
        <p><?php echo esc_html__( 'A szabalyok lejatszas elÄąâ€tt futnak le, Ä‚Â­gy a hang a teljes szavakat olvassa fel. Hasznalj helyes magyar alakokat, Ä‚Â©s csak a tÄ‚Â©nylegesen elÄąâ€fordulÄ‚Ĺ‚ rÄ‚Â¶vidÄ‚Â­tÄ‚Â©seket add hozza.', 'wp-audio-reader' ); ?></p>
        <pre class="wp-audio-reader-help-sample"><code><?php echo esc_html( implode( "\n", array(
            __( 'etc. => et cetera', 'wp-audio-reader' ),
            __( 'pl. => for example', 'wp-audio-reader' ),
            __( 'kb. => approximately', 'wp-audio-reader' ),
            __( 'stb. => and so on', 'wp-audio-reader' ),
            __( 'Dr. => Doctor', 'wp-audio-reader' ),
            __( 'Mr. => Mister', 'wp-audio-reader' )
        ) ) ); ?></code></pre>
        <p><?php echo esc_html__( 'Az alapÄ‚Â©rtÄ‚Â©kek gyors visszaallÄ‚Â­tasahoz masold be a fenti blokkot az Abbreviation replacements mezÄąâ€be.', 'wp-audio-reader' ); ?></p>
        <p class="wp-audio-reader-back-top"><a href="#wp-audio-reader-help-top"><?php echo esc_html__( 'Back to top Ă˘â€ â€', 'wp-audio-reader' ); ?></a></p>

        <h3 id="help-hu-regex"><?php echo esc_html__( 'Regex szÄąÂ±rÄąâ€k (magyar)', 'wp-audio-reader' ); ?></h3>
        <p><?php echo esc_html__( 'A haladÄ‚Ĺ‚ tisztÄ‚Â­tÄ‚Ë‡s a "/minta/ => csere" formÄ‚Ë‡tumot hasznÄ‚Ë‡lja. A pontot literÄ‚Ë‡lkÄ‚Â©nt \.-vel kell megadni, a cserÄ‚Â©ben a backslash duplÄ‚Ë‡zandÄ‚Ĺ‚, Ä‚Â©s Ä‚Â©rdemes rÄ‚Â¶vid mintÄ‚Ë‡kat hasznÄ‚Ë‡lni.', 'wp-audio-reader' ); ?></p>
        <p><?php echo esc_html__( 'Az Ä‚Ĺźj mintakat elÄąâ€szÄ‚Â¶r teszteld online regex eszkÄ‚Â¶zben. ElÄ‚Â­ras esetÄ‚Â©n a lejatszas leallhat, amÄ‚Â­g nem nyomod meg a Reset to defaults gombot.', 'wp-audio-reader' ); ?></p>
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
            esc_html__( 'PÄ‚Â©lda: a %1$s minta %2$s jelÄ‚Â¶lÄ‚Â©st hasznal, ezÄ‚Â©rt a %3$s pontja literalkÄ‚Â©nt Ä‚Â©rtelmezÄąâ€dik. Backslash nÄ‚Â©lkÄ‚Ä˝l a pont barmely karakterre illeszkedne.', 'wp-audio-reader' ),
            '/Dr\\./',
            '\\.',
            'Dr.'
        ); ?></p>
        <p class="wp-audio-reader-back-top"><a href="#wp-audio-reader-help-top"><?php echo esc_html__( 'Back to top Ă˘â€ â€', 'wp-audio-reader' ); ?></a></p>

        <h3 id="help-hu-selectors"><?php echo esc_html__( 'Kizart szelektorok (magyar mintak)', 'wp-audio-reader' ); ?></h3>
        <p><?php echo esc_html__( 'A bÄąâ€vÄ‚Â­tmÄ‚Â©ny lemasolja a cikk HTML-jÄ‚Â©t, majd eltavolÄ‚Â­tja a listazott szelektorokra illeszkedÄąâ€ elemeket. A szelektorokat vesszÄąâ€vel vagy Ä‚Ĺźj sorral valaszthatod el.', 'wp-audio-reader' ); ?></p>
        <p><?php echo esc_html__( 'ElsÄąâ€ lÄ‚Â©pÄ‚Â©skÄ‚Â©nt zard ki a navigaciÄ‚Ĺ‚t, oldalsavot Ä‚Â©s CTA blokkokat. Ha egy burkolÄ‚Ĺ‚elemet tÄ‚Â¶rÄ‚Â¶lsz, annak gyermekelemei is kiesnek, ezÄ‚Â©rt ellenÄąâ€rizd a teljes cikk tÄ‚Â¶rzsÄ‚Â©t.', 'wp-audio-reader' ); ?></p>
        <pre class="wp-audio-reader-help-sample"><code><?php echo esc_html( implode( "\n", array(
            '.site-header',
            '.ez-toc-container',
            '.sidebar',
            '.related-posts',
            'footer'
        ) ) ); ?></code></pre>
        <pre class="wp-audio-reader-help-sample"><code><?php echo esc_html__( "TisztÄ‚Â­tas elÄąâ€tt:\narticle\n Ă˘â€ťĹ›Ă˘â€ťâ‚¬ header.site-header\n Ă˘â€ťĹ›Ă˘â€ťâ‚¬ nav.breadcrumbs\n Ă˘â€ťĹ›Ă˘â€ťâ‚¬ div.article-body\n Ă˘â€ťâ€š   Ă˘â€ťĹ›Ă˘â€ťâ‚¬ p.intro\n Ă˘â€ťâ€š   Ă˘â€ťâ€ťĂ˘â€ťâ‚¬ div.summary\n Ă˘â€ťâ€ťĂ˘â€ťâ‚¬ footer.site-footer\n\nA .site-header, nav Ä‚Â©s footer kizarasa utan csak a div.article-body marad lejatszasra.", 'wp-audio-reader' ); ?></code></pre>
        <p class="wp-audio-reader-back-top"><a href="#wp-audio-reader-help-top"><?php echo esc_html__( 'Back to top Ă˘â€ â€', 'wp-audio-reader' ); ?></a></p>

        <h3 id="help-hu-workflow"><?php echo esc_html__( 'MasolhatÄ‚Ĺ‚ alapÄ‚Â©rtÄ‚Â©kek (magyar)', 'wp-audio-reader' ); ?></h3>
        <p><?php echo esc_html__( 'Az alabbi blokkokkal azonnal visszaallÄ‚Â­thatod a biztonsagos alapokat, vagy Ä‚Â¶sszeallÄ‚Â­thatod a sajat preset csomagodat.', 'wp-audio-reader' ); ?></p>
        <p><strong><?php echo esc_html__( 'Sentence endings', 'wp-audio-reader' ); ?>:</strong></p>
        <pre class="wp-audio-reader-help-sample"><code>. ! ? ... : ;</code></pre>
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
        <p><?php echo esc_html__( 'Ha egy kÄ‚Â­sÄ‚Â©rleti beallÄ‚Â­tas hibat okoz, hagyd Ä‚Ä˝resen a problÄ‚Â©mas mezÄąâ€t, majd kattints a Reset to defaults gombra a TTS Settings oldalon.', 'wp-audio-reader' ); ?></p>
        <p class="wp-audio-reader-back-top"><a href="#wp-audio-reader-help-top"><?php echo esc_html__( 'Back to top Ă˘â€ â€', 'wp-audio-reader' ); ?></a></p>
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
        <h1><?php echo esc_html__( 'Audio Reader - Help', 'wp-audio-reader' ); ?></h1>
        <p><strong><?php echo esc_html__( 'Plugin version:', 'wp-audio-reader' ); ?></strong> <?php echo esc_html( WP_AUDIO_READER_VERSION ); ?></p>
        <p><?php echo esc_html__( 'Hasznalat WordPress oldalon vagy bejegyzÄ‚Â©sben: illeszd be a [audio_reader] shortcode-ot a tartalomba. A shortcode Ä‚Â¶nmagaban is hasznalhatÄ‚Ĺ‚, vagy paramÄ‚Â©terekkel bÄąâ€vÄ‚Â­thetÄąâ€.', 'wp-audio-reader' ); ?></p>
        <p><?php echo esc_html__( 'Elerheto shortcode parameterek: tts, missing, fallback, chapters, h2h3. Pelda: [audio_reader tts="1" missing="tts_error" fallback="before_tts" chapters="1"].', 'wp-audio-reader' ); ?></p>
        <ul>
            <li><code>tts</code> - <?php echo esc_html__( '0 vagy 1. Bekapcsolja (1) vagy kikapcsolja (0) a TTS agat, ha nincs elÄ‚Â©rhetÄąâ€ audiÄ‚Ĺ‚ fajl.', 'wp-audio-reader' ); ?></li>
            <li><code>missing</code> - <?php echo esc_html__( 'HianyzÄ‚Ĺ‚ fajl kezelÄ‚Â©se. Tamogatott Ä‚Â©rtÄ‚Â©kek: mp3_only, tts_error, tts_hide, error_only.', 'wp-audio-reader' ); ?></li>
            <li><code>fallback</code> - <?php echo esc_html__( 'Fallback lejatszas sorrendje. Tamogatott Ä‚Â©rtÄ‚Â©kek: disabled, before_tts, after_tts.', 'wp-audio-reader' ); ?></li>
            <li><code>chapters</code> / <code>h2h3</code> - <?php echo esc_html__( '0 vagy 1. Shortcode oldalon ez dÄ‚Â¶nti el, megjelenjen-e a H2/H3 fejezetlista. Ha nincs megadva, alapbÄ‚Ĺ‚l ki van kapcsolva.', 'wp-audio-reader' ); ?></li>
        </ul>

        <h2><?php echo esc_html__( '3.1/3.2/3.3/3.4/3.5/3.6 usage and accessibility notes', 'wp-audio-reader' ); ?></h2>
        <ul>
            <li><?php echo esc_html__( 'Use the automatic insertion controls only when the player should appear consistently on a whole post type; keep shortcode-only mode for manual editorial placement.', 'wp-audio-reader' ); ?></li>
            <li><?php echo esc_html__( 'When browser TTS is active, clicking a chapter stops the current utterance, moves to that heading sentence, and restarts playback from there.', 'wp-audio-reader' ); ?></li>
            <li><?php echo esc_html__( 'Keyboard shortcuts work while the player has focus: Space or Enter toggles playback, Left/Right seeks or skips, and Escape closes the open panel.', 'wp-audio-reader' ); ?></li>
            <li><?php echo esc_html__( 'Media Session API metadata and lock-screen controls can be enabled from General settings; browser support varies by device.', 'wp-audio-reader' ); ?></li>
            <li><?php echo esc_html__( 'AudioObject JSON-LD is emitted only when an MP3 source URL is available and the schema option is enabled.', 'wp-audio-reader' ); ?></li>
            <li><?php echo esc_html__( 'Keep remote audio probing disabled unless the custom HTTP(S) base path is trusted and expected to receive server-side HEAD/GET checks.', 'wp-audio-reader' ); ?></li>
            <li><?php echo esc_html__( 'Log files and any future TTS provider keys are sensitive data. Keep log retention short enough for the site privacy policy and download logs only through the admin screen.', 'wp-audio-reader' ); ?></li>
        </ul>
        <div id="wp-audio-reader-help-top" class="wp-audio-reader-help-top">
            <nav class="wp-audio-reader-help-nav" aria-label="<?php echo esc_attr__( 'Help language shortcuts', 'wp-audio-reader' ); ?>">
                <a class="button button-secondary" href="#english">Ä‘Ĺşâ€ˇÂ¬Ä‘Ĺşâ€ˇÂ§ <?php echo esc_html__( 'English', 'wp-audio-reader' ); ?></a>
                <a class="button button-secondary" href="#magyar">Ä‘Ĺşâ€ˇÂ­Ä‘Ĺşâ€ˇĹź <?php echo esc_html__( 'Hungarian', 'wp-audio-reader' ); ?></a>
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









