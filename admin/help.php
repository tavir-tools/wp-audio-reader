<?php
/*
 * Admin – Help
 * Version: 0.7
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function wp_audio_reader_render_help_page() {
    ?>
    <div class="wrap wp-audio-reader-help">
        <h1><?php _e( 'Audio Reader – Help', 'wp-audio-reader' ); ?></h1>
        <p><?php _e( '<strong>HU:</strong> Ez a súgó összefoglalja a WP Audio Reader aktuális képességeit, a konfigurációs lépéseket és a hibakereséshez rendelkezésre álló naplózási eszközöket.', 'wp-audio-reader' ); ?></p>
        <p><?php _e( '<strong>EN:</strong> This guide summarises the current capabilities of WP Audio Reader, the configuration workflow, and the logging utilities that support troubleshooting.', 'wp-audio-reader' ); ?></p>
        <hr>
        <ol class="wp-audio-reader-help-nav">
            <li><a href="#overview"><?php _e( 'Áttekintés / Overview', 'wp-audio-reader' ); ?></a></li>
            <li><a href="#quickstart"><?php _e( 'Gyors indítás & MP3 elérési útvonalak / Quick start & MP3 paths', 'wp-audio-reader' ); ?></a></li>
            <li><a href="#general-settings"><?php _e( 'Admin: Általános beállítások / General settings', 'wp-audio-reader' ); ?></a></li>
            <li><a href="#tts-settings"><?php _e( 'Admin: TTS beállítások / TTS settings', 'wp-audio-reader' ); ?></a></li>
            <li><a href="#logging-debug"><?php _e( 'Logolás & debug / Logging & debug', 'wp-audio-reader' ); ?></a></li>
            <li><a href="#frontend"><?php _e( 'Felhasználói lejátszó / Frontend player', 'wp-audio-reader' ); ?></a></li>
            <li><a href="#troubleshooting"><?php _e( 'Hibaelhárítás & tippek / Troubleshooting & tips', 'wp-audio-reader' ); ?></a></li>
        </ol>

        <section id="overview">
            <h2><?php _e( 'Áttekintés / Overview', 'wp-audio-reader' ); ?></h2>
            <p><?php _e( '<strong>HU:</strong> A bővítmény automatikus lebegő lejátszót illeszt minden bejegyzéshez/oldalhoz. Elsőként MP3 fájlt keres a bejegyzés azonosítójára (slug) építve, majd – ha nincs találat – a beállítások alapján fallback hangot vagy szövegfelolvasást (TTS) használ.', 'wp-audio-reader' ); ?></p>
            <p><?php _e( '<strong>EN:</strong> The plugin injects a floating player into every post and page. It first looks for an MP3 file that matches the post slug and, if none is found, falls back to either a global audio clip or browser-based text-to-speech depending on your settings.', 'wp-audio-reader' ); ?></p>
            <p><?php _e( '<strong>HU:</strong> A lejátszó három UI-szintet kínál: beágyazott mini player, lebegő panel, valamint szupermini mód mobilra. TTS módban külön vezérlő panel jelenik meg hangválasztóval, sebesség- és hangmagasság állítással.', 'wp-audio-reader' ); ?></p>
            <p><?php _e( '<strong>EN:</strong> Users can switch between the inline mini controls, a floating panel, and a super-mini layout for mobile. When TTS is active a dedicated setup panel exposes voice selection plus rate and pitch sliders.', 'wp-audio-reader' ); ?></p>
        </section>

        <section id="quickstart">
            <h2><?php _e( 'Gyors indítás & MP3 elérési útvonalak / Quick start & MP3 paths', 'wp-audio-reader' ); ?></h2>
            <ul>
                <li><?php _e( '<strong>HU:</strong> Helyezzen el egy <code>[audio_reader]</code> shortcode-ot bármely bejegyzésben vagy oldalban, ha fix (nem automatikus) lejátszót szeretne. A lebegő player automatikusan megjelenik minden tartalmon.', 'wp-audio-reader' ); ?></li>
                <li><?php _e( '<strong>EN:</strong> Insert the <code>[audio_reader]</code> shortcode into any post or page when you need a fixed player; otherwise the floating player loads automatically site-wide.', 'wp-audio-reader' ); ?></li>
                <li><?php _e( '<strong>HU:</strong> Alapértelmezetten a fájl elérési útja: <code>/wp-content/uploads/{slug}.mp3</code>. A slug a bejegyzés angolosított URL azonosítója (pl. <code>hello-vilag</code> → <code>hello-vilag.mp3</code>).', 'wp-audio-reader' ); ?></li>
                <li><?php _e( '<strong>EN:</strong> By default the plugin checks <code>/wp-content/uploads/{slug}.mp3</code>. The slug mirrors the post URL (e.g. <code>hello-world</code> → <code>hello-world.mp3</code>).', 'wp-audio-reader' ); ?></li>
                <li><?php _e( '<strong>HU:</strong> A <em>General</em> lapon választhat saját almappát (<code>/uploads/audio/</code>) vagy teljesen egyedi URL-t is (pl. CDN).', 'wp-audio-reader' ); ?></li>
                <li><?php _e( '<strong>EN:</strong> Use the <em>General</em> tab to switch to the <code>/uploads/audio/</code> subfolder or provide any custom base URL, including external CDNs.', 'wp-audio-reader' ); ?></li>
            </ul>
        </section>

        <section id="general-settings">
            <h2><?php _e( 'Admin: Általános beállítások / General settings', 'wp-audio-reader' ); ?></h2>
            <p><?php _e( '<strong>HU:</strong> Az <em>Audio Reader → General</em> oldalon konfigurálható minden MP3/TTS logika és a lejátszó alap viselkedése.', 'wp-audio-reader' ); ?></p>
            <p><?php _e( '<strong>EN:</strong> The <em>Audio Reader → General</em> screen centralises MP3/TTS logic and player defaults.', 'wp-audio-reader' ); ?></p>
            <ul>
                <li><?php _e( '<strong>HU:</strong> <em>Audio Path Mode</em> – válasszon a közvetlen <code>/uploads/</code>, az <code>/uploads/audio/</code> almappa vagy egyedi URL között. A <em>Custom Base Path</em> mező engedi a teljes URL megadását.', 'wp-audio-reader' ); ?></li>
                <li><?php _e( '<strong>EN:</strong> <em>Audio Path Mode</em> lets you choose between <code>/uploads/</code>, the <code>/uploads/audio/</code> subdirectory, or a fully custom base path. Populate <em>Custom Base Path</em> with the URL to use.', 'wp-audio-reader' ); ?></li>
                <li><?php _e( '<strong>HU:</strong> <em>Media Library / File Manager URL</em> – gyorslink a WordPress médiatárhoz vagy külső fájlkezelőhöz, reset gombbal az alapértelmezett admin felület visszaállításához.', 'wp-audio-reader' ); ?></li>
                <li><?php _e( '<strong>EN:</strong> <em>Media Library / File Manager URL</em> stores a quick link to WordPress Media Library or any file manager; use the reset button to restore the default admin upload screen.', 'wp-audio-reader' ); ?></li>
                <li><?php _e( '<strong>HU:</strong> <em>MP3 / TTS logika</em> – szabályozza, hogy hiányzó MP3 esetén történjen-e TTS kísérlet, hibahang vagy a player elrejtése. A <em>Fallback Audio Order</em> határozza meg, hogy a globális fallback hang a TTS előtt vagy után lépjen életbe.', 'wp-audio-reader' ); ?></li>
                <li><?php _e( '<strong>EN:</strong> <em>MP3 / TTS logic</em> defines whether to attempt TTS, trigger error audio, or hide the player when MP3 is missing. <em>Fallback Audio Order</em> decides if the global fallback clip plays before or after TTS.', 'wp-audio-reader' ); ?></li>
                <li><?php _e( '<strong>HU:</strong> <em>Lejátszó alapbeállítások</em> – állítsa be az induló hangerőt, az automatikus indítást, valamint az MP3 előre/hátra ugrás hosszát.', 'wp-audio-reader' ); ?></li>
                <li><?php _e( '<strong>EN:</strong> <em>Player defaults</em> cover initial volume, autoplay, and MP3 skip durations for the rewind/forward controls.', 'wp-audio-reader' ); ?></li>
                <li><?php _e( '<strong>HU:</strong> <em>TTS gyors teszt</em> – böngészőben futó próba, hanglistával és lejátszás gombbal. Hibát jelez, ha a SpeechSynthesis API nem elérhető vagy nincs választható hang.', 'wp-audio-reader' ); ?></li>
                <li><?php _e( '<strong>EN:</strong> <em>TTS quick test</em> runs in-browser so you can audition local voices. It surfaces errors when the SpeechSynthesis API is unavailable or no voices are returned.', 'wp-audio-reader' ); ?></li>
                <li><?php _e( '<strong>HU:</strong> <em>Fallback és debug</em> – adjon meg globális fallback URL-t (akár a mellékelt hibahangok egyikét), tesztelje azonnali lejátszással, és kapcsolja be a <em>Debug Mode</em> opciót a részletes naplózáshoz.', 'wp-audio-reader' ); ?></li>
                <li><?php _e( '<strong>EN:</strong> <em>Fallback & debug</em> lets you pick or test a global fallback URL (including the bundled error tones) and enables <em>Debug Mode</em> for detailed logging.', 'wp-audio-reader' ); ?></li>
            </ul>
        </section>

        <section id="tts-settings">
            <h2><?php _e( 'Admin: TTS beállítások / TTS settings', 'wp-audio-reader' ); ?></h2>
            <p><?php _e( '<strong>HU:</strong> A <em>TTS Settings</em> almenü a böngésző-alapú felolvasás finomhangolását kezeli.', 'wp-audio-reader' ); ?></p>
            <p><?php _e( '<strong>EN:</strong> The <em>TTS Settings</em> submenu controls browser-based speech synthesis.', 'wp-audio-reader' ); ?></p>
            <ul>
                <li><?php _e( '<strong>HU:</strong> Válasszon elsődleges nyelvet (hu-HU, en-US, en-GB) vagy adjon meg egyedi kódot a <em>Custom</em> mezőben – így a TTS teszt és a frontend panel is ehhez igazodik.', 'wp-audio-reader' ); ?></li>
                <li><?php _e( '<strong>EN:</strong> Pick a primary language (hu-HU, en-US, en-GB) or supply a custom code; both the admin-side test and the frontend TTS panel align with this preference.', 'wp-audio-reader' ); ?></li>
                <li><?php _e( '<strong>HU:</strong> A <em>TTS Test Sentence</em> mező + hangválasztó + lejátszás gomb segítségével ellenőrizhető a böngészőben elérhető hang, sebesség (<em>Rate</em>), hangmagasság (<em>Pitch</em>) és hangerő (<em>Volume</em>). Reset gombokkal visszaállíthatók az alapértékek.', 'wp-audio-reader' ); ?></li>
                <li><?php _e( '<strong>EN:</strong> Use the <em>TTS Test Sentence</em>, voice dropdown, and play button to audition local voices with specific rate, pitch, and volume values; dedicated reset buttons restore defaults.', 'wp-audio-reader' ); ?></li>
                <li><?php _e( '<strong>HU:</strong> <em>Regex Filters</em> – soronként adhatók meg <code>minta => csere</code> szabályok a felolvasás előtti szövegátalakításhoz (pl. számok, rövidítések).', 'wp-audio-reader' ); ?></li>
                <li><?php _e( '<strong>EN:</strong> <em>Regex Filters</em> accept one rule per line using the <code>pattern => replacement</code> syntax to adjust the spoken text (abbreviations, units, etc.).', 'wp-audio-reader' ); ?></li>
                <li><?php _e( '<strong>HU:</strong> <em>Sentence Segmentation</em> – válasszon intelligens mondathatárokat, egyszerű pont+szóköz logikát vagy saját reguláris kifejezést a TTS mondatlistához.', 'wp-audio-reader' ); ?></li>
                <li><?php _e( '<strong>EN:</strong> <em>Sentence Segmentation</em> lets you choose smart punctuation-aware rules, a basic dot-space approach, or a custom regex for splitting the article into sentences.', 'wp-audio-reader' ); ?></li>
                <li><?php _e( '<strong>HU:</strong> Mentéskor a rendszer ellenőrzi a sebesség/hangmagasság/hangerő tartományokat (0.5–2.0 illetve 0.0–1.0) és figyelmeztet a hibás regex szabályokra.', 'wp-audio-reader' ); ?></li>
                <li><?php _e( '<strong>EN:</strong> On save the form validates rate, pitch, and volume ranges (0.5–2.0 / 0.0–1.0) and flags malformed regex mappings.', 'wp-audio-reader' ); ?></li>
            </ul>
        </section>

        <section id="logging-debug">
            <h2><?php _e( 'Logolás & debug / Logging & debug', 'wp-audio-reader' ); ?></h2>
            <p><?php _e( '<strong>HU:</strong> A <em>Debug Mode</em> (General → Fallback és debug) bekapcsolásával a frontend player alján megjelenik a döntési fa naplója: mely útvonalakat próbált, milyen fallback lépett életbe, illetve hogy TTS vagy MP3 szól.', 'wp-audio-reader' ); ?></p>
            <p><?php _e( '<strong>EN:</strong> Enabling <em>Debug Mode</em> (General → Fallback & debug) reveals a decision log beneath the player that lists attempted URLs, the chosen fallback branch, and whether MP3 or TTS is active.', 'wp-audio-reader' ); ?></p>
            <p><?php _e( '<strong>HU:</strong> A globális <em>Fallback Test</em> gomb azonnal lejátsza a megadott URL-t, így publikálás előtt ellenőrizhető a hibahang vagy tartalék fájl. A hibák piros figyelmeztetésben jelennek meg.', 'wp-audio-reader' ); ?></p>
            <p><?php _e( '<strong>EN:</strong> The global <em>Fallback Test</em> button plays the configured URL immediately so you can validate backup audio before publishing; errors are surfaced in red directly beneath the field.', 'wp-audio-reader' ); ?></p>
            <p><?php _e( '<strong>HU:</strong> TTS módban a lebegő panel <em>Debug</em> blokkja kijelzi az aktuális hangot, nyelvet, sebességet, pitch és hangerő értékeket, valamint a generált mondatlistát. Ezek a naplóinformációk segítik a felolvasási hibák diagnosztikáját.', 'wp-audio-reader' ); ?></p>
            <p><?php _e( '<strong>EN:</strong> In TTS mode the floating panel\'s <em>Debug</em> block exposes the active voice, language, rate, pitch, volume, and the generated sentence queue, acting as a live log for speech issues.', 'wp-audio-reader' ); ?></p>
            <p><?php _e( '<strong>HU:</strong> A jövőbeni verziókhoz admin oldali statisztikai naplózó panel is tervezett (MP3 vs. TTS használat, hibaarány), jelenleg azonban a fent részletezett debug eszközök állnak rendelkezésre.', 'wp-audio-reader' ); ?></p>
            <p><?php _e( '<strong>EN:</strong> A dedicated admin log dashboard (tracking MP3 vs. TTS playback and error rates) is on the roadmap; for now rely on the debug overlays and fallback tester described above.', 'wp-audio-reader' ); ?></p>
        </section>

        <section id="frontend">
            <h2><?php _e( 'Felhasználói lejátszó / Frontend player', 'wp-audio-reader' ); ?></h2>
            <ul>
                <li><?php _e( '<strong>HU:</strong> A mini player gombjai (play/pause, mute, csúszka, információ) minden oldalon elérhetők; a <em>Bővebben</em> gomb megnyitja a lebegő vezérlőt.', 'wp-audio-reader' ); ?></li>
                <li><?php _e( '<strong>EN:</strong> The inline mini controls (play/pause, mute, scrubber, info) appear on every post; the <em>More</em> button opens the floating controller.', 'wp-audio-reader' ); ?></li>
                <li><?php _e( '<strong>HU:</strong> A lebegő panel tartalmaz idő- és hangerő kijelzést, vissza/előre ugrást, sebesség váltót, valamint (TTS esetén) egy ⚙ beállítás ikont.', 'wp-audio-reader' ); ?></li>
                <li><?php _e( '<strong>EN:</strong> The floating panel exposes time tracking, volume slider, rewind/forward controls, speed toggle, and—when TTS is active—a ⚙ setup shortcut.', 'wp-audio-reader' ); ?></li>
                <li><?php _e( '<strong>HU:</strong> TTS módban a hallgató kiválaszthatja a böngészőből elérhető hangot, szűrheti azt nyelv szerint (HU / EN / All), beállíthatja a pitch-et és sebességet, valamint tesztgombbal próbahangot indíthat.', 'wp-audio-reader' ); ?></li>
                <li><?php _e( '<strong>EN:</strong> In TTS mode listeners can pick any available browser voice, filter by language (HU / EN / All), tune pitch and rate, and trigger a test sentence from the setup panel.', 'wp-audio-reader' ); ?></li>
                <li><?php _e( '<strong>HU:</strong> A választott TTS nyelv és hang böngészőnként eltárolódik (<code>localStorage</code>), így visszatéréskor a rendszer automatikusan a legutóbb használt beállítást tölti.', 'wp-audio-reader' ); ?></li>
                <li><?php _e( '<strong>EN:</strong> Selected TTS languages and voices persist per browser via <code>localStorage</code>, so returning visitors keep their previous choice.', 'wp-audio-reader' ); ?></li>
                <li><?php _e( '<strong>HU:</strong> A szupermini mód (⇆, lejátszás, némítás) mobilon biztosítja a teljes funkcionalitást kompakt felületen.', 'wp-audio-reader' ); ?></li>
                <li><?php _e( '<strong>EN:</strong> Super-mini mode (⇆, play, mute) maintains full control on narrow screens within a compact layout.', 'wp-audio-reader' ); ?></li>
            </ul>
        </section>

        <section id="troubleshooting">
            <h2><?php _e( 'Hibaelhárítás & tippek / Troubleshooting & tips', 'wp-audio-reader' ); ?></h2>
            <ul>
                <li><?php _e( '<strong>HU:</strong> Ha nincs lejátszó, ellenőrizze, hogy az MP3 fájlnév megegyezik-e a bejegyzés slugjával és a kiválasztott elérési móddal. Debug módban a <em>Tried URLs</em> lista pontos útvonalakat mutat.', 'wp-audio-reader' ); ?></li>
                <li><?php _e( '<strong>EN:</strong> If the player is missing, confirm the MP3 filename matches the post slug and the chosen path mode. With debug enabled the <em>Tried URLs</em> list reveals every attempted location.', 'wp-audio-reader' ); ?></li>
                <li><?php _e( '<strong>HU:</strong> TTS hiba esetén a böngésző konzolja vagy a debug panel jelzi, ha a SpeechSynthesis API nem érhető el, illetve ha egy hang nem tölthető be. Firefox esetén a frontend külön figyelmeztetést jelenít meg.', 'wp-audio-reader' ); ?></li>
                <li><?php _e( '<strong>EN:</strong> For TTS issues inspect the browser console or the debug panel; both highlight missing SpeechSynthesis support or unavailable voices. Firefox users receive an extra frontend warning.', 'wp-audio-reader' ); ?></li>
                <li><?php _e( '<strong>HU:</strong> A fallback teszt gombbal publikálás előtt ellenőrizheti, hogy a megadott hiba- vagy tartalék hangfájl valóban lejátszható.', 'wp-audio-reader' ); ?></li>
                <li><?php _e( '<strong>EN:</strong> Use the fallback tester before publishing to make sure the configured error or backup audio clip is reachable.', 'wp-audio-reader' ); ?></li>
                <li><?php _e( '<strong>HU:</strong> Ha saját egyedi útvonalat használ, győződjön meg róla, hogy HTTPS-t használ és a domain a WordPress telepítésből elérhető (CORS beállítások!).', 'wp-audio-reader' ); ?></li>
                <li><?php _e( '<strong>EN:</strong> When relying on a custom base path ensure the URL is HTTPS and publicly reachable from WordPress (watch for CORS restrictions).', 'wp-audio-reader' ); ?></li>
                <li><?php _e( '<strong>HU:</strong> A tervezett fejlesztések – például admin oldali lejátszás-napló és bővebb szövegfeldolgozó szabályok – a projekt GitHub oldalán követhetők.', 'wp-audio-reader' ); ?></li>
                <li><?php _e( '<strong>EN:</strong> Planned enhancements—such as an admin playback log dashboard and extended text filters—are tracked on the project’s GitHub page.', 'wp-audio-reader' ); ?></li>
            </ul>
        </section>
    </div>
    <?php
}
