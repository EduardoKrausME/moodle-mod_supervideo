// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Offline HLS lifecycle tests, using the actual web and mobile controllers.
 *
 * @package mod_supervideo
 * @copyright 2026 Eduardo Kraus
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
const {test} = require("node:test");
const assert = require("node:assert/strict");
const fs = require("node:fs");
const path = require("node:path");
const vm = require("node:vm");
const {readAmd} = require("./amd_asset");

function source(file) {
    return fs.readFileSync(path.join(__dirname, "../..", file), "utf8");
}

function extract(file) {
    const content = source(file);
    const start = content.indexOf("function createHlsController(");
    const marker = "return {start: start, stop: stop, validPosition: validPosition};";
    const end = content.indexOf("}", content.indexOf(marker, start) + marker.length);
    return content.slice(start, end + 1).trim();
}

function fixture(native = false, playlist = null) {
    const events = new Map();
    const timers = new Map();
    const instances = [];
    const modes = [];
    const errors = [];
    let next = 0;
    class Hls {
        static isSupported() { return true; }
        static Events = {LEVEL_LOADED: "level", MANIFEST_PARSED: "manifest", ERROR: "error"};
        static ErrorTypes = {MEDIA_ERROR: "media", NETWORK_ERROR: "network"};
        constructor() { this.events = new Map(); this.levels = []; instances.push(this); }
        on(event, handler) { this.events.set(event, handler); }
        emit(event, data) { this.events.get(event)?.(event, data); }
        loadSource(url) { this.url = url; }
        attachMedia(media) { this.media = media; }
        destroy() { this.destroyed = true; }
        recoverMediaError() { this.recovered = true; }
        startLoad() { this.restarted = true; }
    }
    const media = {
        duration: 120, currentTime: 0, readyState: 1, paused: true, playbackRate: 1,
        canPlayType: () => native ? "probably" : "",
        addEventListener(event, handler) {
            if (!events.has(event)) {
                events.set(event, new Set());
            }
            events.get(event).add(handler);
        },
        removeEventListener(event, handler) {
            events.get(event)?.delete(handler);
            if (events.get(event)?.size === 0) {
                events.delete(event);
            }
        },
        emit(event) { [...(events.get(event) || [])].forEach(handler => handler()); },
        pause() { this.paused = true; },
        removeAttribute(name) { delete this[name]; },
        load() {}
    };
    const context = {
        window: {Hls}, URL,
        fetch: playlist === null ? undefined : async() => ({
            ok: true,
            text: async() => playlist
        }),
        AbortController: class {
            constructor() { this.signal = {}; }
            abort() {}
        },
        setTimeout: (fn, delay) => { timers.set(++next, {fn, delay}); return next; },
        clearTimeout: id => timers.delete(id)
    };
    return {context, media, instances, events, modes, errors, timers};
}

function setup(native = false, playlist = null) {
    const f = fixture(native, playlist);
    const {context, media, modes, errors} = f;
    const create = vm.runInNewContext(extract("js/mobileapp/player.js") + "\ncreateHlsController", context);
    const callbacks = {resume: 12, mode: m => modes.push(m), ready() {}, error: e => errors.push(e)};
    const controller = create(media, "https://example.com/movie.m3u8?token=abc&expires=123", callbacks);
    controller.start();
    return {...f, create, callbacks, controller};
}

test("web and mobile use the same controller", () => {
    const normalize = s => s.split("\n").map(l => l.trim()).join("\n").trim();
    const web = extract("amd/src/player_create.js");
    const mobile = extract("js/mobileapp/player.js");
    assert.equal(normalize(web), normalize(mobile));
});

test("VOD permits finite progress and restores only after classification", () => {
    const s = setup();
    assert.equal(s.media.currentTime, 0);
    assert.equal(s.controller.validPosition(5, 120), false);
    s.instances[0].emit("level", {details: {live: false}});
    assert.equal(s.media.currentTime, 12);
    assert.equal(s.controller.validPosition(15, 120), true);
    for (const duration of [Infinity, NaN, 0, -1, 4294967296]) {
        assert.equal(s.controller.validPosition(15, duration), false);
    }
    assert.equal(s.controller.validPosition(NaN, 120), false);
    assert.equal(s.instances[0].url, "https://example.com/movie.m3u8?token=abc&expires=123");
    s.controller.stop();
    assert.equal(s.instances[0].destroyed, true);
    assert.equal(s.events.size, 0);
});

test("live classification remains conservative even when DVR duration is finite or event ends", () => {
    const s = setup();
    s.instances[0].emit("level", {details: {live: true}});
    s.instances[0].emit("level", {details: {live: false}});
    assert.equal(s.controller.validPosition(15, 120), false);
    assert.equal(s.media.currentTime, 0);
    assert.equal(s.modes.at(-1), "live");
});

test("native playback does not create HLS.js or award unconfirmed progress", () => {
    const s = setup(true);
    assert.equal(s.instances.length, 0);
    assert.equal(s.media.src, "https://example.com/movie.m3u8?token=abc&expires=123");
    assert.equal(s.controller.validPosition(15, 120), false);
    s.controller.stop();
    assert.equal(s.media.src, undefined);
});

test("fatal media recovery is bounded and stale callbacks are ignored", () => {
    const s = setup();
    const h = s.instances[0];
    h.emit("error", {fatal: true, type: "media"});
    assert.equal(h.recovered, true);
    h.emit("error", {fatal: true, type: "media"});
    assert.equal(h.destroyed, true);
    assert.equal(s.errors[0], "hls_error");
    h.emit("level", {details: {live: false}});
    assert.equal(s.controller.validPosition(15, 120), false);
});

test("access denied does not retry network requests", () => {
    const s = setup();
    s.instances[0].emit("error", {fatal: true, type: "network", response: {code: 403}});
    assert.equal(s.instances[0].restarted, undefined);
    assert.equal(s.errors[0], "hls_error");
});

test("native VOD with an ended playlist enables finite progress", async() => {
    const s = setup(true, "#EXTM3U\n#EXTINF:120,\nsegment.ts\n#EXT-X-ENDLIST\n");
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(s.controller.validPosition(15, 120), true);
    assert.equal(s.media.currentTime, 12);
    s.controller.stop();
});

test("two simultaneous controllers keep HLS instances independent", () => {
    const s = setup();
    const secondMedia = Object.assign({}, s.media);
    const second = s.create(secondMedia, "https://example.com/other.m3u8", s.callbacks);
    second.start();
    assert.equal(s.instances.length, 2);
    s.controller.stop();
    assert.equal(s.instances[0].destroyed, true);
    assert.equal(s.instances[1].destroyed, undefined);
    second.stop();
});

// Exercise the actual web AMD entry point, rather than searching generated JS for
// unminified function text. The same fixture runs for both variants.
function setupWeb(native = false, playlist = null, strings = null, type = "hls") {
    const f = fixture(native, playlist);
    const {context, media} = f;
    const status = {};
    const map = {hidden: false};
    const writes = [];
    const controllers = [];
    const players = [];
    const host = {
        dataset: {
            videourl: "https://example.com/movie.m3u8?token=abc&expires=123",
            showcontrols: "1", autoplay: "false", controls: "progress", speed: "1",
            hlsUnknown: "unknown", hlsLive: "live", hlsError: "error", hlsAuto: "Automático"
        },
        prepend(video) { assert.equal(video, media); },
        querySelector() { return status; }
    };
    context.document = {
        getElementById: id => id === "hls" ? host : id === "map-visualization" ? map :
            id === "hls_audio" ? media : null,
        querySelector: () => media,
        createElement: () => media,
        addEventListener() {},
        removeEventListener() {}
    };
    context.window.addEventListener = () => {};
    if (strings) {
        context.window.M = {str: {mod_supervideo: strings}};
    }
    let progress;
    context.define = (_, factory) => { progress = factory(); };
    vm.createContext(context);
    vm.runInContext(readAmd("progress_batcher"), context);
    const makeController = available => {
        const controller = {
            available, setAvailable(value) { this.available = value; },
            stop() { this.stopped = true; }
        };
        controllers.push(controller);
        return controller;
    };
    let web;
    context.define = (_, factory) => {
        web = factory(
            () => ({
                empty() {}, html() {},
                attr: name => ({
                    "data-videourl": host.dataset.videourl, "data-autoplay": "false",
                    "data-showcontrols": "1", "data-controls": "progress", "data-speed": "1"
                })[name]
            }),
            {call: ([{args}]) => [Promise.resolve().then(() => {
                writes.push(args);
                return {success: true, map: args.map, percent: args.percent, duration: args.duration};
            })]},
            {exception: error => { throw error; }},
            function PlayerRender(element, config) {
                this.config = config;
                this.on = () => {};
                this.elements = {container: {}};
                this.destroy = () => { this.destroyed = true; };
                players.push(this);
            },
            {},
            {attach: (_, __, ___, options) => makeController(options.available), mayReport: () => true},
            {native: (_, __, ___, options) => makeController(options.available)},
            progress
        );
    };
    vm.runInContext(readAmd("player_create"), context);
    let cleanup;
    web._internal_showprogress = () => {};
    web._cleanup_when_removed = (_, callback) => { cleanup = callback; };
    web.configure_progress("a".repeat(88), 5, "{}");
    web._error_load = () => {};
    if (type === "audio") {
        web.resource_audio(21, 12, "hls", {}, {});
    } else {
        web.resource_video(21, 12, "hls", type === "hls", {}, {});
    }
    return {...f, web, status, map, writes, controllers, players, cleanup};
}

test("web AMD HLS only reports VOD, restores the saved time and cleans up actual playback", async() => {
    const s = setupWeb();
    const h = s.instances[0];
    s.media.paused = false;
    s.media.emit("play");
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(s.writes.length, 0);
    assert.equal(s.status.textContent, "unknown");
    assert.equal(s.map.hidden, true);
    h.emit("manifest", {});
    assert.equal(s.players.length, 1);
    assert.equal(s.controllers.length, 2);
    assert.ok(s.controllers.every(c => !c.available));
    h.emit("level", {details: {live: false}});
    assert.equal(s.media.currentTime, 12);
    assert.equal(s.map.hidden, false);
    assert.equal(s.status.hidden, true);
    assert.ok(s.controllers.every(c => c.available));
    s.media.emit("playing");
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(s.writes.length, 1);
    assert.equal(s.writes[0].event, "play");
    assert.equal(s.writes[0].currenttime, 12);
    assert.equal(s.writes[0].view_id, 21);
    s.cleanup();
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(s.writes.at(-1).event, "pause");
    assert.equal(h.destroyed, true);
    assert.equal(s.players[0].destroyed, true);
    assert.ok(s.controllers.every(c => c.stopped));
    assert.equal(s.events.size, 0);
});

test("web AMD HLS keeps live streams untracked and bounds fatal recovery", async() => {
    const s = setupWeb();
    const h = s.instances[0];
    h.emit("manifest", {});
    h.emit("level", {details: {live: true}});
    h.emit("level", {details: {live: false}});
    s.media.paused = false;
    s.media.emit("playing");
    s.media.currentTime = 20;
    s.media.emit("timeupdate");
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(s.writes.length, 0);
    assert.equal(s.status.textContent, "live");
    assert.equal(s.map.hidden, true);
    h.emit("error", {fatal: true, type: "media"});
    assert.equal(h.recovered, true);
    h.emit("error", {fatal: true, type: "media"});
    assert.equal(h.destroyed, true);
    assert.equal(s.status.textContent, "error");
    s.cleanup();
});

for (const type of ["audio", "video", "hls"]) {
    test(type + " receives Moodle translations and preserves provider labels", () => {
        const strings = {
            plyr_play: "Reproduzir", plyr_menuBack: "wrong key", plyr_menuback: "Voltar",
            plyr_seeklabel: "{currentTime} de {duration}", plyr_pip: "Imagem sobre imagem"
        };
        const s = setupWeb(false, null, strings, type);
        if (type === "hls") {
            const hls = s.instances[0];
            hls.levels = [{height: 720}];
            hls.emit("manifest", {});
        }
        const i18n = s.players[0].config.i18n;
        assert.equal(i18n.play, "Reproduzir");
        assert.equal(i18n.menuBack, "Voltar");
        assert.equal(i18n.seekLabel, "{currentTime} de {duration}");
        assert.equal(i18n.pip, "Imagem sobre imagem");
        assert.equal(i18n.pause, undefined);
        if (type === "hls") {
            assert.equal(i18n.qualityLabel[0], "Automático");
        }
        s.cleanup();
    });
}

test("Plyr can retain its English defaults if Moodle strings are absent", () => {
    const s = setupWeb(false, null, null, "video");
    assert.equal(Object.keys(s.players[0].config.i18n).length, 0);
    s.cleanup();
});

test("all bundled language packs cover the Plyr keys and retain their placeholders", () => {
    const bundled = source("amd/src/player_render.js").split("i18n: {")[1].split("qualityBadge:")[0];
    const defaults = [...bundled.matchAll(/^\s*(\w+): '([^']*)',/gm)];
    assert.equal(defaults.length, 35);
    const php = source("classes/player/base_provider.php");
    const registered = [...php.matchAll(/"(plyr_\w+)"/g)].map(match => match[1]).sort();
    const expected = defaults.map(([, key]) => "plyr_" + key.toLowerCase()).sort();
    assert.deepEqual(registered, expected);
    const placeholders = value => (value.match(/\{\w+\}/g) || []).sort();
    for (const lang of fs.readdirSync(path.join(__dirname, "../../lang"))) {
        const file = source("lang/" + lang + "/supervideo.php");
        const entries = [...file.matchAll(/\$string\['(plyr_\w+)'\] = '([^']*)';/g)];
        const strings = Object.fromEntries(entries.map(([, key, value]) => [key, value]));
        assert.equal(entries.length, 35, lang);
        assert.deepEqual(Object.keys(strings).sort(), expected, lang);
        for (const [, key, value] of defaults) {
            const translated = strings["plyr_" + key.toLowerCase()];
            assert.ok(translated, lang + ": " + key);
            assert.deepEqual(placeholders(translated), placeholders(value), lang + ": " + key);
            if (lang === "en") {
                assert.equal(translated, value);
            }
        }
    }
});
