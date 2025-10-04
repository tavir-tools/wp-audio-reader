/*
 * WP Audio Reader – General Settings JS
 * Version: 2.39.1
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
