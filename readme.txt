=== WP Audio Reader 2.50 ===
Contributors: TavIR
Plugin URI: https://github.com/tavir/wp-audio-reader
Tags: audio, mp3, player, wordpress, tts, accessibility, text-to-speech
Requires at least: 6.1
Tested up to: 6.8.3
Requires PHP: 8.2
Stable tag: 2.50
Last updated: 2026-02-05
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Adds an accessible floating audio player to WordPress posts and pages with MP3/TTS playback, smart logging, and audit trails.

== Release Summary (2.50 – Stable Release) ==

* Full playback telemetry restored with per-segment durations, cumulative PlayTime totals, ISO client timestamps, and trigger metadata streamed to the user log once playback ends.
* Enhanced bilingual Help page with highlighted `<pre>` samples that follow WordPress typography, spacing, and color guidelines for clearer regex and selector references.
* Complete English/Hungarian translation coverage validated for WordPress 6.8 installations running on PHP 8.2.

== Description ==

### English
WP Audio Reader delivers a floating audio experience for every post and page. It prefers MP3 sources, falls back to high quality text-to-speech, adapts to the viewer’s language automatically, and records detailed admin/user activity for auditing. Version 2.50 restores full **PLAYBACK_DURATION** telemetry with per-segment durations, cumulative PlayTime metrics, and structured log formatting so administrators can filter by action, status, and playback source instantly. Frontend telemetry now sends the final PlayTime snapshot when playback pauses, stops, or the visitor leaves the page, while the Admin Help screen gains highlighted code samples that match core WordPress typography.

Key capabilities:
* Floating controller with play/pause, seek, skip, mute, and shared speed presets.
* Automatic MP3 discovery with configurable storage modes and graceful TTS fallback (including error tones).
* Customisable TTS rules (sentence boundaries, abbreviation replacements, selector/regex filters, multilingual defaults).
* Detailed admin & user logging with pagination, status filtering, retention controls, cache-flush tracking, and read-only downloads.
* Continuous playback analytics: AJAX telemetry captures per-session durations, cumulative PlayTime, triggers, session IDs, and client timestamps directly in the user log.
* Multilingual UI with automatic English/Hungarian detection plus bilingual help guides styled for readability.
* Shortcode, debug overlay, and floating title options for embedding the player exactly where you need it.

== Highlights in 2.50 ==

* Reinstated PLAYBACK_DURATION logging with cumulative PlayTime, trigger context, session identifiers, and millisecond timestamps written to `user-log.txt`.
* AJAX telemetry posts the final PlayTime snapshot whenever playback pauses, stops, or the visitor leaves, preventing zero-length or duplicate log entries.
* Admin Help code examples now feature highlighted backgrounds, borders, and WordPress-native typography for improved readability.
* Version numbers, metadata, changelog, and translation headers synchronised to 2.50 with updated WordPress/PHP minimums.

== Release Verification (2.50) ==

* ✅ Playback telemetry: AJAX module reports per-segment durations plus cumulative PlayTime on pause, stop, or unload events.
* ✅ User log endpoint: PHP writer validates triggers, media types, durations, and PlayTime before appending to monthly logs that surface in admin filters.
* ✅ Admin User Log UI: Action/Status/Type filters and pagination (10–1000 rows) render PLAYBACK_DURATION entries correctly without altering archives on download.
* ✅ Admin activity log: Settings changes capture before/after diffs, anonymized IPs, and follow-up cache flush events every save.
* ✅ Help page UI: `<pre>` examples display the new highlighted background, border, spacing, and monospace font treatment in both languages.
* ✅ Metadata audit: Plugin headers, documentation, and constants list Version 2.50 with Stable tag 2.50 plus WordPress ≥6.1 / PHP ≥8.2 requirements.
* ✅ Translation coverage: English strings remain the canonical source while `wp-audio-reader-hu_HU.po` mirrors every user-facing message; bilingual help text stays intentionally untranslated.
* ✅ Security & behavior: Telemetry initiates only when a player renders, anonymized IP logging remains active, and no log quarantines were triggered.
* ⚠️ PHPUnit integration (`phpunit --filter test_playback_duration_logging`) not executed because phpunit is unavailable in this environment.

== Highlights in 2.49 ==

* Restored frontend playback duration tracking with reliable play/pause/stop listeners.
* Reintroduced AJAX user-log writes with per-session duration, URL, and playback mode metadata.
* Updated translations, changelog, and metadata for the 2.49 release cadence.

== Highlights in 2.48 ==

* Improved log integrity checks and display stability (false quarantines resolved).
* Frontend user logging disabled on non-player pages.
* Enhanced admin log filtering and localized fallback messages.

== Highlights in 2.47 ==

* Removed compiled `.mo` translation binaries from version control so WordPress generates them automatically during install or updates.
* Documented the dynamic translation workflow that keeps `.po/.pot` catalogs authoritative in `/languages/`.

== Highlights in 2.46 ==

* Full translation verification and completion for English & Hungarian.
* Admin log filtering extended to include the status field.
* Unified “Action” terminology across admin and user log viewers.
* Documentation refreshed with an expanded bilingual description.

== Highlights in 2.45 ==

* Relaxed admin log validation to prevent false quarantines from UTF-8 BOMs, blank lines, or harmless spacing while still detecting genuinely malformed entries that warrant quarantine.
* Restored admin/user log entry rendering with refreshed pagination that defaults to 10 items per page and expands filtering with selectable event types for both viewers.
* Added a read-only download workflow that records "Download log" events in the admin audit trail without modifying archived files.
* Unified every admin screen under the native WordPress heading `<h1>WP Audio Reader by TavIR — v2.45</h1>` with shared navigation and no redundant inline styling.
* Regenerated translation templates and Hungarian strings so new filter/download labels remain fully localized alongside the 2.45 documentation and metadata bump.

== Highlights in 2.44 ==

* Removed the `.htaccess` blockade from log folders so monthly admin/user log files can be fetched directly when auditing.
* Every settings save across General, TTS, MP3, and Log tabs now records field-by-field before → after deltas in the admin log and immediately flushes caches.
* Email notifications for oversized or quarantined logs respect a one-per-hour cooldown with stored next-send timestamps per topic.
* User telemetry only runs on pages that actually render a player and adds a new **Playback Duration** event that summarizes play, pause, stop, and close sessions.
* The user log viewer gains MP3/TTS/page type filtering, page URL search, 25/50/100/500/1000 pagination, and entry range totals so administrators see the full context.

== Highlights in 2.43 ==

* Added WordPress 6.0 and PHP 7.4 compatibility requirements across the plugin metadata.
* Fixed admin log filtering so archived files load reliably and quarantined entries surface clear notices.
* Improved the TTS regex examples by rendering each rule on its own line for easier reading in both languages.
* Added automatic logging for all admin settings changes across General, TTS, Admin Log, and User Log tabs.
* Added a frontend debug overlay banner that displays the plugin name and current version automatically.
* Verified and regenerated language files so every new 2.43 string ships with English and Hungarian translations.
* Ensured the floating TTS pitch and speed sliders expose their numeric values via accessible tooltips.
* Added admin log pagination options covering 10 to 1000 entries with accurate total counts.
* Confirmed each admin save triggers a cache flush to prevent stale playback data.

== Highlights in 2.42 ==

* Admin and user log viewers now default to 10 results per page with 10/25/50/100/500/1000 options, ensuring archived files load correctly while cache flush actions are recorded alongside option changes.
* User telemetry captures play, pause, stop, and close events with cumulative playback time and detailed page metadata for every session.
* Pitch and speed sliders in the floating TTS panel show numeric tooltips seeded from the admin defaults so listeners always see the exact values being applied.
* The bilingual Help screen surfaces the GitHub documentation link directly beneath the language selector and relies on native WordPress admin styling after removing redundant custom CSS.

== Highlights in 2.41 ==

* Comprehensive admin and user logging with per-page filters, pagination ranges, download/clear tracking, and retention safeguards.
* Live TTS language switching keeps playback in sync, adds a dedicated speed slider, and honors shared MP3/TTS speed presets.
* Frontend telemetry now captures play/pause/stop/close events with cumulative playtime, user role context, and page metadata.
* Help centre expanded with regex/selector cookbooks, `<pre>` examples, and a GitHub documentation link for advanced guides.
* Automatic localization detection applies Hungarian strings on hu_HU sites while keeping POT/PO translations fully synchronized.

== Highlights in 2.40 ==

* Added dual logging layers: secure admin activity tracking plus anonymizable user action logs with filters and downloads.
* Version upgrades, settings saves, and log maintenance actions now generate detailed admin log entries with rotation controls.
* Extended i18n audit auto-fills untranslated strings with English placeholders and TODO flags for missing Hungarian text.
* Floating player and admin pages gain locale-aware labels, configurable title length, and unified header navigation with log tab.
* Hardened security with nonce validation, suspicious entry quarantine, email alerts, and protected uploads directory rules using `<FilesMatch \\.(txt|log)$>` directives.
* Final verification confirms GDPR masking, AJAX telemetry, and admin alerts under WordPress 6.8.2 / PHP 8.2.

== Highlights in 2.39 ==

* Unified admin header and navigation across all Audio Reader settings pages.
* Admin log upgrades with detailed option change tracking, IP masking, retention cleanup, and enforced path validation.
* Interactive log viewer with date/user/keyword filters, download/reset actions, and warnings when size limits are exceeded.
* Floating player title controls with configurable length limits and scroll/none options for long headlines.
* Automatic English/Hungarian detection using `determine_locale()` so translations match the current dashboard language.
* Email alerts and admin notices when log writes fail or files exceed the configured maximum, replacing legacy .htaccess barriers with monitored direct access.

== Highlights in 2.38 ==

* Secure admin log centre with enable/disable toggle, monthly rotation, retention cleanup, and one-click viewer/export tools.
* Built-in EN/HU i18n audit warns about missing translations and keeps the bilingual Help page in sync.
* Help navigation refreshed with 🇬🇧/🇭🇺 toggles, preformatted examples, and stricter formatting for regex and selector blocks.
* Additional hardening for log paths, nonces, direct-access validation, and email notifications when limits are reached.

### Magyar
A WP Audio Reader lebegő hangélményt ad minden oldalhoz és bejegyzéshez. Előnyben részesíti a saját MP3 fájlokat, szükség esetén nagy pontosságú szövegfelolvasásra vált, automatikusan igazodik a WordPress nyelvéhez, és részletes admin/felhasználói naplókat vezet ellenőrzéshez. A 2.50-es verzió teljes egészében visszahozza a **PLAYBACK_DURATION** telemetriát: minden szakaszhoz menti a lejátszási időt, összegzi a teljes hallgatási időt (PlayTime), és oszlopokra bontott naplóformátumot ad az admin felület szűrőihez. A frontend naplózás szünet, leállítás vagy oldalelhagyáskor elküldi az aktuális PlayTime értéket, miközben a Súgó oldal kódrészletei kiemelt háttérrel és WordPress-tipográfiával jelennek meg.

Fő funkciók:
* Lebegő vezérlő lejátszás/szünet, csúszka, előre/hátra ugrás, némítás és közös sebesség-presettek támogatásával.
* Automatikus MP3 keresés konfigurálható tárolási módokkal és rugalmas TTS fallbackkel (hibahangokkal együtt).
* Testreszabható TTS szabályok (mondathatárok, rövidítéscserék, CSS/regex szűrők, többnyelvű alapbeállítások).
* Részletes admin és felhasználói naplók lapozással, státusz szűréssel, megőrzési limitekkel, cache-flush naplózással és csak olvasható letöltésekkel.
* Folyamatos lejátszás-analitika: az AJAX telemetria minden szakasznál beküldi az időtartamot, a PlayTime összeget, a triggert, a munkamenet azonosítót és a kliens-időbélyeget a felhasználói naplóba.
* Többnyelvű felület automatikus angol/magyar felismeréssel, kiemelt Súgó-kódblokkokkal és frissített fordítási állománnyal.
* Shortcode, debug overlay és lebegő címsor beállítások a lejátszó rugalmas elhelyezéséhez.

== Installation ==

1. Upload the `wp-audio-reader` folder to the `wp-content/plugins/` directory.
2. Activate the plugin through the **Plugins** screen in WordPress.
3. Open **Audio Reader → General Settings** to review the default paths and fallback settings.
4. Insert the `[audio_reader]` shortcode wherever you need a fixed player, or rely on the automatic floating player.
5. On the **Plugins** screen use the “View details” link for WP Audio Reader to review highlights, feature lists, and changelog notes.

== Frequently Asked Questions ==

= Where can I find the documentation? =
A bilingual (English/Hungarian) help page is bundled within the WordPress admin area under **Audio Reader → Help**. The latest version is also published on GitHub: https://github.com/tavir/wp-audio-reader

= Does the plugin support translations? =
Yes. Place `.po` files inside the `languages` directory (WordPress will generate the matching `.mo` binaries on install, so they are intentionally not stored in version control). As of version 2.47 the repository excludes compiled `.mo` assets entirely, keeping the build lightweight while WordPress regenerates them automatically. A starter POT file ships with the plugin, the text domain is `wp-audio-reader`, and version 2.21 bundles a ready-to-use Hungarian (hu_HU) translation.

== Screenshots ==
1. Floating audio player with MP3 controls.
2. Admin settings pages (General, TTS, Help).

== Changelog ==

= 2.48 =
* Improved log integrity checks and display stability (false quarantines resolved).
* Frontend user logging disabled on non-player pages.
* Enhanced admin log filtering and localized fallback messages.

= 2.47 =
* Removed compiled `.mo` translation binaries from version control so WordPress regenerates them automatically during installs and updates.
* Documented the dynamic translation workflow that keeps `.po/.pot` catalogs authoritative in `/languages/`.

= 2.43 =
* Added WP and PHP version requirements.
* Fixed admin log filtering and quarantine issues.
* Improved TTS regex formatting for clarity.
* Added automatic logging for all admin setting changes.
* Debug overlay now displays plugin name and version.
* Full language file verification and updates.
* Tooltip now displays exact pitch/speed value.
* Admin log pagination now includes 10–1000 entry options.

= 2.42 =
* Fixed admin log filtering so archived files display immediately with new 10/25/50/100/500/1000 pagination controls and cache flush audit entries.
* Extended user logging to capture play, pause, stop, and close actions with cumulative playback duration, page URL, and media type.
* Added numeric tooltips to the frontend TTS pitch and speed sliders that respect the configured admin defaults.
* Moved the GitHub documentation link directly below the bilingual Help language selector and trimmed custom admin CSS in favour of WordPress core styles.

= 2.41 =
* Added comprehensive admin and user logging with pagination and filters.
* Enhanced TTS language switching and real-time playback handling.
* Added per-type skip time and speed controls.
* Expanded Help section with regex examples and GitHub reference.
* Unified admin headers show plugin version with quick navigation and trigger cache flushes after saves.
* Completed full i18n audit and translation sync.

= 2.40 =
* Added dual logging (admin + user activity) with configurable retention and security controls.
* Version upgrade tracking and automatic admin log entries for maintenance actions.
* Completed i18n audit with automatic English fallbacks tagged for Hungarian translation TODO review.
* GDPR-focused user log options including anonymized IPs and adjustable log levels.
* Enhanced admin interface: log viewer filters, plugin header block, and locale-aware labels throughout.
* Hardened logging system with nonce checks, direct-access validation, and proactive email alerts.

= 2.39.1 =
* Fixed unmatched curly brace causing fatal parse error on plugin load.
* PHP syntax validated across all plugin files.

= 2.39 =
* Unified header/navigation across all admin pages.
* Complete Admin Log system – automatic tracking of all setting changes.
* Added filtering, file size limit, and log rotation.
* Floating player title length configurable via General Settings.
* Automatic language detection (EN/HU) implemented.
* Security improvements and admin email alerts for log write errors.

= 2.38 =
* Added Admin Log subsystem (enable/disable, monthly rotation, retention, alerts).
* Added multilingual i18n audit with missing translation detection.
* Full EN/HU bilingual update for all admin pages with refreshed help toggles and formatting.
* Security hardening for log paths, nonces, sanitization, and monitored direct access.

= 2.36 =
* Improved TTS playback controls and admin configurability.
* Added independent skip sentence configuration for TTS playback.
* Unified color scheme for TTS player buttons.
* Global playback speed options configurable from admin.
* Floating player title display now customizable (content and animation).
* Added “View Details” modal on plugin listing page.

= 2.35 =
* Removed duplicate Quick TTS Test from General page (now only on TTS Settings).
* Improved Regex Filters textarea formatting (one rule per line).
* Added dismissible warning box to TTS Settings page.
* Extended Help page with detailed regex, selector, and sentence splitting explanations.
* Improved visual clarity of examples with styled blocks.

= 2.34 =
* Admin rate, pitch, and volume inputs now normalize to a single decimal place for clarity and validation.
* Frontend playback honors admin defaults on first load and synchronizes skip buttons with the configured MP3 interval (TTS uses half the value).
* Floating player tooltips display precise skip seconds, with dedicated icons for TTS skip controls.
* Plugin list entry now includes a direct General Settings link for faster navigation.

= 2.32 =
* Help page reorganized into stacked English/Hungarian sections with anchor navigation, back-to-top links, and warnings.
* Added detailed TTS rule cookbook content (sentence splits, abbreviations, regex, selectors) plus updated defaults for the debug panel.
* Completed UI string i18n audit and refreshed the bundled POT template.

= 2.31.1 =
* Interim docs & i18n improvements (expanded bilingual Help page, refreshed button labels, regenerated POT/PO files).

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

Version 2.42 finalizes the unified logging, tooltip, and documentation refresh. Planning for version 2.43 focuses on:

* Performance optimization for log parsing, pagination, and archive rollover workloads.
* Optional database-backed storage for admin and user logs to complement the protected file archives.
* Richer analytics dashboard surfacing trends, filters, and export tooling based on the expanded telemetry.
* Configurable retention automation with visual health indicators and scheduled pruning routines.
* Enhanced appearance customization presets covering floating vs inline players and accessible colour themes.

Longer-term backlog items remain under review:

* Chapter markers generated from H2/H3 headings so listeners can jump between sections.
* Optional external TTS provider integrations (OpenAI/Google, etc.) as fallback voices.
* MP3 generation API integration with storage management for generated audio.
* Audio blog library/archive to surface generated MP3 episodes.
* Per-article admin toggle to choose MP3 or TTS defaults.
* Administrator analytics dashboard extensions building on the new logging pipeline.
* Additional security reviews to validate file access paths and harden injection defenses.
* User permission tiers controlling playback for guests vs registered listeners.
* Shortcode parameter overrides for the `[audio_reader]` shortcode to adjust defaults per embed.
* Full WCAG 2.1 accessibility audit covering ARIA roles, focus handling, and contrast checks.

== License ==
GNU General Public License v2 or later
https://www.gnu.org/licenses/gpl-2.0.html
