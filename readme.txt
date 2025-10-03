=== WP Audio Reader ===
Contributors: TavIR
Plugin URI: https://github.com/tavir/wp-audio-reader
Tags: audio, mp3, player, wordpress, tts, accessibility, text-to-speech
Requires at least: 5.8
Tested up to: 6.6
Requires PHP: 7.4
Stable tag: 2.41
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Adds an accessible floating audio player to WordPress posts and pages with MP3 playback and text-to-speech (TTS) options.

== Description ==

### English
WP Audio Reader automatically attaches an audio player to every post and page. It can stream pre-rendered MP3 files or fall back to text-to-speech playback with a floating controller, built-in error sounds, and debug utilities for administrators. As of 2.21 the plugin ships with complete multilingual (i18n) coverage across PHP and JavaScript interfaces, bundles the translation template, includes an initial Hungarian translation, and documents that compiled `.mo` binaries stay out of version control because WordPress generates them on demand.

* Floating player with play/pause, seeking, rewind/forward, speed control, and mute.
* Embedded mini player shortcode for manual placement.
* Automatic MP3 lookup based on the post slug with configurable storage paths.
* Fallback URL handling and built-in error tones.
* Debug overlay for missing audio diagnosis.
* Configurable TTS rules: sentence splitting, abbreviation expansion, exclusion selectors, and regex-based clean-up directly from the admin.
* Translation workflow keeps `.mo` binaries out of version control—WordPress generates them during installation while `.po` and `.pot` stay tracked.
* Full multilingual (i18n) support across PHP and JavaScript with translation-ready strings, a bundled POT template, a hu_HU translation, and guidance to generate `.mo` files locally when needed.

#### Logging system (since 2.41)
* Admin log entries cover configuration changes, path updates, manual maintenance actions, and security alerts.
* User log entries capture listener interactions (play, pause, stop, volume, speed, source toggle, chapter skip) alongside player IDs and anonymized IP hashes.
* Monthly log rotation obeys the retention window (default 2 months) and raises warnings when files exceed the size limit, with optional email alerts to the site owner.
* Dedicated **Audio Reader → Logs** admin screen exposes path, retention, anonymization, download, and delete controls together with size warnings.
* Hardened storage: absolute-path validation, automatic `.htaccess`/`index.php` guards, and suspicious path detection that writes to admin.log and emails administrators.

### Magyar
A WP Audio Reader minden bejegyzéshez és oldalhoz automatikusan audiolejátszót kapcsol. Kezeli az előre legenerált MP3 fájlokat, illetve szövegfelolvasásra (TTS) vált, ha nincs elérhető MP3. A lebegő vezérlő teljeskörű (play/pause, előre-hátra ugrás, sebesség, némítás), a hibakezeléshez beépített hibahangok állnak rendelkezésre, a rendszergazdák számára pedig részletes debug információk jelennek meg. A 2.21-es verziótól kezdődően a teljes felület fordítható (PHP és JavaScript rétegben egyaránt), mellékeljük a POT sablont és az első, hu_HU fordítást, miközben a lefordított `.mo` fájlok nem kerülnek verziókövetés alá, mert a WordPress telepítéskor előállítja őket.

* Lebegő lejátszó play/pause, csúszka, vissza/előre ugrás, sebesség állítás és némítás funkcióval.
* Beágyazható mini lejátszó shortcode.
* Automatikus MP3 keresés a bejegyzés slug alapján konfigurálható elérési utakkal.
* Fallback URL kezelés és beépített hibahangok.
* Részletes debug felület a hiányzó audiók nyomon követéséhez.
* Többnyelvű (i18n) támogatás teljes PHP/JavaScript lefedettséggel: POT sablon, `wp-audio-reader` szövegdomainek, valamint helyben generálható `.mo` fájlok.

#### Napló rendszer (2.41-től)
* Az admin napló rögzíti a beállítások módosítását, az útvonalfrissítéseket, a kézi karbantartási műveleteket és a biztonsági riasztásokat.
* A felhasználói napló a hallgatói műveleteket gyűjti (play, pause, stop, hangerő, sebesség, forrásváltás, fejezetléptetés) a lejátszó azonosítójával és anonimizált IP hash-sel együtt.
* A havi rotáció figyeli a megőrzési ablakot (alapértelmezés: 2 hónap) és figyelmeztet, ha egy fájl túllépi a méretkorlátot; kérésre e-mail értesítés is küldhető a webhely tulajdonosának.
* Az **Audio Reader → Logs** admin oldal kezeli az útvonalat, megőrzést, anonimizálást, letöltési/ törlési funkciókat és a méretfigyelmeztetéseket.
* Megerősített tárolás: abszolút útvonal ellenőrzés, automatikus `.htaccess`/`index.php` védelem, valamint gyanús útvonalak blokkolása admin.log bejegyzéssel és e-mail értesítéssel.

== Installation ==

1. Upload the `wp-audio-reader` folder to the `wp-content/plugins/` directory.
2. Activate the plugin through the **Plugins** screen in WordPress.
3. Open **Audio Reader → General** to review the default paths and fallback settings.
4. Insert the `[audio_reader]` shortcode wherever you need a fixed player, or rely on the automatic floating player.

== Frequently Asked Questions ==

= Where can I find the documentation? =
A bilingual (English/Hungarian) help page is bundled within the WordPress admin area under **Audio Reader → Help**. The latest version is also published on GitHub: https://github.com/tavir/wp-audio-reader

= Does the plugin support translations? =
Yes. Place `.po` files inside the `languages` directory (WordPress will generate the matching `.mo` binaries on install, so they are intentionally not stored in version control). A starter POT file ships with the plugin, the text domain is `wp-audio-reader`, and version 2.21 bundles a ready-to-use Hungarian (hu_HU) translation.

== Screenshots ==
1. Floating audio player with MP3 controls.
2. Admin settings pages (General, TTS, Help).

== Changelog ==

= 2.41 =
* Fixed critical bug: replaced deprecated wp_is_absolute_path() with path_is_absolute().
* Implemented user activity logging (play, pause, volume, speed, toggle, skip).
* Added AJAX endpoint for user events, with sanitization and anonymization options.
* Introduced monthly log rotation, retention policy, and file size warnings.
* Expanded admin log/user log separation and download/delete options.
* Updated Help page with detailed bilingual (EN/HU) explanation of logging system.

= 2.31.1 =
* Docs & i18n improvements (expanded bilingual Help page, refreshed button labels, regenerated POT/PO files).

= 2.31 =
* Fixed line breaks in HTML player output.
* Extended the TTS debug panel with admin-defined rules, defaults, and active selector listings.
* Admin TTS settings respected as defaults for playback if listeners haven’t modified them.
* MP3 and TTS defaults separated on the admin screens to avoid unintended overrides.
* Help page restructured with fixed bilingual HTML, beginner-friendly examples, and reset guidance.
* Quick TTS test panel aligned with the main TTS setup layout for consistency.
* Added “Reset to Defaults” shortcuts on the TTS Rules admin screen.
* Bugfix: Admin-defined TTS exclude selectors now propagate to the frontend extractor.

= 2.30 =
* Added configurable TTS rules in admin (sentence segmentation, abbreviation replacements, exclude selectors, regex filters).
* Full multilingual (i18n) coverage maintained across PHP and JavaScript.
* Frontend JS updated to apply admin-defined rules before playback.
* Extended Help page with bilingual documentation, inline examples, and warnings.

= 2.21 =
* Documented full internationalization coverage across PHP templates and JavaScript controllers, ensuring every user-facing string loads through translation helpers.
* Added the updated POT template alongside the first Hungarian (hu_HU) translation so sites can localize the UI immediately.
* Noted that compiled `.mo` binaries remain untracked so WordPress can regenerate them per-installation.

= 2.20 =
* Started multilingual (i18n) support by loading translations from the bundled `languages` directory and shipping a POT template for translators.

= 2.11 =
* Added a test sentence playback button to the frontend TTS setup so listeners can verify the chosen voice.
* Displayed a red warning when Firefox or an unsupported browser might prevent TTS audio output.

= 2.10 =
* Added a TTS language selector so listeners can toggle between Hungarian voices, English voices, or the full list.
* Persisted the chosen TTS language and voice and narrowed the voice dropdown to matching options on load.
* Tweaked the TTS setup layout to keep the voice selector within mobile viewports.

= 2.09 =
* Restored the main bootstrap file to the requested version with proper admin menu and asset loading hooks.
* Updated documentation to align with WordPress.org and GitHub requirements.

= 2.08 =
* Bug fix: Rewind/Forward buttons refresh the UI slider and counter while paused.

= 2.07 =
* Resume playback from the current sentence when toggling from pause to play.
* Slider dragging behavior refined for playing and paused states.
* Muting while paused no longer starts playback.

= 2.06 =
* TTS progress bar now sentence-based.
* Drag-to-seek respects play/pause state.
* Mute button while stopped keeps the player idle.

= 2.05 =
* Expanded TTS controls: progress bar seeks to sentences, mute restarts muted, rewind/forward sentence navigation, speed button, debug panel refresh.

[Earlier changes: see changelog.txt or WordPress.org]

== Roadmap / TODO ==

The following backlog items are planned or under refinement:

* Shortcode parameter overrides for the `[audio_reader]` shortcode so each embed can tweak MP3/TTS/fallback behaviour.
* Listener-facing MP3 ↔︎ TTS toggle button whenever both sources are available for a post.
* Optional external TTS provider integrations (OpenAI/Google, etc.) as a fallback when local audio is missing.
* Automated MP3 generation workflow (batch jobs plus an admin controller).
* Floating widget / persistent mini player that survives page navigation.
* Analytics UI for log data (charts, filters, aggregates) built on top of the new logging system.
* Full WCAG 2.1 accessibility audit covering ARIA roles, focus handling, and contrast checks.

== License ==
GNU General Public License v2 or later
https://www.gnu.org/licenses/gpl-2.0.html
