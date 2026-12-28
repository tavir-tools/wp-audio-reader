/*
 * WP Audio Reader - General Settings JS
 * Version: 4.1
 *
 * Changelog:
 * - v1.36m: (FIX)
 *           - Removed the TTS Rate / Pitch / Volume validation because those controls now live on the dedicated TTS tab.
 *           - Version updated to 1.36m.
 * - v1.36: (ENHANCED ERROR HANDLING)
 *           - Added an extra check: if the SpeechSynthesis API freezes, display an error message.
 *           - Show a detailed debug panel with every parameter before playback starts.
 * - v1.34dx: (ERROR HANDLING + INFO)
 *           - Show an error when speechSynthesis is unsupported.
 *           - Show an error when the voice list is missing or empty.
 *           - Show an error when the selected voice cannot be found.
 *           - When playback starts, print text/lang/voice/rate/pitch/volume in the debug panel.
 * - v1.34d: (FIX + DEBUG)
 *           - Added a DOM ready wrapper and extra debug logs.
 * - v1.34c: (DEBUG) Alert-based diagnostics for the TTS test button.
 * - v1.34b: (FIX) Ensured the voice list loads and unified element IDs.
 * - v1.34: Added a new voice selector for testing.
 * - v1.32: Added support for the TTS test sentence.
 * - v1.31: Expanded the TTS admin tooling.
 * - v1.19: Media URL reset helper, error sound picker, and fallback test button.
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

      // 1.36m: TTS rate/pitch/volume validation removed from here
      // because those controls now live on the dedicated TTS tab.

      if (!valid) e.preventDefault();
    });

  }); // DOM ready end
})(jQuery);







