/*
 * WP Audio Reader – General Settings JS
 * Version: 2.34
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
  const { __, sprintf } = wp.i18n;

  $(document).ready(function(){   // 1.34d: DOM ready wrapper

    let audioTester = null;

    function enforceOneDecimal($input, min, max, fallback){
      if (!$input || !$input.length) return;
      const clampValue = (value) => {
        const num = parseFloat(value);
        if (!Number.isFinite(num)) return fallback;
        const limited = Math.min(Math.max(num, min), max);
        return Math.round(limited * 10) / 10;
      };
      const apply = () => {
        const value = clampValue($input.val());
        $input.val(value.toFixed(1));
      };
      apply();
      $input.on('change blur', apply);
    }

    enforceOneDecimal($('#wp-audio-reader-tts-rate'), 0.5, 2.0, 1.0);
    enforceOneDecimal($('#wp-audio-reader-tts-pitch'), 0.5, 2.0, 1.0);
    enforceOneDecimal($('#wp-audio-reader-tts-volume'), 0.0, 1.0, 1.0);

    // reset media url
    $('#wp-audio-reader-reset-media-url').on('click', function(e){
      e.preventDefault();
      $('#wp-audio-reader-media-url').val(ajaxurl.replace(/admin-ajax\.php.*/,'upload.php'));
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
        errBox.text( __( 'No URL provided.', 'wp-audio-reader' ) );
        return;
      }
      if (!url.match(/\.(mp3|wav|ogg|aac|m4a)(\?|#|$)/i)) {
        errBox.text( __( 'Only audio files are allowed!', 'wp-audio-reader' ) );
        return;
      }

      if (audioTester) {
        audioTester.pause();
        audioTester = null;
        btn.text( __( 'Play', 'wp-audio-reader' ) );
        return;
      }

      audioTester = new Audio(url);
      audioTester.play().then(()=>{
        btn.text( __( 'Stop', 'wp-audio-reader' ) );
        audioTester.onended = ()=>{
          btn.text( __( 'Play', 'wp-audio-reader' ) );
          audioTester = null;
        };
      }).catch(err=>{
        errBox.text( sprintf( __( 'Playback failed: %s', 'wp-audio-reader' ), err.message ) );
        audioTester = null;
        btn.text( __( 'Play', 'wp-audio-reader' ) );
      });
    });

    // 1.34b: TTS voices betöltése a teszt selecthez (#wp-audio-reader-tts-test-voice)
    function loadVoices(){
      if (!('speechSynthesis' in window)) return;
      const voices = window.speechSynthesis.getVoices();
      const select = $('#wp-audio-reader-tts-test-voice');
      if (!select.length) return;

      select.empty();
      select.append($('<option>', { value: '', text: __( '(Default browser voice)', 'wp-audio-reader' ) }));

      voices.forEach(v=>{
        const label = v.name + ' (' + v.lang + (v.default ? ', ' + __( 'default', 'wp-audio-reader' ) : '') + ')';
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
        alert( __( 'ERROR: This browser does not support TTS.', 'wp-audio-reader' ) );
        return;
      }

      const defaultSample = 'The quick brown fox jumps over the lazy dog.';
      const text = $('input[name="wp_audio_reader_general[tts_test]"]').val().trim() || defaultSample;
      const lang = $('select[name="wp_audio_reader_general[tts_lang]"]').val() ||
                   $('input[name="wp_audio_reader_general[tts_lang_custom]"]').val() || 'en-US';
      const voiceName = $('#wp-audio-reader-tts-test-voice').val();

      const rateInput = parseFloat($('#wp-audio-reader-tts-rate').val());
      const pitchInput = parseFloat($('#wp-audio-reader-tts-pitch').val());
      const volumeInput = parseFloat($('#wp-audio-reader-tts-volume').val());
      const safeRate = isNaN(rateInput) ? 1.0 : Math.min(Math.max(rateInput, 0.5), 2.0);
      const safePitch = isNaN(pitchInput) ? 1.0 : Math.min(Math.max(pitchInput, 0.5), 2.0);
      const safeVolume = isNaN(volumeInput) ? 1.0 : Math.min(Math.max(volumeInput, 0.0), 1.0);

      const voices = window.speechSynthesis.getVoices();
      if (!voices.length) {
        alert( __( 'ERROR: The browser did not return any available TTS voices.', 'wp-audio-reader' ) );
        return;
      }

      const utter = new SpeechSynthesisUtterance(text);
      utter.lang = lang;
      utter.rate = safeRate;
      utter.pitch = safePitch;
      utter.volume = safeVolume;

      if (voiceName) {
        const match = voices.find(v => v.name === voiceName);
        if (!match) {
          alert( sprintf( __( 'ERROR: The selected voice (%s) is not available in this browser.', 'wp-audio-reader' ), voiceName ) );
          return;
        }
        utter.voice = match;
      }

      // INFO ablak: minden paraméter kiírása
      alert(
        sprintf(
          __( "Starting TTS playback\nText: %1$s\nLang: %2$s\nVoice: %3$s\nRate: %4$s\nPitch: %5$s\nVolume: %6$s", 'wp-audio-reader' ),
          text,
          lang,
          voiceName || __( '(default)', 'wp-audio-reader' ),
          safeRate,
          safePitch,
          safeVolume
        )
      );

      try {
        window.speechSynthesis.cancel();
        window.speechSynthesis.speak(utter);
      } catch (err) {
        alert( sprintf( __( 'ERROR: Failed to start TTS.\n%s', 'wp-audio-reader' ), err.message ) );
      }
    });

    // validate before save
    $('#wp-audio-reader-general-form').on('submit', function(e){
      let valid = true;

      // fallback check
      const val = $('#wp-audio-reader-fallback').val().trim();
      if (val && !val.match(/\.(mp3|wav|ogg|aac|m4a)(\?|#|$)/i)) {
        $('#wp-audio-reader-fallback-error').text( __( 'Invalid file type. Only audio files are allowed.', 'wp-audio-reader' ) );
        valid = false;
      }

      // default volume check
      const vol = parseInt($('input[name="wp_audio_reader_general[default_volume]"]').val(),10);
      if (isNaN(vol) || vol<0 || vol>100) {
        alert( __( 'Default volume must be between 0 and 100.', 'wp-audio-reader' ) );
        valid = false;
      }

      // 1.36m: TTS rate/pitch/volume check ELTÁVOLÍTVA innen
      // mert ezek már a TTS külön fülön vannak!

      if (!valid) e.preventDefault();
    });

  }); // DOM ready end
})(jQuery);
