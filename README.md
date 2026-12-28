# WP Audio Reader

WP Audio Reader adds a compact MP3 and browser TTS player to WordPress content. It can be placed with the `[audio_reader]` shortcode or inserted automatically on selected public post types.

![Floating player screenshot](assets/screenshot-1.svg)

## Features

- MP3 lookup by post slug with configurable storage location.
- Browser Text-to-Speech fallback when MP3 is missing or TTS is enabled.
- Floating player, mini controls, skip buttons, speed, volume, mute, and setup controls.
- Optional automatic insertion for posts, pages, and public custom post types.
- Optional H2/H3 chapter jump panels in the large and small browser TTS player views.
- Admin and user event logging with protected log folders.

## Installation

1. Upload the `wp-audio-reader` folder to `wp-content/plugins/` or install the release ZIP from WordPress admin.
2. Activate **WP Audio Reader by TavIR**.
3. Open **Settings > WP Audio Reader** and configure MP3 lookup, fallback, TTS, and display options.
4. Add `[audio_reader]` to content or enable automatic insertion in the General settings tab.

## Shortcode Examples

```text
[audio_reader]
[audio_reader tts="1"]
[audio_reader missing="tts_error" fallback="after_tts"]
[audio_reader chapters="1"]
```

The shortcode is safe to use manually even when automatic insertion is enabled. On shortcode-rendered pages, shortcode attributes are authoritative. `chapters`/`h2h3` defaults to off unless set to `1`, `true`, `yes`, or `on`. For automatic insertion, the admin chapter setting is passed into the generated player. Visitors can choose separately whether the chapter panel appears in the large player, the small player, or both.

## MP3 Placement Schema

By default the plugin looks for an audio file whose basename matches the current post slug:

```text
wp-content/uploads/{post-slug}.mp3
wp-content/uploads/audio/{post-slug}.mp3
custom-base-path/{post-slug}.mp3
```

Supported source extensions include MP3, M4A, AAC, WAV, and OGG where configured. Custom remote base paths are considered an advanced option. Remote probing is disabled by default in 3.0 and must be enabled explicitly by an administrator.

## TTS Fallback

The browser TTS path uses the Web Speech API through the visitor's browser and operating system voices. It is cost-free and privacy-friendly because no external TTS provider is contacted by this plugin, but availability, voice quality, language coverage, and autoplay behavior depend on the browser, device, OS, and user settings.

## Accessibility and Metadata

Current accessibility work includes focused-player keyboard shortcuts, Escape panel closing, ARIA disclosure state updates, optional AudioObject JSON-LD for MP3 sources, optional Media Session API metadata/lock-screen controls, and per-page chapter controls. H2/H3 chapter UI is limited to browser TTS mode, can be toggled separately for the large and small player views, and is not shown for MP3 playback. Browser and OS support for Media Session varies. Full release history lives in `changelog.txt`.

## Privacy and GDPR Notes

- Browser TTS does not send article text to this plugin's server or to a third-party TTS provider.
- Playback/user logs may contain page URLs, playback state, browser metadata, and operational diagnostics.
- Admin log files and any future TTS provider keys must be treated as sensitive data.
- Remote audio probing can contact configured HTTP(S) hosts from the server. Enable it only for trusted locations.

## Development

```bash
composer install
composer lint
composer phpcs
composer build:zip
```

CI runs PHP lint on PHP 8.1, 8.2, and 8.3, checks the WordPress Coding Standards ruleset, and verifies that the build ZIP contains `wp-audio-reader/wp-audio-reader.php`.

## Roadmap

- WordPress runtime smoke-test checklist for MP3, TTS, fallback, and logging flows.
- WordPress runtime smoke tests for chapter jumps and skip buttons across common themes.
- Optional external TTS providers with quota, privacy, and key-handling controls.
- Admin health panel for log protection and frontend asset loading status.
- Accessibility audit for keyboard flow, focus states, ARIA labels, and contrast.

