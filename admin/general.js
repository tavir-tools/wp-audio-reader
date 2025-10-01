/*
 * WP Audio Reader – General Settings JS
 * Version: 1.36m
 *
 * Changelog:
 * - v1.36m: (JAVÍTÁS)
 *           - Kivettük a TTS Rate / Pitch / Volume ellenőrzéseket,
 *             mert ezek már a TTS külön fülön vannak, nem a General alatt.
 *           - Verziószám frissítve 1.36m-re.
 * - v1.36: (HIBAKEZELÉS BŐVÍTVE)
 *           - Extra ellenőrzés: ha a SpeechSynthesis API lefagyott → hibaüzenet.
 *           - Lejátszás előtt részletes debug ablak minden paraméterrel.
 * - v1.34dx: (HIBAKEZELÉS + INFO)
 *           - Ha nincs speechSynthesis támogatás → hibaüzenet.
 *           - Ha nincs voice list vagy üres → hibaüzenet.
 *           - Ha a kiválasztott voice nem található → hibaüzenet.
 *           - Ha a lejátszás elindul, debug ablakban kiírja a text/lang/voice/rate/pitch/volume értékeket.
 * - v1.34d: (JAVÍTÁS + DEBUG)
 *           - DOM ready wrapper, extra debug logok.
 * - v1.34c: (DEBUG) TTS test gomb alert debug.
 * - v1.34b: (JAVÍTÁS) Voice lista biztos feltöltése, ID egységesítés.
 * - v1.34: Új voice select a teszthez.
 * - v1.32: TTS test mondat támogatás.
 * - v1.31: TTS admin bővítések.
 * - v1.19: Media URL reset, error sound pick, fallback test.
 */
(function($){
  $(document).ready(function(){   // 1.34d: DOM ready wrapper

    let audioTester = null;

    // reset media url
    $('#wp-audio-reader-reset-media-url').on('click', function(e){
      e.preventDefault();
      $('#wp-audio-reader-media-url').val(ajaxurl.replace(/admin-ajax\.php.*/,'upload.php'));
    });

    // log path helpers
    $('.wp-audio-reader-log-path-reset').on('click', function(e){
      e.preventDefault();
      const target = $(this).data('target');
      const value  = $(this).data('default');
      if (!target) return;
      const input = $('#' + target);
      if (input.length && value) {
        input.val(value);
      }
    });

    $('.wp-audio-reader-log-path-copy').on('click', function(e){
      e.preventDefault();
      const btn = $(this);
      const value = btn.data('default');
      if (!value) return;
      const original = btn.data('label') || btn.text();
      btn.data('label', original);
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(value).then(() => {
          btn.text('✔ ' + original);
          setTimeout(() => {
            btn.text(original);
          }, 1500);
        }).catch(() => {
          window.prompt('Copy path', value);
        });
      } else {
        window.prompt('Copy path', value);
      }
    });

    // error sound picker
    $('.wp-audio-reader-errorpick').on('click', function(e){
      e.preventDefault();
      const url = $(this).data('url');
      $('#wp-audio-reader-fallback').val(url);
    });

    // play/stop fallback test
    $('#wp-audio-reader-fallback-test').on('click', function(e){
      e.preventDefault();
      const btn = $(this);
      const url = $('#wp-audio-reader-fallback').val().trim();
      const errBox = $('#wp-audio-reader-fallback-error');
      errBox.text('');

      if (!url) {
        errBox.text('Nincs URL megadva.');
        return;
      }
      if (!url.match(/\.(mp3|wav|ogg|aac|m4a)(\?|#|$)/i)) {
        errBox.text('Csak hangfájl engedélyezett!');
        return;
      }

      if (audioTester) {
        audioTester.pause();
        audioTester = null;
        btn.text('Lejátszás');
        return;
      }

      audioTester = new Audio(url);
      audioTester.play().then(()=>{
        btn.text('Stop');
        audioTester.onended = ()=>{
          btn.text('Lejátszás');
          audioTester = null;
        };
      }).catch(err=>{
        errBox.text('Nem sikerült lejátszani: '+err.message);
        audioTester = null;
        btn.text('Lejátszás');
      });
    });

    // 1.34b: TTS voices betöltése a teszt selecthez (#wp-audio-reader-tts-test-voice)
    function loadVoices(){
      if (!('speechSynthesis' in window)) return;
      const voices = window.speechSynthesis.getVoices();
      const select = $('#wp-audio-reader-tts-test-voice');
      if (!select.length) return;

      select.empty();
      select.append($('<option>', { value: '', text: '(Alapértelmezett böngésző hang)' }));

      voices.forEach(v=>{
        const label = v.name + ' (' + v.lang + (v.default ? ', default' : '') + ')';
        select.append($('<option>', { value: v.name, text: label }));
      });
    }
    loadVoices();
    if ('speechSynthesis' in window) {
      window.speechSynthesis.onvoiceschanged = loadVoices;
    }

    // reset gombok TTS numeric inputokhoz (General alatt csak fallback maradt, de megtartjuk kompatibilitásként)
    $('.wp-audio-reader-reset-tts').on('click', function(e){
      e.preventDefault();
      const target = $(this).data('target');
      if (!target) return;
      if (target === 'rate') $('#wp-audio-reader-tts-rate').val('1.0');
      if (target === 'pitch') $('#wp-audio-reader-tts-pitch').val('1.0');
      if (target === 'volume') $('#wp-audio-reader-tts-volume').val('1.0');
    });

    // 1.36: TTS test mondat lejátszása kibővített hibakezeléssel
    $('#wp-audio-reader-tts-test-play').on('click', function(e){
      e.preventDefault();

      if (!('speechSynthesis' in window)) {
        alert('HIBA: A böngésző nem támogatja a TTS-t.');
        return;
      }

      const text = $('input[name="wp_audio_reader_general[tts_test]"]').val().trim() ||
                   'Ez egy TTS hang tesztszöveg: árvíztűrő ütvefúrógép.';
      const lang = $('select[name="wp_audio_reader_general[tts_lang]"]').val() ||
                   $('input[name="wp_audio_reader_general[tts_lang_custom]"]').val() || 'hu-HU';
      const voiceName = $('#wp-audio-reader-tts-test-voice').val();

      const voices = window.speechSynthesis.getVoices();
      if (!voices.length) {
        alert('HIBA: A böngésző nem adott vissza elérhető TTS hangokat.');
        return;
      }

      const utter = new SpeechSynthesisUtterance(text);
      utter.lang = lang;

      if (voiceName) {
        const match = voices.find(v => v.name === voiceName);
        if (!match) {
          alert('HIBA: A kiválasztott hang ('+voiceName+') nem érhető el ebben a böngészőben.');
          return;
        }
        utter.voice = match;
      }

      // INFO ablak: minden paraméter kiírása
      alert(
        "TTS PLAY INDUL\n" +
        "Text: " + text + "\n" +
        "Lang: " + lang + "\n" +
        "Voice: " + (voiceName || "(default)")
      );

      try {
        window.speechSynthesis.cancel();
        window.speechSynthesis.speak(utter);
      } catch (err) {
        alert("HIBA: Nem sikerült a TTS indítása.\n" + err.message);
      }
    });

    // validate before save
    $('#wp-audio-reader-general-form').on('submit', function(e){
      let valid = true;

      // fallback check
      const val = $('#wp-audio-reader-fallback').val().trim();
      if (val && !val.match(/\.(mp3|wav|ogg|aac|m4a)(\?|#|$)/i)) {
        $('#wp-audio-reader-fallback-error').text('Hibás fájltípus! Csak hangfájl engedélyezett.');
        valid = false;
      }

      // default volume check
      const vol = parseInt($('input[name="wp_audio_reader_general[default_volume]"]').val(),10);
      if (isNaN(vol) || vol<0 || vol>100) {
        alert('Default volume 0 és 100 közötti érték lehet.');
        valid = false;
      }

      // 1.36m: TTS rate/pitch/volume check ELTÁVOLÍTVA innen
      // mert ezek már a TTS külön fülön vannak!

      if (!valid) e.preventDefault();
    });

  }); // DOM ready end
})(jQuery);
