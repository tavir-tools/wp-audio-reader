=== WP Audio Reader ===
Contributors: TavIR
Plugin URI: https://github.com/tavir/wp-audio-reader
Tags: audio, mp3, player, wordpress, tts, accessibility, text-to-speech
Requires at least: 5.8
Tested up to: 6.6
Requires PHP: 7.4
Stable tag: 2.13
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Adds an accessible floating audio player to WordPress posts and pages with MP3 playback and text-to-speech (TTS) options.

== Description ==

### English
WP Audio Reader automatically attaches an audio player to every post and page. It can stream pre-rendered MP3 files or fall back to text-to-speech playback with a floating controller, built-in error sounds, and debug utilities for administrators. The plugin is translation-ready and ships with an administrative help page that documents setup, troubleshooting, and roadmap items.

* Floating player with play/pause, seeking, rewind/forward, speed control, and mute.
* Embedded mini player shortcode for manual placement.
* Automatic MP3 lookup based on the post slug with configurable storage paths.
* Fallback URL handling and built-in error tones.
* Debug overlay for missing audio diagnosis.
* Built-in user usage and admin audit logs with privacy controls, retention limits, e-mail alerts, and CSV exports.

### Magyar
A WP Audio Reader minden bejegyzéshez és oldalhoz automatikusan audiolejátszót kapcsol. Kezeli az előre legenerált MP3 fájlokat, illetve szövegfelolvasásra (TTS) vált, ha nincs elérhető MP3. A lebegő vezérlő teljeskörű (play/pause, előre-hátra ugrás, sebesség, némítás), a hibakezeléshez beépített hibahangok állnak rendelkezésre, a rendszergazdák számára pedig részletes debug információk jelennek meg. A bővítmény fordításra kész, a súgóoldal pedig magyarul és angolul is elérhető.

* Lebegő lejátszó play/pause, csúszka, vissza/előre ugrás, sebesség állítás és némítás funkcióval.
* Beágyazható mini lejátszó shortcode.
* Automatikus MP3 keresés a bejegyzés slug alapján konfigurálható elérési utakkal.
* Fallback URL kezelés és beépített hibahangok.
* Részletes debug felület a hiányzó audiók nyomon követéséhez.
* Beépített használati és admin audit naplók adatvédelmi módokkal, retenciós limitekkel, e-mail riasztással és CSV exporttal.

== Installation ==

1. Upload the `wp-audio-reader` folder to the `wp-content/plugins/` directory.
2. Activate the plugin through the **Plugins** screen in WordPress.
3. Open **Audio Reader → General** to review the default paths and fallback settings.
4. Insert the `[audio_reader]` shortcode wherever you need a fixed player, or rely on the automatic floating player.

== Frequently Asked Questions ==

= Where can I find the documentation? =
A bilingual (English/Hungarian) help page is bundled within the WordPress admin area under **Audio Reader → Help**. The latest version is also published on GitHub: https://github.com/tavir/wp-audio-reader

= Does the plugin support translations? =
Yes. Place `.po`/`.mo` files inside the `languages` directory. The text domain is `wp-audio-reader`.

== Screenshots ==
1. Floating audio player with MP3 controls.
2. Admin settings pages (General, TTS, Help).

== Changelog ==

= 2.13 =
* Split usage and admin logging with configurable upload paths, retention limits, and privacy modes (raw/hash/full).
* Added an **Audio Reader → Admin Log** screen with filters, CSV export, and archive download/delete controls for audit events.
* Introduced CSV export buttons on both log screens and scheduled e-mail alerts when error spikes exceed configured thresholds.
* Hardened the log directory by regenerating index.html/.htaccess/web.config files and logging option changes with before→after diffs.

= 2.12 =
* Added a centralized, human-readable log writer that records MP3/TTS usage, volume changes, skips, and playback failures into `wp-content/uploads/wp-audio-reader-logs/wp-audio-reader-user.log` with adjustable log levels.
* Introduced an **Audio Reader → Logs** admin page with filters, a live summary card (levels + decision counts), and download/clear controls.
* Listed rotated log archives in the admin UI with secure download/delete actions so older traces remain accessible from WordPress.
* Included visitor IP/user agent, logged-in user IDs, and admin archive/download actions in every entry so operational audits cover both usage and maintenance tasks.
* Annotated the frontend player markup with additional metadata and taught the JavaScript logger to respect the selected log level before sending AJAX/beacon events.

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

* Fix the admin-side TTS setup panel so the configuration opens properly instead of leaving only the trigger button visible.
* Provide admin-selectable DOM filters (in `admin/tts.php`) that mirror the JavaScript `excludeSelectors` list: `.ez-toc-container`, `.wp-audio-reader`, `.ez-toc-title`, `.ez-toc-title-toggle`, `.ez-toc-list`, `.ez-toc-page`, `.ez-toc-pull-right`, `nav`, `footer`, `.post-item-metadata`, `.related-posts`, `.related-articles`, `#comments`, `#respond`, `.sidebar`, `[class*='widget']`, `.post-navigation`, `[class^='ez-toc-']`.
* Extend sentence segmentation logic: cover punctuation such as `. ; ! ? :` (including inverted question marks), ignore decimal numbers like `3.3` or `1.000`, and respect structural breaks (e.g., list items `<li>`, unordered lists `<ul>`, code/preformatted blocks `<code>`, `<pre>`, `<class>` wrappers).
* Improve abbreviation expansion controls beyond the default replacements (`pl.` → `például`, `kb.` → `körülbelül`, `stb.` → `és a többi`). Allow advanced options such as checkboxes for common replacements, custom free-form rules, or regex-powered mappings without breaking playback.
* Keep the help page bilingual (English and Hungarian) with anchor navigation for language switching, and include explicit warnings that incorrect configuration may disable audio playback.
* Allow administrators to curate the language dropdown (e.g., `hu`, `hu + en`, `en`, additional custom items, or an “all” option) while defaulting to English and relying on WordPress’ core localization infrastructure.
* Provide plugin metadata links on the Plugins screen for **General**, **TTS**, **Help**, the project’s GitHub page, and a “More details” entry consistent with common WordPress plugins.
* Show an MP3/TTS toggle button only when a matching MP3 exists; otherwise fall back to pure TTS with no MP3 switch-back option.
* Add optional sentence highlighting during TTS playback without disturbing the surrounding HTML markup, and automatically clear highlighting on stop or mode change.
* Explore external TTS integrations for scenarios without local MP3 files or built-in TTS (long-term enhancement).
* Expand the help documentation with step-by-step guides on generating MP3 files: API calls, custom text transformation rules, and using tools such as the “ChatGPT MP3 extractor” in Chrome.
* Cache sentences (e.g., in `localStorage`) for faster repeat playback, but clear stale cache data when visiting a post for the first time to avoid conflicts.
* Extend the new admin/usage log dashboards with webhook notifications, weekly trend charts, and bulk archive management tools.
* Improve accessibility (WCAG) compliance across controls.
* Persist user playback preferences (e.g., chosen TTS voice/mode) across page loads and visits via browser storage (cookies or `localStorage`) without tying state to logged-in accounts.

== License ==
GNU General Public License v2 or later
https://www.gnu.org/licenses/gpl-2.0.html
