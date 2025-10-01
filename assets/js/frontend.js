/*
 * WP Audio Reader – Frontend
 * Version: 2.13
 *
 * Changelog:
 * - v2.12: Beépített eseménylog küldése (AJAX/Beacon) kliensazonosítóval és log szint tiszteletben tartásával.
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
  const LOG_CONFIG = window.wpAudioReaderLog || {};
  const PRIVACY_MODE = (LOG_CONFIG.privacy || 'off').toLowerCase();
  const LEVEL_MAP = {
    error: 0,
    warning: 1,
    info: 2,
    debug: 3,
  };
  let cachedClientId = null;

  function getClientId(){
    if (cachedClientId) return cachedClientId;
    const key = 'wp-audio-reader-client-id';
    try {
      const storage = window.localStorage;
      if (storage) {
        let existing = storage.getItem(key);
        if (!existing) {
          existing = (Date.now().toString(36) + Math.random().toString(36).slice(2, 10)).toUpperCase();
          storage.setItem(key, existing);
        }
        cachedClientId = existing;
        return cachedClientId;
      }
    } catch (err) {
      /* localStorage unavailable */
    }
    cachedClientId = 'anon-' + Math.random().toString(36).slice(2, 10);
    return cachedClientId;
  }

  function createLogger(root){
    if (!LOG_CONFIG.enabled || !LOG_CONFIG.ajax_url) {
      return { info(){}, warn(){}, error(){}, debug(){} };
    }

    const configuredLevel = (LOG_CONFIG.level || 'error').toLowerCase();
    const threshold = Object.prototype.hasOwnProperty.call(LEVEL_MAP, configuredLevel)
      ? LEVEL_MAP[configuredLevel]
      : LEVEL_MAP.error;

    const meta = {
      postId: parseInt(root.dataset.postId || '0', 10) || 0,
      slug: root.dataset.slug || '',
      decision: root.dataset.decision || '',
      source: root.dataset.sourceUrl || '',
      sourceType: root.dataset.sourceType || '',
      tts: root.dataset.tts === '1' ? 1 : 0,
      locale: root.dataset.locale || '',
      clientId: PRIVACY_MODE === 'full' ? '' : getClientId(),
      userAgent: (PRIVACY_MODE === 'full' || typeof navigator === 'undefined') ? '' : (navigator.userAgent ? navigator.userAgent.substring(0, 250) : ''),
    };

    const send = (level, event, extra) => {
      if (!LOG_CONFIG.enabled) return;
      if (!Object.prototype.hasOwnProperty.call(LEVEL_MAP, level)) return;
      if (LEVEL_MAP[level] > threshold) return;
      const payload = Object.assign({}, extra || {}, meta, {
        level,
        event,
        context: 'frontend',
        decision: meta.decision,
        postId: meta.postId,
        slug: meta.slug,
        source: meta.source,
        sourceType: meta.sourceType,
        tts: meta.tts,
        clientId: meta.clientId,
        userAgent: meta.userAgent,
        timestamp: new Date().toISOString(),
      });

      const params = new URLSearchParams();
      params.append('action', 'wp_audio_reader_log_event');
      params.append('nonce', LOG_CONFIG.nonce || '');
      params.append('payload', JSON.stringify(payload));

      if (typeof navigator !== 'undefined' && typeof navigator.sendBeacon === 'function') {
        try {
          const blob = new Blob([params.toString()], { type: 'application/x-www-form-urlencoded; charset=UTF-8' });
          if (navigator.sendBeacon(LOG_CONFIG.ajax_url, blob)) {
            return;
          }
        } catch (err) {
          /* fallback to fetch */
        }
      }

      fetch(LOG_CONFIG.ajax_url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
        },
        body: params.toString(),
      }).catch(()=>{});
    };

    return {
      info(event, extra){ send('info', event, extra); },
      warn(event, extra){ send('warning', event, extra); },
      error(event, extra){ send('error', event, extra); },
      debug(event, extra){ send('debug', event, extra); },
    };
  }

  function fmt(t){
    if (!isFinite(t) || t < 0) return "00:00";
    const m = Math.floor(t/60), s = Math.floor(t%60);
    return String(m).padStart(2,"0")+":"+String(s).padStart(2,"0");
  }

  function extractArticleText(){
    let root = document.querySelector("article") || document.querySelector(".entry-content") || document.querySelector("main");
    if (!root) return "";

    let clone = root.cloneNode(true);

    const excludeSelectors = [
      ".ez-toc-container",
      ".wp-audio-reader",
      ".ez-toc-title",
      ".ez-toc-title-toggle",
      ".ez-toc-list",
      ".ez-toc-page",
      ".ez-toc-pull-right",
      "nav",
      "footer",
      ".post-item-metadata",
      ".related-posts",
      ".related-articles",
      "#comments",
      "#respond",
      ".sidebar",
      "[class*='widget']",
      ".post-navigation",
      "[class^='ez-toc-']",
      ".post-item-metadata",
      ".related-posts"
    ];

    excludeSelectors.forEach(sel=>{
      clone.querySelectorAll(sel).forEach(el=>el.remove());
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

    let text = clone.innerText || "";

    const replacements = { "pl.": "például", "kb.": "körülbelül", "stb.": "és a többi" };
    for (let k in replacements){
      text = text.replace(new RegExp("\\b"+k+"\\b","gi"), replacements[k]);
    }

    return text.trim();
  }

  function initPlayer(root){
    const isTTS = root.dataset.tts === "1";
    const audio = isTTS ? null : root.querySelector(".war-audio");
    const logger = createLogger(root);
    const initialVolume = parseFloat(root.dataset.volume || "0");

    logger.info('player_init', {
      volume: isNaN(initialVolume) ? null : initialVolume,
      tts: isTTS ? 1 : 0,
    });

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
    let ttsIndex     = 0;
    let ttsVoice     = null;
    let ttsPitch     = 1.0;
    let ttsRate      = 1.0;
    let ttsVolume    = 1.0;
    const ttsSetup    = root.querySelector(".war-tts-setup");
    const ttsVoiceSel = ttsSetup ? ttsSetup.querySelector("#war-tts-voice") : null;
    const ttsLangSel  = ttsSetup ? ttsSetup.querySelector("#war-tts-lang") : null;
    const ttsPitchInp = ttsSetup ? ttsSetup.querySelector("#war-tts-pitch") : null;
    const ttsDebugBox = ttsSetup ? ttsSetup.querySelector(".war-tts-debug") : null;
    const ttsTestBtn  = ttsSetup ? ttsSetup.querySelector(".war-tts-test-btn") : null;
    const ttsWarning  = ttsSetup ? ttsSetup.querySelector(".war-tts-warning") : null;
    const ttsTestSample = ttsSetup ? (ttsSetup.dataset.testSentence || "") : "";

    const TTS_LANG_KEY  = "wp-audio-reader-tts-lang";
    const TTS_VOICE_KEY = "wp-audio-reader-tts-voice";

    function readStored(key, fallback = ""){
      try {
        return window.localStorage.getItem(key) || fallback;
      } catch (err) {
        return fallback;
      }
    }
    function writeStored(key, value){
      try {
        window.localStorage.setItem(key, value);
      } catch (err) {
        /* no-op */
      }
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
      return text.match(/[^.!?…]+(?:[.!?…]+|$)/g)
        ?.map(s => s.trim())
        .filter(s => s.length>0) || [];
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
    if (!speechSupported) {
      const ua = (typeof navigator !== 'undefined' && navigator.userAgent) ? navigator.userAgent : '';
      logger.warn('tts_not_supported', { browser: ua });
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
        logger.info('tts_completed', { total: ttsSentences.length });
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
      utter.onerror = (ev)=>{
        logger.error('tts_error', { errorCode: ev.error || 'unknown', index: ttsIndex+1 });
      };
      utter.onstart = ()=>{
        logger.debug('tts_sentence_start', {
          index: ttsIndex + 1,
          total: ttsSentences.length,
          voice: ttsVoice && ttsVoice.name ? ttsVoice.name : '',
          rate: utter.rate,
          pitch: utter.pitch,
          muted: isMuted,
        });
      };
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
        ttsDebugBox.innerHTML = `
          <strong>TTS DEBUG</strong><br>
          Sentence: ${ttsIndex+1}/${ttsSentences.length}<br>
          Lang: ${utter.lang || "(auto)"}<br>
          Voice: ${(ttsVoice?.name||"(default)")}<br>
          Pitch: ${utter.pitch}<br>
          Volume: ${utter.volume}<br>
          Speed: ${utter.rate}<br>
          <hr>
          <div><strong>Extracted Text:</strong></div>
          <pre style="white-space: pre-wrap; font-family: monospace;">${ttsSentences.join(" ")}</pre>
          <div><strong>Sentence count:</strong> ${ttsSentences.length}</div>
        `;
      }
    }

    function ttsPlay(){
      if (!window.speechSynthesis) {
        console.warn("speechSynthesis nem támogatott");
        logger.error('tts_play_failed', { reason: 'speech_synthesis_missing' });
        return;
      }
      if (ttsSentences.length === 0){
        const text = extractArticleText();
        ttsSentences = splitIntoSentences(text);
        logger.debug('tts_sentences_generated', { count: ttsSentences.length, textLength: text.length });
      }
      ttsPitch = parseFloat(ttsPitchInp?.value||"1.0") || 1.0;
      ttsRate  = 1.0;
      ttsVolume= 1.0;
      window.speechSynthesis.cancel();
      ttsSpeakNext();
      logger.info('tts_play', { muted: isMuted, sentences: ttsSentences.length });
    }
    function ttsPause(){
      if (speechSynthesis.speaking) {
        userStopped = true;
        speechSynthesis.cancel();
      }
      isPlaying = false;
      setPlayUI(false);
      logger.info('tts_pause', { index: ttsIndex + 1, sentences: ttsSentences.length });
    }

    function togglePlay(){
      if (isTTS) {
        if (isPlaying) {
          logger.info('tts_toggle_pause', { index: ttsIndex + 1 });
          ttsPause();
        } else {
          logger.info('tts_toggle_play', { index: ttsIndex + 1 });
          ttsPlay();
        }
      } else {
        const action = audio.paused ? 'audio_play_request' : 'audio_pause_request';
        logger.info(action, {
          position: audio.currentTime || 0,
          volume: audio.volume,
          muted: audio.muted,
        });
        if (audio.paused) {
          audio.play().catch(err=>{
            const msg = err && err.message ? err.message : String(err);
            logger.error('audio_play_failed', { message: msg });
          });
        } else {
          audio.pause();
        }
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
        logger.info('tts_mute_toggle', { muted: isMuted });
      } else {
        audio.muted=!audio.muted;
        updateMuteUI();
        logger.info('audio_mute_toggle', { muted: audio.muted, volume: audio.volume });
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
      if (miniProg) {
        miniProg.addEventListener("input", ()=>{ handleTTSProgress(parseInt(miniProg.value||"0")); });
        miniProg.addEventListener("change", ()=>{ logger.info('tts_seek', { index: ttsIndex + 1 }); });
      }
      if (fProg) {
        fProg.addEventListener("input", ()=>{ handleTTSProgress(parseInt(fProg.value||"0")); });
        fProg.addEventListener("change", ()=>{ logger.info('tts_seek', { index: ttsIndex + 1 }); });
      }
      if (fRew) fRew.addEventListener("click", ()=>{
        ttsIndex = Math.max(0, ttsIndex-10);
        if (isPlaying) ttsRestart(); else updateTimeUI();
        logger.info('tts_skip', { direction: 'back', amount: 10, control: 'float' });
      });
      if (fFwd) fFwd.addEventListener("click", ()=>{
        ttsIndex = Math.min(ttsSentences.length-1, ttsIndex+10);
        if (isPlaying) ttsRestart(); else updateTimeUI();
        logger.info('tts_skip', { direction: 'forward', amount: 10, control: 'float' });
      });
      if (smRew) smRew.addEventListener("click", ()=>{
        ttsIndex = Math.max(0, ttsIndex-10);
        if (isPlaying) ttsRestart(); else updateTimeUI();
        logger.info('tts_skip', { direction: 'back', amount: 10, control: 'supermini' });
      });
      if (smFwd) smFwd.addEventListener("click", ()=>{
        ttsIndex = Math.min(ttsSentences.length-1, ttsIndex+10);
        if (isPlaying) ttsRestart(); else updateTimeUI();
        logger.info('tts_skip', { direction: 'forward', amount: 10, control: 'supermini' });
      });
      if (fVol) fVol.addEventListener("input", ()=>{
        ttsVolume = Math.max(0,Math.min(1, parseFloat(fVol.value||"1")));
        if (isPlaying) ttsRestart();
        logger.info('tts_volume', { volume: ttsVolume });
      });
      if (fSpeed){
        const steps = [0.8,1.0,1.2,1.5,1.75,2.0];
        fSpeed.addEventListener("click", ()=>{
          const cur = steps.indexOf(ttsRate)>=0 ? steps.indexOf(ttsRate) : 1;
          const next = steps[(cur+1)%steps.length];
          ttsRate = next;
          fSpeed.textContent = (String(next).replace('.0','')) + "×";
          if (isPlaying) ttsRestart();
          logger.info('tts_speed', { rate: ttsRate });
        });
        fSpeed.textContent = (String(ttsRate).replace('.0','')) + "×";
      }
    }

    if (!isTTS) {
      audio.addEventListener("loadedmetadata", ()=>{
        updateTimeUI();
        logger.debug('audio_metadata', { duration: audio.duration });
      });
      audio.addEventListener("timeupdate",     updateTimeUI);
      audio.addEventListener("durationchange", updateTimeUI);
      audio.addEventListener("play",  ()=>{
        setPlayUI(true);
        logger.info('audio_play', {
          position: audio.currentTime || 0,
          volume: audio.volume,
          muted: audio.muted,
        });
      });
      audio.addEventListener("pause", ()=>{
        setPlayUI(false);
        logger.info('audio_pause', { position: audio.currentTime || 0 });
      });
      audio.addEventListener("ended", ()=>{
        setPlayUI(false);
        logger.info('audio_ended', { duration: audio.duration || 0 });
      });
      audio.addEventListener("volumechange", ()=>{
        isMuted = audio.muted;
        updateMuteUI();
        logger.info('audio_volume', { volume: audio.volume, muted: audio.muted });
      });
      audio.addEventListener("error", ()=>{
        const error = audio.error;
        const code = error && error.code ? error.code : 'unknown';
        logger.error('audio_error', { errorCode: code });
      });

      if (miniProg) {
        miniProg.addEventListener("input", ()=>{
          audio.currentTime = parseFloat(miniProg.value||"0");
          updateTimeUI();
        });
        miniProg.addEventListener("change", ()=>{
          logger.info('audio_seek', { position: audio.currentTime || 0, control: 'mini' });
        });
      }
      if (fProg) {
        fProg.addEventListener("input",    ()=>{
          audio.currentTime = parseFloat(fProg.value||"0");
          updateTimeUI();
        });
        fProg.addEventListener("change", ()=>{
          logger.info('audio_seek', { position: audio.currentTime || 0, control: 'float' });
        });
      }
      if (fVol)     fVol.addEventListener("input", ()=>{
        audio.volume = Math.max(0,Math.min(1, parseFloat(fVol.value||"0")));
        logger.info('audio_volume', { volume: audio.volume, muted: audio.muted });
      });

      if (fRew) fRew.addEventListener("click", ()=>{
        audio.currentTime = Math.max(0, (audio.currentTime||0) - 10);
        updateTimeUI();
        logger.info('audio_skip', { direction: 'back', amount: 10, control: 'float' });
      });
      if (fFwd) fFwd.addEventListener("click", ()=>{
        audio.currentTime = Math.min(audio.duration||audio.currentTime+10, (audio.currentTime||0) + 10);
        updateTimeUI();
        logger.info('audio_skip', { direction: 'forward', amount: 10, control: 'float' });
      });
      if (smRew) smRew.addEventListener("click", ()=>{
        audio.currentTime = Math.max(0, (audio.currentTime||0) - 10);
        updateTimeUI();
        logger.info('audio_skip', { direction: 'back', amount: 10, control: 'supermini' });
      });
      if (smFwd) smFwd.addEventListener("click", ()=>{
        audio.currentTime = Math.min(audio.duration||audio.currentTime+10, (audio.currentTime||0) + 10);
        updateTimeUI();
        logger.info('audio_skip', { direction: 'forward', amount: 10, control: 'supermini' });
      });

      if (fSpeed){
        const steps = [0.8,1.0,1.2,1.5,1.75,2.0];
        fSpeed.addEventListener("click", ()=>{
          const cur = parseFloat(audio.playbackRate||1);
          const i = steps.indexOf(cur)>=0 ? steps.indexOf(cur) : 1;
          const next = steps[(i+1)%steps.length];
          audio.playbackRate = next;
          fSpeed.textContent = (String(next).replace('.0','')) + "×";
          logger.info('audio_speed', { rate: audio.playbackRate });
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
            ? "Nincs elérhető TTS hang."
            : "Nincs elérhető hang a kiválasztott nyelven.";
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
          const langLabel = v.lang ? ` (${v.lang}${v.default ? ", default" : ""})` : "";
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
          logger.info('tts_lang_filter', { lang: storedLang });
        });
      }

      if (ttsVoiceSel){
        ttsVoiceSel.addEventListener("change", ()=>{
          storedVoiceName = ttsVoiceSel.value || "";
          writeStored(TTS_VOICE_KEY, storedVoiceName);
          logger.info('tts_voice_select', { voice: storedVoiceName });
        });
      }

      if (ttsTestBtn){
        ttsTestBtn.addEventListener("click", ()=>{
          if (!speechSupported) {
            alert("A böngésző nem támogatja a TTS lejátszást.");
            return;
          }
          const sample = ttsTestSample || "Ez egy TTS tesztmondat: árvíztűrő tükörfúrógép.";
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
