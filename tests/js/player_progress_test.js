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
 * Regression tests for common provider lifecycles and the web wiring.
 *
 * @package mod_supervideo
 * @copyright 2026 Eduardo Kraus
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
const {test} = require("node:test");
const assert = require("node:assert/strict");
const vm = require("node:vm");
const {readAmd} = require("./amd_asset");

function setup() {
    let now = 0;
    let id = 0;
    let progress;
    const timers = new Map();
    const writes = [];
    const context = {
        define: (_, factory) => { progress = factory(); },
        Date: {now: () => now},
        setTimeout: (fn, ms) => { timers.set(++id, {fn, at: now + ms}); return id; },
        clearTimeout: key => timers.delete(key)
    };
    vm.createContext(context);
    vm.runInContext(readAmd("progress_batcher"), context);
    const tracker = progress.create({
        key: "a".repeat(88), viewid: 15, interval: 5,
        send: async payload => {
            writes.push(payload);
            return {success: true, map: payload.map, percent: payload.percent};
        }
    });
    async function settle() { await new Promise(resolve => setImmediate(resolve)); }
    async function advance(ms) {
        now += ms;
        for (const [key, timer] of [...timers]) {
            if (timer.at <= now && timers.has(key)) {
                timers.delete(key);
                timer.fn();
            }
        }
        await settle();
    }
    return {progress, tracker, writes, context, settle, advance, timers};
}

function media() {
    const events = new Map();
    return {
        paused: true, seeking: false, ended: false, duration: 60,
        currentTime: 0, playbackRate: 1, readyState: 2,
        addEventListener(name, callback) {
            if (!events.has(name)) {
                events.set(name, new Set());
            }
            events.get(name).add(callback);
        },
        removeEventListener(name, callback) { events.get(name)?.delete(callback); },
        emit(name) { [...(events.get(name) || [])].forEach(callback => callback({type: name})); },
        get listenerCount() { return [...events.values()].reduce((n, items) => n + items.size, 0); }
    };
}

function markerStub() {
    return {update() {}, stop() {}, mayReport: () => true};
}

for (const type of ["video", "audio", "HLS VOD"]) {
    test(type + " suspends progress on buffering and does not record a seek", async() => {
        const s = setup();
        const m = media();
        const tracking = s.progress.bindMedia(m, {
            observe: s.tracker.observe, discontinuity: s.tracker.discontinuity,
            validPosition: () => true
        });
        m.paused = false;
        m.emit("play");
        m.emit("playing");
        for (let position = 1; position <= 3; position++) {
            await s.advance(1000);
            m.currentTime = position;
            m.emit("timeupdate");
        }
        m.emit("waiting");
        await s.settle();
        assert.equal(s.writes.at(-1).event, "pause");
        await s.advance(20000);
        m.currentTime = 35;
        m.seeking = true;
        m.emit("seeking");
        m.emit("timeupdate");
        m.seeking = false;
        m.emit("seeked");
        m.emit("playing");
        for (let position = 36; position <= 39; position++) {
            await s.advance(1000);
            m.currentTime = position;
            m.emit("timeupdate");
        }
        m.paused = true;
        m.emit("pause");
        await s.settle();
        const map = JSON.parse(s.writes.at(-1).map);
        assert.deepEqual(Object.keys(map).map(Number), [1, 2, 3, 36, 37, 38, 39]);
        assert.equal(s.writes.filter(p => p.event === "play").length, 2);
        assert.equal(s.writes.filter(p => p.event === "pause").length, 2);
        const count = s.writes.length;
        tracking.stop();
        m.emit("playing");
        await s.settle();
        assert.equal(m.listenerCount, 0);
        assert.equal(s.writes.length, count);
    });
}

test("native terminal pause plus ended records the final segment once", async() => {
    const s = setup();
    const m = media();
    m.duration = 3;
    const binding = s.progress.bindMedia(m, s.tracker);
    m.paused = false;
    m.emit("playing");
    for (let time = 1; time < 3; time++) {
        await s.advance(1000);
        m.currentTime = time;
        m.emit("timeupdate");
    }
    await s.advance(1000);
    m.currentTime = 3;
    m.paused = true;
    m.ended = true;
    m.emit("pause");
    m.emit("ended");
    await s.settle();
    assert.equal(s.writes.at(-1).event, "ended");
    assert.equal(s.writes.at(-1).percent, 100);
    assert.equal(s.writes.filter(p => p.event === "ended").length, 1);
    binding.stop();
});

test("HLS unknown and live streams never send progress", async() => {
    const s = setup();
    const m = media();
    m.paused = false;
    let vod = false;
    const binding = s.progress.bindMedia(m, {
        observe: s.tracker.observe, discontinuity: s.tracker.discontinuity, validPosition: () => vod
    });
    m.emit("playing");
    await s.advance(1000);
    m.currentTime = 1;
    m.emit("timeupdate");
    await s.settle();
    assert.equal(s.writes.length, 0);
    vod = true;
    m.emit("timeupdate");
    await s.settle();
    assert.equal(s.writes.at(-1).event, "play");
    vod = false;
    binding.suspend();
    await s.settle();
    assert.equal(s.writes.at(-1).event, "pause");
    binding.stop();
});

test("current time is restored once after metadata, without a delayed seek", () => {
    const s = setup();
    const m = media();
    m.duration = NaN;
    const dispose = s.progress.restorePosition(m, 20);
    assert.equal(m.currentTime, 0);
    m.duration = 60;
    m.emit("loadedmetadata");
    assert.equal(m.currentTime, 20);
    m.currentTime = 23;
    m.emit("loadedmetadata");
    assert.equal(m.currentTime, 23);
    dispose();
    assert.equal(m.listenerCount, 0);
});

test("Vimeo ignores paused updates and the seek destination preceding seeking", async() => {
    const s = setup();
    const listeners = new Map();
    const player = {
        on: (name, callback) => listeners.set(name, callback),
        off: name => listeners.delete(name),
        setCurrentTime: async time => time
    };
    const binding = s.progress.bindVimeo(player, s.tracker, markerStub());
    const emit = (name, seconds) => listeners.get(name)?.({seconds, duration: 60});
    emit("timeupdate", 10);
    await s.settle();
    assert.equal(s.writes.length, 0);
    emit("play", 0);
    for (let time = 1; time <= 3; time++) {
        await s.advance(1000);
        emit("timeupdate", time);
    }
    emit("timeupdate", 45);
    emit("seeking", 45);
    emit("seeked", 45);
    for (let time = 46; time <= 49; time++) {
        await s.advance(1000);
        emit("timeupdate", time);
    }
    emit("pause", 49);
    emit("timeupdate", 50);
    await s.settle();
    const map = JSON.parse(s.writes.at(-1).map);
    assert.equal(map[3], 1);
    assert.equal(map[44], undefined);
    assert.equal(map[45], undefined);
    assert.equal(map[46], 1);
    assert.equal(map[49], 1);
    assert.equal(s.writes.at(-1).event, "pause");
    const count = s.writes.length;
    binding.stop();
    await s.settle();
    assert.equal(listeners.size, 0);
    assert.equal(s.writes.length, count);
});

test("Panda waits for readiness, honours seeking, and reports the supplied speed", async() => {
    const s = setup();
    const seeks = [];
    const binding = s.progress.bindPanda(s.tracker, time => seeks.push(time), 10, markerStub());
    binding.receive(null);
    binding.receive({message: "panda_ready"});
    binding.receive({message: "panda_allData", playerData: {duration: 60}});
    assert.deepEqual(seeks, [10]);
    binding.receive({message: "panda_play", currentTime: 10});
    binding.receive({message: "panda_speed_update", speed: 2});
    await s.advance(1000);
    binding.receive({message: "panda_timeupdate", currentTime: 12});
    binding.receive({message: "panda_seeking", currentTime: 50});
    binding.receive({message: "panda_seeked", currentTime: 50});
    await s.advance(1000);
    binding.receive({message: "panda_timeupdate", currentTime: 52});
    await s.advance(1000);
    binding.receive({message: "panda_ended", currentTime: 54});
    await s.settle();
    const result = s.writes.at(-1);
    assert.equal(result.event, "ended");
    assert.equal(result.rate, 2);
    assert.equal(JSON.parse(result.map)[12], 1);
    assert.equal(JSON.parse(result.map)[49], undefined);
    assert.equal(JSON.parse(result.map)[51], 1);
    assert.equal(JSON.parse(result.map)[54], 1);
    binding.stop();
});

test("generic iframe progress-only players require movement; pause blocks stale updates", async() => {
    const s = setup();
    const events = s.progress.messageEvents(s.tracker);
    events.receive(20, 60, "progress");
    await s.settle();
    assert.equal(s.writes.length, 0);
    await s.advance(1000);
    events.receive(21, 60, "progress");
    await s.settle();
    assert.equal(s.writes.at(-1).event, "play");
    await s.advance(1000);
    events.receive(22, 60, "pause");
    await s.settle();
    const count = s.writes.length;
    events.receive(23, 60, "progress");
    await s.advance(10000);
    assert.equal(s.writes.length, count);
    assert.equal(JSON.parse(s.writes.at(-1).map)[22], 1);
});

test("OTTFlix normalises clip-local and aggregate durations without marking a clip as overall completion", () => {
    const s = setup();
    const timeline = s.progress.ottflixTimeline([
        {identifier: "one", duration: "30"}, {identifier: "two", duration: 70}
    ]);
    const sample = (id, time, duration, name = "progress") =>
        timeline({origem: "OTTFLIX-player", identifier: id, currentTime: time, duration, name});
    assert.equal(sample("one", 30, 30, "ended").event, "pause");
    assert.equal(sample("two", 4, 70).time, 34);
    assert.equal(sample("two", 34, 100).time, 34);
    assert.equal(sample("two", 34, undefined).duration, 100);
    assert.equal(sample("two", 70, 70, "ended").event, "ended");
    assert.equal(sample("two", 4, 20), null);
    assert.equal(sample("unknown", 10, 100), null);
});

test("web iframe handlers reject wrong window/origin and use the configured batch key", async() => {
    const s = setup();
    const frames = new Map();
    const listeners = new Map();
    const cleanups = [];
    const frame = {contentWindow: {postMessage() {}}};
    frames.set("embed", frame);
    frames.set("panda", frame);
    frames.set("ottflix", {querySelectorAll: () => [frame]});
    const writes = [];
    let web;
    s.context.window = {
        addEventListener: (event, callback) => listeners.set(event, callback),
        removeEventListener: event => listeners.delete(event)
    };
    s.context.document = {getElementById: id => frames.get(id), addEventListener() {}, removeEventListener() {}};
    s.context.define = (_, factory) => {
        web = factory(() => ({empty() {}}), {call: ([{args}]) => [Promise.resolve().then(() => {
            writes.push(args);
            return {success: true, map: args.map, percent: args.percent};
        })]}, {}, {}, {}, {}, {}, s.progress);
    };
    vm.runInContext(readAmd("player_create"), s.context);
    web._internal_resize = () => {};
    web._markers_create = markerStub;
    web._internal_showprogress = () => {};
    web._cleanup_when_removed = (_, callback) => cleanups.push(callback);
    const origin = "https://player.example";
    function message(data, source = frame.contentWindow, sender = origin) {
        listeners.get("message")?.({source, origin: sender, data});
    }
    web.configure_progress("b".repeat(88), 5, "{}");
    web.embed(19, 0, "embed", "16x9", {}, origin);
    const embedded = {origem: "supervideo-embed", name: "play", currentTime: 0, duration: 60};
    message(embedded, {}, origin);
    message(embedded, frame.contentWindow, "https://wrong.example");
    await s.settle();
    assert.equal(writes.length, 0);
    message(embedded);
    await s.settle();
    assert.equal(writes.at(-1).key, "b".repeat(88));
    assert.equal(writes.at(-1).view_id, 19);
    cleanups.pop()();
    await s.settle();
    web.configure_progress("c".repeat(88), 5, "{}");
    web.pandavideo(20, 0, "panda", {width: 16, height: 9}, {}, origin);
    message({message: "panda_allData", playerData: {duration: 60}});
    message({message: "panda_play", currentTime: 0});
    await s.settle();
    assert.equal(writes.at(-1).key, "c".repeat(88));
    cleanups.pop()();
    await s.settle();
    web.configure_progress("d".repeat(88), 5, "{}");
    web.ottflix(21, 0, "ottflix", ["id"], [origin]);
    message({origem: "OTTFLIX-player", identifier: "id", name: "play", currentTime: 0, duration: 60});
    await s.settle();
    assert.equal(writes.at(-1).key, "d".repeat(88));
    cleanups.pop()();
    await s.settle();
});

test("web YouTube flushes the safe position on buffering and Google Drive never tracks playback", async() => {
    const s = setup();
    const writes = [];
    const player = {
        time: 0, getCurrentTime() { return this.time; }, getDuration: () => 60, getPlaybackRate: () => 1,
        destroy() {}, seekTo(time) { this.time = time; }
    };
    let captions;
    const positions = [];
    const intervals = new Map();
    let next = 0;
    let handler;
    let web;
    let cleanup;
    s.context.window = {
        YT: {
            Player: function(id, config) {
                handler = config.events;
                return player;
            },
            PlayerState: {PLAYING: 1, PAUSED: 2, BUFFERING: 3, ENDED: 0}
        },
        setInterval: callback => { intervals.set(++next, callback); return next; },
        clearInterval: key => intervals.delete(key),
        setTimeout() {},
        addEventListener() {}
    };
    s.context.document = {getElementById: () => ({closest: () => null}), addEventListener() {}, removeEventListener() {}};
    s.context.define = (_, factory) => {
        web = factory(() => ({empty() {}, hide() {}}), {call: ([{args}]) => [Promise.resolve().then(() => {
            writes.push(args);
            return {success: true, map: args.map, percent: args.percent};
        })]}, {}, {}, {}, {attachRemote: (panel, config, options) => {
            captions = {config, options, stopped: false};
            return {update: time => positions.push(time), stop: () => { captions.stopped = true; }};
        }}, {}, s.progress);
    };
    vm.runInContext(readAmd("player_create"), s.context);
    web._internal_resize = () => {};
    web._markers_create = markerStub;
    web._internal_showprogress = () => {};
    web._cleanup_when_removed = (_, callback) => { cleanup = callback; };
    web.configure_progress("e".repeat(88), 5, "{}");
    web.youtube(22, 0, "youtube", "video-id", "16x9", 1, 0, {}, {tracks: [{id: 1}]});
    handler.onReady();
    handler.onStateChange({data: 1});
    await s.advance(1000);
    player.time = 1;
    [...intervals.values()].forEach(callback => callback());
    player.time = 45;
    handler.onStateChange({data: 3});
    await s.settle();
    assert.equal(writes.at(-1).event, "pause");
    assert.equal(writes.at(-1).currenttime, 1);
    handler.onStateChange({data: 1});
    await s.settle();
    assert.equal(writes.at(-1).event, "play");
    assert.equal(writes.at(-1).currenttime, 45);
    assert.deepEqual(positions, [1]);
    assert.equal(captions.options.canSeek, true);
    captions.options.seek(20);
    assert.equal(player.time, 20);
    await s.advance(1000);
    player.time = 21;
    [...intervals.values()].forEach(callback => callback());
    await s.advance(5000);
    const map = JSON.parse(writes.at(-1).map);
    assert.equal(map[15], undefined);
    cleanup();
    assert.equal(captions.stopped, true);
    assert.equal(intervals.size, 0);
    await s.settle();
    const count = writes.length;
    web.configure_progress("f".repeat(88), 5, "{}");
    web.drive(23, "drive", "16x9");
    await s.advance(5000);
    assert.equal(writes.length, count);
});

test("the minified AMD assets preserve dependencies and exported public APIs", () => {
    for (const module of ["player_create", "progress_batcher"]) {
        function inspect(variant) {
            let dependencies;
            let api;
            vm.runInNewContext(readAmd(module, variant), {
                define: (deps, factory) => {
                    dependencies = [...deps];
                    api = factory();
                }
            });
            return {dependencies, exports: Object.keys(api).sort(), types: Object.keys(api).sort().map(key => typeof api[key])};
        }
        assert.ok(readAmd(module, "build").length < readAmd(module, "src").length);
        assert.deepEqual(inspect("build"), inspect("src"));
    }
});
