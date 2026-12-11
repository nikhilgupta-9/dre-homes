/**
 * Unit tests for the "Listen" (text-to-speech) feature in assets/js/custom.js
 * (the IIFE block documented as "Blog article: Summarize + Listen buttons").
 *
 * The feature has no exported functions — per rule.md 9.1a, all of our own JS lives
 * in custom.js and is wired up by element id, not by a separate importable module.
 * These tests exercise it the same way a real page does: load the real file into a
 * jsdom document that mirrors blog-single.php's markup, mock the browser's Web Speech
 * API (window.speechSynthesis / SpeechSynthesisUtterance — the only TTS engine this
 * feature uses, so tests never hit the network), and assert on the calls it receives
 * plus the button's own state.
 */

const fs = require("fs");
const path = require("path");

const CUSTOM_JS_PATH = path.join(__dirname, "../../assets/js/custom.js");
const CUSTOM_JS_SOURCE = fs.readFileSync(CUSTOM_JS_PATH, "utf8");

// Minimal fake of the real SpeechSynthesisUtterance: records what it was given and lets
// the test fire its callbacks manually, instead of simulating real audio playback timing.
function makeFakeUtteranceClass() {
  return class FakeSpeechSynthesisUtterance {
    constructor(text) {
      this.text = text;
      this.lang = "";
      this.voice = null;
      this.rate = 1;
      this.onend = null;
      this.onerror = null;
    }
  };
}

// A realistic voice list: only on-device (localService: true) voices, like a browser
// without, or ignoring, Chrome's network-streamed "Google ..." voices.
function makeVoiceFixture() {
  function voice(name, lang) {
    return { name, lang, localService: true };
  }
  return [voice("Samantha", "en-US"), voice("Lekha", "hi-IN")];
}

// Builds the DOM blog-single.php renders around the Listen button, loads the real
// custom.js into it fresh (so each test gets its own closure state), and returns the
// elements/mocks tests need. Pass `slug` to mimic a real blog article (data-slug set),
// which makes the button try the server-generated narration before falling back to the
// browser's own voice; omit it (the default) to test the fallback voice in isolation.
function mountListenFixture({
  voices = makeVoiceFixture(),
  title = "Freehold vs Leasehold Property in Dubai",
  articleText = "First sentence of the article. Second sentence follows it. Third and final sentence here.",
  slug = "",
  fetchImpl = null,
} = {}) {
  document.body.innerHTML = `
    <div class="ar-head"><h1 class="title">${title}</h1></div>
    <span class="bmeta ar-tools">
      <button type="button" class="ar-tool-btn" id="arListenBtn" aria-pressed="false"${slug ? ` data-slug="${slug}"` : ""}>
        <span id="arListenLabel">Listen</span>
      </button>
      <select class="ar-tool-select" id="arListenLang" aria-label="Listen language">
        <option value="en-US">English</option>
        <option value="hi-IN">हिन्दी</option>
      </select>
    </span>
    <article class="ar-body" id="arBody"><p>${articleText}</p></article>
  `;

  const speakCalls = [];
  const cancel = jest.fn();
  window.speechSynthesis = {
    getVoices: () => voices,
    speak: (utterance) => speakCalls.push(utterance),
    cancel,
  };
  global.SpeechSynthesisUtterance = makeFakeUtteranceClass();
  global.base_url = "/";

  const audioInstances = [];
  global.Audio = class FakeAudio {
    constructor(src) {
      this.src = src;
      this.onended = null;
      this.onerror = null;
      this.paused = false;
      audioInstances.push(this);
    }
    play() {
      return Promise.resolve();
    }
    pause() {
      this.paused = true;
    }
    removeAttribute() {}
  };

  if (fetchImpl) {
    global.fetch = jest.fn(fetchImpl);
  }

  // eslint-disable-next-line no-eval -- loading the real production file under test, not test input
  eval(CUSTOM_JS_SOURCE);

  return {
    listenBtn: document.getElementById("arListenBtn"),
    listenLabel: document.getElementById("arListenLabel"),
    listenLang: document.getElementById("arListenLang"),
    speakCalls,
    cancel,
    audioInstances,
  };
}

async function flushPromises() {
  for (let i = 0; i < 10; i++) {
    // eslint-disable-next-line no-await-in-loop -- draining a multi-hop .then() chain deterministically
    await Promise.resolve();
  }
}

function jsonResponse(body) {
  return Promise.resolve({ json: () => Promise.resolve(body) });
}

afterEach(() => {
  delete window.speechSynthesis;
  delete global.SpeechSynthesisUtterance;
  delete global.Audio;
  delete global.fetch;
});

describe("Listen: built-in Web Speech API only", () => {
  test("speaks the intro (title + AI disclaimer) first, then the rest of the article", () => {
    const { listenBtn, listenLabel, speakCalls } = mountListenFixture();

    listenBtn.click();

    expect(listenLabel.textContent).toBe("Stop");
    expect(listenBtn.getAttribute("aria-pressed")).toBe("true");
    expect(speakCalls).toHaveLength(1);
    expect(speakCalls[0].text).toContain("Freehold vs Leasehold Property in Dubai");
    expect(speakCalls[0].text).toContain("generated by AI");

    speakCalls[0].onend(); // intro finished

    expect(speakCalls).toHaveLength(2);
    expect(speakCalls[1].text).toContain("First sentence of the article");
  });

  test("reads every chunk in order and stops cleanly at the end", () => {
    const longArticle = Array(10).fill("This is one sentence of the article that keeps going on and on.").join(" ");
    const { listenBtn, listenLabel, speakCalls } = mountListenFixture({ articleText: longArticle });

    listenBtn.click();

    let guard = 0;
    while (listenBtn.getAttribute("aria-pressed") === "true" && guard < 50) {
      speakCalls[speakCalls.length - 1].onend();
      guard++;
    }

    expect(speakCalls.length).toBeGreaterThan(2); // intro + multiple body chunks
    expect(listenBtn.getAttribute("aria-pressed")).toBe("false");
    expect(listenLabel.textContent).toBe("Listen");
  });

  test("only ever picks an on-device (localService) voice for the selected language", () => {
    const { listenBtn, listenLang, speakCalls } = mountListenFixture();
    listenLang.value = "hi-IN";

    listenBtn.click();

    expect(speakCalls[0].voice.name).toBe("Lekha");
    expect(speakCalls[0].voice.localService).toBe(true);
    expect(speakCalls[0].lang).toBe("hi-IN");
  });

  test("speaks with no voice set (not an error) when no matching voices are available", () => {
    const { listenBtn, listenLang, speakCalls } = mountListenFixture({ voices: [] });
    listenLang.value = "hi-IN";

    listenBtn.click();

    expect(speakCalls).toHaveLength(1);
    expect(speakCalls[0].voice).toBeNull();
  });

  test("a speech error stops the player instead of leaving it stuck", () => {
    const { listenBtn, listenLabel, speakCalls } = mountListenFixture();

    listenBtn.click();
    speakCalls[0].onerror();

    expect(listenBtn.getAttribute("aria-pressed")).toBe("false");
    expect(listenLabel.textContent).toBe("Listen");
  });

  test("clicking Listen again while playing stops speech instead of starting a new utterance", () => {
    const { listenBtn, listenLabel, speakCalls, cancel } = mountListenFixture();

    listenBtn.click();
    listenBtn.click();

    expect(cancel).toHaveBeenCalled();
    expect(speakCalls).toHaveLength(1); // no second utterance queued
    expect(listenBtn.getAttribute("aria-pressed")).toBe("false");
    expect(listenLabel.textContent).toBe("Listen");
  });

  test("switching languages mid-playback cancels the current utterance and restarts on the new voice", () => {
    const { listenBtn, listenLang, speakCalls, cancel } = mountListenFixture();

    listenBtn.click();
    expect(speakCalls).toHaveLength(1);

    listenLang.value = "hi-IN";
    listenLang.dispatchEvent(new window.Event("change"));

    expect(cancel).toHaveBeenCalled();
    expect(speakCalls).toHaveLength(2);
    expect(speakCalls[1].lang).toBe("hi-IN");
  });

  test("does nothing when the article body has no text", () => {
    const { listenBtn, speakCalls } = mountListenFixture({ articleText: "" });

    listenBtn.click();

    expect(speakCalls).toHaveLength(0);
    expect(listenBtn.getAttribute("aria-pressed")).toBe("false");
  });
});

describe("Listen: server-generated narration (article has a data-slug)", () => {
  test("plays the server's cached MP3 instead of the browser voice when it's available", async () => {
    const fetchImpl = (url, opts) => {
      expect(url).toBe("/ajax/blog-audio.php");
      expect(opts.body.get("slug")).toBe("my-article");
      expect(opts.body.get("lang")).toBe("en-US");
      return jsonResponse({ status: "success", url: "/media/blog/audio/my-article-en.mp3" });
    };
    const { listenBtn, listenLabel, speakCalls, audioInstances } = mountListenFixture({ slug: "my-article", fetchImpl });

    listenBtn.click();
    expect(listenLabel.textContent).toBe("Loading…");

    await flushPromises();

    expect(audioInstances).toHaveLength(1);
    expect(audioInstances[0].src).toBe("/media/blog/audio/my-article-en.mp3");
    expect(speakCalls).toHaveLength(0); // never fell back to the browser voice
    expect(listenLabel.textContent).toBe("Stop");
    expect(listenBtn.getAttribute("aria-pressed")).toBe("true");
  });

  test("falls back to the browser voice when the server reports no audio", async () => {
    const fetchImpl = () => jsonResponse({ status: "error", msg: "Could not generate audio right now." });
    const { listenBtn, listenLabel, speakCalls } = mountListenFixture({ slug: "my-article", fetchImpl });

    listenBtn.click();
    await flushPromises();

    // One <audio> element was created and played synchronously on click, to unlock audio
    // playback before the gesture expires while the server request is in flight (see
    // unlockServerAudio in custom.js) — it's never given a src, since this path never gets a
    // URL back, and speech still falls back to the browser voice as before.
    expect(speakCalls).toHaveLength(1);
    expect(listenLabel.textContent).toBe("Stop");
  });

  test("falls back to the browser voice when the request itself fails", async () => {
    const fetchImpl = () => Promise.reject(new Error("network down"));
    const { listenBtn, speakCalls } = mountListenFixture({ slug: "my-article", fetchImpl });

    listenBtn.click();
    await flushPromises();

    expect(speakCalls).toHaveLength(1);
    expect(listenBtn.getAttribute("aria-pressed")).toBe("true");
  });

  test("falls back to the browser voice if the fetched MP3 itself fails to play", async () => {
    const fetchImpl = () => jsonResponse({ status: "success", url: "/media/blog/audio/my-article-en.mp3" });
    const { speakCalls, audioInstances, listenBtn } = mountListenFixture({ slug: "my-article", fetchImpl });

    listenBtn.click();
    await flushPromises();
    expect(audioInstances).toHaveLength(1);
    expect(speakCalls).toHaveLength(0);

    audioInstances[0].onerror();

    expect(speakCalls).toHaveLength(1); // fell back after the file itself failed
  });

  test("clicking Listen again while the server audio is playing stops it", async () => {
    const fetchImpl = () => jsonResponse({ status: "success", url: "/media/blog/audio/my-article-en.mp3" });
    const { listenBtn, listenLabel, audioInstances } = mountListenFixture({ slug: "my-article", fetchImpl });

    listenBtn.click();
    await flushPromises();
    listenBtn.click();

    expect(audioInstances[0].paused).toBe(true);
    expect(listenBtn.getAttribute("aria-pressed")).toBe("false");
    expect(listenLabel.textContent).toBe("Listen");
  });

  test("plays the server MP3 on the same <audio> element started synchronously on click, not a new one created after the fetch resolves", async () => {
    // Regression test: some browsers (notably Safari) only allow Audio.play() to be called
    // within the same task as the triggering click; a new Audio() created in the fetch's
    // .then() callback runs after a network round-trip and is silently blocked, so nothing is
    // ever heard. custom.js works around this by starting an empty <audio> playing
    // synchronously in the click handler, then only changing its .src once the URL is known.
    const fetchImpl = () => jsonResponse({ status: "success", url: "/media/blog/audio/my-article-en.mp3" });
    const { listenBtn, audioInstances } = mountListenFixture({ slug: "my-article", fetchImpl });

    listenBtn.click();
    // Exactly one <audio> element exists immediately, synchronously, before the fetch resolves.
    expect(audioInstances).toHaveLength(1);
    const syncElement = audioInstances[0];

    await flushPromises();

    expect(audioInstances).toHaveLength(1); // no second element was created
    expect(audioInstances[0]).toBe(syncElement); // same element, just given a src later
    expect(audioInstances[0].src).toBe("/media/blog/audio/my-article-en.mp3");
  });

  test("switching language while server audio is playing re-requests narration in the new language", async () => {
    const fetchImpl = () => jsonResponse({ status: "success", url: "/media/blog/audio/my-article-en.mp3" });
    const { listenBtn, listenLang, audioInstances } = mountListenFixture({ slug: "my-article", fetchImpl });

    listenBtn.click();
    await flushPromises();
    expect(audioInstances).toHaveLength(1);

    listenLang.value = "hi-IN";
    listenLang.dispatchEvent(new window.Event("change"));
    await flushPromises();

    expect(global.fetch.mock.calls[1][1].body.get("lang")).toBe("hi-IN");
    expect(audioInstances[0].paused).toBe(true); // the English clip was stopped
  });
});

test("hides the Listen button entirely when the browser has no Web Speech API", () => {
  document.body.innerHTML = `
    <button type="button" class="ar-tool-btn" id="arListenBtn" aria-pressed="false">
      <span id="arListenLabel">Listen</span>
    </button>
    <article class="ar-body" id="arBody"><p>Some text.</p></article>
  `;
  delete window.speechSynthesis;
  global.base_url = "/";

  // eslint-disable-next-line no-eval -- loading the real production file under test, not test input
  eval(CUSTOM_JS_SOURCE);

  expect(document.getElementById("arListenBtn").hidden).toBe(true);
});
