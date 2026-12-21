/* Luxury Private Screening Cinema Tour (single-property.php)
 * Razor-sharp, zero-API-cost live property film with:
 * - Uncompressed original gallery photos + tight 1.005 -> 1.062 zoom
 * - Aperture iris-wipe opening curtain + subtle golden dust motes + 3D stage tilt
 * - Crystal-clear continuous neural voiceover (ONE Edge TTS call per language,
 *   zero HTTP 429 bursts, aligned via ffmpeg silencedetect timestamps)
 * - Existing site translator integration (EN, AR, HI, UR, FR, ES, RU) translating
 *   BOTH voiceover narration AND lower-third caption cards with RTL layout support
 * - Whisper-soft ambient music bed (completely ducks while voiceover speaks for max clarity)
 * - Smart high-clarity browser speechSynthesis fallback when Edge TTS is unavailable
 * - Mobile-first 16:10 stacked layout, swipe gestures, filmstrip drawer, & Full HD MP4 export
 */
(function () {
  "use strict";

  /* ---- Subtle Hero Photo Mouse Parallax (< 1 KB replacement for img-auto-parallax) ---- */
  var heroBtn = document.querySelector(".pg-main");
  if (heroBtn && window.matchMedia && window.matchMedia("(hover: hover) and (pointer: fine)").matches) {
    heroBtn.addEventListener("pointermove", function (e) {
      var rect = heroBtn.getBoundingClientRect();
      if (!rect.width || !rect.height) return;
      var nx = (e.clientX - rect.left) / rect.width - 0.5;
      var ny = (e.clientY - rect.top) / rect.height - 0.5;
      heroBtn.style.setProperty("--hx", (-nx * 12).toFixed(1) + "px");
      heroBtn.style.setProperty("--hy", (-ny * 8).toFixed(1) + "px");
    });
    heroBtn.addEventListener("pointerleave", function () {
      heroBtn.style.setProperty("--hx", "0px");
      heroBtn.style.setProperty("--hy", "0px");
    });
  }

  /* ---- Cinema Tour Modal Controller ---- */
  var trigger = document.getElementById("cinemaTourBtn");
  var modal = document.getElementById("cinemaTourModal");
  var dataEl = document.getElementById("cinemaTourData");
  if (!trigger || !modal || !dataEl) return;

  var data;
  try {
    data = JSON.parse(dataEl.textContent || "{}");
  } catch (e) {
    return;
  }
  var scenes = Array.isArray(data.scenes) ? data.scenes.filter(function (s) { return s && s.src; }) : [];
  if (!scenes.length) return;

  var stage = document.getElementById("ctStage");
  var mediaBox = document.getElementById("ctMediaBox");
  var layerA = document.getElementById("ctLayerA");
  var layerB = document.getElementById("ctLayerB");
  var particlesCanvas = document.getElementById("ctParticles");
  var flashEl = document.getElementById("ctFlash");
  var introEl = document.getElementById("ctIntro");
  var outroEl = document.getElementById("ctOutro");
  var captionEl = document.getElementById("ctCaption");
  var capEyebrow = document.getElementById("ctCapEyebrow");
  var capTitle = document.getElementById("ctCapTitle");
  var capSub = document.getElementById("ctCapSub");
  var subtitleEl = document.getElementById("ctSubtitle");
  var counterIdx = document.getElementById("ctCounterIdx");
  var counterTotal = document.getElementById("ctCounterTotal");
  var counterLabel = document.getElementById("ctCounterLabel");
  var chaptersEl = document.getElementById("ctChapters");
  var filmstripEl = document.getElementById("ctFilmstrip");
  var stripBtn = document.getElementById("ctStripBtn");
  var playBtn = document.getElementById("ctPlayBtn");
  var playIcon = document.getElementById("ctPlayIcon");
  var prevBtn = document.getElementById("ctPrevBtn");
  var nextBtn = document.getElementById("ctNextBtn");
  var muteBtn = document.getElementById("ctMuteBtn");
  var muteIcon = document.getElementById("ctMuteIcon");
  var voiceLangSel = document.getElementById("ctVoiceLang");
  var langWrap = voiceLangSel ? voiceLangSel.closest(".ct-lang-wrap") : null;
  var fsBtn = document.getElementById("ctFsBtn");
  var closeBtn = document.getElementById("ctCloseBtn");
  var replayBtn = document.getElementById("ctReplayBtn");
  var enquireBtn = document.getElementById("ctEnquireBtn");
  var dlBtn = document.getElementById("ctDownloadBtn");
  var dlLabel = document.getElementById("ctDownloadLabel");
  var timeEl = document.getElementById("ctTime");
  var toastEl = document.getElementById("ctToast");

  var INTRO_MS = 2200;
  var BASE_SCENE_MS = 5400;
  var reducedMotion = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  var isDesktopPointer = window.matchMedia && window.matchMedia("(hover: hover) and (pointer: fine)").matches;

  var MOTIONS = [
    { from: "translate3d(0%, 0%, 0) scale(1.005)",     to: "translate3d(0%, 0%, 0) scale(1.062)" },
    { from: "translate3d(-1.6%, 0%, 0) scale(1.055)",  to: "translate3d(1.6%, 0%, 0) scale(1.035)" },
    { from: "translate3d(0%, 0%, 0) scale(1.065)",     to: "translate3d(0%, 0%, 0) scale(1.008)" },
    { from: "translate3d(1.6%, 0.4%, 0) scale(1.055)", to: "translate3d(-1.6%, -0.4%, 0) scale(1.038)" },
    { from: "translate3d(0%, -1.4%, 0) scale(1.055)",  to: "translate3d(0%, 1.4%, 0) scale(1.035)" },
    { from: "translate3d(-1%, 1%, 0) scale(1.06)",     to: "translate3d(1%, -1%, 0) scale(1.01)" }
  ];

  var ICON_PLAY = '<polygon points="6 4 20 12 6 20 6 4"></polygon>';
  var ICON_PAUSE = '<rect x="6" y="4" width="4" height="16" rx="1"></rect><rect x="14" y="4" width="4" height="16" rx="1"></rect>';
  var ICON_SOUND_ON = '<path d="M11 5 6 9H3v6h3l5 4V5z"></path><path d="M15.5 8.5a5 5 0 0 1 0 7M19 5a9.5 9.5 0 0 1 0 14"></path>';
  var ICON_SOUND_OFF = '<path d="M11 5 6 9H3v6h3l5 4V5z"></path><line x1="22" y1="9" x2="16" y2="15"></line><line x1="16" y1="9" x2="22" y2="15"></line>';

  var state = {
    open: false,
    playing: false,
    muted: false,
    ended: false,
    elapsed: 0,
    sceneIndex: -1,
    activeLayer: 1,
    lastTick: 0,
    rafId: 0,
    particleRaf: 0,
    toastTimer: 0,
    idleTimer: 0,
    anims: [null, null],
    preloaded: false,
    speaking: false,
    useMp3Track: false,
    voiceLang: voiceLangSel ? voiceLangSel.value : "en-US",
    voiceCache: {},   // lang -> { audio_url, duration, segments, lines, captions, rtl }
    voiceLoading: {},
    retryCounts: {},  // lang -> number of background retries on transient 429
    retryTimers: {},
    pendingUpgrade: "",
    voSeeking: false,
    requestSeq: 0,
    audioErrorCount: 0
  };

  // Seed instant 0ms cached studio voiceover pack if PHP already found it on disk
  if (data.initialVoice && data.initialVoice.audio_url) {
    state.voiceCache["en-US"] = data.initialVoice;
  }

  // Warm browser OS voices early so fallback speech starts with the best voice immediately
  if ("speechSynthesis" in window) {
    try {
      window.speechSynthesis.getVoices();
      if (typeof window.speechSynthesis.onvoiceschanged !== "undefined") {
        window.speechSynthesis.onvoiceschanged = function () {
          try { window.speechSynthesis.getVoices(); } catch (e) {}
        };
      }
    } catch (e) {}
  }

  function currentPack() {
    return state.voiceCache[state.voiceLang] || null;
  }

  function currentTotalTourMs() {
    var pack = currentPack();
    if (pack && pack.audio_url && pack.duration > 2) {
      return pack.duration * 1000;
    }
    return scenes.length * BASE_SCENE_MS;
  }

  function sceneCaption(idx) {
    var pack = currentPack();
    if (pack && pack.captions && pack.captions[idx]) {
      return pack.captions[idx];
    }
    return scenes[idx] || { eyebrow: "", title: "", sub: "" };
  }

  function sceneLine(idx) {
    var pack = currentPack();
    if (pack && pack.lines && pack.lines[idx]) {
      return pack.lines[idx];
    }
    // Instant 0ms fallback to server-seeded English narration so new/uncached properties never go silent
    if (state.voiceLang === "en-US" && scenes[idx] && scenes[idx].line) {
      return scenes[idx].line;
    }
    return "";
  }

  function sceneStartSec(idx) {
    var pack = currentPack();
    if (pack && pack.segments && pack.segments[idx]) {
      return pack.segments[idx].start || 0;
    }
    return idx * (BASE_SCENE_MS / 1000);
  }

  /* ---- Subtle Interactive 3D Stage Tilt (desktop) ---- */
  if (isDesktopPointer && !reducedMotion) {
    modal.addEventListener("pointermove", function (e) {
      if (!state.open || state.ended) return;
      var rect = stage.getBoundingClientRect();
      if (!rect.width || !rect.height) return;
      var nx = (e.clientX - rect.left) / rect.width - 0.5;
      var ny = (e.clientY - rect.top) / rect.height - 0.5;
      stage.style.transform = "rotateX(" + (-ny * 1.6).toFixed(2) + "deg) rotateY(" + (nx * 2.0).toFixed(2) + "deg)";
    }, { passive: true });
    modal.addEventListener("pointerleave", function () { stage.style.transform = ""; });
  }

  /* ---- Delicate Ambient Light Snowfall Canvas (soft ivory flakes, gentle breeze drift) ---- */
  var flakes = [];
  function makeFlake(randomY) {
    var depth = Math.random(); // 0 = distant tiny flake, 1 = slightly closer soft flake
    return {
      x: Math.random(),
      y: randomY ? Math.random() : (-0.04 - Math.random() * 0.08),
      r: 0.8 + depth * 2.0,
      speedY: 0.00055 + depth * 0.00125,
      driftAmp: 0.00025 + Math.random() * 0.00045,
      driftFreq: 0.0006 + Math.random() * 0.0009,
      phase: Math.random() * Math.PI * 2,
      a: 0.22 + depth * 0.42
    };
  }
  function initParticles() {
    if (!particlesCanvas || reducedMotion) return;
    var count = window.innerWidth < 720 ? 22 : 38;
    flakes = [];
    for (var i = 0; i < count; i++) {
      flakes.push(makeFlake(true));
    }
  }
  function renderParticles(now) {
    if (!state.open || !particlesCanvas || reducedMotion) return;
    var w = stage.clientWidth, h = stage.clientHeight;
    if (w > 0 && h > 0) {
      var dpr = Math.min(window.devicePixelRatio || 1, 2);
      if (particlesCanvas.width !== Math.round(w * dpr) || particlesCanvas.height !== Math.round(h * dpr)) {
        particlesCanvas.width = Math.round(w * dpr);
        particlesCanvas.height = Math.round(h * dpr);
      }
      var ctx = particlesCanvas.getContext("2d");
      if (ctx) {
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        ctx.clearRect(0, 0, w, h);
        for (var i = 0; i < flakes.length; i++) {
          var f = flakes[i];
          if (state.playing || state.ended) {
            f.y += f.speedY;
            f.x += Math.sin(now * f.driftFreq + f.phase) * f.driftAmp;
            if (f.y > 1.05) {
              flakes[i] = makeFlake(false);
              continue;
            }
            if (f.x < -0.04) f.x = 1.04;
            if (f.x > 1.04) f.x = -0.04;
          }
          var px = f.x * w;
          var py = f.y * h;
          var grad = ctx.createRadialGradient(px, py, 0, px, py, f.r * 1.6);
          grad.addColorStop(0, "rgba(252, 249, 244, " + f.a.toFixed(3) + ")");
          grad.addColorStop(0.55, "rgba(244, 238, 228, " + (f.a * 0.45).toFixed(3) + ")");
          grad.addColorStop(1, "rgba(244, 238, 228, 0)");
          ctx.beginPath();
          ctx.fillStyle = grad;
          ctx.arc(px, py, f.r * 1.6, 0, Math.PI * 2);
          ctx.fill();
        }
      }
    }
    state.particleRaf = requestAnimationFrame(renderParticles);
  }

  function preloadAll() {
    if (state.preloaded) return;
    state.preloaded = true;
    scenes.forEach(function (s) {
      var img = new Image();
      img.decoding = "async";
      img.src = s.src;
      if (typeof img.decode === "function") img.decode().catch(function () {});
    });
  }

  // Clickable chapter timeline segments + interactive filmstrip thumbnails
  var segFills = [];
  var thumbBtns = [];
  counterTotal.textContent = String(scenes.length).padStart(2, "0");
  scenes.forEach(function (s, idx) {
    var seg = document.createElement("button");
    seg.type = "button";
    seg.className = "ct-seg";
    seg.setAttribute("aria-label", "Go to scene " + (idx + 1));
    var fill = document.createElement("i");
    seg.appendChild(fill);
    seg.addEventListener("click", function (e) {
      e.stopPropagation();
      jumpToScene(idx);
    });
    chaptersEl.appendChild(seg);
    segFills.push(fill);

    if (filmstripEl) {
      var tb = document.createElement("button");
      tb.type = "button";
      tb.className = "ct-thumb";
      tb.setAttribute("role", "listitem");
      tb.innerHTML = '<img src="' + s.src.replace(/"/g, "&quot;") + '" alt="" loading="lazy" />' +
        '<span>' + String(idx + 1).padStart(2, "0") + " · " + (s.eyebrow || s.title || "View").replace(/</g, "&lt;") + "</span>";
      tb.addEventListener("click", function (e) {
        e.stopPropagation();
        if (filmstripEl) filmstripEl.hidden = true;
        if (stripBtn) stripBtn.setAttribute("aria-pressed", "false");
        jumpToScene(idx);
      });
      filmstripEl.appendChild(tb);
      thumbBtns.push(tb);
    }
  });

  function formatTime(ms) {
    var sec = Math.max(0, Math.floor(ms / 1000));
    return Math.floor(sec / 60) + ":" + String(sec % 60).padStart(2, "0");
  }

  function showToast(text, duration) {
    if (!toastEl) return;
    toastEl.textContent = text;
    toastEl.classList.add("is-shown");
    clearTimeout(state.toastTimer);
    state.toastTimer = setTimeout(function () {
      toastEl.classList.remove("is-shown");
    }, duration || 3200);
  }

  function wakeHud() {
    stage.classList.remove("is-idle");
    clearTimeout(state.idleTimer);
    if (state.open && state.playing && !state.ended && (!filmstripEl || filmstripEl.hidden)) {
      state.idleTimer = setTimeout(function () {
        if (state.open && state.playing && !state.ended && (!filmstripEl || filmstripEl.hidden)) {
          stage.classList.add("is-idle");
        }
      }, 3600);
    }
  }

  function triggerShutterFlash() {
    if (!flashEl || reducedMotion) return;
    flashEl.classList.remove("is-burst");
    void flashEl.offsetWidth;
    flashEl.classList.add("is-burst");
  }

  /* ---- Crystal-Clear Audio Engine (Single MP3 Neural Voice + Whisper-Soft Ambient Bed) ---- */
  var ambientEl = null;
  var voAudio = new Audio();
  voAudio.preload = "auto";
  voAudio.volume = 1.0;
  var pendingSeekHandler = null;
  var pendingErrorHandler = null;
  var voSwitchToken = 0;

  var audioCtx = null;
  var masterGain = null;
  var padRunning = false;

  // Keep ambient bed ultra-clean so narration is ALWAYS 100% intelligible
  function updateAmbientGain() {
    var quiet = state.speaking || state.useMp3Track || !!state.voiceLoading[state.voiceLang];
    if (ambientEl) {
      ambientEl.volume = (state.muted || !state.playing) ? 0 : (quiet ? 0.08 : 0.22);
    }
    if (audioCtx && masterGain) {
      try {
        var now = audioCtx.currentTime;
        var target = (state.muted || !state.playing || quiet) ? 0.0001 : 0.09;
        masterGain.gain.cancelScheduledValues(now);
        masterGain.gain.setTargetAtTime(target, now, 0.35);
      } catch (e) {}
    }
  }

  function clearPendingAudioListeners() {
    if (pendingSeekHandler) {
      voAudio.removeEventListener("loadedmetadata", pendingSeekHandler);
      voAudio.removeEventListener("canplay", pendingSeekHandler);
      pendingSeekHandler = null;
    }
    if (pendingErrorHandler) {
      voAudio.removeEventListener("error", pendingErrorHandler);
      pendingErrorHandler = null;
    }
  }

  function unlockAudioGesture() {
    if (audioCtx && audioCtx.state === "suspended") {
      audioCtx.resume().catch(function () {});
    }
  }

  function startAmbientBed() {
    if (state.muted) return;
    if (data.ambientUrl) {
      if (!ambientEl) {
        ambientEl = new Audio(data.ambientUrl);
        ambientEl.loop = true;
      }
      updateAmbientGain();
      ambientEl.play().catch(function () {});
      return;
    }
    // Only use whisper-soft synth pad when NO voiceover track is active
    if (state.useMp3Track || state.speaking) return;
    var AudioCtx = window.AudioContext || window.webkitAudioContext;
    if (!AudioCtx) return;
    try {
      if (!audioCtx) {
        audioCtx = new AudioCtx();
        masterGain = audioCtx.createGain();
        masterGain.gain.value = 0.0001;
        var filter = audioCtx.createBiquadFilter();
        filter.type = "lowpass";
        filter.frequency.value = 340;
        filter.connect(masterGain);
        masterGain.connect(audioCtx.destination);
        [146.83, 220.0, 293.66].forEach(function (freq, i) {
          var osc = audioCtx.createOscillator();
          osc.type = "sine";
          osc.frequency.value = freq;
          var g = audioCtx.createGain();
          g.gain.value = i === 0 ? 0.05 : 0.025;
          osc.connect(g);
          g.connect(filter);
          osc.start();
        });
        padRunning = true;
      }
      if (audioCtx.state === "suspended") audioCtx.resume().catch(function () {});
      if (padRunning) updateAmbientGain();
    } catch (e) {}
  }

  function stopAllAudio() {
    voSwitchToken++;
    clearPendingAudioListeners();
    state.voSeeking = false;
    if (ambientEl) ambientEl.pause();
    voAudio.pause();
    voAudio.onended = null;
    if ("speechSynthesis" in window) {
      try { window.speechSynthesis.cancel(); } catch (e) {}
    }
    state.speaking = false;
    updateAmbientGain();
  }

  function showSubtitle(text) {
    if (!subtitleEl) return;
    if (!text) {
      subtitleEl.textContent = "";
      subtitleEl.classList.remove("is-shown");
      return;
    }
    subtitleEl.textContent = text;
    subtitleEl.classList.add("is-shown");
  }

  // Pick the highest-quality installed OS voice for the chosen language (fallback only)
  function pickBestBrowserVoice(langTag) {
    if (!("speechSynthesis" in window)) return null;
    var voices = window.speechSynthesis.getVoices() || [];
    if (!voices.length) return null;
    var prefix = (langTag || "en").split("-")[0].toLowerCase();
    var matches = voices.filter(function (v) {
      return (v.lang || "").toLowerCase() === (langTag || "").toLowerCase()
        || (v.lang || "").toLowerCase().indexOf(prefix) === 0;
    });
    if (!matches.length) return null;
    // Prefer enhanced/neural/natural/Samantha/Daniel/Google voices
    var score = function (v) {
      var n = (v.name || "").toLowerCase();
      var s = 0;
      if ((v.lang || "").toLowerCase() === (langTag || "").toLowerCase()) s += 5;
      if (/natural|neural|enhanced|premium|google|samantha|daniel|karen|moira|maged|lekha|rishi|zira|david|aria|guy/.test(n)) s += 4;
      if (/compact|espeak|robot/.test(n)) s -= 4;
      return s;
    };
    matches.sort(function (a, b) { return score(b) - score(a); });
    return matches[0];
  }

  function speakFallbackLine(idx) {
    if (state.muted || !state.playing || state.ended || state.useMp3Track) return;
    var line = sceneLine(idx);
    if (!line || !("speechSynthesis" in window)) return;
    try {
      window.speechSynthesis.cancel();
      var u = new SpeechSynthesisUtterance(line);
      u.lang = state.voiceLang;
      var v = pickBestBrowserVoice(state.voiceLang);
      if (v) u.voice = v;
      u.rate = state.voiceLang.indexOf("ar") === 0 ? 0.9 : 0.95;
      u.pitch = 1.0;
      u.volume = 1.0;
      state.speaking = true;
      updateAmbientGain();
      u.onend = function () {
        state.speaking = false;
        updateAmbientGain();
        // If studio neural MP3 finished warming while we were speaking, upgrade seamlessly now
        if (state.pendingUpgrade === state.voiceLang && state.open && state.playing && !state.muted && !state.ended) {
          var nextIdx = Math.min(scenes.length - 1, idx + 1);
          state.pendingUpgrade = "";
          if (idx < scenes.length - 1) {
            jumpToScene(nextIdx);
          } else {
            finishFilm();
          }
        }
      };
      u.onerror = function () {
        state.speaking = false;
        updateAmbientGain();
      };
      window.speechSynthesis.speak(u);
    } catch (e) {}
  }

  function startMp3TrackAt(sec) {
    var pack = currentPack();
    if (!pack || !pack.audio_url) {
      state.useMp3Track = false;
      state.voSeeking = false;
      return false;
    }

    var myToken = ++voSwitchToken;
    clearPendingAudioListeners();
    state.useMp3Track = true;
    state.voSeeking = true;
    var targetSec = Math.max(0, Number(sec) || 0);
    var srcChanged = voAudio.getAttribute("data-src-key") !== pack.audio_url;

    voAudio.onended = function () {
      if (myToken !== voSwitchToken) return;
      state.speaking = false;
      state.voSeeking = false;
      updateAmbientGain();
      if (state.open && state.playing && !state.ended) {
        finishFilm();
      }
    };

    var runPlay = function () {
      if (myToken !== voSwitchToken) return;
      if (state.muted || !state.playing || state.ended) {
        state.voSeeking = false;
        return;
      }
      state.speaking = true;
      updateAmbientGain();
      var p = voAudio.play();
      if (p && typeof p.then === "function") {
        p.then(function () {
          if (myToken === voSwitchToken) state.voSeeking = false;
        }).catch(function (err) {
          if (myToken !== voSwitchToken) return;
          state.speaking = false;
          state.voSeeking = false;
          updateAmbientGain();
          if (err && err.name === "NotAllowedError") {
            showToast("Tap anywhere on the film to play voiceover.");
          }
        });
      } else {
        state.voSeeking = false;
      }
    };

    var seekAndPlay = function () {
      if (myToken !== voSwitchToken) return;
      clearPendingAudioListeners();
      var dur = (voAudio.duration && isFinite(voAudio.duration)) ? voAudio.duration : 0;
      var clamped = dur > 0.3 ? Math.max(0, Math.min(targetSec, dur - 0.15)) : targetSec;
      try {
        if (Math.abs((voAudio.currentTime || 0) - clamped) > 0.3) {
          voAudio.currentTime = clamped;
        }
      } catch (e) {}
      runPlay();
    };

    pendingErrorHandler = function () {
      if (myToken !== voSwitchToken) return;
      clearPendingAudioListeners();
      state.useMp3Track = false;
      state.voSeeking = false;
      state.speaking = false;
      updateAmbientGain();
      if (!state.muted && state.playing && state.sceneIndex >= 0) {
        speakFallbackLine(state.sceneIndex);
      }
    };
    voAudio.addEventListener("error", pendingErrorHandler, { once: true });

    if (srcChanged) {
      try { voAudio.pause(); } catch (e) {}
      voAudio.src = pack.audio_url;
      voAudio.setAttribute("data-src-key", pack.audio_url);
      pendingSeekHandler = seekAndPlay;
      voAudio.addEventListener("loadedmetadata", pendingSeekHandler, { once: true });
      voAudio.addEventListener("canplay", pendingSeekHandler, { once: true });
      voAudio.load();
    } else if (voAudio.readyState >= 1) {
      seekAndPlay();
    } else {
      pendingSeekHandler = seekAndPlay;
      voAudio.addEventListener("loadedmetadata", pendingSeekHandler, { once: true });
      voAudio.addEventListener("canplay", pendingSeekHandler, { once: true });
    }
    return true;
  }

  // Seamless, never-silent voiceover loader:
  // 1. Serves cached studio neural MP3 immediately (0ms, zero fetch)
  // 2. On uncached properties, starts instant fallback narration immediately (zero dead air)
  // 3. Fetches/builds studio MP3 silently in the background & upgrades cleanly between sentences
  // 4. Retries transient HTTP 429 failures silently with backoff (10s -> 25s -> 45s)
  function ensureSeamlessVoiceover(lang, userInitiated, isRetry) {
    if (!data.voiceEndpoint || !data.slug) return;
    clearTimeout(state.retryTimers[lang]);

    var applyPack = function (pack, fromBackgroundWarm) {
      if (lang !== state.voiceLang) return;
      stage.classList.toggle("is-rtl", !!pack.rtl);
      if (!state.open || state.ended) return;

      var idx = state.sceneIndex >= 0 ? state.sceneIndex : 0;
      renderCaption(idx);

      if (state.sceneIndex < 0) {
        // Still on intro curtain — simply keep pack ready for Scene 1!
        return;
      }

      showSubtitle(sceneLine(idx));

      if (pack.audio_url) {
        // Don't cut off a sentence mid-word during a silent background upgrade: wait for onend/next scene!
        if (fromBackgroundWarm && state.speaking && !state.useMp3Track) {
          state.pendingUpgrade = lang;
          return;
        }
        state.pendingUpgrade = "";
        state.useMp3Track = true;
        var startSec = sceneStartSec(idx);
        state.elapsed = INTRO_MS + startSec * 1000 + 20;
        updateTimeline(startSec * 1000);
        if (!state.muted && state.playing) {
          startMp3TrackAt(startSec);
        }
      } else {
        state.useMp3Track = false;
        if (!state.muted && state.playing && !state.speaking) {
          speakFallbackLine(idx);
        }
      }
    };

    if (state.voiceCache[lang] && state.voiceCache[lang].audio_url) {
      applyPack(state.voiceCache[lang], false);
      if (userInitiated) {
        var opt = voiceLangSel ? voiceLangSel.options[voiceLangSel.selectedIndex].text : lang;
        showToast("Narration switched to " + opt);
      }
      return;
    }
    if (state.voiceLoading[lang]) return;

    // Immediately speak server-seeded English narration if switching to/opening EN while warming MP3
    if (state.open && !state.ended && !state.muted && state.playing && state.sceneIndex >= 0 && !state.speaking && lang === "en-US") {
      showSubtitle(sceneLine(state.sceneIndex));
      speakFallbackLine(state.sceneIndex);
    }

    state.voiceLoading[lang] = true;
    updateAmbientGain();
    var mySeq = ++state.requestSeq;
    if (langWrap && userInitiated) langWrap.classList.add("is-loading");
    if (userInitiated && !isRetry) {
      var label = voiceLangSel ? voiceLangSel.options[voiceLangSel.selectedIndex].text : lang;
      showToast("Preparing " + label + " narration…", 3500);
    }

    var fd = new FormData();
    fd.append("slug", data.slug);
    fd.append("lang", lang);
    var base = typeof window.base_url === "string" ? window.base_url : "";
    fetch(base + data.voiceEndpoint, { method: "POST", body: fd })
      .then(function (r) { return r.json(); })
      .then(function (r) {
        if (r && r.status === "success") {
          if (r.audio_url) {
            state.retryCounts[lang] = 0;
            state.voiceCache[lang] = r;
            if (mySeq === state.requestSeq || lang === state.voiceLang) {
              applyPack(r, !userInitiated);
              if (userInitiated) {
                var lbl = voiceLangSel ? voiceLangSel.options[voiceLangSel.selectedIndex].text : lang;
                showToast(lbl + " studio voice ready");
              }
            }
          } else {
            // Keep captions/lines for immediate fallback narration while silently retrying MP3 build
            if (lang === state.voiceLang && !state.voiceCache[lang]) {
              state.voiceCache[lang] = r;
              applyPack(r, false);
            }
            var tries = state.retryCounts[lang] || 0;
            if (tries < 3 && (state.open || userInitiated)) {
              var delays = [10000, 25000, 45000];
              state.retryCounts[lang] = tries + 1;
              state.retryTimers[lang] = setTimeout(function () {
                if (state.open && state.voiceLang === lang) {
                  ensureSeamlessVoiceover(lang, false, true);
                }
              }, delays[tries]);
            }
          }
        }
      })
      .catch(function () {
        if (userInitiated && !state.speaking) {
          showToast("Continuing with instant narration.");
        }
      })
      .finally(function () {
        state.voiceLoading[lang] = false;
        if (langWrap && lang === state.voiceLang) langWrap.classList.remove("is-loading");
        updateAmbientGain();
      });
  }

  function loadLanguagePack(lang, userInitiated) {
    ensureSeamlessVoiceover(lang, userInitiated, false);
  }

  function renderCaption(idx) {
    var cap = sceneCaption(idx);
    capEyebrow.textContent = cap.eyebrow || "";
    capEyebrow.hidden = !cap.eyebrow;
    capTitle.textContent = cap.title || "";
    capTitle.hidden = !cap.title;
    capSub.textContent = cap.sub || "";
    capSub.hidden = !cap.sub;
    counterLabel.textContent = cap.eyebrow || "Gallery";
    if (thumbBtns[idx]) {
      var span = thumbBtns[idx].querySelector("span");
      if (span) span.textContent = String(idx + 1).padStart(2, "0") + " · " + (cap.eyebrow || cap.title || "View");
    }
  }

  function updateMuteUI() {
    muteIcon.innerHTML = state.muted ? ICON_SOUND_OFF : ICON_SOUND_ON;
    muteBtn.setAttribute("aria-label", state.muted ? "Unmute sound and voiceover" : "Mute sound and voiceover");
    muteBtn.setAttribute("aria-pressed", state.muted ? "true" : "false");
    muteBtn.classList.toggle("is-live", !state.muted && state.playing && !state.ended);
  }

  function updatePlayUI() {
    playIcon.innerHTML = state.playing ? ICON_PAUSE : ICON_PLAY;
    playBtn.setAttribute("aria-label", state.playing ? "Pause film" : "Play film");
    stage.classList.toggle("is-paused", !state.playing && !state.ended && state.open);
    updateMuteUI();
    if (!state.playing) {
      stage.classList.remove("is-idle");
      clearTimeout(state.idleTimer);
    } else {
      wakeHud();
    }
  }

  function pauseLayerAnims() {
    state.anims.forEach(function (anim) { if (anim && typeof anim.pause === "function") anim.pause(); });
  }
  function resumeLayerAnims() {
    state.anims.forEach(function (anim) { if (anim && typeof anim.play === "function") anim.play(); });
  }

  function showScene(idx, fromMp3Sync) {
    if (idx < 0 || idx >= scenes.length) return;
    var scene = scenes[idx];
    var nextSlot = state.activeLayer === 0 ? 1 : 0;
    var incoming = nextSlot === 0 ? layerA : layerB;

    if (incoming.getAttribute("src") !== scene.src) {
      incoming.src = scene.src;
    }
    incoming.alt = sceneCaption(idx).title || data.name || "";

    if (state.anims[nextSlot]) {
      state.anims[nextSlot].cancel();
      state.anims[nextSlot] = null;
    }
    var m = MOTIONS[idx % MOTIONS.length];
    if (!reducedMotion && typeof incoming.animate === "function") {
      var anim = incoming.animate(
        [{ transform: m.from }, { transform: m.to }],
        { duration: BASE_SCENE_MS + 3500, easing: "cubic-bezier(0.37, 0, 0.63, 1)", fill: "forwards" }
      );
      if (!state.playing) anim.pause();
      state.anims[nextSlot] = anim;
    } else {
      incoming.style.transform = "scale(1.01)";
    }

    if (state.sceneIndex !== -1) triggerShutterFlash();

    layerA.classList.remove("is-active");
    layerB.classList.remove("is-active");
    incoming.classList.add("is-active");
    state.activeLayer = nextSlot;
    state.sceneIndex = idx;

    counterIdx.textContent = String(idx + 1).padStart(2, "0");
    thumbBtns.forEach(function (tb, i) { tb.classList.toggle("is-current", i === idx); });

    captionEl.classList.remove("is-shown");
    setTimeout(function () {
      if (state.sceneIndex !== idx || state.ended || state.elapsed < INTRO_MS) return;
      renderCaption(idx);
      captionEl.classList.add("is-shown");
    }, 180);

    var line = sceneLine(idx);
    showSubtitle(line);

    if (!fromMp3Sync) {
      var pack = currentPack();
      if (pack && pack.audio_url) {
        if (!state.muted && state.playing) startMp3TrackAt(sceneStartSec(idx));
      } else {
        speakFallbackLine(idx);
      }
    }
  }

  function updateTimeline(tourMs) {
    var totalTour = currentTotalTourMs();
    var totalAll = INTRO_MS + totalTour;
    var pack = currentPack();

    for (var i = 0; i < segFills.length; i++) {
      var startMs, endMs;
      if (pack && pack.audio_url && pack.segments && pack.segments[i]) {
        startMs = pack.segments[i].start * 1000;
        endMs = pack.segments[i].end * 1000;
      } else {
        startMs = i * BASE_SCENE_MS;
        endMs = (i + 1) * BASE_SCENE_MS;
      }
      var pct = tourMs >= endMs ? 100 : (tourMs <= startMs ? 0 : ((tourMs - startMs) / Math.max(1, endMs - startMs)) * 100);
      segFills[i].style.width = pct.toFixed(2) + "%";
    }
    timeEl.textContent = formatTime(Math.min(INTRO_MS + tourMs, totalAll)) + " / " + formatTime(totalAll);

    if (tourMs >= totalTour && state.open && !state.ended && !state.speaking) {
      finishFilm();
    }
  }

  function finishFilm() {
    stopAllAudio();
    state.playing = false;
    state.ended = true;
    state.elapsed = INTRO_MS + currentTotalTourMs();
    captionEl.classList.remove("is-shown");
    introEl.classList.remove("is-shown", "is-opening");
    outroEl.classList.add("is-shown");
    stage.classList.remove("is-intro", "is-idle");
    stage.classList.add("is-outro");
    stage.style.transform = "";
    if (filmstripEl) filmstripEl.hidden = true;
    pauseLayerAnims();
    updatePlayUI();
    updateTimeline(currentTotalTourMs());
  }

  function tick(now) {
    if (!state.open) return;
    if (!state.lastTick) state.lastTick = now;
    var dt = Math.min(100, now - state.lastTick);
    state.lastTick = now;

    if (state.playing && !state.ended) {
      var pack = currentPack();
      var mp3Driven = (state.useMp3Track && !state.voSeeking && !state.muted && !voAudio.paused && voAudio.currentTime >= 0 && pack && pack.audio_url);

      if (state.elapsed < INTRO_MS) {
        state.elapsed += dt;
        if (!introEl.classList.contains("is-shown")) {
          introEl.classList.remove("is-opening");
          introEl.classList.add("is-shown");
          stage.classList.add("is-intro");
          stage.classList.remove("is-outro");
          captionEl.classList.remove("is-shown");
          if (state.sceneIndex !== 0) layerA.src = scenes[0].src;
        }
        updateTimeline(0);
      } else {
        if (introEl.classList.contains("is-shown")) {
          introEl.classList.add("is-opening");
          introEl.classList.remove("is-shown");
          stage.classList.remove("is-intro");
        }

        var tourMs;
        if (mp3Driven) {
          tourMs = voAudio.currentTime * 1000;
          state.elapsed = INTRO_MS + tourMs;
          // Follow exact sentence boundaries detected from the single neural MP3
          var segs = pack.segments || [];
          var targetScene = 0;
          for (var s = 0; s < segs.length; s++) {
            if (voAudio.currentTime >= segs[s].start - 0.05) targetScene = s;
          }
          if (targetScene !== state.sceneIndex) showScene(targetScene, true);
          updateTimeline(tourMs);
        } else if (state.voSeeking || (state.voiceLoading[state.voiceLang] && state.useMp3Track)) {
          // Hold current scene cleanly while switching language MP3 or seeking — never snap back to Scene 0
          tourMs = Math.max(0, state.elapsed - INTRO_MS);
          updateTimeline(tourMs);
        } else {
          // Gently hold scene transition while fallback speech finishes speaking its sentence
          var sceneEndMs = INTRO_MS + (state.sceneIndex + 1) * BASE_SCENE_MS;
          if (state.speaking && state.sceneIndex >= 0 && state.elapsed + dt >= sceneEndMs - 120) {
            state.elapsed = sceneEndMs - 120;
          } else {
            state.elapsed += dt;
          }
          tourMs = Math.max(0, state.elapsed - INTRO_MS);
          var idx = Math.min(scenes.length - 1, Math.floor(tourMs / BASE_SCENE_MS));
          if (idx !== state.sceneIndex) showScene(idx, false);
          updateTimeline(tourMs);
        }
      }
    }

    state.rafId = requestAnimationFrame(tick);
  }

  function jumpToScene(idx) {
    idx = Math.max(0, Math.min(scenes.length - 1, idx));
    state.ended = false;
    outroEl.classList.remove("is-shown");
    introEl.classList.remove("is-shown", "is-opening");
    stage.classList.remove("is-intro", "is-outro");
    state.elapsed = INTRO_MS + sceneStartSec(idx) * 1000 + 20;
    state.playing = true;
    showScene(idx, false);
    startAmbientBed();
    updatePlayUI();
    updateTimeline(sceneStartSec(idx) * 1000);
    wakeHud();
  }

  function replayFilm() {
    stopAllAudio();
    state.ended = false;
    state.elapsed = 0;
    state.sceneIndex = -1;
    state.playing = true;
    outroEl.classList.remove("is-shown");
    captionEl.classList.remove("is-shown");
    showSubtitle("");
    introEl.classList.remove("is-opening");
    introEl.classList.add("is-instant", "is-shown");
    void introEl.offsetWidth;
    introEl.classList.remove("is-instant");
    stage.classList.add("is-intro");
    stage.classList.remove("is-outro", "is-idle");
    layerA.classList.remove("is-active");
    layerB.classList.remove("is-active");
    state.activeLayer = 1;
    layerA.src = scenes[0].src;
    counterIdx.textContent = "01";
    counterLabel.textContent = sceneCaption(0).eyebrow || "Gallery";
    startAmbientBed();
    updatePlayUI();
    updateTimeline(0);
  }

  function togglePlay() {
    if (state.ended) {
      replayFilm();
      return;
    }
    state.playing = !state.playing;
    if (state.playing) {
      resumeLayerAnims();
      startAmbientBed();
      if (state.sceneIndex >= 0 && !state.muted) {
        var pack = currentPack();
        if (pack && pack.audio_url) {
          startMp3TrackAt(Math.max(0, (state.elapsed - INTRO_MS) / 1000));
        } else {
          speakFallbackLine(state.sceneIndex);
        }
      }
    } else {
      pauseLayerAnims();
      stopAllAudio();
    }
    updatePlayUI();
  }

  function openModal() {
    preloadAll();
    initParticles();
    loadLanguagePack(state.voiceLang, false);
    state.open = true;
    if (typeof modal.showModal === "function") modal.showModal();
    else modal.setAttribute("open", "");
    document.body.style.overflow = "hidden";
    requestAnimationFrame(function () { modal.classList.add("ct-visible"); });
    updateMuteUI();
    replayFilm();
    state.lastTick = 0;
    cancelAnimationFrame(state.rafId);
    cancelAnimationFrame(state.particleRaf);
    state.rafId = requestAnimationFrame(tick);
    state.particleRaf = requestAnimationFrame(renderParticles);
  }

  function closeModal() {
    state.open = false;
    state.playing = false;
    state.pendingUpgrade = "";
    clearTimeout(state.idleTimer);
    Object.keys(state.retryTimers).forEach(function (k) { clearTimeout(state.retryTimers[k]); });
    cancelAnimationFrame(state.rafId);
    cancelAnimationFrame(state.particleRaf);
    stopAllAudio();
    pauseLayerAnims();
    stage.style.transform = "";
    modal.classList.remove("ct-visible");
    document.body.style.overflow = "";
    if (document.fullscreenElement) document.exitFullscreen().catch(function () {});
    setTimeout(function () {
      if (state.open) return;
      if (typeof modal.close === "function") modal.close();
      else modal.removeAttribute("open");
    }, 260);
  }

  function toggleFullscreen() {
    if (!document.fullscreenElement) {
      (stage.requestFullscreen || stage.webkitRequestFullscreen || function () {}).call(stage);
    } else {
      (document.exitFullscreen || document.webkitExitFullscreen || function () {}).call(document);
    }
  }

  function triggerDownload(url) {
    var a = document.createElement("a");
    a.href = url;
    a.download = (data.slug || "property") + "-film.mp4";
    document.body.appendChild(a);
    a.click();
    a.remove();
  }

  function handleDownload() {
    if (!dlBtn) return;
    if (data.videoUrl && !data.videoIsStale) {
      triggerDownload(data.videoUrl);
      showToast("Downloading Full HD MP4 film…");
      return;
    }
    if (!data.endpoint || !data.slug) {
      showToast("MP4 export is unavailable for this listing.");
      return;
    }
    dlBtn.disabled = true;
    dlBtn.classList.add("is-busy");
    if (dlLabel) dlLabel.textContent = "Rendering…";
    showToast("Creating your Full HD MP4 film (~15–40 sec)…", 7000);

    var fd = new FormData();
    fd.append("slug", data.slug);
    fd.append("action", "generate");
    var base = typeof window.base_url === "string" ? window.base_url : "";
    fetch(base + data.endpoint, { method: "POST", body: fd })
      .then(function (r) { return r.json(); })
      .then(function (r) {
        if (r && r.status === "success" && r.tour_status === "done" && r.video_url) {
          data.videoUrl = r.video_url;
          data.videoIsStale = false;
          triggerDownload(r.video_url);
          showToast("Full HD MP4 ready — download started.");
        } else if (r && r.tour_status === "processing") {
          showToast("MP4 is currently rendering. Please try again shortly.");
        } else {
          showToast((r && (r.error || r.msg)) || "Could not export MP4 right now.");
        }
      })
      .catch(function () { showToast("Could not export MP4 right now."); })
      .finally(function () {
        dlBtn.disabled = false;
        dlBtn.classList.remove("is-busy");
        if (dlLabel) dlLabel.textContent = "Download MP4";
      });
  }

  /* ---- Touch Swipe Gestures ---- */
  var touchStartX = 0, touchStartY = 0, swiped = false;
  stage.addEventListener("touchstart", function (e) {
    if (!e.touches || !e.touches.length) return;
    touchStartX = e.touches[0].clientX;
    touchStartY = e.touches[0].clientY;
    swiped = false;
    wakeHud();
  }, { passive: true });
  stage.addEventListener("touchend", function (e) {
    if (!state.open || !e.changedTouches || !e.changedTouches.length) return;
    if (e.target.closest(".ct-controls, .ct-outro, .ct-close, .ct-filmstrip")) return;
    var dx = e.changedTouches[0].clientX - touchStartX;
    var dy = e.changedTouches[0].clientY - touchStartY;
    if (Math.abs(dx) > 48 && Math.abs(dx) > Math.abs(dy) * 1.4) {
      swiped = true;
      jumpToScene(dx < 0 ? (state.sceneIndex >= scenes.length - 1 ? 0 : state.sceneIndex + 1) : (state.sceneIndex <= 0 ? scenes.length - 1 : state.sceneIndex - 1));
    } else if (dy > 90 && Math.abs(dy) > Math.abs(dx) * 1.6) {
      swiped = true;
      closeModal();
    }
  }, { passive: true });

  /* ---- Event Listeners ---- */
  // Silently pre-warm studio MP3 on hover/touch BEFORE user even clicks "Watch Film"
  var prewarmOnce = function () { ensureSeamlessVoiceover(state.voiceLang, false, false); };
  trigger.addEventListener("pointerenter", prewarmOnce, { once: true, passive: true });
  trigger.addEventListener("touchstart", prewarmOnce, { once: true, passive: true });
  trigger.addEventListener("click", openModal);
  closeBtn.addEventListener("click", closeModal);
  replayBtn.addEventListener("click", function (e) { e.stopPropagation(); replayFilm(); });
  if (enquireBtn) {
    enquireBtn.addEventListener("click", function () {
      closeModal();
      var target = document.getElementById("enquire");
      if (target) setTimeout(function () { target.scrollIntoView({ behavior: "smooth", block: "start" }); }, 280);
    });
  }
  playBtn.addEventListener("click", function (e) { e.stopPropagation(); togglePlay(); });
  prevBtn.addEventListener("click", function (e) { e.stopPropagation(); jumpToScene(state.sceneIndex <= 0 ? scenes.length - 1 : state.sceneIndex - 1); });
  nextBtn.addEventListener("click", function (e) { e.stopPropagation(); jumpToScene(state.sceneIndex >= scenes.length - 1 ? 0 : state.sceneIndex + 1); });
  muteBtn.addEventListener("click", function (e) {
    e.stopPropagation();
    state.muted = !state.muted;
    if (state.muted) {
      stopAllAudio();
    } else if (state.playing) {
      startAmbientBed();
      if (state.sceneIndex >= 0) {
        var pack = currentPack();
        if (pack && pack.audio_url) startMp3TrackAt(Math.max(0, (state.elapsed - INTRO_MS) / 1000));
        else speakFallbackLine(state.sceneIndex);
      }
    }
    updateMuteUI();
    wakeHud();
  });
  if (stripBtn && filmstripEl) {
    stripBtn.addEventListener("click", function (e) {
      e.stopPropagation();
      var open = filmstripEl.hidden;
      filmstripEl.hidden = !open;
      stripBtn.setAttribute("aria-pressed", open ? "true" : "false");
      wakeHud();
    });
  }
  if (voiceLangSel) {
    voiceLangSel.addEventListener("change", function () {
      unlockAudioGesture();
      state.voiceLang = voiceLangSel.value;
      stopAllAudio();
      state.useMp3Track = false;
      state.voSeeking = false;
      if (state.ended) {
        loadLanguagePack(state.voiceLang, true);
        return;
      }
      // Make sure user is playing when switching language so they hear it immediately
      if (!state.playing && state.open) {
        state.playing = true;
        resumeLayerAnims();
        updatePlayUI();
      }
      loadLanguagePack(state.voiceLang, true);
    });
  }
  if (fsBtn) fsBtn.addEventListener("click", function (e) { e.stopPropagation(); toggleFullscreen(); wakeHud(); });
  if (dlBtn) dlBtn.addEventListener("click", function (e) { e.stopPropagation(); handleDownload(); });
  stage.addEventListener("pointermove", wakeHud, { passive: true });
  stage.addEventListener("click", function (e) {
    if (swiped) { swiped = false; return; }
    if (e.target.closest(".ct-controls, .ct-outro, .ct-close, .ct-filmstrip")) return;
    togglePlay();
  });
  modal.addEventListener("click", function (e) { if (e.target === modal) closeModal(); });
  modal.addEventListener("cancel", function (e) { e.preventDefault(); closeModal(); });
  document.addEventListener("keydown", function (e) {
    if (!state.open) return;
    if (e.key === "Escape") closeModal();
    else if (e.key === " ") { e.preventDefault(); togglePlay(); }
    else if (e.key === "ArrowRight") jumpToScene(Math.min(scenes.length - 1, state.sceneIndex + 1));
    else if (e.key === "ArrowLeft") jumpToScene(Math.max(0, state.sceneIndex - 1));
    else if (e.key === "m" || e.key === "M") muteBtn.click();
    else if (e.key === "f" || e.key === "F") toggleFullscreen();
  });
})();
