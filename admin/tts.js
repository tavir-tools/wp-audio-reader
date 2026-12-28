/*
 * WP Audio Reader - TTS Settings JS
 * Version: 4.1
 *
 * Provides:
 * - Voice list loading
 * - Test playback (with debug alert)
 * - Input reset
 * - Validation (regex filters + rate/pitch ranges)
 *
 * Changelog:
 * - v1.36M: Added validation for Rate / Pitch ranges (0.5-2.0).
 * - v1.36: Removed fallback validation (field removed from PHP).
 */
(function($){
  const { __, sprintf } = wp.i18n;

  $(document).ready(function(){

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

    // === voice loading ===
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

    // === reset buttons ===
    $('.wp-audio-reader-reset-tts').on('click', function(e){
      e.preventDefault();
      const t = $(this).data('target');
      if (t==='rate') $('#wp-audio-reader-tts-rate').val('1.0');
      if (t==='pitch') $('#wp-audio-reader-tts-pitch').val('1.0');
    });

    $('.wp-audio-reader-reset-rules').on('click', function(e){
      e.preventDefault();
      ['#wp-audio-reader-sentence-endings', '#wp-audio-reader-abbreviation-rules', '#wp-audio-reader-exclude-selectors', '#wp-audio-reader-regex-rules']
        .forEach(selector => {
          const field = $(selector);
          if (!field.length) return;
          const defaultVal = field.data('default');
          if (typeof defaultVal === 'undefined') {
            field.val('');
          } else {
            field.val(defaultVal);
          }
        });
    });

    // === play test ===
    $('#wp-audio-reader-tts-test-play').on('click', function(e){
      e.preventDefault();
      if (!('speechSynthesis' in window)) {
        alert( __( 'Your browser does not support TTS.', 'wp-audio-reader' ) );
        return;
      }

      const defaultSample = 'The quick brown fox jumps over the lazy dog.';
      const text = $('input[name="wp_audio_reader_tts[tts_test]"]').val().trim() ||
                   defaultSample;
      const lang = $('select[name="wp_audio_reader_tts[tts_lang]"]').val() ||
                   $('input[name="wp_audio_reader_tts[tts_lang_custom]"]').val() || 'en-US';
      const voiceName = $('#wp-audio-reader-tts-test-voice').val();
      const rate = parseFloat($('#wp-audio-reader-tts-rate').val()) || 1.0;
      const pitch = parseFloat($('#wp-audio-reader-tts-pitch').val()) || 1.0;
      const utter = new SpeechSynthesisUtterance(text);
      utter.lang = lang;
      utter.rate = rate;
      utter.pitch = pitch;

      const voices = window.speechSynthesis.getVoices();
      if (voiceName) {
        const match = voices.find(v => v.name === voiceName);
        if (match) utter.voice = match;
      }

      window.speechSynthesis.cancel();
      window.speechSynthesis.speak(utter);

      alert(
        sprintf(
          __( 'TTS test started!\nText: %1$s\nLang: %2$s\nVoice: %3$s\nRate: %4$s\nPitch: %5$s', 'wp-audio-reader' ),
          text,
          lang,
          voiceName || __( '(default)', 'wp-audio-reader' ),
          rate,
          pitch
        )
      );
    });

    // === validate form ===
    $('#wp-audio-reader-tts-form').on('submit', function(e){
      let valid = true;

      const abbrRules = $('textarea[name="wp_audio_reader_tts[abbreviation_replacements]"]').val().split("\n");
      abbrRules.forEach((line, idx)=>{
        const trimmed = line.trim();
        if (!trimmed) return;
        if (!trimmed.includes("=>")) {
          alert( sprintf( __( "Abbreviation rule at line %d must contain '=>'.", 'wp-audio-reader' ), idx + 1 ) );
          valid = false;
        }
      });

      const regexRules = $('textarea[name="wp_audio_reader_tts[regex_filters]"]').val().split("\n");
      regexRules.forEach((line, idx)=>{
        const trimmed = line.trim();
        if (!trimmed) return;
        if (!trimmed.includes("=>")) {
          alert( sprintf( __( "Regex rule at line %d must contain '=>'.", 'wp-audio-reader' ), idx + 1 ) );
          valid = false;
          return;
        }
        const left = trimmed.split('=>')[0].trim();
        if (left && left.startsWith('/') && !left.endsWith('/')) {
          alert( sprintf( __( "Regex rule at line %d should close the pattern with '/'.", 'wp-audio-reader' ), idx + 1 ) );
          valid = false;
        }
      });

      // 1.36M: rate/pitch range check
      const rate = parseFloat($('#wp-audio-reader-tts-rate').val());
      const pitch = parseFloat($('#wp-audio-reader-tts-pitch').val());
      if (isNaN(rate) || rate < 0.5 || rate > 2.0) {
        alert( __( 'TTS Rate must be between 0.5 and 2.0', 'wp-audio-reader' ) );
        valid = false;
      }
      if (isNaN(pitch) || pitch < 0.5 || pitch > 2.0) {
        alert( __( 'TTS Pitch must be between 0.5 and 2.0', 'wp-audio-reader' ) );
        valid = false;
      }

      if (!valid) e.preventDefault();
    });

  });
})(jQuery);







