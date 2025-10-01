/*
 * WP Audio Reader – Frontend
 * Version: 2.03z
 *
 * Changelog:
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
  function fmt(t){
    if (!isFinite(t) || t < 0) return "00:00";
    const m = Math.floor(t/60), s = Math.floor(t%60);
    return String(m).padStart(2,"0")+":"+String(s).padStart(2,"0");
  }

  // v2.03: szövegkinyerés bővítve kizárásokkal és stop ponttal
  function extractArticleText(){
    let root = document.querySelector("article") || document.querySelector(".entry-content") || document.querySelector("main");
    if (!root) return "";

    let clone = root.cloneNode(true);


   // kizárandó elemek (Tartalomjegyzék, lejátszó, stb.)
const excludeSelectors = [
  ".ez-toc-container",       // Tartalomjegyzék teljes blokk
  ".wp-audio-reader",	     // Audio Reader saját lejátszója
  ".ez-toc-title",
  ".ez-toc-title-toggle",
  ".ez-toc-list",
  ".ez-toc-page",
  ".ez-toc-pull-right",
  "nav",
  "footer",
  ".post-item-metadata",     // Metaadatok a cikk alatt
  ".related-posts",	     // Kapcsolódó cikkek blokk
  ".related-articles",
  "#comments",  	    // Komment szekció
  "#respond",
  ".sidebar",               // Oldalsávok, widgetek
  "[class*='widget']",
  ".post-navigation",
  "[class^='ez-toc-']",      // minden ami ez-toc- kezdetű
  ".post-item-metadata",     // cikk alatti meta adatok
  ".related-posts"           // kapcsolódó anyagok blokk
];



// kizárandó elemek (Tartalomjegyzék, lejátszó, stb.)
// const excludeSelectors = [
//   "[class^='ez-toc-']",
// Globális oldalrészek
//  "nav",
//  "footer",

//  ".post-item-metadata",     // Metaadatok a cikk alatt
//  ".related-posts",	     // Kapcsolódó cikkek blokk
//  ".related-articles",
//  "#comments",  	    // Komment szekció
//  "#respond",
//  ".sidebar",               // Oldalsávok, widgetek
//  "[class*='widget']",
//  ".post-navigation",
//  ".wp-audio-reader",        // saját lejátszó


//  "aside"
//];

    excludeSelectors.forEach(sel=>{
      clone.querySelectorAll(sel).forEach(el=>el.remove());
    });

    // stop pont: a cikk vége után (post-item-metadata)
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

    // rövidítések bővítése
    const replacements = { "pl.": "például", "kb.": "körülbelül", "stb.": "és a többi" };
    for (let k in replacements){
      text = text.replace(new RegExp("\\b"+k+"\\b","gi"), replacements[k]);
    }

    return text.trim();
  }

  function initPlayer(root){
    const isTTS = root.dataset.tts === "1";
    const audio = isTTS ? null : root.querySelector(".war-audio");

    // MINI
    const miniPlay  = root.querySelector(".war-mini .war-btn-play");
    const miniMute  = root.querySelector(".war-mini .war-btn-mute");
    const miniProg  = root.querySelector(".war-mini .war-progress");
    const miniTime  = root.querySelector(".war-mini .war-time");
    const btnMore   = root.querySelector(".war-btn-more");
    const btnSetup  = root.querySelector(".war-btn-setup"); // v2.0 új

    // FLOAT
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

    // --- Állapot ---
    let isPlaying = false;
    let isMuted   = false;
    let utter     = null;
    let userStopped = false; // v2.03: manuális stop jelző

    // v2.0: TTS állapot
    let ttsSentences = [];
    let ttsIndex     = 0;
    let ttsVoice     = null;
    let ttsPitch     = 1.0;
    const ttsSetup   = root.querySelector(".war-tts-setup");
    const ttsVoiceSel= ttsSetup ? ttsSetup.querySelector("#war-tts-voice") : null;
    const ttsPitchInp= ttsSetup ? ttsSetup.querySelector("#war-tts-pitch") : null;
    const ttsLangBox = ttsSetup ? ttsSetup.querySelector(".war-tts-lang") : null;
    const ttsDebugBox= ttsSetup ? ttsSetup.querySelector(".war-tts-debug") : null;

    // --- UI frissítők ---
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
      } else {
        const cur = fmt(audio.currentTime);
        const dur = fmt(audio.duration);
        if (miniTime) miniTime.textContent = cur + " / " + dur;
        if (fTime)    fTime.textContent    = cur + " / " + dur;
        if (miniProg) { miniProg.max = audio.duration || 0; miniProg.value = audio.currentTime || 0; }
        if (fProg)    { fProg.max    = audio.duration || 0; fProg.value    = audio.currentTime || 0; }
      }
    }

    // --- TTS logika ---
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

    function selectVoice(){
      const voices = loadVoices();
      if (!voices.length) return null;
      const selName = ttsVoiceSel?.value || "";
      let v = voices.find(x=>x.name===selName);
      if (!v) v = voices.find(x=>x.default) || voices[0];
      return v;
    }

    function ttsSpeakNext(){
      if (ttsIndex >= ttsSentences.length){
        isPlaying = false;
        setPlayUI(false);
        return;
      }
      userStopped = false; // v2.03: reset
      const voices = loadVoices();
      ttsVoice = selectVoice();
      const sentence = ttsSentences[ttsIndex];
      utter = new SpeechSynthesisUtterance(sentence);
      utter.voice = ttsVoice;
      utter.pitch = ttsPitch;
      utter.volume = isMuted ? 0 : 1;
      utter.onend = ()=>{
        if (userStopped) return; // v2.03: ha manuálisan állították le, ne lépjen tovább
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
        return;
      }
      const text = extractArticleText();
      ttsSentences = splitIntoSentences(text);
      ttsIndex = 0;
      ttsPitch = parseFloat(ttsPitchInp?.value||"1.0") || 1.0;
      window.speechSynthesis.cancel();
      ttsSpeakNext();
    }
    function ttsPause(){
      if (speechSynthesis.speaking) {
        userStopped = true; // v2.03: manuális stop jelző
        speechSynthesis.cancel();
      }
      isPlaying = false;
      setPlayUI(false);
    }

    // --- Gombok ---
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
      } else {
        audio.muted=!audio.muted;
        updateMuteUI();
      }
    }
    if (miniMute) miniMute.addEventListener("click", toggleMute);
    if (fMute)    fMute.addEventListener("click", toggleMute);
    if (smMute)   smMute.addEventListener("click", toggleMute);

    if (!isTTS) {
      // MP3 események
      audio.addEventListener("loadedmetadata", updateTimeUI);
      audio.addEventListener("timeupdate",     updateTimeUI);
      audio.addEventListener("durationchange", updateTimeUI);
      audio.addEventListener("play",  ()=> setPlayUI(true));
      audio.addEventListener("pause", ()=> setPlayUI(false));
      audio.addEventListener("ended", ()=> setPlayUI(false));
      audio.addEventListener("volumechange", ()=>{ isMuted = audio.muted; updateMuteUI(); });

      if (miniProg) miniProg.addEventListener("input", ()=>{ audio.currentTime = parseFloat(miniProg.value||"0"); });
      if (fProg)    fProg.addEventListener("input",    ()=>{ audio.currentTime = parseFloat(fProg.value||"0"); });
      if (fVol)     fVol.addEventListener("input", ()=>{ audio.volume = Math.max(0,Math.min(1, parseFloat(fVol.value||"0"))); });

      if (fRew) fRew.addEventListener("click", ()=>{ audio.currentTime = Math.max(0, (audio.currentTime||0) - 10); });
      if (fFwd) fFwd.addEventListener("click", ()=>{ audio.currentTime = Math.min(audio.duration||audio.currentTime+10, (audio.currentTime||0) + 10); });
      if (smRew) smRew.addEventListener("click", ()=>{ audio.currentTime = Math.max(0, (audio.currentTime||0) - 10); });
      if (smFwd) smFwd.addEventListener("click", ()=>{ audio.currentTime = Math.min(audio.duration||audio.currentTime+10, (audio.currentTime||0) + 10); });

      if (fSpeed){
        const steps = [0.8,1.0,1.2,1.5,1.75,2.0];
        fSpeed.addEventListener("click", ()=>{
          const cur = parseFloat(audio.playbackRate||1);
          const i = steps.indexOf(cur)>=0 ? steps.indexOf(cur) : 1;
          const next = steps[(i+1)%steps.length];
          audio.playbackRate = next;
          fSpeed.textContent = (String(next).replace('.0','')) + "×";
        });
        fSpeed.textContent = (String(audio.playbackRate||1).replace('.0','')) + "×";
      }
    }

    // --- Setup panel toggle (v2.0) ---
    if (btnSetup && ttsSetup){
      btnSetup.addEventListener("click", ()=>{
        const vis = ttsSetup.style.display==="block";
        ttsSetup.style.display = vis ? "none" : "block";
      });
      // feltöltjük a voice listát
      function fillVoices(){
        const voices = loadVoices();
        if (!ttsVoiceSel) return;
        ttsVoiceSel.innerHTML = "";
        voices.forEach(v=>{
          const opt = document.createElement("option");
          opt.value = v.name;
          opt.textContent = v.name + " ("+v.lang+(v.default?", default":"")+")";
          ttsVoiceSel.appendChild(opt);
        });
      }
      fillVoices();
      if ("speechSynthesis" in window){
        window.speechSynthesis.onvoiceschanged = fillVoices;
      }
    }

    // --- Pozícionálás, nyitás/zárás, váltás (ugyanaz mint v1.28) ---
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

    // első UI frissítés
    setPlayUI(false);
    updateMuteUI();
    updateTimeUI();
    ensureInViewport(true);
  }

  document.addEventListener("DOMContentLoaded", ()=>{
    document.querySelectorAll(".wp-audio-reader").forEach(initPlayer);
  });
})();
