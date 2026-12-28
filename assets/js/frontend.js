/*
 * WP Audio Reader - Frontend
 * Version: 4.1
 *
 * Changelog:
 * - v2.11: Added TTS setup panel test sentence button plus Firefox warning.
 * - v2.10: Filtered TTS voices in the listener menu and stored the choice in localStorage.
 * - v2.07: Pause -> Play resumes from the current sentence instead of restarting.
 *          Dragging the slider while playing resumes from the new point; while stopped it only updates the index.
 *          Mute toggles state without starting playback when idle.
 * - v2.06: TTS progress bar is based on sentence counts.
 *          Dragging during playback resumes from the new position.
 *          Dragging while stopped updates the index without starting playback.
 *          Mute button toggles without launching playback while stopped.
 * - v2.05: Extended TTS controls:
 *          progress bar -> jump to sentence,
 *          mute -> replay at zero volume,
 *          rewind/forward -> sentence skip,
 *          volume slider -> apply new volume and replay,
 *          speed button -> apply new speed and replay.
 *          Debug panel refreshes pitch, volume, and speed.
 * - v2.03: Enhanced text extraction excludes .ez-toc-title, .ez-toc-title-toggle,
 *          and .ez-toc-pull-right, and stops after .post-item-metadata.entry-meta.
 *          Play/Pause fix ensures pause no longer advances to a new sentence.
 * - v2.02: Extracted article content (entry-content/article), added selector exclusions (e.g. table of contents),
 *          expanded abbreviations, generated sentence lists, and surfaced data in the debug panel.
 * - v2.0: Integrated TTS setup panel (voice select, pitch slider, language info, debug).
 *         Added sentence splitting plus queue-based TTS playback with Play/Pause/Stop handling.
 *         Expanded the debug panel with voice/language/rate/pitch/volume values.
 * - v1.30: TTS branch uses data-tts="1" instead of <audio>.
 *          When the browser supports the speechSynthesis API,
 *          a "Not yet implemented" announcement is spoken.
 *          UI synchronisation remains aligned (play/pause/mute).
 * - v1.28: Desktop view adjustments:
 *          - Align floating player to the bottom centre when opened from embeds.
 *          - Preserve the current position during resize, only checking for overflow.
 * - v1.27: Pause playback on close and re-centre on open.
 * - v1.26: Fixed position on mobile with drag disabled.
 */

(function(){
  const { __, sprintf } = wp.i18n;

  function safeSerialize(value){
    const seen = new WeakSet();
    try {
      return JSON.stringify(value, (key, current) => {
        if (typeof current === 'object' && current !== null) {
          if (seen.has(current)) {
            return '[Circular]';
          }
          seen.add(current);
        }
        if (typeof current === 'function') {
          return `[Function:${current.name || 'anonymous'}]`;
        }
        if (current instanceof Error) {
          return {
            name: current.name || 'Error',
            message: current.message || '',
            stack: current.stack || ''
          };
        }
        if (typeof current === 'bigint') {
          return `${String(current)}n`;
        }
        return current;
      });
    } catch (err) {
      try {
        return String(value);
      } catch (_) {
        return '[Unserializable]';
      }
    }
  }

  function normalizeLocalizedObject(value, fallback = {}){
    if (value && typeof value === 'object') {
      return value;
    }
    if (typeof value !== 'string') {
      return fallback;
    }
    const trimmed = value.trim();
    if (!trimmed) {
      return fallback;
    }
    const normalized = trimmed.endsWith(';') ? trimmed.slice(0, -1).trim() : trimmed;
    try {
      const parsed = JSON.parse(normalized);
      return (parsed && typeof parsed === 'object') ? parsed : fallback;
    } catch (err) {
      return fallback;
    }
  }

  const loggingConfig = normalizeLocalizedObject(window.wp_audio_reader_logging, {});
  const LOG_LEVELS = { ERROR: 0, INFO: 1, DEBUG: 2 };
  const loggingEnabled = !!loggingConfig.enabled;
  const currentLogLevel = LOG_LEVELS[String(loggingConfig.level || 'INFO').toUpperCase()] ?? LOG_LEVELS.INFO;
  const sessionStart = Date.now();
  const pageUrl = window.location && window.location.href ? String(window.location.href) : '';
  const pageTitle = typeof document !== 'undefined' && document.title ? String(document.title) : '';
  const pageReferrer = typeof document !== 'undefined' && document.referrer ? String(document.referrer) : '';
  const clientIdentifiers = (() => {
    const unknown = { browser: '', os: '' };
    if (typeof navigator === 'undefined') return unknown;

    const ua = navigator.userAgent ? String(navigator.userAgent) : '';
    const uaData = navigator.userAgentData || null;
    const rawPlatform = (uaData && uaData.platform) ? String(uaData.platform) : (navigator.platform ? String(navigator.platform) : '');

    const detectBrowser = () => {
      if (uaData && Array.isArray(uaData.brands) && uaData.brands.length) {
        const preferred = uaData.brands.find(item => item && item.brand && item.brand !== 'Not;A Brand') || uaData.brands[0];
        if (preferred && preferred.brand) {
          return String(preferred.brand);
        }
      }
      if (/Edg\//.test(ua)) return 'Edge';
      if (/OPR\//.test(ua) || /Opera/.test(ua)) return 'Opera';
      if (/Chrome\//.test(ua) || /CriOS\//.test(ua)) return 'Chrome';
      if (/Firefox\//.test(ua) || /FxiOS\//.test(ua)) return 'Firefox';
      if (/Safari\//.test(ua) && !/Chrome\//.test(ua) && !/CriOS\//.test(ua)) return 'Safari';
      if (/MSIE|Trident\//.test(ua)) return 'IE';
      return '';
    };

    const detectOs = () => {
      const source = `${rawPlatform} ${ua}`.toLowerCase();
      if (source.includes('windows')) return 'Windows';
      if (source.includes('android')) return 'Android';
      if (source.includes('iphone') || source.includes('ipad') || source.includes('ipod') || source.includes('ios')) return 'iOS';
      if (source.includes('mac')) return 'macOS';
      if (source.includes('cros')) return 'ChromeOS';
      if (source.includes('linux')) return 'Linux';
      return '';
    };

    return {
      browser: detectBrowser(),
      os: detectOs()
    };
  })();
  const sessionId = (() => {
    const storageKey = 'wp_audio_reader_session_id';
    try {
      if (window.sessionStorage) {
        const existing = window.sessionStorage.getItem(storageKey);
        if (existing) {
          return existing;
        }
        const generated = (window.crypto && window.crypto.randomUUID)
          ? window.crypto.randomUUID()
          : 'sess-' + Math.random().toString(36).slice(2);
        window.sessionStorage.setItem(storageKey, generated);
        return generated;
      }
    } catch (err) {
      /* ignore */
    }
    return 'sess-' + Math.random().toString(36).slice(2);
  })();

  const playbackTotals = {
    mp3: { startedAt: null, total: 0 },
    tts: { startedAt: null, total: 0 }
  };

  let playerDetected = !!loggingConfig.hasPlayer;
  function detectPlayerPresence(forceCheck = false){
    if (!forceCheck && playerDetected) {
      return true;
    }
    if (typeof document === 'undefined') {
      return false;
    }
    const selector = loggingConfig.playerSelector || '.wp-audio-reader, .war-float';
    playerDetected = !!document.querySelector(selector);
    return playerDetected;
  }

  function shouldLog(level){
    const normalized = String(level || 'INFO').toUpperCase();
    const rank = LOG_LEVELS[normalized];
    if (rank === undefined) return false;
    return rank <= currentLogLevel;
  }

  function normalizeNumber(value){
    if (value === undefined || value === null) return undefined;
    const num = Number(value);
    if (!Number.isFinite(num)) return undefined;
    return Math.round(num * 1000) / 1000;
  }

  function logEvent(level, event, data = {}, options = {}){
    if (!loggingEnabled) return;
    if (!event) return;
    if (!detectPlayerPresence()) return;

    const normalizedLevel = String(level || 'INFO').toUpperCase();
    if (!shouldLog(normalizedLevel)) return;

    const payload = {
      level: normalizedLevel,
      event: String(event),
      session: sessionId,
      user_id: loggingConfig.user && loggingConfig.user.id ? loggingConfig.user.id : 0,
      user_label: loggingConfig.user && loggingConfig.user.label ? loggingConfig.user.label : '',
      user_role: loggingConfig.user && loggingConfig.user.role ? loggingConfig.user.role : ''
    };

    payload.page_url = pageUrl;
    payload.page_title = pageTitle;
    if (clientIdentifiers.browser) {
      payload.browser_identifier = clientIdentifiers.browser;
    }
    if (clientIdentifiers.os) {
      payload.os_identifier = clientIdentifiers.os;
    }
    if (pageReferrer) {
      payload.referrer = pageReferrer;
    }
    try {
      payload.client_timestamp = new Date().toISOString();
    } catch (err) {
      /* ignore */
    }

    const scalarKeys = ['playback_type', 'message', 'stack', 'source', 'notes', 'language', 'voice', 'trigger', 'error_name', 'event_type', 'page_url', 'referrer', 'browser_identifier', 'os_identifier'];
    scalarKeys.forEach(key => {
      if (data[key] !== undefined && data[key] !== null) {
        payload[key] = data[key];
      }
    });

    const numericKeys = ['position', 'duration', 'speed', 'volume', 'delta', 'playtime'];
    numericKeys.forEach(key => {
      const normalized = normalizeNumber(data[key]);
      if (normalized !== undefined) {
        payload[key] = normalized;
      }
    });

    const objectKeys = ['context', 'debug', 'errors', 'bridge', 'player_state', 'source_meta', 'error_details', 'rejection'];
    objectKeys.forEach(key => {
      if (data[key] !== undefined && data[key] !== null) {
        payload[key] = data[key];
      }
    });

    payload.document_ready_state = (typeof document !== 'undefined' && document.readyState) ? document.readyState : '';
    payload.current_script = (typeof document !== 'undefined' && document.currentScript && document.currentScript.src) ? document.currentScript.src : '';
    payload.user_agent = (typeof navigator !== 'undefined' && navigator.userAgent) ? navigator.userAgent : '';
    payload.platform = (typeof navigator !== 'undefined' && navigator.platform) ? navigator.platform : '';
    payload.post_id = data.post_id !== undefined ? data.post_id : null;
    payload.backend = data.backend || null;
    payload.line = normalizeNumber(data.line);
    payload.column = normalizeNumber(data.column);

    if (payload.line === undefined) delete payload.line;
    if (payload.column === undefined) delete payload.column;

    const body = new URLSearchParams({
      action: loggingConfig.action || 'wp_audio_reader_user_event',
      nonce: loggingConfig.nonce || '',
      payload: safeSerialize(payload)
    });

    if (options.useBeacon && navigator.sendBeacon) {
      navigator.sendBeacon(loggingConfig.ajaxUrl, body.toString());
      return;
    }

    if (!loggingConfig.ajaxUrl) return;

    fetch(loggingConfig.ajaxUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
      body
    }).catch(() => {});
  }

  function collectBridgeSnapshot(){
    const webkit = (typeof window !== 'undefined' && window.webkit) ? window.webkit : null;
    const handlers = webkit && webkit.messageHandlers ? webkit.messageHandlers : null;
    return {
      has_webkit: !!webkit,
      has_message_handlers: !!handlers,
      handler_keys: handlers ? Object.keys(handlers).slice(0, 25) : [],
      has_autofill_callback_handler: (typeof window !== 'undefined' && typeof window._AutofillCallbackHandler !== 'undefined')
    };
  }

  function normalizeErrorDetails(err){
    if (!err) return null;
    if (err instanceof Error) {
      return {
        name: err.name || 'Error',
        message: err.message || '',
        stack: err.stack || ''
      };
    }
    if (typeof err === 'object') {
      return {
        object: safeSerialize(err)
      };
    }
    return {
      value: String(err)
    };
  }

  if (loggingEnabled) {
    window.addEventListener('error', (evt) => {
      if (!evt) return;
      const err = evt.error || null;
      logEvent('ERROR', 'JS_ERROR', {
        message: evt.message || (err && err.message) || 'Unknown error',
        error_name: err && err.name ? err.name : 'Error',
        source: evt.filename || (evt.target && evt.target.src) || '',
        stack: err && err.stack ? err.stack : '',
        line: evt.lineno || 0,
        column: evt.colno || 0,
        event_type: evt.type || 'error',
        context: {
          page_url: pageUrl,
          referrer: pageReferrer,
          timestamp: new Date().toISOString()
        },
        bridge: collectBridgeSnapshot(),
        error_details: normalizeErrorDetails(err)
      });
    });

    window.addEventListener('unhandledrejection', (evt) => {
      if (!evt) return;
      const reason = evt.reason;
      const message = reason && reason.message ? reason.message : (reason ? String(reason) : 'Unhandled promise rejection');
      logEvent('ERROR', 'PROMISE_REJECTION', {
        message,
        error_name: reason && reason.name ? reason.name : 'UnhandledRejection',
        stack: reason && reason.stack ? reason.stack : '',
        event_type: evt.type || 'unhandledrejection',
        rejection: {
          reason_type: reason === null ? 'null' : typeof reason,
          reason_message: reason && reason.message ? reason.message : '',
          reason_stack: reason && reason.stack ? reason.stack : '',
          serialized_reason: safeSerialize(reason)
        },
        bridge: collectBridgeSnapshot()
      });
    });

    if (window.console && typeof window.console.error === 'function') {
      const originalError = window.console.error.bind(window.console);
      window.console.error = function(...args){
        originalError(...args);
        try {
          const message = args.map(arg => {
            if (arg instanceof Error) {
              return arg.message || arg.toString();
            }
            if (typeof arg === 'object') {
              return safeSerialize(arg);
            }
            return String(arg);
          }).join(' ');
          logEvent('ERROR', 'CONSOLE_ERROR', {
            message,
            event_type: 'console.error',
            debug: { arguments: safeSerialize(args.slice(1)) },
            bridge: collectBridgeSnapshot()
          });
        } catch (err) {
          /* ignore */
        }
      };
    }

    document.addEventListener('DOMContentLoaded', () => {
      detectPlayerPresence(true);
      const perfNow = (typeof performance !== 'undefined' && performance.now) ? performance.now() : 0;
      logEvent('INFO', 'PAGE_LOAD', {
        playback_type: 'page',
        duration: normalizeNumber(perfNow / 1000),
        context: {
          url: window.location.href,
          title: document.title,
          userAgent: navigator.userAgent
        }
      });
    });

    window.addEventListener('beforeunload', () => {
      const duration = normalizeNumber((Date.now() - sessionStart) / 1000);
      logEvent('INFO', 'PAGE_EXIT', {
        playback_type: 'page',
        duration
      }, { useBeacon: true });
    });
  }

  const rawRuleData = normalizeLocalizedObject(window.wp_audio_reader_tts_rules, {});
  const pluginVersion = String(rawRuleData.version || loggingConfig.version || '').trim();
  const defaultsData = rawRuleData.defaults || {};
  const defaultRuleData = {
    sentence_endings: ['.', '!', '?', '...', ':', ';'],
    abbreviations: [
      { search: 'etc.', replacement: __( 'et cetera', 'wp-audio-reader' ) },
      { search: 'pl.', replacement: __( 'for example', 'wp-audio-reader' ) },
      { search: 'kb.', replacement: __( 'approximately', 'wp-audio-reader' ) },
      { search: 'stb.', replacement: __( 'and so on', 'wp-audio-reader' ) },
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
      '.oldalsav',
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
    invalid_regex: __( 'Warning: Invalid regex skipped: %s', 'wp-audio-reader' ),
    invalid_selector: __( 'Warning: Invalid selector ignored: %s', 'wp-audio-reader' ),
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

  const pitchLabelTemplate = __( 'Pitch (%s)', 'wp-audio-reader' );
  const speedLabelTemplate = __( 'Speed (%s)', 'wp-audio-reader' );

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

  function updateSliderTooltip(element, value){
    if (!element) return;
    const formatted = formatOneDecimal(value);
    element.setAttribute('title', formatted);
    element.setAttribute('aria-valuetext', formatted);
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
        titleTextNode.textContent = `${original.slice(0, sliceIndex)}...`;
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

  function getArticleRoot(playerRoot = null){
    const contentSelector = [
      ".entry-content",
      ".post-content",
      ".td-post-content",
      ".wp-block-post-content",
      "[itemprop='articleBody']",
      ".elementor-widget-theme-post-content",
      "article",
      "main"
    ].join(", ");

    if (playerRoot && typeof playerRoot.closest === "function") {
      const scopedRoot = playerRoot.closest(contentSelector);
      if (scopedRoot) return scopedRoot;
    }

    return document.querySelector(contentSelector);
  }

  function buildChapterList(container, onChapterClick, variant = "large"){
    const playerRoot = container && typeof container.closest === "function" ? container.closest(".wp-audio-reader") : null;
    const articleRoot = getArticleRoot(playerRoot);
    if (!container || !articleRoot) return null;
    const headings = Array.from(articleRoot.querySelectorAll("h2, h3"))
      .filter(heading => heading && heading.textContent && heading.textContent.trim() && !shouldSkipChapterHeading(heading));
    if (!headings.length) return null;

    const nav = document.createElement("nav");
    nav.className = variant === "small" ? "war-chapters war-chapters-small" : "war-chapters war-chapters-large";
    nav.setAttribute("aria-label", __( "Chapters", "wp-audio-reader" ));
    const title = document.createElement("strong");
    title.textContent = __( "Chapters", "wp-audio-reader" );
    nav.appendChild(title);
    const list = document.createElement("div");
    list.className = "war-chapter-list";
    list.setAttribute("role", "list");

    let mainNumber = 0;
    let subNumber = 0;
    headings.forEach((heading, index) => {
      if (!heading.id) {
        heading.id = `war-chapter-${index + 1}-${Math.random().toString(36).slice(2, 7)}`;
      }
      const isSubChapter = heading.tagName.toLowerCase() === "h3";
      if (isSubChapter) {
        if (mainNumber < 1) mainNumber = 1;
        subNumber += 1;
      } else {
        mainNumber += 1;
        subNumber = 0;
      }
      const item = document.createElement("div");
      item.className = isSubChapter ? "war-chapter-row war-chapter-sub" : "war-chapter-row";
      item.setAttribute("role", "listitem");
      const button = document.createElement("button");
      button.type = "button";
      const number = document.createElement("span");
      number.className = "war-chapter-number";
      number.textContent = isSubChapter ? `${mainNumber}.${subNumber}.` : `${mainNumber}.`;
      const label = document.createElement("span");
      label.className = "war-chapter-label";
      label.textContent = heading.textContent.trim();
      button.appendChild(number);
      button.appendChild(label);
      button.addEventListener("click", () => {
        if (typeof onChapterClick === "function") {
          onChapterClick(heading, index);
        } else {
          scrollToChapterHeading(heading);
        }
      });
      item.appendChild(button);
      list.appendChild(item);
    });
    nav.appendChild(list);
    const beforeNode = variant === "small" ? container.querySelector(".sm-mid") : container.querySelector(".controls");
    container.insertBefore(nav, beforeNode || null);
    return nav;
  }

  function scrollToChapterHeading(heading){
    if (!heading) return;
    heading.scrollIntoView({ behavior: "smooth", block: "start" });
    heading.setAttribute("tabindex", "-1");
    try { heading.focus({ preventScroll: true }); } catch (_) { /* noop */ }
  }

  function shouldSkipReadableTarget(el){
    if (!el || el.closest(".wp-audio-reader, script, style, noscript")) return true;
    for (const sel of excludeSelectors) {
      const target = (sel || "").trim();
      if (!target) continue;
      try {
        if (el.matches(target) || el.closest(target)) return true;
      } catch (_) {
        /* Invalid selectors are reported during TTS extraction. */
      }
    }
    return false;
  }

  function shouldSkipChapterHeading(el){
    if (!el || el.closest(".wp-audio-reader, script, style, noscript")) return true;
    const structuralSkips = [
      "nav",
      "footer",
      ".ez-toc-container",
      ".ez-toc-title",
      ".ez-toc-list",
      ".toc",
      ".table-of-contents",
      ".sidebar",
      ".related-posts",
      "#comments"
    ];
    for (const sel of structuralSkips) {
      try {
        if (el.matches(sel) || el.closest(sel)) return true;
      } catch (_) {
        /* noop */
      }
    }
    return false;
  }

  function getTimelineText(el){
    if (!el || !el.textContent) return "";
    let rawText = el.textContent.trim();
    if (!rawText) return "";
    if (/^h[1-6]$/i.test(el.tagName || "") && !/[.!?;:\u2026]$/.test(rawText)) {
      rawText += ".";
    }
    return applyReplacements(rawText, []);
  }
  function extractArticleText(warnings = [], playerRoot = null){
    let root = getArticleRoot(playerRoot);
    if (!root) return "";

    let clone = root.cloneNode(true);

    clone.querySelectorAll(".wp-audio-reader, script, style, noscript").forEach(el => el.remove());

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

    clone.querySelectorAll("h1, h2, h3, h4, h5, h6").forEach(heading => {
      const value = heading.textContent ? heading.textContent.trim() : "";
      if (value && !/[.!?;:\u2026]$/.test(value)) {
        heading.appendChild(document.createTextNode("."));
      }
    });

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
    let chaptersEnabled = isTTS && root.dataset.chapters === "1";
    const mediaSessionEnabled = root.dataset.mediaSession === "1";
    const keyboardShortcutsEnabled = root.dataset.keyboardShortcuts === "1";
    const mediaTitle = root.dataset.title || document.title || __( 'Audio Reader', 'wp-audio-reader' );
    const mediaArtist = root.dataset.artist || '';
    const mediaAudioSrc = root.dataset.audioSrc || '';
    const postId = root.dataset.postId ? String(root.dataset.postId) : '';
    const playerStorageId = root.id || postId || "global";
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

    function isAtOrAfterTtsStopElement(articleRoot, el){
      if (!articleRoot || !el || !articleRoot.querySelector) return false;
      const stopEl = articleRoot.querySelector(".post-item-metadata.entry-meta");
      if (!stopEl) return false;
      if (stopEl === el || (stopEl.contains && stopEl.contains(el))) return true;
      if (typeof stopEl.compareDocumentPosition === "function") {
        const relation = stopEl.compareDocumentPosition(el);
        return !!(relation & 4);
      }
      return false;
    }

    function cleanTimelineClone(clone){
      if (!clone || !clone.querySelectorAll) return clone;
      clone.querySelectorAll(".wp-audio-reader, script, style, noscript").forEach(node => node.remove());
      excludeSelectors.forEach(sel => {
        const target = (sel || "").trim();
        if (!target) return;
        try {
          clone.querySelectorAll(target).forEach(node => node.remove());
        } catch (_) {
          /* Invalid selectors are reported during TTS extraction. */
        }
      });
      return clone;
    }

    function getVisualSourceText(el){
      if (!el || !el.textContent) return "";
      const clone = cleanTimelineClone(el.cloneNode(true));
      let rawText = (clone.textContent || "").trim();
      if (!rawText) return "";
      if (/^h[1-6]$/i.test(el.tagName || "") && !/[.!?;:\u2026]$/.test(rawText)) {
        rawText += ".";
      }
      return rawText;
    }

    function getVisualTimelineText(el){
      const rawText = getVisualSourceText(el);
      if (!rawText) return "";
      return applyReplacements(rawText, []);
    }

    function getReadableSourceTargets(){
      const articleRoot = getArticleRoot(root);
      if (!articleRoot || !articleRoot.querySelectorAll) return [];
      const selector = "h1, h2, h3, h4, h5, h6, p, li, blockquote, td, th, div";
      return Array.from(articleRoot.querySelectorAll(selector)).filter(el => {
        if (!el || !el.textContent || !el.textContent.trim()) return false;
        if (shouldSkipReadableTarget(el)) return false;
        if (isAtOrAfterTtsStopElement(articleRoot, el)) return false;
        const tag = (el.tagName || "").toLowerCase();
        if (tag === "div") {
          const child = el.querySelector("h1, h2, h3, h4, h5, h6, p, li, blockquote, td, th");
          if (child) return false;
        }
        return !!getVisualTimelineText(el);
      });
    }

    function rebuildProcessedTtsFromSourceBlocks(warnings = []){
      const blocks = getReadableSourceTargets()
        .map(el => ({ el, text: getVisualSourceText(el) }))
        .filter(item => item.el && item.text && item.text.trim());

      const sentences = [];
      const sentenceTargets = [];
      const processedBlocks = [];

      blocks.forEach(item => {
        const processed = applyReplacements(item.text, warnings).trim();
        if (!processed) return;
        processedBlocks.push(processed);
        splitIntoSentences(processed).forEach(sentence => {
          const trimmed = String(sentence || "").trim();
          if (!trimmed) return;
          sentences.push(trimmed);
          sentenceTargets.push(item.el);
        });
      });

      return {
        processedText: processedBlocks.join("\n"),
        sentences,
        sentenceTargets
      };
    }

    const fTitle     = root.querySelector(".war-float-title");
    if (fTitle) {
      applyFloatingTitleBehavior(fTitle, floatingTitleBehavior, floatingTitleLength);
    }

    let isPlaying = false;
    let isMuted   = false;

    const ttsState = {
      sentences: [],
      sentenceTargets: [],
      currentIndex: 0,
      isPlaying: false,
      isPaused: false,
      generationId: 0,
      pendingCancel: false,
      utterance: null,
      userStopped: false,
    };

    let chapterNavLarge = null;
    let chapterNavSmall = null;

    let ttsWarnings = [];
    let ttsProcessedText = '';
    let ttsVoice     = null;
    const ttsSetup    = root.querySelector(".war-tts-setup");
    const ttsVoiceSel = ttsSetup ? ttsSetup.querySelector(".war-tts-voice-select") : null;
    const ttsLangSel  = ttsSetup ? ttsSetup.querySelector(".war-tts-lang-select") : null;
    const ttsPitchInp = ttsSetup ? ttsSetup.querySelector(".war-tts-pitch-input") : null;
    const ttsRateInp  = ttsSetup ? ttsSetup.querySelector(".war-tts-rate-input") : null;
    const ttsChaptersLargeInp = ttsSetup ? ttsSetup.querySelector(".war-tts-chapters-large-input") : null;
    const ttsChaptersSmallInp = ttsSetup ? ttsSetup.querySelector(".war-tts-chapters-small-input") : null;
    const ttsPitchLabel = ttsSetup ? ttsSetup.querySelector(".war-tts-pitch-label") : null;
    const ttsRateLabel  = ttsSetup ? ttsSetup.querySelector(".war-tts-rate-label") : null;
    const ttsDebugBox = ttsSetup ? ttsSetup.querySelector(".war-tts-debug") : null;
    const ttsTestBtn  = ttsSetup ? ttsSetup.querySelector(".war-tts-test-btn") : null;
    const ttsWarning  = ttsSetup ? ttsSetup.querySelector(".war-tts-warning") : null;
    const ttsTestSample = ttsSetup ? (ttsSetup.dataset.testSentence || "") : "";
    let activeTestSample = null;
    let activeTestSampleText = '';

    function setDisclosureState(trigger, panel, visible){
      if (!panel) return;
      panel.style.display = visible ? "block" : "none";
      panel.setAttribute("aria-hidden", visible ? "false" : "true");
      if (trigger) {
        trigger.setAttribute("aria-expanded", visible ? "true" : "false");
      }
    }

    function closeFloatingPanel(reason = "keyboard"){
      if (!floatBox || floatBox.style.display !== "block") return false;
      setDisclosureState(btnMore, floatBox, false);
      stopPlayback(reason);
      logPlaybackEvent('INFO', 'PLAYER_CLOSE', { notes: reason });
      if (btnMore && reason === "escape") btnMore.focus({ preventScroll: true });
      return true;
    }

    function closeTtsSetup(reason = "keyboard"){
      if (!ttsSetup || ttsSetup.style.display !== "block") return false;
      setDisclosureState(btnSetup, ttsSetup, false);
      if (btnSetup && reason === "escape") btnSetup.focus({ preventScroll: true });
      return true;
    }

    const debugHeading = pluginVersion
      ? sprintf( __( 'WP Audio Reader by TavIR - version %s', 'wp-audio-reader' ), pluginVersion )
      : __( 'WP Audio Reader by TavIR', 'wp-audio-reader' );
    if (ttsDebugBox) {
      const trimmed = ttsDebugBox.innerHTML ? ttsDebugBox.innerHTML.trim() : '';
      if (!trimmed) {
        ttsDebugBox.innerHTML = `<div class="war-tts-debug-heading">${escapeHtml(debugHeading)}</div>`;
      }
    }

    const TTS_LANG_KEY   = "wp-audio-reader-tts-lang";
    const TTS_VOICE_KEY  = "wp-audio-reader-tts-voice";
    const MP3_VOLUME_KEY = "wp-audio-reader-mp3-volume";
    const TTS_PITCH_KEY  = "wp-audio-reader-tts-pitch";
    const TTS_VOLUME_KEY = "wp-audio-reader-tts-volume";
    const TTS_RATE_KEY   = "wp-audio-reader-tts-rate";
    const TTS_CHAPTERS_KEY = `wp-audio-reader-tts-chapters-${playerStorageId}`;
    const TTS_CHAPTERS_LARGE_KEY = `wp-audio-reader-tts-chapters-large-${playerStorageId}`;
    const TTS_CHAPTERS_SMALL_KEY = `wp-audio-reader-tts-chapters-small-${playerStorageId}`;

    function formatSliderLabelValue(value){
      return formatOneDecimal(value);
    }

    function updatePitchLabelDisplay(value){
      if (!ttsPitchLabel) return;
      const formatted = formatSliderLabelValue(value);
      ttsPitchLabel.textContent = sprintf(pitchLabelTemplate, formatted);
    }

    function updateRateLabelDisplay(value){
      if (!ttsRateLabel) return;
      const formatted = formatSliderLabelValue(value);
      ttsRateLabel.textContent = sprintf(speedLabelTemplate, formatted);
    }

    function normalizeTtsIndexValue(value, totalCount, clampToEndpoint = false){
      const totalRaw = Number.isFinite(totalCount) ? totalCount : Number(totalCount);
      const total = Math.max(0, Math.floor(totalRaw || 0));
      if (total <= 0) {
        return 0;
      }

      const numeric = Number(value);
      if (!Number.isFinite(numeric) || numeric <= 0) {
        return 0;
      }

      const floored = Math.floor(numeric);
      if (floored < 0) {
        return 0;
      }

      if (clampToEndpoint) {
        if (floored > total) {
          return total;
        }
        return floored;
      }

      const maxIndex = total - 1;
      if (floored > maxIndex) {
        return maxIndex;
      }

      return floored;
    }

    function ensureValidTtsIndex(allowEndpoint = false){
      const total = Math.max(0, ttsState.sentences.length);
      let idx = Number.isFinite(ttsState.currentIndex) ? ttsState.currentIndex : 0;
      if (idx < 0) {
        idx = 0;
      }
      if (total === 0) {
        if (idx !== 0) {
          idx = 0;
        }
        ttsState.currentIndex = idx;
        return idx;
      }

      const normalized = normalizeTtsIndexValue(idx, total, allowEndpoint);
      if (normalized !== idx) {
        idx = normalized;
      }
      ttsState.currentIndex = idx;
      return normalized;
    }
    async function flushSpeech(timeoutMs = 800) {
      if (typeof window === 'undefined' || !window.speechSynthesis) {
        ttsState.pendingCancel = false;
        return;
      }
      ttsState.generationId += 1;
      ttsState.pendingCancel = true;
      ttsState.userStopped = true;
      try {
        window.speechSynthesis.cancel();
      } catch (_) {
        /* noop */
      }

      const start = Date.now();
      while ((window.speechSynthesis.speaking || window.speechSynthesis.pending)) {
        if (Date.now() - start > timeoutMs) {
          break;
        }
        await new Promise(resolve => setTimeout(resolve, 25));
      }
      ttsState.pendingCancel = false;
      ttsState.userStopped = false;
      ttsState.utterance = null;
    }

    function logPlaybackEvent(level, event, extra = {}){
      if (!loggingEnabled) return;

      const normalizedEvent = String(event || '').toUpperCase();
      const trackerKey = isTTS ? 'tts' : 'mp3';
      const tracker = playbackTotals[trackerKey];
      const now = Date.now();
      const startEvents = isTTS ? ['TTS_PLAY'] : ['MP3_PLAY'];
      const stopEvents = isTTS
        ? ['TTS_PAUSE', 'TTS_COMPLETE', 'PLAYER_STOP', 'PLAYER_CLOSE', 'TTS_LANGUAGE_SWITCH']
        : ['MP3_PAUSE', 'MP3_ENDED', 'PLAYER_STOP', 'PLAYER_CLOSE'];

      if (tracker) {
        if (startEvents.includes(normalizedEvent)) {
          if (!tracker.startedAt) {
            tracker.startedAt = now;
          }
        }
        if (stopEvents.includes(normalizedEvent)) {
          if (tracker.startedAt) {
            const deltaSeconds = Math.max(0, (now - tracker.startedAt) / 1000);
            tracker.total += deltaSeconds;
            tracker.startedAt = null;
            if (deltaSeconds > 0) {
              const durationPayload = Object.assign({}, extra);
              durationPayload.playback_type = isTTS ? 'tts' : 'mp3';
              durationPayload.duration = normalizeNumber(deltaSeconds);
              durationPayload.playtime = normalizeNumber(tracker.total);
              durationPayload.trigger = normalizedEvent;
              logEvent('INFO', 'PLAYBACK_DURATION', durationPayload);
            }
          }
        }
      }

      const payload = Object.assign({}, extra);
      payload.playback_type = isTTS ? 'tts' : 'mp3';
      if (isTTS) {
        const totalSentences = Math.max(0, ttsState.sentences.length);
        const normalizedIndex = ensureValidTtsIndex(true);
        const safeIndex = totalSentences > 0 ? Math.min(normalizedIndex, totalSentences - 1) : 0;
        payload.position = safeIndex;
        payload.duration = totalSentences;
        payload.speed = ttsRate;
        payload.volume = isMuted ? 0 : ttsVolume;
        payload.language = getLangFilter();
        payload.generationId = ttsState.generationId;
        payload.backend = (typeof window !== 'undefined' && window.speechSynthesis) ? 'speechSynthesis' : 'none';
        payload.player_state = {
          is_playing: !!ttsState.isPlaying,
          is_paused: !!ttsState.isPaused,
          is_muted: !!isMuted,
          sentence_count: totalSentences,
          current_index: safeIndex
        };
        payload.source_meta = {
          has_processed_text: !!ttsProcessedText,
          warning_count: Array.isArray(ttsWarnings) ? ttsWarnings.length : 0
        };
        if (!payload.voice) {
          payload.voice = (ttsVoice && ttsVoice.name) || storedVoiceName || (ttsVoiceSel ? ttsVoiceSel.value : '');
        }
      } else if (audio) {
        payload.position = audio.currentTime || 0;
        payload.duration = Number.isFinite(audio.duration) ? audio.duration : undefined;
        payload.speed = audio.playbackRate || 1;
        payload.volume = audio.muted ? 0 : audio.volume;
        payload.backend = 'html5_audio';
      }
      payload.post_id = postId || null;
      if (tracker && tracker.total > 0) {
        payload.playtime = normalizeNumber(tracker.total);
      }
      logEvent(level, event, payload);
    }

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
    const storedChapters = readStored(TTS_CHAPTERS_KEY, null);
    const storedChaptersLarge = readStored(TTS_CHAPTERS_LARGE_KEY, storedChapters);
    const storedChaptersSmall = readStored(TTS_CHAPTERS_SMALL_KEY, null);
    let chaptersLargeEnabled = chaptersEnabled;
    let chaptersSmallEnabled = false;

    if (storedChaptersLarge !== null) {
      chaptersLargeEnabled = isTTS && storedChaptersLarge === "1";
    }
    if (storedChaptersSmall !== null) {
      chaptersSmallEnabled = isTTS && storedChaptersSmall === "1";
    }
    chaptersEnabled = !!(chaptersLargeEnabled || chaptersSmallEnabled);
    root.dataset.chapters = chaptersEnabled ? "1" : "0";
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
      updateSliderTooltip(ttsPitchInp, ttsPitch);
      updatePitchLabelDisplay(ttsPitch);
    }
    if (ttsRateInp) {
      ttsRateInp.value = formatOneDecimal(ttsRate);
      updateSliderTooltip(ttsRateInp, ttsRate);
      updateRateLabelDisplay(ttsRate);
    }
    if (ttsChaptersLargeInp) {
      ttsChaptersLargeInp.checked = !!chaptersLargeEnabled;
    }
    if (ttsChaptersSmallInp) {
      ttsChaptersSmallInp.checked = !!chaptersSmallEnabled;
    }
    setChapterPanels({ large: chaptersLargeEnabled, small: chaptersSmallEnabled }, false);
    function setPlayUI(playing){
      const icon = playing ? "\u23F8" : "\u25B6";
      [miniPlay, fPlay, smPlay].forEach(btn=>{
        if(!btn) return;
        btn.textContent = icon;
        btn.setAttribute("aria-pressed", playing ? "true" : "false");
      });
    }
    function updateMuteUI(){
      [miniMute, fMute, smMute].forEach(btn=>{
        if (!btn) return;
        btn.textContent = isMuted ? "\uD83D\uDD07" : "\uD83D\uDD0A";
      });
    }
    function renderSliderToIndex(index){
      const totalSentences = Math.max(0, ttsState.sentences.length);
      const normalizedIndex = totalSentences > 0
        ? Math.max(0, Math.min(Math.floor(index), totalSentences - 1))
        : 0;
      const displayIndex = totalSentences === 0
        ? 0
        : (index >= totalSentences ? totalSentences : normalizedIndex + 1);
      if (miniTime) miniTime.textContent = displayIndex + " / " + totalSentences;
      if (fTime)    fTime.textContent    = displayIndex + " / " + totalSentences;
      if (miniProg) {
        miniProg.max = totalSentences;
        miniProg.value = normalizedIndex;
      }
      if (fProg) {
        fProg.max = totalSentences;
        fProg.value = normalizedIndex;
      }
    }
    function removeChapterNav(nav){
      if (nav && nav.parentNode) {
        nav.parentNode.removeChild(nav);
      }
    }
    function syncChapterInputs(){
      if (ttsChaptersLargeInp) {
        ttsChaptersLargeInp.checked = !!chaptersLargeEnabled;
      }
      if (ttsChaptersSmallInp) {
        ttsChaptersSmallInp.checked = !!chaptersSmallEnabled;
      }
    }
    function rebuildChapterNav(currentNav, container, variant){
      removeChapterNav(currentNav);
      return buildChapterList(container, handleChapterClick, variant) || null;
    }
    function setChapterPanels(nextState = {}, persist = false){
      if (Object.prototype.hasOwnProperty.call(nextState, "large")) {
        chaptersLargeEnabled = !!nextState.large && isTTS;
      }
      if (Object.prototype.hasOwnProperty.call(nextState, "small")) {
        chaptersSmallEnabled = !!nextState.small && isTTS;
      }
      if (!isTTS) {
        chaptersLargeEnabled = false;
        chaptersSmallEnabled = false;
      }

      try {
        if (chaptersLargeEnabled && floatBox) {
          chapterNavLarge = rebuildChapterNav(chapterNavLarge, floatBox, "large");
          if (!chapterNavLarge) chaptersLargeEnabled = false;
        } else {
          removeChapterNav(chapterNavLarge);
          chapterNavLarge = null;
        }

        if (chaptersSmallEnabled && smBox) {
          chapterNavSmall = rebuildChapterNav(chapterNavSmall, smBox, "small");
          if (!chapterNavSmall) chaptersSmallEnabled = false;
        } else {
          removeChapterNav(chapterNavSmall);
          chapterNavSmall = null;
        }
      } catch (err) {
        console.error("WP Audio Reader chapters failed", err);
        removeChapterNav(chapterNavLarge);
        removeChapterNav(chapterNavSmall);
        chapterNavLarge = null;
        chapterNavSmall = null;
        chaptersLargeEnabled = false;
        chaptersSmallEnabled = false;
      }

      chaptersEnabled = !!(chaptersLargeEnabled || chaptersSmallEnabled);
      root.dataset.chapters = chaptersEnabled ? "1" : "0";

      if (chapterNavLarge) {
        chapterNavLarge.hidden = !chaptersLargeEnabled;
        chapterNavLarge.setAttribute("aria-hidden", chaptersLargeEnabled ? "false" : "true");
      }
      if (chapterNavSmall) {
        chapterNavSmall.hidden = !chaptersSmallEnabled;
        chapterNavSmall.setAttribute("aria-hidden", chaptersSmallEnabled ? "false" : "true");
      }
      syncChapterInputs();

      if (persist) {
        writeStored(TTS_CHAPTERS_KEY, chaptersEnabled ? "1" : "0");
        writeStored(TTS_CHAPTERS_LARGE_KEY, chaptersLargeEnabled ? "1" : "0");
        writeStored(TTS_CHAPTERS_SMALL_KEY, chaptersSmallEnabled ? "1" : "0");
        logPlaybackEvent("INFO", "TTS_CHAPTERS", {
          enabled: chaptersEnabled ? 1 : 0,
          large: chaptersLargeEnabled ? 1 : 0,
          small: chaptersSmallEnabled ? 1 : 0
        });
      }
    }
    function updateTimeUI(){
      if (isTTS) {
        ensureValidTtsIndex(true);
        renderSliderToIndex(ttsState.currentIndex);
        updateMediaSessionPosition();
      } else {
        const cur = fmt(audio.currentTime);
        const dur = fmt(audio.duration);
        if (miniTime) miniTime.textContent = cur + " / " + dur;
        if (fTime)    fTime.textContent    = cur + " / " + dur;
        if (miniProg) { miniProg.max = audio.duration || 0; miniProg.value = audio.currentTime || 0; }
        if (fProg)    { fProg.max    = audio.duration || 0; fProg.value    = audio.currentTime || 0; }
        updateMediaSessionPosition();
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
        updateSliderTooltip(ttsPitchInp, val);
        updatePitchLabelDisplay(val);
        writeStored(TTS_PITCH_KEY, formatOneDecimal(val));
      };
      ["input", "change", "blur"].forEach(evt => {
        ttsPitchInp.addEventListener(evt, syncPitchInput);
      });
    }

    function stopTestSample(reason = 'manual'){
      if (!speechSupported) return false;
      if (!activeTestSample) return false;
      const sample = activeTestSample;
      activeTestSample = null;
      activeTestSampleText = '';
      try { speechSynthesis.cancel(); } catch (err) { /* noop */ }
      const voiceName = sample && sample.voice && sample.voice.name ? sample.voice.name : '';
      logPlaybackEvent('INFO', 'TTS_SAMPLE_STOP', {
        notes: reason,
        language: getLangFilter(),
        voice: voiceName
      });
      return true;
    }

    function playTtsSample(sampleText, options = {}){
      if (!speechSupported) return;
      const sample = (sampleText || '').trim();
      if (!sample) return;
      const reason = options.reason || 'manual';
      if (activeTestSample) {
        stopTestSample(reason);
      }

      const voice = selectVoice();
      const preview = new SpeechSynthesisUtterance(sample);
      if (voice) {
        preview.voice = voice;
      }

      const sliderPitch = parseFloat(ttsPitchInp?.value ?? ttsPitch);
      preview.pitch = clampOneDecimal(Number.isFinite(sliderPitch) ? sliderPitch : ttsPitch, 0.5, 2.0);

      const sliderVolume = parseFloat(fVol?.value ?? ttsVolume);
      const normalizedVolume = clampOneDecimal(Number.isFinite(sliderVolume) ? sliderVolume : ttsVolume, 0, 1);
      preview.volume = isMuted ? 0 : normalizedVolume;

      const sliderRate = parseFloat(ttsRateInp?.value ?? ttsRate);
      preview.rate = clampOneDecimal(Number.isFinite(sliderRate) ? sliderRate : ttsRate, 0.5, 3.0);

      preview.onend = () => {
        if (activeTestSample === preview) {
          activeTestSample = null;
          activeTestSampleText = '';
          logPlaybackEvent('INFO', 'TTS_SAMPLE_END', {
            language: getLangFilter(),
            voice: voice ? voice.name : '',
            notes: 'complete'
          });
        }
      };

      preview.onerror = (event) => {
        const message = event && event.error ? event.error : __( 'TTS playback error', 'wp-audio-reader' );
        if (activeTestSample === preview) {
          activeTestSample = null;
          activeTestSampleText = '';
        }
        logPlaybackEvent('ERROR', 'TTS_SAMPLE_ERROR', {
          message,
          language: getLangFilter(),
          voice: voice ? voice.name : ''
        });
      };

      activeTestSample = preview;
      activeTestSampleText = sample;

      try { speechSynthesis.cancel(); } catch (err) { /* noop */ }
      speechSynthesis.speak(preview);

      logPlaybackEvent('INFO', 'TTS_SAMPLE_PLAY', {
        language: getLangFilter(),
        voice: voice ? voice.name : '',
        notes: reason
      });
    }

    if (ttsChaptersLargeInp) {
      ttsChaptersLargeInp.addEventListener("change", () => {
        setChapterPanels({ large: !!ttsChaptersLargeInp.checked }, true);
      });
    }
    if (ttsChaptersSmallInp) {
      ttsChaptersSmallInp.addEventListener("change", () => {
        setChapterPanels({ small: !!ttsChaptersSmallInp.checked }, true);
      });
    }
    if (ttsRateInp) {
      const updateRateFromInput = (shouldLog) => {
        const raw = parseFloat(ttsRateInp.value ?? ttsRate);
        const normalized = clampOneDecimal(Number.isFinite(raw) ? raw : ttsRate, 0.5, 3.0);
        ttsRate = normalized;
        ttsRateInp.value = formatOneDecimal(normalized);
        updateSliderTooltip(ttsRateInp, normalized);
        updateRateLabelDisplay(normalized);
        writeStored(TTS_RATE_KEY, formatOneDecimal(normalized));
        if (fSpeed) {
          fSpeed.textContent = formatSpeedButtonLabel(normalized);
        }
        if (isActivelyPlaying()) {
          void ttsRestart();
        }
        if (activeTestSample) {
          playTtsSample(ttsTestSample, { reason: 'rate_change' });
        }
        if (shouldLog) {
          logPlaybackEvent('INFO', 'TTS_SPEED', { speed: normalized, notes: 'slider' });
        }
      };

      ttsRateInp.addEventListener('input', () => updateRateFromInput(false));
      ttsRateInp.addEventListener('change', () => updateRateFromInput(true));
      ttsRateInp.addEventListener('blur', () => updateRateFromInput(true));
    }

    function isActivelyPlaying(){
      return ttsState.isPlaying && !ttsState.isPaused;
    }

    async function stepBy(delta){
      if (!ttsState.sentences.length) {
        updateTimeUI();
        return;
      }

      const rawStep = Number(delta);
      if (!Number.isFinite(rawStep) || rawStep === 0) {
        if (!isActivelyPlaying()) {
          updateTimeUI();
        }
        return;
      }

      let normalized = rawStep > 0 ? Math.floor(rawStep) : Math.ceil(rawStep);
      if (normalized === 0) {
        normalized = rawStep > 0 ? 1 : -1;
      }

      const wasPlaying = isActivelyPlaying();
      await flushSpeech();
      ttsState.isPlaying = wasPlaying;

      const totalSentences = Math.max(0, ttsState.sentences.length);
      const previous = ensureValidTtsIndex();
      const targetIndex = normalizeTtsIndexValue(previous + normalized, totalSentences);

      if (targetIndex === previous) {
        if (!wasPlaying) {
          updateTimeUI();
        }
        return;
      }

      const beforeIndex = previous;
      ttsState.currentIndex = targetIndex;
      ensureValidTtsIndex();
      renderSliderToIndex(ttsState.currentIndex);
      updateMediaSessionPosition();

      if (wasPlaying) {
        startFromCurrentIndex();
      } else {
        renderSliderToIndex(ttsState.currentIndex);
      }

      const deltaIndex = ttsState.currentIndex - beforeIndex;
      const eventName = deltaIndex > 0 ? 'STEP_FORWARD' : 'STEP_BACKWARD';
      logPlaybackEvent('INFO', eventName, {
        index_before: beforeIndex,
        index_after: ttsState.currentIndex,
        delta: deltaIndex,
        generationId: ttsState.generationId,
        wasPlaying,
        timestamp: Date.now(),
      });
    }

    async function adjustTtsIndexByCount(step){
      await stepBy(step);
    }

    async function ttsRestart(){
      const shouldResume = isActivelyPlaying();
      await flushSpeech();
      ensureValidTtsIndex();
      if (shouldResume) {
        ttsState.isPlaying = true;
        ttsState.isPaused = false;
        startFromCurrentIndex();
      } else {
        renderSliderToIndex(ttsState.currentIndex);
        updateTimeUI();
      }
    }


    function normalizeChapterLookupText(value){
      return String(value || "")
        .toLowerCase()
        .replace(/[.!?;:\u2026]+$/g, "")
        .replace(/\s+/g, " ")
        .trim();
    }

    function getChapterSentenceIndex(heading, chapterIndex = 0){
      if (!heading || !isTTS) return 0;
      if (!ttsState.sentences.length) {
        rebuildTtsContent(false);
      }

      if (Array.isArray(ttsState.sentenceTargets) && ttsState.sentenceTargets.length) {
        const mappedIndex = ttsState.sentenceTargets.findIndex(el => el === heading);
        if (mappedIndex >= 0) {
          return normalizeTtsIndexValue(mappedIndex, ttsState.sentences.length);
        }
      }

      const headingSentence = splitIntoSentences(getTimelineText(heading))[0] || heading.textContent || "";
      const target = normalizeChapterLookupText(headingSentence);
      if (target && ttsState.sentences.length) {
        const matches = [];
        ttsState.sentences.forEach((sentence, index) => {
          const current = normalizeChapterLookupText(sentence);
          if (current === target || current.startsWith(target + " ") || target.startsWith(current + " ")) {
            matches.push(index);
          }
        });
        if (matches.length) {
          const safeMatchIndex = Math.min(Math.max(0, Number(chapterIndex) || 0), matches.length - 1);
          return normalizeTtsIndexValue(matches[safeMatchIndex], ttsState.sentences.length);
        }
      }

      return 0;
    }

    async function jumpToTtsIndex(targetIndex, reason = "manual", heading = null){
      if (!isTTS) return;
      if (!ttsState.sentences.length) {
        rebuildTtsContent(false);
      }
      const totalSentences = Math.max(0, ttsState.sentences.length);
      if (!totalSentences) {
        updateTimeUI();
        return;
      }
      const previous = ensureValidTtsIndex(true);
      const normalizedTarget = normalizeTtsIndexValue(targetIndex, totalSentences);
      stopTestSample(reason);
      await flushSpeech();
      ttsState.currentIndex = normalizedTarget;
      ttsState.isPlaying = true;
      ttsState.isPaused = false;
      isPlaying = true;
      renderSliderToIndex(ttsState.currentIndex);
      updateMediaSessionPosition();
      startFromCurrentIndex();
      logPlaybackEvent('INFO', 'TTS_CHAPTER_JUMP', {
        index_before: previous,
        index_after: ttsState.currentIndex,
        notes: reason,
        chapter: heading && heading.textContent ? heading.textContent.trim().slice(0, 160) : ''
      });
    }

    function handleChapterClick(heading, chapterIndex = 0){
      scrollToChapterHeading(heading);
      if (!isTTS) return;
      const targetIndex = getChapterSentenceIndex(heading, chapterIndex);
      void jumpToTtsIndex(targetIndex, 'chapter_jump', heading);
    }
    function rebuildTtsContent(preservePosition = false){
      const previousLength = ttsState.sentences.length;
      const previousIndex = ttsState.currentIndex;

      ttsWarnings = [];
      const sourceMap = rebuildProcessedTtsFromSourceBlocks(ttsWarnings);
      if (sourceMap.sentences.length) {
        ttsProcessedText = sourceMap.processedText;
        ttsState.sentences = sourceMap.sentences;
        ttsState.sentenceTargets = sourceMap.sentenceTargets;
      } else {
        const text = extractArticleText(ttsWarnings, root);
        ttsProcessedText = applyReplacements(text, ttsWarnings);
        ttsState.sentences = splitIntoSentences(ttsProcessedText);
        ttsState.sentenceTargets = [];
      }
      if (preservePosition && ttsState.sentences.length) {
        let targetIndex = 0;
        if (previousLength > 1) {
          const ratio = Math.max(0, Math.min(1, previousIndex / Math.max(previousLength - 1, 1)));
          targetIndex = Math.round(ratio * Math.max(ttsState.sentences.length - 1, 0));
        } else if (previousLength === 1) {
          targetIndex = Math.min(previousIndex, ttsState.sentences.length - 1);
        }
        if (!Number.isFinite(targetIndex)) {
          targetIndex = 0;
        }
        ttsState.currentIndex = normalizeTtsIndexValue(targetIndex, ttsState.sentences.length);
      } else {
        ttsState.currentIndex = 0;
      }

      ensureValidTtsIndex();
      updateTimeUI();
    }

    function startFromCurrentIndex(){
      const totalSentences = Math.max(0, ttsState.sentences.length);
      const normalizedIndex = ensureValidTtsIndex(true);
      if (totalSentences === 0) {
        ttsState.isPlaying = false;
        ttsState.isPaused = false;
        isPlaying = false;
        setPlayUI(false);
        renderSliderToIndex(0);
        return;
      }

      if (normalizedIndex >= totalSentences) {
        ttsState.isPlaying = false;
        ttsState.isPaused = false;
        isPlaying = false;
        setPlayUI(false);
        logPlaybackEvent('INFO', 'TTS_COMPLETE', { generationId: ttsState.generationId });
        return;
      }

      if (typeof window === 'undefined' || !window.speechSynthesis) {
        renderSliderToIndex(ttsState.currentIndex);
        updateTimeUI();
        ttsState.isPlaying = false;
        ttsState.isPaused = false;
        isPlaying = false;
        setPlayUI(false);
        return;
      }

      const gid = ++ttsState.generationId;
      const safeIndex = Math.min(normalizedIndex, totalSentences - 1);
      const sentence = ttsState.sentences[safeIndex] || '';
      if (!sentence) {
        ttsState.isPlaying = false;
        ttsState.isPaused = false;
        isPlaying = false;
        setPlayUI(false);
        renderSliderToIndex(safeIndex);
        return;
      }

      ttsState.currentIndex = safeIndex;
      loadVoices();
      ttsVoice = selectVoice();
      const utter = new SpeechSynthesisUtterance(sentence);
      utter.voice = ttsVoice;
      utter.pitch = ttsPitch;
      utter.rate  = ttsRate;
      utter.volume = isMuted ? 0 : ttsVolume;

      ttsState.utterance = utter;
      ttsState.isPlaying = true;
      ttsState.isPaused = false;
      ttsState.userStopped = false;
      isPlaying = true;
      setPlayUI(true);
      renderSliderToIndex(ttsState.currentIndex);
      updateTimeUI();

      utter.onend = () => {
        if (gid !== ttsState.generationId) return;
        if (ttsState.pendingCancel) return;
        if (ttsState.userStopped) return;

        const total = Math.max(0, ttsState.sentences.length);
        const nextIndex = total === 0 ? 0 : Math.min(ttsState.currentIndex + 1, Math.max(total - 1, 0));
        const reachedEnd = total === 0 || (ttsState.currentIndex >= total - 1 && nextIndex === ttsState.currentIndex);
        ttsState.currentIndex = nextIndex;
        renderSliderToIndex(ttsState.currentIndex);
        updateTimeUI();
        logPlaybackEvent('DEBUG', 'TTS_SENTENCE_COMPLETE', { notes: sentence.slice(0, 160), generationId: gid });

        if (reachedEnd) {
          ttsState.isPlaying = false;
          ttsState.isPaused = false;
          isPlaying = false;
          setPlayUI(false);
          logPlaybackEvent('INFO', 'TTS_COMPLETE', { generationId: gid });
          return;
        }

        if (ttsState.isPlaying && !ttsState.pendingCancel) {
          startFromCurrentIndex();
        }
      };

      utter.onerror = (event) => {
        if (gid !== ttsState.generationId) return;
        const message = event && event.error ? event.error : __( 'TTS playback error', 'wp-audio-reader' );
        ttsState.isPlaying = false;
        ttsState.isPaused = false;
        isPlaying = false;
        setPlayUI(false);
        logPlaybackEvent('ERROR', 'TTS_ERROR', { message, generationId: gid });
      };

      try {
        window.speechSynthesis.speak(utter);
        logPlaybackEvent('DEBUG', 'TTS_SENTENCE', { notes: sentence.slice(0, 160), generationId: gid });
      } catch (err) {
        ttsState.isPlaying = false;
        ttsState.isPaused = false;
        isPlaying = false;
        setPlayUI(false);
        logPlaybackEvent('ERROR', 'TTS_ERROR', { message: err && err.message ? err.message : String(err), generationId: gid });
      }

      if (ttsDebugBox){
        const debugLines = [
          `<strong>${ __( 'TTS Debug', 'wp-audio-reader' ) }</strong>`,
          sprintf( __( 'Sentence: %1$d/%2$d', 'wp-audio-reader' ), safeIndex + 1, ttsState.sentences.length ),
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
          abbreviationRules.map(rule => `${rule.search || ''} -> ${rule.replacement || ''}`),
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
            return `${regexLabel} -> ${replacement}`;
          }),
          { asCode: true }
        );
        const rulesBlock = [sentenceSection, abbreviationSection, excludeSection, regexSection]
          .filter(Boolean)
          .join('');

        const extractedTextLabel = `<div><strong>${ __( 'Extracted Text:', 'wp-audio-reader' ) }</strong></div>`;
        const sentenceCount = `<div><strong>${ __( 'Sentence count:', 'wp-audio-reader' ) }</strong> ${ ttsState.sentences.length }</div>`;
        const warningsTitle = ruleMessages.warnings_title || fallbackMessages.warnings_title;
        const warningsBlock = ttsWarnings.length
          ? `<div class="war-tts-warnings"><strong>${escapeHtml(warningsTitle)}</strong><ul>${ttsWarnings.map(msg => `<li>${escapeHtml(msg)}</li>`).join('')}</ul></div>`
          : '';

        const headerBlock = `<div class="war-tts-debug-heading">${escapeHtml(debugHeading)}</div>`;
        ttsDebugBox.innerHTML = `
          ${headerBlock}
          ${debugLines.join('<br>')}<br><hr>
          ${adminDefaultsSection}
          ${rulesBlock}
          <hr>
          ${extractedTextLabel}
          <pre style="white-space: pre-wrap; font-family: monospace;">${escapeHtml(ttsProcessedText || ttsState.sentences.join(' '))}</pre>
          ${sentenceCount}
          ${warningsBlock}
        `;
      }
    }

    async function ttsPlay(resumeNote){
      if (!window.speechSynthesis) {
        console.warn( __( 'Speech synthesis is not supported.', 'wp-audio-reader' ) );
        return;
      }
      stopTestSample('main_playback_start');
      if (ttsState.sentences.length === 0){
        rebuildTtsContent(false);
      }
      const sliderPitch = parseFloat(ttsPitchInp?.value ?? ttsPitch);
      if (Number.isFinite(sliderPitch)) {
        const normalizedPitch = clampOneDecimal(sliderPitch, 0.5, 2.0);
        ttsPitch = normalizedPitch;
        if (ttsPitchInp) {
          ttsPitchInp.value = formatOneDecimal(normalizedPitch);
          updateSliderTooltip(ttsPitchInp, normalizedPitch);
          updatePitchLabelDisplay(normalizedPitch);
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
      const sliderRate = parseFloat(ttsRateInp?.value ?? ttsRate);
      if (Number.isFinite(sliderRate)) {
        const normalizedRate = clampOneDecimal(sliderRate, 0.5, 3.0);
        ttsRate = normalizedRate;
        if (ttsRateInp) {
          ttsRateInp.value = formatOneDecimal(normalizedRate);
          updateSliderTooltip(ttsRateInp, normalizedRate);
          updateRateLabelDisplay(normalizedRate);
        }
        if (fSpeed) {
          fSpeed.textContent = formatSpeedButtonLabel(normalizedRate);
        }
        writeStored(TTS_RATE_KEY, formatOneDecimal(normalizedRate));
      }
      await flushSpeech();
      ensureValidTtsIndex();
      ttsState.isPlaying = true;
      ttsState.isPaused = false;
      startFromCurrentIndex();
      let payload = {};
      if (resumeNote) {
        if (typeof resumeNote === 'object' && resumeNote !== null) {
          payload = resumeNote;
        } else if (typeof resumeNote === 'string') {
          payload = { notes: resumeNote };
        }
      }
      payload.index_start = ttsState.currentIndex;
      payload.generationId = ttsState.generationId;
      logPlaybackEvent('INFO', 'TTS_PLAY', payload);
    }
    function ttsPause(){
      if (typeof window !== 'undefined' && window.speechSynthesis) {
        ttsState.userStopped = true;
        try { window.speechSynthesis.cancel(); } catch (_) { /* noop */ }
        void flushSpeech();
      }
      ttsState.isPaused = true;
      ttsState.isPlaying = false;
      isPlaying = false;
      setPlayUI(false);
      updateTimeUI();
      logPlaybackEvent('INFO', 'TTS_PAUSE', { generationId: ttsState.generationId });
    }

    function stopPlayback(reason = 'manual'){
      stopTestSample('player_stop');
      if (isTTS) {
        if (isActivelyPlaying() || (typeof speechSynthesis !== 'undefined' && speechSynthesis.speaking)) {
          ttsPause();
        }
      } else if (audio) {
        if (!audio.paused) {
          audio.pause();
        }
      }
      logPlaybackEvent('INFO', 'PLAYER_STOP', { notes: reason });
    }

    function togglePlay(){
      if (isTTS) {
        if (isActivelyPlaying()) { ttsPause(); } else { void ttsPlay(); }
      } else {
        if (audio.paused) {
          audio.play().catch(err => {
            console.error(err);
            const message = err && err.message ? err.message : (err ? String(err) : __( 'Playback start blocked', 'wp-audio-reader' ));
            logPlaybackEvent('ERROR', 'MP3_PLAY_ERROR', { message });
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
        if (isActivelyPlaying()) void ttsRestart();
        logPlaybackEvent('INFO', 'TTS_MUTE', { notes: isMuted ? 'muted' : 'unmuted' });
      } else {
        audio.muted=!audio.muted;
        updateMuteUI();
        logPlaybackEvent('INFO', 'MP3_MUTE', { notes: audio.muted ? 'muted' : 'unmuted' });
      }
    }
    if (miniMute) miniMute.addEventListener("click", toggleMute);
    if (fMute)    fMute.addEventListener("click", toggleMute);
    if (smMute)   smMute.addEventListener("click", toggleMute);

    function handleTTSProgress(targetIndex){
      const totalSentences = Math.max(0, ttsState.sentences.length);
      if (totalSentences === 0) {
        updateTimeUI();
        return;
      }

      const parsed = Number(targetIndex);
      if (!Number.isFinite(parsed)) {
        updateTimeUI();
        return;
      }

      const previous = ensureValidTtsIndex();
      const normalizedTarget = normalizeTtsIndexValue(parsed, totalSentences);

      if (normalizedTarget === previous) {
        if (!isActivelyPlaying()) {
          updateTimeUI();
        }
        return;
      }

      const delta = normalizedTarget - previous;
      logPlaybackEvent('INFO', 'TTS_SKIP', { delta, generationId: ttsState.generationId });

      if (isActivelyPlaying()) {
        void stepBy(delta);
      } else {
        ttsState.currentIndex = normalizedTarget;
        ensureValidTtsIndex();
        renderSliderToIndex(ttsState.currentIndex);
        updateTimeUI();
      }
    }
    if (isTTS){
      if (miniProg) miniProg.addEventListener("input", ()=>{ handleTTSProgress(miniProg.value); });
      if (fProg)    fProg.addEventListener("input", ()=>{ handleTTSProgress(fProg.value); });
      if (fRew) fRew.addEventListener("click", ()=>{
        void adjustTtsIndexByCount(-ttsSkipBackwardCount);
      });
      if (fFwd) fFwd.addEventListener("click", ()=>{
        void adjustTtsIndexByCount(ttsSkipForwardCount);
      });
      if (smRew) smRew.addEventListener("click", ()=>{
        void adjustTtsIndexByCount(-ttsSkipBackwardCount);
      });
      if (smFwd) smFwd.addEventListener("click", ()=>{
        void adjustTtsIndexByCount(ttsSkipForwardCount);
      });
      if (fVol) fVol.addEventListener("input", ()=>{
        const val = clampOneDecimal(fVol.value ?? ttsVolume, 0, 1);
        ttsVolume = val;
        fVol.value = formatOneDecimal(val);
        writeStored(TTS_VOLUME_KEY, formatOneDecimal(val));
        if (isActivelyPlaying()) void ttsRestart();
        logPlaybackEvent('INFO', 'TTS_VOLUME');
      });
      if (fSpeed){
        const usableSteps = speedSteps.length ? speedSteps : DEFAULT_SPEED_STEPS;
        ttsRate = normalizeSpeedValue(ttsRate);
        fSpeed.textContent = formatSpeedButtonLabel(ttsRate);
        updateRateLabelDisplay(ttsRate);
        fSpeed.addEventListener("click", ()=>{
          const next = getNextSpeedStep(ttsRate, usableSteps);
          ttsRate = next;
          fSpeed.textContent = formatSpeedButtonLabel(next);
          if (ttsRateInp) {
            ttsRateInp.value = formatOneDecimal(next);
            updateSliderTooltip(ttsRateInp, next);
            updateRateLabelDisplay(next);
          }
          writeStored(TTS_RATE_KEY, formatOneDecimal(next));
          if (isActivelyPlaying()) void ttsRestart();
          logPlaybackEvent('INFO', 'TTS_SPEED', { speed: next });
        });
      }
    }

    if (!isTTS) {
      audio.addEventListener("loadedmetadata", updateTimeUI);
      audio.addEventListener("timeupdate",     updateTimeUI);
      audio.addEventListener("durationchange", updateTimeUI);
      audio.addEventListener("play",  ()=>{
        setPlayUI(true);
        logPlaybackEvent('INFO', 'MP3_PLAY');
      });
      audio.addEventListener("pause", ()=>{
        setPlayUI(false);
        logPlaybackEvent('INFO', 'MP3_PAUSE');
      });
      audio.addEventListener("ended", ()=>{
        setPlayUI(false);
        logPlaybackEvent('INFO', 'MP3_ENDED');
      });
      audio.addEventListener("error", ()=>{
        const err = audio.error;
        const message = err && err.message ? err.message : (err && err.code ? 'Media error ' + err.code : __( 'Audio playback error', 'wp-audio-reader' ));
        logPlaybackEvent('ERROR', 'MP3_ERROR', { message });
      });
      audio.addEventListener("volumechange", ()=>{
        isMuted = audio.muted;
        if (!audio.muted) {
          mp3Volume = clamp(audio.volume, 0, 1);
          if (fVol) fVol.value = String(mp3Volume);
          writeStored(MP3_VOLUME_KEY, mp3Volume);
        }
        updateMuteUI();
        logPlaybackEvent('INFO', 'VOLUME_CHANGE');
      });

      if (miniProg) miniProg.addEventListener("input", ()=>{
        audio.currentTime = parseFloat(miniProg.value||"0");
        updateTimeUI();
        logPlaybackEvent('DEBUG', 'MP3_SEEK');
      });
      if (fProg)    fProg.addEventListener("input",    ()=>{
        audio.currentTime = parseFloat(fProg.value||"0");
        updateTimeUI();
        logPlaybackEvent('DEBUG', 'MP3_SEEK');
      });
      if (fVol)     fVol.addEventListener("input", ()=>{
        const val = clamp(fVol.value ?? mp3Volume, 0, 1);
        mp3Volume = val;
        audio.volume = mp3Volume;
        writeStored(MP3_VOLUME_KEY, mp3Volume);
        logPlaybackEvent('INFO', 'MP3_VOLUME');
      });

      if (fRew) fRew.addEventListener("click", ()=>{
        const current = audio.currentTime || 0;
        audio.currentTime = Math.max(0, current - mp3SkipSeconds);
        updateTimeUI();
        logPlaybackEvent('INFO', 'MP3_SKIP', { delta: -mp3SkipSeconds });
      });
      if (fFwd) fFwd.addEventListener("click", ()=>{
        const current = audio.currentTime || 0;
        const duration = Number.isFinite(audio.duration) ? audio.duration : current + mp3SkipSeconds;
        audio.currentTime = Math.min(duration, current + mp3SkipSeconds);
        updateTimeUI();
        logPlaybackEvent('INFO', 'MP3_SKIP', { delta: mp3SkipSeconds });
      });
      if (smRew) smRew.addEventListener("click", ()=>{
        const current = audio.currentTime || 0;
        audio.currentTime = Math.max(0, current - mp3SkipSeconds);
        updateTimeUI();
        logPlaybackEvent('INFO', 'MP3_SKIP', { delta: -mp3SkipSeconds });
      });
      if (smFwd) smFwd.addEventListener("click", ()=>{
        const current = audio.currentTime || 0;
        const duration = Number.isFinite(audio.duration) ? audio.duration : current + mp3SkipSeconds;
        audio.currentTime = Math.min(duration, current + mp3SkipSeconds);
        updateTimeUI();
        logPlaybackEvent('INFO', 'MP3_SKIP', { delta: mp3SkipSeconds });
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
          logPlaybackEvent('INFO', 'MP3_SPEED', { speed: next });
        });
      }
    }

    if (btnSetup && ttsSetup){
      btnSetup.addEventListener("click", ()=>{
        const vis = ttsSetup.style.display === "block";
        setDisclosureState(btnSetup, ttsSetup, !vis);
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
          if (activeTestSample) {
            playTtsSample(activeTestSampleText || ttsTestSample, { reason: 'language_change' });
          }
          const wasPlaying = isActivelyPlaying();
          if (wasPlaying) {
            ttsPause();
          } else if (speechSynthesis.speaking) {
            try { speechSynthesis.cancel(); } catch (err) { /* noop */ }
          }
          rebuildTtsContent(true);
          logPlaybackEvent('INFO', 'TTS_LANGUAGE_SWITCH', {
            language: storedLang,
            voice: storedVoiceName || '',
            resumed: wasPlaying ? 1 : 0
          });
          if (wasPlaying) {
          void ttsPlay('language_switch_resume');
          }
        });
      }

      if (ttsVoiceSel){
        ttsVoiceSel.addEventListener("change", ()=>{
          storedVoiceName = ttsVoiceSel.value || "";
          writeStored(TTS_VOICE_KEY, storedVoiceName);
          if (activeTestSample) {
            playTtsSample(activeTestSampleText || ttsTestSample, { reason: 'voice_change' });
          }
          const wasPlaying = isActivelyPlaying();
          if (wasPlaying) {
            ttsPause();
          } else if (speechSynthesis.speaking) {
            try { speechSynthesis.cancel(); } catch (err) { /* noop */ }
          }
          logPlaybackEvent('INFO', 'TTS_VOICE_SWITCH', {
            voice: storedVoiceName,
            language: getLangFilter(),
            resumed: wasPlaying ? 1 : 0
          });
          if (wasPlaying) {
          void ttsPlay('voice_switch_resume');
          }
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
          if (isActivelyPlaying() || (isTTS && typeof speechSynthesis !== 'undefined' && speechSynthesis.speaking)) {
            stopPlayback('tts_demo_sample');
          } else if (speechSynthesis.speaking) {
            const stopped = stopTestSample('replace');
            if (!stopped) {
              try { speechSynthesis.cancel(); } catch (err) { /* noop */ }
            }
          }
          playTtsSample(sample, { reason: 'button' });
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
      setDisclosureState(btnMore, floatBox, !vis);
      if (!vis) ensureInViewport(true);
    });
    if (floatClose) floatClose.addEventListener("click", ()=>{
      closeFloatingPanel('close_button');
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
          fToggle.textContent = "<>";
          fToggle.setAttribute("aria-expanded", "false");
          ensureInViewport(false);
        } else {
          smBox.style.display = "block";
          if (controls) controls.style.display = "none";
          if (bottom)   bottom.style.display = "none";
          if (fTitle)   fTitle.style.display = "none";
          floatBox.classList.add("supermini-active");
          fToggle.textContent = "\u2192";
          fToggle.setAttribute("aria-expanded", "true");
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

    function updateMediaSessionPosition(){
      if (!mediaSessionEnabled || !("mediaSession" in navigator) || typeof navigator.mediaSession.setPositionState !== "function") return;
      try {
        if (!isTTS && audio && Number.isFinite(audio.duration)) {
          navigator.mediaSession.setPositionState({ duration: audio.duration || 0, playbackRate: audio.playbackRate || 1, position: audio.currentTime || 0 });
        } else if (isTTS && ttsState.sentences.length) {
          navigator.mediaSession.setPositionState({ duration: ttsState.sentences.length, playbackRate: ttsRate || 1, position: Math.min(ttsState.currentIndex, ttsState.sentences.length - 1) });
        }
      } catch (_) { /* noop */ }
    }

    function setupMediaSession(){
      if (!mediaSessionEnabled || !("mediaSession" in navigator)) return;
      try {
        navigator.mediaSession.metadata = new MediaMetadata({ title: mediaTitle, artist: mediaArtist, album: __( 'Audio Reader', 'wp-audio-reader' ) });
        navigator.mediaSession.setActionHandler("play", () => { if (!isActivelyPlaying()) togglePlay(); });
        navigator.mediaSession.setActionHandler("pause", () => { if (isTTS ? isActivelyPlaying() : (audio && !audio.paused)) togglePlay(); });
        navigator.mediaSession.setActionHandler("seekbackward", () => { if (isTTS) { void adjustTtsIndexByCount(-ttsSkipBackwardCount); } else if (audio) { audio.currentTime = Math.max(0, (audio.currentTime || 0) - mp3SkipSeconds); updateTimeUI(); } });
        navigator.mediaSession.setActionHandler("seekforward", () => { if (isTTS) { void adjustTtsIndexByCount(ttsSkipForwardCount); } else if (audio) { const duration = Number.isFinite(audio.duration) ? audio.duration : (audio.currentTime || 0) + mp3SkipSeconds; audio.currentTime = Math.min(duration, (audio.currentTime || 0) + mp3SkipSeconds); updateTimeUI(); } });
        navigator.mediaSession.setActionHandler("seekto", details => { if (!isTTS && audio && details && Number.isFinite(details.seekTime)) { audio.currentTime = details.seekTime; updateTimeUI(); } });
        updateMediaSessionPosition();
      } catch (_) { /* noop */ }
    }

    function handleKeyboardShortcuts(event){
      if (!keyboardShortcutsEnabled) return;
      const tag = event.target && event.target.tagName ? event.target.tagName.toLowerCase() : "";
      const isFormField = ["input", "select", "textarea"].includes(tag);
      if (event.key === "Escape") {
        if (closeTtsSetup("escape") || closeFloatingPanel("escape")) {
          event.preventDefault();
        }
        return;
      }
      if (isFormField) return;
      if (event.key === " " || event.key === "Enter") {
        event.preventDefault();
        togglePlay();
      } else if (event.key === "ArrowLeft") {
        event.preventDefault();
        if (isTTS) { void adjustTtsIndexByCount(-ttsSkipBackwardCount); }
        else if (audio) { audio.currentTime = Math.max(0, (audio.currentTime || 0) - mp3SkipSeconds); updateTimeUI(); }
      } else if (event.key === "ArrowRight") {
        event.preventDefault();
        if (isTTS) { void adjustTtsIndexByCount(ttsSkipForwardCount); }
        else if (audio) { const duration = Number.isFinite(audio.duration) ? audio.duration : (audio.currentTime || 0) + mp3SkipSeconds; audio.currentTime = Math.min(duration, (audio.currentTime || 0) + mp3SkipSeconds); updateTimeUI(); }
      }
    }

    root.addEventListener("keydown", handleKeyboardShortcuts);
    setupMediaSession();
    window.addEventListener("resize", ()=> ensureInViewport(false));

    setPlayUI(false);
    updateMuteUI();
    updateTimeUI();
    ensureInViewport(true);
  }

  document.addEventListener("DOMContentLoaded", ()=>{
    document.querySelectorAll(".wp-audio-reader").forEach(root => {
      try {
        initPlayer(root);
      } catch (err) {
        console.error("WP Audio Reader init failed", err);
        try {
          root.classList.add("war-init-failed");
        } catch (_) { /* noop */ }
      }
    });
  });
})();






