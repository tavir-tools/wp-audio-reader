1.36 után:

Rontott 1.50 után vissza  1.36Mhez és onnna:
1.37: Multilang kivéve
1.38: Appereance menü kivéve



=== WP Audio Reader ===
Contributors: TavIR
Tags: audio, mp3, player, wordpress, tts, accessibility
Requires at least: 5.8
Tested up to: 6.6
Stable tag: 1.19
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Egy testreszabható WordPress plugin, amely minden cikkhez automatikusan hangalapú lejátszót ad.
Beépített fallback kezelés, hibahangok és lebegő / mini lejátszó UI.

== Leírás ==

A WP Audio Reader egy olyan plugin, amely lehetővé teszi, hogy minden bejegyzéshez automatikusan egy audiolejátszó kapcsolódjon.  
Az MP3 fájlok a cikk slug-járól kapják a nevüket, és különböző helyeken lehetnek tárolva (`/uploads/`, `/uploads/audio/`, egyéni elérési út).  

Ha nincs található állomány, automatikusan fallback URL kerül felhasználásra.  
A hibakezeléshez a plugin tartalmaz három beépített hibahang fájlt.  

Főbb funkciók:
* Beágyazott mini lejátszó (play/pause, mute, seek bar, idő kijelzés)
* Lebegő lejátszó (play/pause, rewind/forward, speed, hangerő, drag&drop mozgatás)
* Beépített hibahangok (`assets/sound/error/`)
* Debug mód – részletes információ a hibás vagy hiányzó fájlokról
* Admin felületen konfigurálható path, fallback URL, hibahang választó
* Fallback URL mentéskor validálás + tesztlejátszás

== Telepítés ==

1. Töltsd fel a `wp-audio-reader` mappát a `wp-content/plugins/` könyvtárba.
2. Aktiváld a bővítményt a WordPress admin **Bővítmények** menüjében.
3. A beállításokat a **Beállítások → Audio Reader** menüpontban éred el.
4. Minden cikkhez add hozzá a `[audio_reader]` shortcode-ot, vagy használd automatikusan a sablonban.

== Használat ==

### Shortcode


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
│ ├── css/
│ │ └── wp-audio-reader-frontend.css
│ ├── js/
│ │ └── wp-audio-reader-frontend.js
│ └── sound/
│  └── error/
│   ├── error-sound-1.mp3
│   ├── error-sound-2.mp3
│   └── error-sound-3.mp3
│
├── includes/
│ ├── frontend-player.php (shortcode + player markup)
│ ├── admin-general.php (General settings oldal)
│ └── ...
│
├── readme.txt
└── wp-audio-reader.php (fő plugin bootstrap)


== Changelog ==

= 1.19 =
* Admin: Global Fallback URL validáció + tesztlejátszás
* Hiba esetén piros üzenet és nem mentődik el
* Error sound kiválasztás gombok működőképesek, mezőkitöltéssel

= 1.18 =
* Admin: Error sound gombok hozzáadva (beépített fájlokból)
* Admin: Play/Stop preview gomb a fallback URL mezőhöz

= 1.17 =
* Admin: General Settings bővítve fallback és hibahang kezeléssel
* Validáció alap hangfájl kiterjesztésekre (mp3, wav, ogg, m4a, aac)

= 1.16 =
* Lebegő player fix méret (ablakszélesség 80%), drag&drop mozgatással
* Reszponzív logika eltávolítva, stabil méret

= 1.15 =
* Idő kijelzés egy sorban a seek barral
* Beágyazott player fix layout

= 1.14 =
* Mini playerhez mute gomb
* Debug információ visszaállítva
* Lebegő player mérete arányosan csökken

= 1.13 és korábbi =
* Alap player, lebegő panel, mini UI, seek/volume kezelés
* Play/pause szinkronizáció
* Sebesség gomb
* Fallback kezelés
* Debug mód

== TODO ==

### Következő verziókban:
- **Appearance**: színek, méretek, stílus adminból konfigurálható
- **Multilang**: nyelvenként külön fallback fájl (Polylang / WPML integráció)
- **Súgó oldal**: plugin dokumentáció admin felületen
- **Szuper-mini player**: csak play/pause + minimális UI
- **Fejezetpontok**: H2/H3 alapján időbélyeg ugrás + előző/következő fejezet gomb
- **Hibalog**: adminban megtekinthető hiányzó fájlok naplója
- **TTS integráció**: csak akkor, ha az MP3 vonal stabil és teljes

== Licenc ==
GNU General Public License v2 vagy újabb
