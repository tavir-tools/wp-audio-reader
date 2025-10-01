=== WP Audio Reader ===
Contributors: TavIR
Tags: audio, mp3, player, wordpress, tts, accessibility, text-to-speech
Requires at least: 5.8
Tested up to: 6.6
Stable tag: 2.08
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Egy testreszabható WordPress plugin, amely minden cikkhez automatikusan hangalapú lejátszót ad.  
Beépített fallback kezelés, hibahangok és lebegő / mini lejátszó UI.  
A projekt forráskódja és naprakész változata: [GitHub - tavir/wp-audio-reader](https://github.com/tavir/wp-audio-reader)  
WordPress.org plugin oldal: *(ha releváns, ide illeszd be a wp.org linket)*

== Leírás ==

A WP Audio Reader egy olyan plugin, amely lehetővé teszi, hogy minden bejegyzéshez automatikusan egy audiolejátszó kapcsolódjon.  
Az MP3 fájlok a cikk slug-járól kapják a nevüket, és különböző helyeken lehetnek tárolva (`/uploads/`, `/uploads/audio/`, egyéni elérési út).

Ha nincs található állomány, automatikusan fallback URL kerül felhasználásra.  
A hibakezeléshez a plugin tartalmaz három beépített hibahang fájlt.

**Főbb funkciók:**
- Beágyazott mini lejátszó (play/pause, mute, seek bar, idő kijelzés)
- Lebegő lejátszó (play/pause, rewind/forward, speed, hangerő, drag&drop mozgatás)
- Beépített hibahangok (`assets/sound/error/`)
- Debug mód – részletes információ a hibás vagy hiányzó fájlokról
- Admin felületen konfigurálható path, fallback URL, hibahang választó
- Fallback URL mentéskor validálás + tesztlejátszás

== Telepítés ==

1. Töltsd fel a `wp-audio-reader` mappát a `wp-content/plugins/` könyvtárba.
2. Aktiváld a bővítményt a WordPress admin **Bővítmények** menüjében.
3. A beállításokat a **Beállítások → Audio Reader** menüpontban éred el.
4. Minden cikkhez add hozzá a `[audio_reader]` shortcode-ot, vagy használd automatikusan a sablonban.

== Használat ==

### Shortcode

`[audio_reader]`

Ez a cikk slug-jához keres hangfájlt (pl. `cikk-slug.mp3`).  
Ha nincs fájl, fallback kerül lejátszásra.

### Admin beállítások
- **Audio Path Mode** – hol keresi a fájlokat (uploads / uploads/audio / custom).
- **Custom Base Path** – saját relatív, abszolút vagy teljes URL.
- **Media Library URL** – hivatkozás a fájlkezelőre.
- **Global Fallback URL** – fallback audio (mentéskor tesztelve).
- **Error sounds** – beépített hibahangok gyorsválasztása.
- **Debug mode** – részletes hibaüzenetek frontend oldalon.

== File szerkezet ==

wp-audio-reader/
│
├── assets/
│   ├── css/
│   │   └── frontend.css
│   ├── js/
│   │   └── frontend.js
│   └── sound/
│       └── error/
│           ├── error-sound-1.mp3
│           ├── error-sound-2.mp3
│           └── error-sound-3.mp3
│
├── admin/
│   ├── general.php (General settings oldal)
│   ├── help.php (Súgó oldal)
│   └── tts.php (TTS settings)
│
├── frontend/
│   └── player.php (shortcode + player markup)
│
├── changelog.txt
├── readme.txt
└── wp-audio-reader.php (fő plugin bootstrap)

== Changelog ==

= 2.08 =
* Hibajavítás: Rew/Fwd (-10/+10 mondat) gombok Pause (álló) állapotban is frissítik a UI csúszkát és számlálót.

= 2.07 =
* Pause → Play már nem indul el az első mondattól, hanem az aktuális mondattól folytat.
* Csúszka húzáskor: ha játszik → folytat új helytől, ha áll → csak index állítás.
* Mute: ha áll, csak állapotot vált, nem indít lejátszást.

= 2.06 =
* TTS progress bar mondatszám alapú.
* Ha húzás közben játszik -> folytat új helytől.
* Ha stopban van -> nem indul el, csak beállítja az indexet.
* Mute gomb: ha áll, nem indítja el a lejátszást, csak állapotot vált.

= 2.05 =
* TTS vezérlés bővítve: progress bar → mondatra ugrás, mute → újrajátszás 0 hangerővel, rew/fwd → mondatléptetés, volume slider, speed gomb, debug panel frissítés.

[Korábbi változások: lásd changelog.txt vagy WordPress.org]

== TODO ==

- Appearance: színek, méretek, stílus adminból konfigurálható
- Multilang: nyelvenként külön fallback fájl (Polylang / WPML integráció)
- Súgó oldal: plugin dokumentáció admin felületen
- Szuper-mini player: csak play/pause + minimális UI
- Fejezetpontok: H2/H3 alapján időbélyeg ugrás + előző/következő fejezet gomb
- Hibalog: adminban megtekinthető hiányzó fájlok naplója
- TTS integráció: csak akkor, ha az MP3 vonal stabil és teljes

== Licenc ==
GNU General Public License v2 vagy újabb
https://www.gnu.org/licenses/gpl-2.0.html
