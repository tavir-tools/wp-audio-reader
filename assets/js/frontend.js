/*
 * WP Audio Reader – Frontend
 * Version: 2.39.1
 *
 * Changelog:
 * - v2.11: TTS setup panel tesztmondat gomb + Firefox figyelmeztetés.
 * - v2.10: TTS nyelvszűrés a hallgatói menüben + választás tárolása localStorage-ban.
 * - v2.07: Pause → Play már nem indul el az első mondattól, hanem az aktuális mondattól folytat.
 *          Csúszka húzáskor: ha játszik → folytat új helytől, ha áll → csak index állítás.
 *          Mute: ha áll, csak állapotot vált, nem indít lejátszást.
 * - v2.06: TTS progress bar mondatszám alapú.
 *          Ha húzás közben játszik -> folytat új helytől.
 *          Ha stopban van -> nem indul el, csak beállítja az indexet.
 *          Mute gomb: ha áll, nem indítja el a lejátszást, csak állapotot vált.
 * - v2.05: TTS vezérlés kiegészítve:
 *          progress bar -> mondatra ugrás,
 *          mute -> újrajátszás 0 hangerővel,
 *          rew/fwd -> mondatléptetés,
 *          volume slider -> új hangerő + újrajátszás,
 *          speed gomb -> új sebesség + újrajátszás.
 *          Debug panel frissül (pitch, volume, speed).
 * - v2.03: Szövegkinyerés kiegészítve: kizárja a .ez-toc-title, .ez-toc-title-toggle,
 *          .ez-toc-pull-right elemeket, valamint a .post-item-metadata.entry-meta után
 *          leáll. Play/Pause javítva: Pause nem léptet új mondatra.
 * - v2.02: Szövegkinyerés a cikkből (entry-content/article), kizárások (pl. Tartalomjegyzék),
 *          rövidítésbővítés, mondatlista előállítása. Debug panelben kinyert szöveg és mondatszám.
 * - v2.0: TTS setup panel integrálva (voice select, pitch slider, lang info, debug).
 *         Mondatbontás + queue alapú TTS lejátszás Play/Pause/Stop kezeléssel.
 *         Debug panel kiegészítve voice/lang/rate/pitch/volume értékekkel.
 * - v1.30: TTS ágon nincs <audio>, helyette data-tts="1".
 *          Ha a böngésző támogatja a speechSynthesis API-t,
 *          akkor "Még nem implementált" felolvasás történik.
 *          UI szinkron megmarad (play/pause/mute).
 * - v1.28: Asztali nézetben különválasztva:
 *          - Nyitáskor (beágyazottból) középre-alul igazítás.
 *          - Méretváltáskor az aktuális hely megőrzése, csak kilógás ellenőrzése.
 * - v1.27: Bezáráskor pause, nyitáskor középre igazítás.
 * - v1.26: Mobilon fix pozíció, drag tiltva.
 */

(function(){
  const { __, sprintf } = wp.i18n;

  const rawRuleData = window.wp_audio_reader_tts_rules || {};
  const defaultsData = rawRuleData.defaults || {};
  const defaultRuleData = {
    sentence_endings: ['.', '!', '?', '…', ':', ';'],
    abbreviations: [
      { search: 'etc.', replacement: __( 'et cetera', 'wp-audio-reader' ) },
      { search: 'pl.', replacement: __( 'például', 'wp-audio-reader' ) },
      { search: 'kb.', replacement: __( 'körülbelül', 'wp-audio-reader' ) },
      { search: 'stb.', replacement: __( 'és a többi', 'wp-audio-reader' ) },
      { search: 'Dr.', replacement: __( 'Doctor', 'wp-audio-reader' ) },
      { search: 'Mr.', replacement: __( 'Mister', 'wp-audio-reader' ) }
    ],
    exclude_selectors: [
      '.ez-toc-container',
      '.wp-audio-reader',
      'nav',
      'footer',
      '.sidebar',
      '.related-posts',
      '#comments',
      '.oldalsáv',
      '.kapcsolodo-cikkek',
      '#hozzaszolasok'
    ],
    regex_rules: [
      { pattern: '\\d+V', replacement: __( 'volt', 'wp-audio-reader' ), flags: 'g', raw: '/\\d+V/' },
      { pattern: '\\d+mg', replacement: __( 'milligram', 'wp-audio-reader' ), flags: 'g', raw: '/\\d+mg/' },
      { pattern: 'km\\/h', replacement: __( 'kilometers per hour', 'wp-audio-reader' ), flags: 'g', raw: '/km\\/h/' },
      { pattern: 'Dr\\.', replacement: __( 'Doctor', 'wp-audio-reader' ), flags: 'g', raw: '/Dr\\./' },
      { pattern: 'Mr\\.', replacement: __( 'Mister', 'wp-audio-reader' ), flags: 'g', raw: '/Mr\\./' }
    ]
  };

  const fallbackMessages = {
    invalid_regex: __( '⚠ Invalid regex skipped: %s', 'wp-audio-reader' ),
    invalid_selector: __( '⚠ Invalid selector ignored: %s', 'wp-audio-reader' ),
    warnings_title: __( 'Warnings:', 'wp-audio-reader' )
  };

  const sentenceEndings = Array.isArray(rawRuleData.sentence_endings) && rawRuleData.sentence_endings.length
    ? rawRuleData.sentence_endings
    : defaultRuleData.sentence_endings;
  const sentenceEndingsSorted = sentenceEndings.slice().sort((a, b) => (b?.length || 0) - (a?.length || 0));

  const abbreviationRules = (() => {
    if (!Array.isArray(rawRuleData.abbreviations) || !rawRuleData.abbreviations.length) {
      return defaultRuleData.abbreviations;
    }
    const filtered = rawRuleData.abbreviations.filter(rule => {
      if (!rule) return false;
      return !!String(rule.search || '').trim();
    });
    return filtered.length ? filtered : defaultRuleData.abbreviations;
  })();

  const regexRules = (() => {
    if (Array.isArray(rawRuleData.regex_rules) && rawRuleData.regex_rules.length) {
      return rawRuleData.regex_rules.filter(rule => rule && rule.pattern);
    }
    return Array.isArray(defaultRuleData.regex_rules) ? defaultRuleData.regex_rules : [];
  })();

  const excludeSelectors = (() => {
    const rawExclude = rawRuleData.exclude_selectors;

    const toList = (value) => {
      if (Array.isArray(value)) {
        return value;
      }
      if (typeof value === 'string') {
        return value.split(/\s*,\s*|\r?\n/);
      }
      return [];
    };

    const normalized = toList(rawExclude)
      .map(sel => (sel || '').trim())
      .filter(Boolean);

    if (normalized.length) {
      return normalized;
    }

    return defaultRuleData.exclude_selectors.slice();
  })();

  const invalidSelectorLabel = __( 'Invalid selector skipped', 'wp-audio-reader' );

  const ruleMessages = Object.assign({}, fallbackMessages, rawRuleData.messages || {});
  const DEFAULT_SPEED_STEPS = [0.75, 1.0, 1.25, 1.5, 2.0];

  const floatingTitleBehaviorRaw = typeof rawRuleData.floating_title_behavior === 'string'
    ? rawRuleData.floating_title_behavior
    : 'truncate';
  const floatingTitleBehavior = ['truncate', 'scroll_left', 'scroll_right', 'none'].includes(floatingTitleBehaviorRaw)
    ? floatingTitleBehaviorRaw
    : 'truncate';
  const floatingTitleLength = clampInt(
    rawRuleData.title_length === undefined ? 40 : rawRuleData.title_length,
    20,
    120
  );

  function escapeRegExp(str){
    return String(str || '').replace(/([.*+?^${}()|[\]\\])/g, '\\$1');
  }

  function escapeHtml(str){
    return String(str || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function clamp(value, min, max){
    const num = parseFloat(value);
    if (!Number.isFinite(num)) return min;
    if (num < min) return min;
    if (num > max) return max;
    return num;
  }

  function formatNumber(value, decimals = 2){
    const num = parseFloat(value);
    if (!Number.isFinite(num)) return '0';
    const fixed = num.toFixed(decimals);
    return fixed.replace(/\.0+$/, '').replace(/(\.\d*?)0+$/, '$1');
  }

  function formatOneDecimal(value){
    const num = parseFloat(value);
    if (!Number.isFinite(num)) return '0.0';
    return (Math.round(num * 10) / 10).toFixed(1);
  }

  function clampOneDecimal(value, min, max){
    const clamped = clamp(value, min, max);
    return parseFloat(formatOneDecimal(clamped));
  }

  function clampInt(value, min, max){
    const num = parseInt(value, 10);
    if (!Number.isFinite(num)) return min;
    if (num < min) return min;
    if (num > max) return max;
    return num;
  }

  function applyFloatingTitleBehavior(titleWrap, behavior, limit){
    if (!titleWrap) return;
    const titleTextNode = titleWrap.querySelector('.war-float-title-text') || titleWrap;
    const original = titleWrap.dataset.originalTitle || titleTextNode.textContent || '';

    titleWrap.dataset.originalTitle = original;
    titleTextNode.textContent = original;

    titleWrap.style.maxWidth = `${limit}ch`;
    titleWrap.style.whiteSpace = '';
    titleWrap.style.overflow = '';
    titleTextNode.style.whiteSpace = '';
    titleWrap.classList.remove('war-title-scroll-enabled');

    if (!original) {
      return;
    }

    if (behavior === 'none') {
      titleWrap.style.maxWidth = '100%';
      titleWrap.style.whiteSpace = 'normal';
      titleWrap.style.overflow = 'visible';
      titleTextNode.style.whiteSpace = 'normal';
      return;
    }

    if (behavior === 'truncate') {
      if (original.length > limit) {
        const sliceIndex = Math.max(0, limit - 1);
        titleTextNode.textContent = `${original.slice(0, sliceIndex)}…`;
      }
      return;
    }

    const shouldScroll = original.length > limit;
    if (shouldScroll) {
      titleWrap.classList.add('war-title-scroll-enabled');
    }
  }

  function parseSpeedSteps(raw, fallback = DEFAULT_SPEED_STEPS){
    let source = [];
    if (Array.isArray(raw)) {
      source = raw.slice();
    } else if (typeof raw === 'string') {
      source = raw.split(/[\s,]+/);
    } else if (raw && typeof raw === 'object' && Array.isArray(raw.speed_steps)) {
      source = raw.speed_steps.slice();
    }

    const values = [];
    source.forEach(entry => {
      if (entry === null || entry === undefined) return;
      const str = String(entry).trim();
      if (!str) return;
      const num = parseFloat(str.replace(',', '.'));
      if (!Number.isFinite(num)) return;
      const normalized = Math.max(0.5, Math.min(3.0, Math.round(num * 10) / 10));
      values.push(normalized);
    });

    const unique = Array.from(new Set(values));
    unique.sort((a, b) => a - b);

    if (unique.length) {
      return unique;
    }

    if (fallback) {
      if (Array.isArray(fallback) || typeof fallback === 'string') {
        if (fallback === raw) {
          return DEFAULT_SPEED_STEPS.slice();
        }
        return parseSpeedSteps(fallback, DEFAULT_SPEED_STEPS);
      }
    }

    return DEFAULT_SPEED_STEPS.slice();
  }

  function normalizeSpeedValue(value){
    const num = parseFloat(value);
    if (!Number.isFinite(num)) return 1.0;
    return clampOneDecimal(num, 0.5, 3.0);
  }

  function getNextSpeedStep(current, steps){
    const usable = Array.isArray(steps) && steps.length ? steps.slice() : DEFAULT_SPEED_STEPS.slice();
    const normalized = normalizeSpeedValue(current);
    let index = usable.findIndex(step => Math.abs(step - normalized) < 0.051);
    if (index === -1) {
      let minDiff = Infinity;
      usable.forEach((step, idx) => {
        const diff = Math.abs(step - normalized);
        if (diff < minDiff) {
          minDiff = diff;
          index = idx;
        }
      });
      if (index === -1) {
        index = 0;
      }
    }
    const nextIndex = (index + 1) % usable.length;
    return clampOneDecimal(usable[nextIndex], 0.5, 3.0);
  }

  function formatSpeedButtonLabel(value){
    return `${String(formatOneDecimal(value)).replace(/\.0$/, '')}×`;
  }

  function renderListSection(title, items, options = {}){
    const { asCode = false } = options;
    const safeItems = (items || [])
      .map(item => String(item || '').trim())
      .filter(Boolean);
    if (!safeItems.length) return '';
    const listItems = safeItems
      .map(item => {
        const content = escapeHtml(item);
        return `<li>${asCode ? `<code>${content}</code>` : content}</li>`;
      })
      .join('');
    return `<div class="war-tts-debug-section"><strong>${escapeHtml(title)}</strong><ul>${listItems}</ul></div>`;
  }

  function formatWarning(type, value){
    const template = ruleMessages[type] || fallbackMessages[type];
    if (!template) return '';
    return template.includes('%s') ? sprintf(template, value) : template;
  }

  function addWarning(warnings, type, value){
    if (!Array.isArray(warnings)) return;
    const message = formatWarning(type, value);
    if (!message) return;
    if (!warnings.includes(message)) warnings.push(message);
  }
  function fmt(t){
    if (!isFinite(t) || t < 0) return "00:00";
    const m = Math.floor(t/60), s = Math.floor(t%60);
    return String(m).padStart(2,"0")+":"+String(s).padStart(2,"0");
  }

  function extractArticleText(warnings = []){
    let root = document.querySelector("article") || document.querySelector(".entry-content") || document.querySelector("main");
    if (!root) return "";

    let clone = root.cloneNode(true);

    excludeSelectors.forEach(sel=>{
      const target = (sel || '').trim();
      if (!target) return;
      try {
        clone.querySelectorAll(target).forEach(el=>el.remove());
      } catch (err) {
        console.warn(invalidSelectorLabel, target, err);
        addWarning(warnings, 'invalid_selector', target);
      }
    });

    const stopEl = clone.querySelector(".post-item-metadata.entry-meta");
    if (stopEl){
      let el = stopEl.nextSibling;
      while (el){
        let next = el.nextSibling;
        el.remove();
        el = next;
      }
    }

    return (clone.innerText || "").trim();
  }

  function applyReplacements(input, warnings = []){
    let output = String(input || '');

    abbreviationRules.forEach(rule => {
      const search = (rule.search || '').trim();
      if (!search) return;
      const replacement = rule.replacement != null ? String(rule.replacement) : '';
      const regex = new RegExp(`\\b${escapeRegExp(search)}\\b`, 'gi');
      output = output.replace(regex, replacement);
    });

    regexRules.forEach(rule => {
      const pattern = rule.pattern || '';
      if (!pattern) return;
      let flags = rule.flags || 'g';
      if (typeof flags === 'string' && !flags.includes('g')) {
        flags += 'g';
      }
      const replacement = rule.replacement != null ? String(rule.replacement) : '';
      try {
        const regex = new RegExp(pattern, flags || 'g');
        output = output.replace(regex, replacement);
      } catch (err) {
        addWarning(warnings, 'invalid_regex', rule.raw || pattern);
      }
    });

    return output;
  }

  function initPlayer(root){
    const isTTS = root.dataset.tts === "1";
    const audio = isTTS ? null : root.querySelector(".war-audio");

    const miniPlay  = root.querySelector(".war-mini .war-btn-play");
    const miniMute  = root.querySelector(".war-mini .war-btn-mute");
    const miniProg  = root.querySelector(".war-mini .war-progress");
    const miniTime  = root.querySelector(".war-mini .war-time");
    const btnMore   = root.querySelector(".war-btn-more");
    const btnSetup  = root.querySelector(".war-btn-setup");

    const floatBox   = root.querySelector(".war-float");
    const floatClose = root.querySelector(".war-float-close");
    const fPlay      = root.querySelector(".war-float .controls .war-btn-play");
    const fRew       = root.querySelector(".war-btn-rew");
    const fFwd       = root.querySelector(".war-btn-fwd");
    const fSpeed     = root.querySelector(".war-btn-speed");
    const fProg      = root.querySelector(".war-float .war-progress");
    const fTime      = root.querySelector(".war-float .war-time");
    const fVol       = root.querySelector(".war-volume");
    const fMute      = root.querySelector(".war-float .controls .war-btn-mute");

    const fToggle    = root.querySelector(".war-float-toggle");
    const smBox      = root.querySelector(".war-supermini");
    const smPlay     = smBox ? smBox.querySelector(".sm-bottom .war-btn-play") : null;
    const smRew      = smBox ? smBox.querySelector(".sm-mid .war-btn-rew") : null;
    const smFwd      = smBox ? smBox.querySelector(".sm-mid .war-btn-fwd") : null;
    const smMute     = smBox ? smBox.querySelector(".sm-bottom .war-btn-mute") : null;

    const fTitle     = root.querySelector(".war-float-title");
    if (fTitle) {
      applyFloatingTitleBehavior(fTitle, floatingTitleBehavior, floatingTitleLength);
    }

    let isPlaying = false;
    let isMuted   = false;
    let utter     = null;
    let userStopped = false;

    let ttsSentences = [];
    let ttsWarnings = [];
    let ttsProcessedText = '';
    let ttsIndex     = 0;
    let ttsVoice     = null;
    const ttsSetup    = root.querySelector(".war-tts-setup");
    const ttsVoiceSel = ttsSetup ? ttsSetup.querySelector("#war-tts-voice") : null;
    const ttsLangSel  = ttsSetup ? ttsSetup.querySelector("#war-tts-lang") : null;
    const ttsPitchInp = ttsSetup ? ttsSetup.querySelector("#war-tts-pitch") : null;
    const ttsDebugBox = ttsSetup ? ttsSetup.querySelector(".war-tts-debug") : null;
    const ttsTestBtn  = ttsSetup ? ttsSetup.querySelector(".war-tts-test-btn") : null;
    const ttsWarning  = ttsSetup ? ttsSetup.querySelector(".war-tts-warning") : null;
    const ttsTestSample = ttsSetup ? (ttsSetup.dataset.testSentence || "") : "";

    const TTS_LANG_KEY   = "wp-audio-reader-tts-lang";
    const TTS_VOICE_KEY  = "wp-audio-reader-tts-voice";
    const MP3_VOLUME_KEY = "wp-audio-reader-mp3-volume";
    const TTS_PITCH_KEY  = "wp-audio-reader-tts-pitch";
    const TTS_VOLUME_KEY = "wp-audio-reader-tts-volume";
    const TTS_RATE_KEY   = "wp-audio-reader-tts-rate";

    function readStored(key, fallback = null){
      try {
        const value = window.localStorage.getItem(key);
        return value === null ? fallback : value;
      } catch (err) {
        return fallback;
      }
    }
    function writeStored(key, value){
      try {
        window.localStorage.setItem(key, String(value));
      } catch (err) {
        /* no-op */
      }
    }
    function readStoredNumber(key){
      const raw = readStored(key, null);
      if (raw === null || raw === '') return null;
      const num = parseFloat(raw);
      return Number.isFinite(num) ? num : null;
    }

    const dataset = root.dataset || {};
    const defaultMp3Volume = clamp(dataset.mp3DefaultVolume ?? dataset.volume ?? (defaultsData.mp3_volume ?? 0.9), 0, 1);
    const defaultTtsPitch  = clampOneDecimal(dataset.ttsDefaultPitch ?? (defaultsData.tts_pitch ?? 1.0), 0.5, 2.0);
    const defaultTtsRate   = clampOneDecimal(dataset.ttsDefaultRate ?? (defaultsData.tts_rate ?? 1.0), 0.5, 3.0);
    const defaultTtsVolume = clampOneDecimal(dataset.ttsDefaultVolume ?? (defaultsData.tts_volume ?? 1.0), 0, 1);
    const defaultMp3Skip   = clamp(dataset.mp3Skip ?? (defaultsData.mp3_skip ?? 10), 1, 600);
    const defaultTtsSkipForward  = clampInt(dataset.ttsSkipForward ?? (defaultsData.tts_skip_forward ?? 1), 1, 999);
    const defaultTtsSkipBackward = clampInt(dataset.ttsSkipBackward ?? (defaultsData.tts_skip_backward ?? 1), 1, 999);
    const speedSteps = parseSpeedSteps(dataset.speedSteps ?? defaultsData.speed_steps, DEFAULT_SPEED_STEPS);

    const storedMp3Volume = readStoredNumber(MP3_VOLUME_KEY);
    const storedTtsPitch  = readStoredNumber(TTS_PITCH_KEY);
    const storedTtsVolume = readStoredNumber(TTS_VOLUME_KEY);
    const storedTtsRate   = readStoredNumber(TTS_RATE_KEY);

    let mp3Volume = clamp(storedMp3Volume ?? defaultMp3Volume, 0, 1);
    if (storedMp3Volume === null) {
      writeStored(MP3_VOLUME_KEY, mp3Volume);
    }

    let ttsPitch = clampOneDecimal(storedTtsPitch ?? defaultTtsPitch, 0.5, 2.0);
    if (storedTtsPitch === null || formatOneDecimal(storedTtsPitch) !== formatOneDecimal(ttsPitch)) {
      writeStored(TTS_PITCH_KEY, formatOneDecimal(ttsPitch));
    }

    let ttsRate = clamp(storedTtsRate ?? defaultTtsRate, 0.5, 3.0);
    if (storedTtsRate === null) {
      writeStored(TTS_RATE_KEY, formatOneDecimal(ttsRate));
    }

    let ttsVolume = clampOneDecimal(storedTtsVolume ?? defaultTtsVolume, 0, 1);
    if (storedTtsVolume === null || formatOneDecimal(storedTtsVolume) !== formatOneDecimal(ttsVolume)) {
      writeStored(TTS_VOLUME_KEY, formatOneDecimal(ttsVolume));
    }

    const mp3SkipSeconds = defaultMp3Skip;
    const ttsSkipForwardCount = defaultTtsSkipForward;
    const ttsSkipBackwardCount = defaultTtsSkipBackward;

    let storedLang = readStored(TTS_LANG_KEY, "all");
    let storedVoiceName = readStored(TTS_VOICE_KEY, "");
    if (!ttsLangSel) {
      storedLang = "all";
    }
    if (ttsLangSel) {
      const hasStored = Array.from(ttsLangSel.options || []).some(opt => opt.value === storedLang);
      if (!hasStored) storedLang = "all";
      ttsLangSel.value = storedLang;
    }

    if (!isTTS && audio) {
      audio.volume = mp3Volume;
    }
    if (fVol) {
      fVol.value = String(isTTS ? formatOneDecimal(ttsVolume) : mp3Volume);
    }
    if (ttsPitchInp) {
      ttsPitchInp.value = formatOneDecimal(ttsPitch);
    }

    function setPlayUI(playing){
      const icon = playing ? "⏸" : "▶";
      [miniPlay, fPlay, smPlay].forEach(btn=>{
        if(!btn) return;
        btn.textContent = icon;
        btn.setAttribute("aria-pressed", playing ? "true" : "false");
      });
    }
    function updateMuteUI(){
      [miniMute, fMute, smMute].forEach(btn=>{
        if (!btn) return;
        btn.textContent = isMuted ? "🔇" : "🔊";
      });
    }
    function updateTimeUI(){
      if (isTTS) {
        if (miniTime) miniTime.textContent = (ttsIndex+1) + " / " + ttsSentences.length;
        if (fTime)    fTime.textContent    = (ttsIndex+1) + " / " + ttsSentences.length;
        if (miniProg) { miniProg.max = ttsSentences.length || 0; miniProg.value = ttsIndex || 0; }
        if (fProg)    { fProg.max    = ttsSentences.length || 0; fProg.value    = ttsIndex || 0; }
      } else {
        const cur = fmt(audio.currentTime);
        const dur = fmt(audio.duration);
        if (miniTime) miniTime.textContent = cur + " / " + dur;
        if (fTime)    fTime.textContent    = cur + " / " + dur;
        if (miniProg) { miniProg.max = audio.duration || 0; miniProg.value = audio.currentTime || 0; }
        if (fProg)    { fProg.max    = audio.duration || 0; fProg.value    = audio.currentTime || 0; }
      }
    }

    function splitIntoSentences(text){
      if (!text) return [];
      const sentences = [];
      let buffer = '';
      let i = 0;
      const source = String(text);

      while (i < source.length){
        let matched = null;
        let matchLength = 0;
        for (const ending of sentenceEndingsSorted){
          if (!ending) continue;
          if (source.substr(i, ending.length) === ending){
            matched = ending;
            matchLength = ending.length;
            break;
          }
        }

        if (matched){
          const prevChar = source[i - 1] || '';
          const nextChar = source[i + matchLength] || '';
          if (matched === '.' && /\d/.test(prevChar) && /\d/.test(nextChar)){
            buffer += source[i];
            i += 1;
            continue;
          }

          buffer += matched;
          i += matchLength;

          while (i < source.length && /\s/.test(source[i])){
            buffer += source[i];
            i += 1;
          }

          const trimmed = buffer.trim();
          if (trimmed) sentences.push(trimmed);
          buffer = '';
          continue;
        }

        buffer += source[i];
        i += 1;
      }

      const tail = buffer.trim();
      if (tail) sentences.push(tail);
      return sentences;
    }

    function loadVoices(){
      if (!window.speechSynthesis) return [];
      return window.speechSynthesis.getVoices();
    }

    function getLangFilter(){
      return (ttsLangSel?.value || storedLang || "all").toLowerCase();
    }

    function getFilteredVoices(){
      const voices = loadVoices();
      const filter = getLangFilter();
      if (filter === "all") return voices;
      return voices.filter(v => {
        const lang = (v.lang || "").toLowerCase();
        if (!lang) return false;
        if (filter === "hu") return lang.startsWith("hu");
        if (filter === "en") return lang.startsWith("en");
        return true;
      });
    }

    function selectVoice(){
      const voices = getFilteredVoices();
      if (!voices.length) return null;
      const selName = ttsVoiceSel?.value || storedVoiceName || "";
      let v = voices.find(x=>x.name===selName);
      if (!v) v = voices.find(x=>x.default) || voices[0];
      return v || null;
    }

    const isFirefox = typeof navigator !== "undefined" && /firefox/i.test(navigator.userAgent || "");
    const speechSupported = typeof window !== "undefined" && "speechSynthesis" in window;
    if (ttsWarning && (!speechSupported || isFirefox)) {
      ttsWarning.style.display = "block";
    }
    if (ttsTestBtn && !speechSupported) {
      ttsTestBtn.disabled = true;
    }

    if (ttsPitchInp) {
      const syncPitchInput = () => {
        const val = clampOneDecimal(ttsPitchInp.value ?? ttsPitch, 0.5, 2.0);
        ttsPitch = val;
        ttsPitchInp.value = formatOneDecimal(val);
        writeStored(TTS_PITCH_KEY, formatOneDecimal(val));
      };
      ["input", "change", "blur"].forEach(evt => {
        ttsPitchInp.addEventListener(evt, syncPitchInput);
      });
    }

    function adjustTtsIndexByCount(step){
      if (!ttsSentences.length) {
        updateTimeUI();
        return;
      }

      const rawStep = Number(step);
      if (!Number.isFinite(rawStep) || rawStep === 0) {
        if (!isPlaying) {
          updateTimeUI();
        }
        return;
      }

      let normalized = rawStep > 0 ? Math.floor(rawStep) : Math.ceil(rawStep);
      if (normalized === 0) {
        normalized = rawStep > 0 ? 1 : -1;
      }

      const maxIndex = Math.max(0, ttsSentences.length - 1);
      const targetIndex = clamp(ttsIndex + normalized, 0, maxIndex);

      if (targetIndex === ttsIndex) {
        if (!isPlaying) {
          updateTimeUI();
        }
        return;
      }

      ttsIndex = targetIndex;
      if (isPlaying) {
        ttsRestart();
      } else {
        updateTimeUI();
      }
    }

    function ttsRestart(){
      if (speechSynthesis.speaking) speechSynthesis.cancel();
      if (ttsIndex < 0) ttsIndex = 0;
      if (ttsIndex >= ttsSentences.length) ttsIndex = ttsSentences.length-1;
      if (isPlaying) ttsSpeakNext();
    }

    function ttsSpeakNext(){
      if (ttsIndex >= ttsSentences.length){
        isPlaying = false;
        setPlayUI(false);
        return;
      }
      userStopped = false;
      const voices = loadVoices();
      ttsVoice = selectVoice();
      const sentence = ttsSentences[ttsIndex];
      utter = new SpeechSynthesisUtterance(sentence);
      utter.voice = ttsVoice;
      utter.pitch = ttsPitch;
      utter.rate  = ttsRate;
      utter.volume = isMuted ? 0 : ttsVolume;
      utter.onend = ()=>{
        if (userStopped) return;
        ttsIndex++;
        updateTimeUI();
        ttsSpeakNext();
      };
      speechSynthesis.speak(utter);
      isPlaying = true;
      setPlayUI(true);
      updateTimeUI();

      if (ttsDebugBox){
        const debugLines = [
          `<strong>${ __( 'TTS Debug', 'wp-audio-reader' ) }</strong>`,
          sprintf( __( 'Sentence: %1$d/%2$d', 'wp-audio-reader' ), ttsIndex + 1, ttsSentences.length ),
          sprintf( __( 'Lang: %s', 'wp-audio-reader' ), utter.lang || __( '(auto)', 'wp-audio-reader' ) ),
          sprintf( __( 'Voice: %s', 'wp-audio-reader' ), ttsVoice?.name || __( '(default)', 'wp-audio-reader' ) ),
          sprintf( __( 'Pitch: %s', 'wp-audio-reader' ), formatNumber(utter.pitch) ),
          sprintf( __( 'Volume: %s', 'wp-audio-reader' ), formatNumber(utter.volume) ),
          sprintf( __( 'Speed: %s', 'wp-audio-reader' ), formatNumber(utter.rate) )
        ];

        const adminDefaultsItems = [
          sprintf( __( 'Default pitch (admin): %s', 'wp-audio-reader' ), formatNumber(defaultTtsPitch) ),
          sprintf( __( 'Default volume (admin): %s', 'wp-audio-reader' ), formatNumber(defaultTtsVolume) ),
          sprintf( __( 'Default speed (admin): %s', 'wp-audio-reader' ), formatNumber(defaultTtsRate) ),
          sprintf( __( 'Default MP3 volume (admin): %s', 'wp-audio-reader' ), formatNumber(defaultMp3Volume) )
        ];
        const adminDefaultsSection = renderListSection( __( 'Admin defaults', 'wp-audio-reader' ), adminDefaultsItems );

        const sentenceSection = renderListSection(
          __( 'Sentence rules', 'wp-audio-reader' ),
          sentenceEndings,
          { asCode: true }
        );
        const abbreviationSection = renderListSection(
          __( 'Abbreviation rules', 'wp-audio-reader' ),
          abbreviationRules.map(rule => `${rule.search || ''} → ${rule.replacement || ''}`),
          { asCode: true }
        );
        const excludeSection = renderListSection(
          __( 'Exclude selectors', 'wp-audio-reader' ),
          excludeSelectors,
          { asCode: true }
        );
        const regexSection = renderListSection(
          __( 'Regex rules', 'wp-audio-reader' ),
          regexRules.map(rule => {
            const pattern = String(rule.pattern || '');
            const flags = String(rule.flags || '');
            const replacement = String(rule.replacement || '');
            const regexLabel = `/${pattern}/${flags}`;
            return `${regexLabel} → ${replacement}`;
          }),
          { asCode: true }
        );
        const rulesBlock = [sentenceSection, abbreviationSection, excludeSection, regexSection]
          .filter(Boolean)
          .join('');

        const extractedTextLabel = `<div><strong>${ __( 'Extracted Text:', 'wp-audio-reader' ) }</strong></div>`;
        const sentenceCount = `<div><strong>${ __( 'Sentence count:', 'wp-audio-reader' ) }</strong> ${ ttsSentences.length }</div>`;
        const warningsTitle = ruleMessages.warnings_title || fallbackMessages.warnings_title;
        const warningsBlock = ttsWarnings.length
          ? `<div class="war-tts-warnings"><strong>${escapeHtml(warningsTitle)}</strong><ul>${ttsWarnings.map(msg => `<li>${escapeHtml(msg)}</li>`).join('')}</ul></div>`
          : '';

        ttsDebugBox.innerHTML = `
          ${debugLines.join('<br>')}<br><hr>
          ${adminDefaultsSection}
          ${rulesBlock}
          <hr>
          ${extractedTextLabel}
          <pre style="white-space: pre-wrap; font-family: monospace;">${escapeHtml(ttsProcessedText || ttsSentences.join(' '))}</pre>
          ${sentenceCount}
          ${warningsBlock}
        `;
      }
    }

    function ttsPlay(){
      if (!window.speechSynthesis) {
        console.warn( __( 'Speech synthesis is not supported.', 'wp-audio-reader' ) );
        return;
      }
      if (ttsSentences.length === 0){
        ttsWarnings = [];
        const text = extractArticleText(ttsWarnings);
        ttsProcessedText = applyReplacements(text, ttsWarnings);
        ttsSentences = splitIntoSentences(ttsProcessedText);
      }
      const sliderPitch = parseFloat(ttsPitchInp?.value ?? ttsPitch);
      if (Number.isFinite(sliderPitch)) {
        const normalizedPitch = clampOneDecimal(sliderPitch, 0.5, 2.0);
        ttsPitch = normalizedPitch;
        if (ttsPitchInp) {
          ttsPitchInp.value = formatOneDecimal(normalizedPitch);
        }
        writeStored(TTS_PITCH_KEY, formatOneDecimal(normalizedPitch));
      }
      const sliderVolume = parseFloat(fVol?.value ?? ttsVolume);
      if (Number.isFinite(sliderVolume)) {
        const normalizedVolume = clampOneDecimal(sliderVolume, 0, 1);
        ttsVolume = normalizedVolume;
        if (fVol) {
          fVol.value = formatOneDecimal(normalizedVolume);
        }
        writeStored(TTS_VOLUME_KEY, formatOneDecimal(normalizedVolume));
      }
      window.speechSynthesis.cancel();
      ttsSpeakNext();
    }
    function ttsPause(){
      if (speechSynthesis.speaking) {
        userStopped = true;
        speechSynthesis.cancel();
      }
      isPlaying = false;
      setPlayUI(false);
    }

    function togglePlay(){
      if (isTTS) {
        if (isPlaying) { ttsPause(); } else { ttsPlay(); }
      } else {
        audio.paused ? audio.play().catch(console.error) : audio.pause();
      }
    }
    if (miniPlay) miniPlay.addEventListener("click", togglePlay);
    if (fPlay)    fPlay.addEventListener("click", togglePlay);
    if (smPlay)   smPlay.addEventListener("click", togglePlay);

    function toggleMute(){
      if (isTTS) {
        isMuted = !isMuted;
        updateMuteUI();
        if (isPlaying) ttsRestart();
      } else {
        audio.muted=!audio.muted;
        updateMuteUI();
      }
    }
    if (miniMute) miniMute.addEventListener("click", toggleMute);
    if (fMute)    fMute.addEventListener("click", toggleMute);
    if (smMute)   smMute.addEventListener("click", toggleMute);

    function handleTTSProgress(targetIndex){
      if (targetIndex < 0) targetIndex = 0;
      if (targetIndex >= ttsSentences.length) targetIndex = ttsSentences.length-1;
      ttsIndex = targetIndex;
      if (isPlaying) ttsRestart();
      updateTimeUI();
    }
    if (isTTS){
      if (miniProg) miniProg.addEventListener("input", ()=>{ handleTTSProgress(parseInt(miniProg.value||"0")); });
      if (fProg)    fProg.addEventListener("input", ()=>{ handleTTSProgress(parseInt(fProg.value||"0")); });
      if (fRew) fRew.addEventListener("click", ()=>{
        adjustTtsIndexByCount(-ttsSkipBackwardCount);
      });
      if (fFwd) fFwd.addEventListener("click", ()=>{
        adjustTtsIndexByCount(ttsSkipForwardCount);
      });
      if (smRew) smRew.addEventListener("click", ()=>{
        adjustTtsIndexByCount(-ttsSkipBackwardCount);
      });
      if (smFwd) smFwd.addEventListener("click", ()=>{
        adjustTtsIndexByCount(ttsSkipForwardCount);
      });
      if (fVol) fVol.addEventListener("input", ()=>{
        const val = clampOneDecimal(fVol.value ?? ttsVolume, 0, 1);
        ttsVolume = val;
        fVol.value = formatOneDecimal(val);
        writeStored(TTS_VOLUME_KEY, formatOneDecimal(val));
        if (isPlaying) ttsRestart();
      });
      if (fSpeed){
        const usableSteps = speedSteps.length ? speedSteps : DEFAULT_SPEED_STEPS;
        ttsRate = normalizeSpeedValue(ttsRate);
        fSpeed.textContent = formatSpeedButtonLabel(ttsRate);
        fSpeed.addEventListener("click", ()=>{
          const next = getNextSpeedStep(ttsRate, usableSteps);
          ttsRate = next;
          fSpeed.textContent = formatSpeedButtonLabel(next);
          writeStored(TTS_RATE_KEY, formatOneDecimal(next));
          if (isPlaying) ttsRestart();
        });
      }
    }

    if (!isTTS) {
      audio.addEventListener("loadedmetadata", updateTimeUI);
      audio.addEventListener("timeupdate",     updateTimeUI);
      audio.addEventListener("durationchange", updateTimeUI);
      audio.addEventListener("play",  ()=> setPlayUI(true));
      audio.addEventListener("pause", ()=> setPlayUI(false));
      audio.addEventListener("ended", ()=> setPlayUI(false));
      audio.addEventListener("volumechange", ()=>{
        isMuted = audio.muted;
        if (!audio.muted) {
          mp3Volume = clamp(audio.volume, 0, 1);
          if (fVol) fVol.value = String(mp3Volume);
          writeStored(MP3_VOLUME_KEY, mp3Volume);
        }
        updateMuteUI();
      });

      if (miniProg) miniProg.addEventListener("input", ()=>{
        audio.currentTime = parseFloat(miniProg.value||"0");
        updateTimeUI();
      });
      if (fProg)    fProg.addEventListener("input",    ()=>{
        audio.currentTime = parseFloat(fProg.value||"0");
        updateTimeUI();
      });
      if (fVol)     fVol.addEventListener("input", ()=>{
        const val = clamp(fVol.value ?? mp3Volume, 0, 1);
        mp3Volume = val;
        audio.volume = mp3Volume;
        writeStored(MP3_VOLUME_KEY, mp3Volume);
      });

      if (fRew) fRew.addEventListener("click", ()=>{
        const current = audio.currentTime || 0;
        audio.currentTime = Math.max(0, current - mp3SkipSeconds);
        updateTimeUI();
      });
      if (fFwd) fFwd.addEventListener("click", ()=>{
        const current = audio.currentTime || 0;
        const duration = Number.isFinite(audio.duration) ? audio.duration : current + mp3SkipSeconds;
        audio.currentTime = Math.min(duration, current + mp3SkipSeconds);
        updateTimeUI();
      });
      if (smRew) smRew.addEventListener("click", ()=>{
        const current = audio.currentTime || 0;
        audio.currentTime = Math.max(0, current - mp3SkipSeconds);
        updateTimeUI();
      });
      if (smFwd) smFwd.addEventListener("click", ()=>{
        const current = audio.currentTime || 0;
        const duration = Number.isFinite(audio.duration) ? audio.duration : current + mp3SkipSeconds;
        audio.currentTime = Math.min(duration, current + mp3SkipSeconds);
        updateTimeUI();
      });

      if (fSpeed){
        const usableSteps = speedSteps.length ? speedSteps : DEFAULT_SPEED_STEPS;
        const initialRate = normalizeSpeedValue(audio.playbackRate || 1);
        audio.playbackRate = initialRate;
        fSpeed.textContent = formatSpeedButtonLabel(initialRate);
        fSpeed.addEventListener("click", ()=>{
          const currentRate = normalizeSpeedValue(audio.playbackRate || initialRate);
          const next = getNextSpeedStep(currentRate, usableSteps);
          audio.playbackRate = next;
          fSpeed.textContent = formatSpeedButtonLabel(next);
        });
      }
    }

    if (btnSetup && ttsSetup){
      btnSetup.addEventListener("click", ()=>{
        const vis = ttsSetup.style.display==="block";
        ttsSetup.style.display = vis ? "none" : "block";
      });
      function fillVoices(preserveCurrent = true){
        if (!ttsVoiceSel) return;
        const voices = getFilteredVoices();
        const previous = preserveCurrent ? (ttsVoiceSel.value || storedVoiceName) : storedVoiceName;
        ttsVoiceSel.innerHTML = "";

        if (!voices.length){
          const opt = document.createElement("option");
          opt.value = "";
          opt.textContent = getLangFilter() === "all"
            ? __( 'No TTS voices available.', 'wp-audio-reader' )
            : __( 'No voices available for the selected language.', 'wp-audio-reader' );
          opt.disabled = true;
          opt.selected = true;
          ttsVoiceSel.appendChild(opt);
          ttsVoiceSel.disabled = true;
          storedVoiceName = "";
          writeStored(TTS_VOICE_KEY, "");
          return;
        }

        ttsVoiceSel.disabled = false;
        voices.forEach(v=>{
          const opt = document.createElement("option");
          opt.value = v.name;
          /* translators: appended to the voice language label when the browser marks it as the default voice. */
          const defaultLabel = v.default ? `, ${ __( 'default', 'wp-audio-reader' ) }` : "";
          const langLabel = v.lang ? ` (${v.lang}${defaultLabel})` : "";
          opt.textContent = v.name + langLabel;
          ttsVoiceSel.appendChild(opt);
        });

        let target = previous && voices.some(v=>v.name === previous) ? previous : "";
        if (!target){
          const def = voices.find(v=>v.default);
          target = def ? def.name : voices[0].name;
        }
        ttsVoiceSel.value = target;
        storedVoiceName = target;
        writeStored(TTS_VOICE_KEY, target);
      }

      fillVoices(true);
      if ("speechSynthesis" in window){
        window.speechSynthesis.onvoiceschanged = ()=> fillVoices(true);
      }

      if (ttsLangSel){
        ttsLangSel.addEventListener("change", ()=>{
          storedLang = ttsLangSel.value || "all";
          writeStored(TTS_LANG_KEY, storedLang);
          fillVoices(false);
        });
      }

      if (ttsVoiceSel){
        ttsVoiceSel.addEventListener("change", ()=>{
          storedVoiceName = ttsVoiceSel.value || "";
          writeStored(TTS_VOICE_KEY, storedVoiceName);
        });
      }

      if (ttsTestBtn){
        ttsTestBtn.addEventListener("click", ()=>{
          if (!speechSupported) {
            alert( __( 'Your browser does not support TTS playback.', 'wp-audio-reader' ) );
            return;
          }
          const sample = ttsTestSample || __( 'The quick brown fox jumps over the lazy dog.', 'wp-audio-reader' );
          if (!sample.trim()) return;
          if (isPlaying) {
            ttsPause();
          } else if (speechSynthesis.speaking) {
            try { speechSynthesis.cancel(); } catch (err) { /* noop */ }
          }
          const voice = selectVoice();
          const preview = new SpeechSynthesisUtterance(sample);
          if (voice) preview.voice = voice;
          const pitchVal = parseFloat(ttsPitchInp?.value || "1.0");
          preview.pitch = isFinite(pitchVal) ? pitchVal : 1.0;
          preview.rate = ttsRate || 1.0;
          preview.volume = isMuted ? 0 : (ttsVolume || 1.0);
          speechSynthesis.speak(preview);
        });
      }
    }

    function ensureInViewport(forceCenter = false) {
      if (window.innerWidth <= 600) {
        if (floatBox.classList.contains("supermini-active")) {
          floatBox.style.left = "auto";
          floatBox.style.right = "8px";
          floatBox.style.bottom = "8px";
          floatBox.style.top = "auto";
          floatBox.style.transform = "none";
        } else {
          floatBox.style.left = "50%";
          floatBox.style.right = "auto";
          floatBox.style.bottom = "8px";
          floatBox.style.top = "auto";
          floatBox.style.transform = "translateX(-50%)";
        }
        return;
      }
      let x = floatBox.offsetLeft;
      let y = floatBox.offsetTop;
      if (forceCenter) {
        x = (window.innerWidth - floatBox.offsetWidth) / 2;
        y = window.innerHeight - floatBox.offsetHeight - 20;
      } else {
        if (x + floatBox.offsetWidth > window.innerWidth) x = window.innerWidth - floatBox.offsetWidth;
        if (y + floatBox.offsetHeight > window.innerHeight) y = window.innerHeight - floatBox.offsetHeight;
        if (x < 0) x = 0;
        if (y < 0) y = 0;
      }
      floatBox.style.left = x + "px";
      floatBox.style.top  = y + "px";
      floatBox.style.right = "auto";
      floatBox.style.bottom = "auto";
      floatBox.style.transform = "none";
    }

    if (btnMore) btnMore.addEventListener("click", ()=>{
      const vis = floatBox.style.display === "block";
      floatBox.style.display = vis ? "none" : "block";
      floatBox.setAttribute("aria-hidden", vis ? "true" : "false");
      if (!vis) ensureInViewport(true);
    });
    if (floatClose) floatClose.addEventListener("click", ()=>{
      floatBox.style.display="none";
      floatBox.setAttribute("aria-hidden","true");
      if (!isTTS) {
        if (!audio.paused) audio.pause();
      } else {
        if (isPlaying) ttsPause();
      }
    });

    if (fToggle && smBox){
      fToggle.addEventListener("click", ()=>{
        const controls = floatBox.querySelector(".controls");
        const bottom   = floatBox.querySelector(".bottom");
        const isMini = smBox.style.display === "block";
        if (isMini){
          smBox.style.display = "none";
          if (controls) controls.style.display = "flex";
          if (bottom)   bottom.style.display = "flex";
          if (fTitle)   fTitle.style.display = "inline";
          floatBox.classList.remove("supermini-active");
          fToggle.textContent = "⇆";
          ensureInViewport(false);
        } else {
          smBox.style.display = "block";
          if (controls) controls.style.display = "none";
          if (bottom)   bottom.style.display = "none";
          if (fTitle)   fTitle.style.display = "none";
          floatBox.classList.add("supermini-active");
          fToggle.textContent = "⬒";
          ensureInViewport(false);
        }
      });
    }

    if (window.innerWidth > 600) {
      let isDragging=false, dragX=0, dragY=0;
      floatBox.addEventListener("mousedown", e=>{
        if(e.target.closest("button,input")) return;
        isDragging=true;
        dragX = e.clientX - floatBox.offsetLeft;
        dragY = e.clientY - floatBox.offsetTop;
        floatBox.style.cursor="move";
      });
      document.addEventListener("mousemove", e=>{
        if (!isDragging) return;
        let x = e.clientX - dragX;
        let y = e.clientY - dragY;
        if (x < 0) x = 0;
        if (y < 0) y = 0;
        if (x + floatBox.offsetWidth > window.innerWidth) x = window.innerWidth - floatBox.offsetWidth;
        if (y + floatBox.offsetHeight > window.innerHeight) y = window.innerHeight - floatBox.offsetHeight;
        floatBox.style.left = x + "px";
        floatBox.style.top  = y + "px";
        floatBox.style.right = "auto";
        floatBox.style.bottom = "auto";
      });
      document.addEventListener("mouseup", ()=>{
        isDragging=false;
        floatBox.style.cursor="default";
      });
    }

    window.addEventListener("resize", ()=> ensureInViewport(false));

    setPlayUI(false);
    updateMuteUI();
    updateTimeUI();
    ensureInViewport(true);
  }

  document.addEventListener("DOMContentLoaded", ()=>{
    document.querySelectorAll(".wp-audio-reader").forEach(initPlayer);
  });
})();
