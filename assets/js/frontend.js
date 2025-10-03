/*
 * WP Audio Reader – Frontend
 * Version: 2.11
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
  const loggingConfig = window.wpAudioReaderLogging || {};
  const hasLogging = !!(loggingConfig.ajaxUrl && loggingConfig.nonce);
  let autoPlayerIndex = 0;

  function sendLogRequest(params){
    if (!hasLogging) return;
    const body = new URLSearchParams();
    Object.keys(params).forEach(key => {
      const value = params[key];
      if (value === undefined || value === null || value === '') return;
      body.append(key, value);
    });
    const payload = body.toString();
    if (navigator.sendBeacon) {
      try {
        const blob = new Blob([payload], { type: 'application/x-www-form-urlencoded; charset=UTF-8' });
        if (navigator.sendBeacon(loggingConfig.ajaxUrl, blob)) {
          return;
        }
      } catch (err) {
        /* fallback to fetch */
      }
    }
    window.fetch(loggingConfig.ajaxUrl, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
      body: payload
    }).catch(() => {});
  }

  function logInteraction(playerId, eventType, details = {}){
    if (!hasLogging || !playerId || !eventType) return;
    const payload = {
      action: 'wp_audio_reader_log_action',
      nonce: loggingConfig.nonce,
      player_id: playerId,
      event_type: eventType,
      timestamp: new Date().toISOString(),
      user_role: loggingConfig.userRole || 'guest'
    };

    if (details.value !== undefined && details.value !== null && String(details.value) !== '') {
      payload.value = String(details.value);
    }

    if (details.client_ts) {
      payload.timestamp = String(details.client_ts);
    }

    sendLogRequest(payload);
  }

  const rawRuleData = window.wp_audio_reader_tts_rules || {};
  const defaultsData = rawRuleData.defaults || {};
  const defaultRuleData = {
    sentence_endings: ['.', '!', '?', '…', ':', ';'],
    abbreviations: [
      { search: 'pl.', replacement: __( 'például', 'wp-audio-reader' ) },
      { search: 'kb.', replacement: __( 'körülbelül', 'wp-audio-reader' ) },
      { search: 'stb.', replacement: __( 'és a többi', 'wp-audio-reader' ) }
    ],
    exclude_selectors: [
      '.ez-toc-container',
      '.wp-audio-reader',
      'nav',
      'footer',
      '.sidebar'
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

  const regexRules = Array.isArray(rawRuleData.regex_rules)
    ? rawRuleData.regex_rules.filter(rule => rule && rule.pattern)
    : [];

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

    const playerId = root.id && root.id.trim() ? root.id.trim() : `war-player-${++autoPlayerIndex}`;
    if (!root.id) {
      root.id = playerId;
    }
    const playbackContext = isTTS ? 'tts' : 'mp3';

    const logEvent = (type, options = {}) => {
      if (!hasLogging) return;
      const payload = {};
      if (options.value !== undefined) {
        payload.value = options.includeContext === false ? String(options.value) : `${options.value} (${playbackContext})`;
      } else if (options.includeContext !== false) {
        payload.value = playbackContext;
      }
      if (options.client_ts) {
        payload.client_ts = options.client_ts;
      }
      logInteraction(playerId, type, payload);
    };

    let volumeLogTimer = null;
    let pendingVolumeValue = null;
    const scheduleVolumeLog = (value) => {
      if (!hasLogging) return;
      pendingVolumeValue = formatNumber(value, 2);
      if (volumeLogTimer) {
        clearTimeout(volumeLogTimer);
      }
      volumeLogTimer = setTimeout(() => {
        if (pendingVolumeValue !== null) {
          logEvent('volume', { value: pendingVolumeValue });
        }
        volumeLogTimer = null;
        pendingVolumeValue = null;
      }, 250);
    };

    let skipLogTimer = null;
    let pendingSkipPayload = null;
    const scheduleSkipLog = (label, includeContext = true) => {
      if (!hasLogging) return;
      pendingSkipPayload = { value: label, includeContext };
      if (skipLogTimer) {
        clearTimeout(skipLogTimer);
      }
      skipLogTimer = setTimeout(() => {
        if (pendingSkipPayload) {
          logEvent('skip', pendingSkipPayload);
        }
        pendingSkipPayload = null;
        skipLogTimer = null;
      }, 200);
    };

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
    if (fTitle && fTitle.textContent.length > 60) {
      fTitle.textContent = fTitle.textContent.substring(0, 57) + "...";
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
    const defaultTtsPitch  = clamp(dataset.ttsDefaultPitch ?? (defaultsData.tts_pitch ?? 1.0), 0.5, 2.0);
    const defaultTtsRate   = clamp(dataset.ttsDefaultRate ?? (defaultsData.tts_rate ?? 1.0), 0.5, 2.0);
    const defaultTtsVolume = clamp(dataset.ttsDefaultVolume ?? (defaultsData.tts_volume ?? 1.0), 0, 1);

    const storedMp3Volume = readStoredNumber(MP3_VOLUME_KEY);
    const storedTtsPitch  = readStoredNumber(TTS_PITCH_KEY);
    const storedTtsVolume = readStoredNumber(TTS_VOLUME_KEY);
    const storedTtsRate   = readStoredNumber(TTS_RATE_KEY);

    let mp3Volume = clamp(storedMp3Volume ?? defaultMp3Volume, 0, 1);
    let ttsPitch  = clamp(storedTtsPitch ?? defaultTtsPitch, 0.5, 2.0);
    let ttsRate   = clamp(storedTtsRate ?? defaultTtsRate, 0.5, 2.0);
    let ttsVolume = clamp(storedTtsVolume ?? defaultTtsVolume, 0, 1);

    if (hasLogging) {
      let lastMode = root.getAttribute('data-mode') || root.getAttribute('data-source') || playbackContext;
      const MutationObs = window.MutationObserver || window.WebKitMutationObserver;
      if (MutationObs) {
        const observer = new MutationObs(mutations => {
          mutations.forEach(mutation => {
            if (!mutation.attributeName) return;
            const mode = root.getAttribute(mutation.attributeName);
            if (mode && mode !== lastMode) {
              lastMode = mode;
              logEvent('toggle', { value: mode, includeContext: false });
            }
          });
        });
        observer.observe(root, { attributes: true, attributeFilter: ['data-mode', 'data-source', 'data-playback'] });
      }

      const handleToggleEvent = event => {
        const mode = event?.detail?.mode || event?.detail?.target || event?.detail?.value || '';
        if (mode && mode !== lastMode) {
          lastMode = mode;
          logEvent('toggle', { value: mode, includeContext: false });
        }
      };
      root.addEventListener('wpAudioReaderSourceToggle', handleToggleEvent);
      root.addEventListener('wpAudioReaderSourceChange', handleToggleEvent);
      root.addEventListener('wpAudioReaderStop', () => logEvent('stop'));
      root.addEventListener('wpAudioReaderPlay', () => logEvent('play'));
      root.addEventListener('wpAudioReaderPause', () => logEvent('pause'));
    }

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
      fVol.value = String(isTTS ? ttsVolume : mp3Volume);
    }
    if (ttsPitchInp) {
      ttsPitchInp.value = String(ttsPitch);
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
      ttsPitchInp.addEventListener("input", () => {
        const val = clamp(ttsPitchInp.value ?? ttsPitch, 0.5, 2.0);
        ttsPitch = val;
        writeStored(TTS_PITCH_KEY, val);
      });
    }

    function ttsRestart(){
      if (speechSynthesis.speaking) speechSynthesis.cancel();
      if (ttsIndex < 0) ttsIndex = 0;
      if (ttsIndex >= ttsSentences.length) ttsIndex = ttsSentences.length-1;
      if (isPlaying) ttsSpeakNext();
    }

    function ttsSpeakNext(){
      if (ttsIndex >= ttsSentences.length){
        if (isPlaying) {
          logEvent('stop');
        }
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
      const wasPlaying = isPlaying;
      if (ttsSentences.length === 0){
        ttsWarnings = [];
        const text = extractArticleText(ttsWarnings);
        ttsProcessedText = applyReplacements(text, ttsWarnings);
        ttsSentences = splitIntoSentences(ttsProcessedText);
      }
      const sliderPitch = parseFloat(ttsPitchInp?.value ?? ttsPitch);
      if (Number.isFinite(sliderPitch)) {
        ttsPitch = clamp(sliderPitch, 0.5, 2.0);
      }
      const sliderVolume = parseFloat(fVol?.value ?? ttsVolume);
      if (Number.isFinite(sliderVolume)) {
        ttsVolume = clamp(sliderVolume, 0, 1);
      }
      window.speechSynthesis.cancel();
      ttsSpeakNext();
      if (!wasPlaying) {
        logEvent('play');
      }
    }
    function ttsPause(){
      if (speechSynthesis.speaking) {
        userStopped = true;
        speechSynthesis.cancel();
      }
      if (isPlaying) {
        logEvent('pause');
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
        scheduleVolumeLog(isMuted ? 0 : ttsVolume);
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
      if (miniProg) miniProg.addEventListener("input", ()=>{
        const target = parseInt(miniProg.value||"0", 10) || 0;
        handleTTSProgress(target);
        scheduleSkipLog(`jump-to ${target + 1}`);
      });
      if (fProg)    fProg.addEventListener("input", ()=>{
        const target = parseInt(fProg.value||"0", 10) || 0;
        handleTTSProgress(target);
        scheduleSkipLog(`jump-to ${target + 1}`);
      });
      if (fRew) fRew.addEventListener("click", ()=>{
        ttsIndex = Math.max(0, ttsIndex-10);
        if (isPlaying) ttsRestart(); else updateTimeUI();
        logEvent('skip', { value: 'rewind 10 sentences' });
      });
      if (fFwd) fFwd.addEventListener("click", ()=>{
        ttsIndex = Math.min(ttsSentences.length-1, ttsIndex+10);
        if (isPlaying) ttsRestart(); else updateTimeUI();
        logEvent('skip', { value: 'forward 10 sentences' });
      });
      if (smRew) smRew.addEventListener("click", ()=>{
        ttsIndex = Math.max(0, ttsIndex-10);
        if (isPlaying) ttsRestart(); else updateTimeUI();
        logEvent('skip', { value: 'rewind 10 sentences' });
      });
      if (smFwd) smFwd.addEventListener("click", ()=>{
        ttsIndex = Math.min(ttsSentences.length-1, ttsIndex+10);
        if (isPlaying) ttsRestart(); else updateTimeUI();
        logEvent('skip', { value: 'forward 10 sentences' });
      });
      if (fVol) fVol.addEventListener("input", ()=>{
        const val = clamp(fVol.value ?? ttsVolume, 0, 1);
        ttsVolume = val;
        writeStored(TTS_VOLUME_KEY, val);
        if (isPlaying) ttsRestart();
        scheduleVolumeLog(ttsVolume);
      });
      if (fSpeed){
        const steps = [0.8,1.0,1.2,1.5,1.75,2.0];
        fSpeed.addEventListener("click", ()=>{
          const cur = steps.indexOf(ttsRate)>=0 ? steps.indexOf(ttsRate) : 1;
          const next = steps[(cur+1)%steps.length];
          ttsRate = next;
          fSpeed.textContent = (String(next).replace('.0','')) + "×";
          writeStored(TTS_RATE_KEY, next);
          if (isPlaying) ttsRestart();
          logEvent('speed', { value: `${String(next).replace('.0','')}×` });
        });
        fSpeed.textContent = (String(ttsRate).replace('.0','')) + "×";
      }
    }

    if (!isTTS) {
      audio.addEventListener("loadedmetadata", updateTimeUI);
      audio.addEventListener("timeupdate",     updateTimeUI);
      audio.addEventListener("durationchange", updateTimeUI);
      audio.addEventListener("play",  ()=>{ setPlayUI(true); logEvent('play'); });
      audio.addEventListener("pause", ()=>{
        setPlayUI(false);
        if (!audio.ended) {
          logEvent('pause');
        }
      });
      audio.addEventListener("ended", ()=>{ setPlayUI(false); logEvent('stop'); });
      audio.addEventListener("volumechange", ()=>{
        isMuted = audio.muted;
        if (!audio.muted) {
          mp3Volume = clamp(audio.volume, 0, 1);
          if (fVol) fVol.value = String(mp3Volume);
          writeStored(MP3_VOLUME_KEY, mp3Volume);
        }
        updateMuteUI();
        scheduleVolumeLog(audio.muted ? 0 : (audio.volume ?? mp3Volume));
      });

      if (miniProg) miniProg.addEventListener("input", ()=>{
        audio.currentTime = parseFloat(miniProg.value||"0");
        updateTimeUI();
        scheduleSkipLog(`seek ${Math.round(audio.currentTime||0)}s`);
      });
      if (fProg)    fProg.addEventListener("input",    ()=>{
        audio.currentTime = parseFloat(fProg.value||"0");
        updateTimeUI();
        scheduleSkipLog(`seek ${Math.round(audio.currentTime||0)}s`);
      });
      if (fVol)     fVol.addEventListener("input", ()=>{
        const val = clamp(fVol.value ?? mp3Volume, 0, 1);
        mp3Volume = val;
        audio.volume = mp3Volume;
        writeStored(MP3_VOLUME_KEY, mp3Volume);
        scheduleVolumeLog(mp3Volume);
      });

      if (fRew) fRew.addEventListener("click", ()=>{
        audio.currentTime = Math.max(0, (audio.currentTime||0) - 10);
        updateTimeUI();
        logEvent('skip', { value: 'rewind 10s' });
      });
      if (fFwd) fFwd.addEventListener("click", ()=>{
        audio.currentTime = Math.min(audio.duration||audio.currentTime+10, (audio.currentTime||0) + 10);
        updateTimeUI();
        logEvent('skip', { value: 'forward 10s' });
      });
      if (smRew) smRew.addEventListener("click", ()=>{
        audio.currentTime = Math.max(0, (audio.currentTime||0) - 10);
        updateTimeUI();
        logEvent('skip', { value: 'rewind 10s' });
      });
      if (smFwd) smFwd.addEventListener("click", ()=>{
        audio.currentTime = Math.min(audio.duration||audio.currentTime+10, (audio.currentTime||0) + 10);
        updateTimeUI();
        logEvent('skip', { value: 'forward 10s' });
      });

      if (fSpeed){
        const steps = [0.8,1.0,1.2,1.5,1.75,2.0];
        fSpeed.addEventListener("click", ()=>{
          const cur = parseFloat(audio.playbackRate||1);
          const i = steps.indexOf(cur)>=0 ? steps.indexOf(cur) : 1;
          const next = steps[(i+1)%steps.length];
          audio.playbackRate = next;
          fSpeed.textContent = (String(next).replace('.0','')) + "×";
          logEvent('speed', { value: `${String(next).replace('.0','')}×` });
        });
        fSpeed.textContent = (String(audio.playbackRate||1).replace('.0','')) + "×";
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
          const sample = ttsTestSample || 'The quick brown fox jumps over the lazy dog.';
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
