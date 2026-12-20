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
 * Offline regression tests for the mobile YouTube player.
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

const source = fs.readFileSync(path.join(__dirname, "../../js/mobileapp/player.js"), "utf8");

function setup(api = true) {
    const timers = new Map();
    const players = [];
    const writes = [];
    const scripts = [];
    const reads = [];
    const sites = [];
    const messages = new Map();
    let siteId = "site";
    let iframe = null;
    let nativeMedia = null;
    let id = 0;
    const schedule = (callback, delay, repeat = false) => {
        timers.set(++id, {callback, delay, repeat});
        return id;
    };
    const run = delay => {
        for (const [key, timer] of [...timers]) {
            if (timer.delay === delay && timers.has(key)) {
                if (!timer.repeat) {
                    timers.delete(key);
                }
                timer.callback();
            }
        }
    };
    const host = {
        appendChild(node) { node.parentNode = this; },
        removeChild(node) { node.parentNode = null; }
    };
    function Player(node, config) {
        this.events = config.events;
        this.config = config;
        this.time = 20;
        this.getCurrentTime = () => this.time;
        this.getDuration = () => 100;
        this.destroy = () => { this.destroyed = true; };
        players.push(this);
    }
    const yt = {Player, PlayerState: {PLAYING: 1, PAUSED: 2, ENDED: 0, BUFFERING: 3}};
    const context = {
        window: api ? {YT: yt} : {},
        document: {
            getElementById: () => host,
            querySelector: selector => {
                if (selector.startsWith("#mod-supervideo-frame-")) {
                    return iframe ? {querySelector: () => iframe} : null;
                }
                if (selector.startsWith("#mod-supervideo-media-")) {
                    return nativeMedia;
                }
                return scripts.find(s => s.parentNode) || null;
            },
            createElement: () => {
                const listeners = new Map();
                return {
                    addEventListener: (name, callback) => listeners.set(name, callback),
                    removeEventListener: name => listeners.delete(name),
                    fire: name => listeners.get(name)?.()
                };
            },
            head: {
                appendChild(script) { script.parentNode = this; scripts.push(script); },
                removeChild(script) { script.parentNode = null; }
            }
        },
        setTimeout: schedule,
        clearTimeout: key => timers.delete(key),
        setInterval: (callback, delay) => schedule(callback, delay, true),
        clearInterval: key => timers.delete(key),
        atob,
        crypto: require("node:crypto").webcrypto,
        console,
        CONTENT_OTHERDATA: {cmid: 42},
        CoreSitesProvider: {
            getCurrentSiteId: () => siteId,
            getSite: async site => ({
                write: async(name, payload) => {
                    sites.push(site);
                    writes.push({name, payload});
                    return {success: true, map: payload.map, percent: payload.percent};
                },
                read: async(name, params, presets) => {
                    reads.push({name, params, presets});
                    return {
                        content: {type: "youtube", providerid: "M7lc1UVf-VE"},
                        config: {viewid: 8, currenttime: 20, showcontrols: 1, autoplay: 0, datamap: "",
                            progresskey: "b".repeat(88), progressinterval: 5}
                    };
                }
            })
        }
    };
    context.window.addEventListener = (name, callback) => messages.set(name, callback);
    context.window.removeEventListener = name => messages.delete(name);
    vm.createContext(context);
    context.define = (dependencies, factory) => { context.supervideoProgress = factory(); };
    vm.runInContext(fs.readFileSync(path.join(__dirname, "../../amd/src/progress_batcher.js"), "utf8"), context);
    vm.runInContext(source, context);
    context.supervideoPlaybackLoaded({
        content: {type: "youtube", providerid: "M7lc1UVf-VE"},
        config: {viewid: 8, currenttime: 10, showcontrols: 1, autoplay: 0, datamap: "",
            progresskey: "a".repeat(88), progressinterval: 5}
    });
    run(0);
    return {
        context, timers, players, writes, scripts, run, yt, reads, sites, messages,
        setSite: value => { siteId = value; },
        setIframe: value => { iframe = value; },
        setMedia: value => { nativeMedia = value; }
    };
}

test("153 offers Moodle browser fallback without granting progress", async() => {
    const s = setup();
    s.players[0].events.onError({data: 153});
    assert.equal(s.context.supervideoYoutubeError, "plugin.mod_supervideo.mobile_youtubeerror153");
    assert.equal(s.context.supervideoYoutubeBrowser, true);
    assert.equal(s.players[0].destroyed, true);
    s.players[0].events.onStateChange({data: 0});
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(s.writes.length, 0);
    assert.equal(s.timers.size, 0);
});

test("terminal errors do not promise a browser workaround", () => {
    for (const [code, key] of [[2, "invalid"], [100, "unavailable"], [101, "embedding"], [150, "embedding"]]) {
        const s = setup();
        s.players[0].events.onError({data: code});
        assert.equal(s.context.supervideoYoutubeError, "plugin.mod_supervideo.mobile_youtube" + key);
        assert.equal(s.context.supervideoYoutubeBrowser, false);
        assert.equal(s.context.supervideoYoutubeRetry, false);
    }
});

test("observed progress is flushed before failure and retry resumes once", async() => {
    const s = setup();
    const p = s.players[0];
    p.events.onReady();
    p.events.onStateChange({data: 1});
    s.run(1000);
    p.events.onError({data: 153});
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(s.writes.length, 2);
    assert.equal(s.writes[0].payload.event, "play");
    assert.equal(s.writes[1].payload.event, "pause");
    assert.equal(s.writes[1].payload.view_id, 8);
    assert.equal(s.writes[1].payload.currenttime, 20);
    assert.equal(s.writes[1].payload.key, "a".repeat(88));
    s.context.supervideoRetryYoutube();
    s.context.supervideoRetryYoutube();
    assert.equal(s.players.length, 2);
    assert.equal(s.players[1].config.playerVars.start, 20);
    p.events.onError({data: 100});
    assert.equal(s.context.supervideoYoutubeError, "");
    s.context.ionViewWillLeave();
    assert.equal(s.timers.size, 0);
});

test("network error permits retry and late callbacks cannot revive an inactive player", () => {
    const s = setup(false);
    s.scripts[0].fire("error");
    assert.equal(s.context.supervideoYoutubeError, "plugin.mod_supervideo.mobile_youtubeloaderror");
    assert.equal(s.context.supervideoYoutubeRetry, true);
    s.context.supervideoRetryYoutube();
    assert.equal(s.scripts.length, 2);
    s.context.ionViewWillLeave();
    s.context.window.YT = s.yt;
    s.run(100);
    assert.equal(s.players.length, 0);
    assert.equal(s.timers.size, 0);
});

test("API readiness creates one player and timeout is recoverable", () => {
    const s = setup(false);
    s.context.window.YT = s.yt;
    s.run(100);
    s.run(100);
    assert.equal(s.players.length, 1);
    s.run(15000);
    assert.equal(s.context.supervideoYoutubeError, "plugin.mod_supervideo.mobile_youtubeloaderror");
    assert.equal(s.players[0].destroyed, true);
});

test("normal playback saves progress and stops timers on navigation", async() => {
    const s = setup();
    const p = s.players[0];
    p.events.onReady();
    p.events.onStateChange({data: 1});
    s.run(1000);
    s.run(5000);
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(s.writes[0].name, "mod_supervideo_progress_save_mobile");
    p.time = 30;
    p.events.onStateChange({data: 2});
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(s.writes.at(-1).payload.currenttime, 30);
    s.context.ionViewWillLeave();
    assert.equal(s.timers.size, 0);
});

test("HTML5 provider dispatch is cancelled when activity is left before the view binds", () => {
    const s = setup();
    s.context.supervideoPlaybackLoaded({content: {type: "file"}, config: {datamap: ""}});
    s.context.ionViewWillLeave();
    s.run(0);
    s.run(100);
    assert.equal(s.players.length, 1);
    assert.equal(s.timers.size, 0);
});

test("YouTube buffering flushes the last observed position even when a seek jumps forward", async() => {
    const s = setup();
    const p = s.players[0];
    p.events.onReady();
    p.events.onStateChange({data: 1});
    s.run(1000);
    await new Promise(resolve => setImmediate(resolve));
    p.time = 80;
    p.events.onStateChange({data: 3});
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(s.writes.at(-1).payload.event, "pause");
    assert.equal(s.writes.at(-1).payload.currenttime, 20);
    p.events.onStateChange({data: 1});
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(s.writes.at(-1).payload.event, "play");
    assert.equal(s.writes.at(-1).payload.currenttime, 80);
    s.context.ionViewWillLeave();
});

test("a delayed write remains bound to the original Moodle site", async() => {
    const s = setup();
    const p = s.players[0];
    p.events.onStateChange({data: 1});
    s.setSite("other-site");
    await new Promise(resolve => setImmediate(resolve));
    assert.deepEqual(s.sites, ["site"]);
    s.context.ionViewWillLeave();
    await new Promise(resolve => setImmediate(resolve));
    assert.ok(s.sites.every(site => site === "site"));
});

test("reentering the activity requests a fresh session without reusing batch numbers", async() => {
    const s = setup();
    s.players[0].events.onStateChange({data: 1});
    await new Promise(resolve => setImmediate(resolve));
    s.context.ionViewWillLeave();
    assert.equal(s.context.supervideoData, null);
    const previousKey = s.writes[0].payload.key;
    s.context.ionViewDidEnter();
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(s.reads.length, 1);
    assert.equal(s.reads[0].name, "mod_supervideo_get_playback_data");
    assert.equal(s.reads[0].presets.getFromCache, false);
    s.run(0);
    assert.equal(s.players.length, 2);
    s.players[1].events.onStateChange({data: 1});
    await new Promise(resolve => setImmediate(resolve));
    assert.notEqual(s.writes.at(-1).payload.key, previousKey);
    assert.equal(s.writes.at(-1).payload.batchid, "b".repeat(24) + "00000001");
    s.context.ionViewWillUnload();
});

test("late iframe polling cannot attach an old listener to the new activity", async() => {
    const s = setup();
    const config = {viewid: 40, currenttime: 0, datamap: "", progresskey: "c".repeat(88), progressinterval: 5};
    s.context.supervideoPlaybackLoaded({content: {type: "pandavideo", trustedorigin: "https://player.example"}, config});
    s.run(0);
    assert.ok(s.timers.size > 0);
    const iframe = {contentWindow: {postMessage() {}}};
    s.setIframe(iframe);
    s.context.supervideoPlaybackLoaded({
        content: {type: "embed", trustedorigin: "https://embed.example"},
        config: {...config, viewid: 41, progresskey: "d".repeat(88)}
    });
    s.run(0);
    s.run(100);
    const receive = s.messages.get("message");
    receive({source: iframe.contentWindow, origin: "https://player.example",
        data: {message: "panda_play", currentTime: 0, duration: 60}});
    receive({source: iframe.contentWindow, origin: "https://embed.example",
        data: {origem: "supervideo-embed", name: "play", currentTime: 0, duration: 60}});
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(s.writes.length, 1);
    assert.equal(s.writes[0].payload.view_id, 41);
    assert.equal(s.writes[0].payload.key, "d".repeat(88));
    s.context.ionViewWillLeave();
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(s.messages.size, 0);
    assert.equal(s.timers.size, 0);
});

test("Google Drive does not create synthetic progress in the App", async() => {
    const s = setup();
    s.context.supervideoPlaybackLoaded({content: {type: "drive"}, config: {
        viewid: 88, datamap: "", progresskey: "b".repeat(88), progressinterval: 5
    }});
    s.run(0);
    s.run(5000);
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(s.writes.length, 0);
    s.context.ionViewWillLeave();
});


test("mobile native media restores resume once and removes handlers on navigation", async() => {
    const s = setup();
    const listeners = new Map();
    const m = {
        currentTime: 0, duration: 60, paused: true, seeking: false, ended: false, readyState: 2,
        playbackRate: 1,
        addEventListener: (name, callback) => listeners.set(name, callback),
        removeEventListener: name => listeners.delete(name),
        pause() { this.paused = true; }
    };
    s.setMedia(m);
    s.context.supervideoPlaybackLoaded({content: {type: "file", isaudio: true},
        config: {viewid: 70, currenttime: 10, datamap: "", progresskey: "c".repeat(88), progressinterval: 5}});
    s.run(0);
    assert.equal(m.currentTime, 10);
    m.paused = false;
    listeners.get("playing")();
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(s.writes[0].payload.currenttime, 10);
    assert.equal(s.writes[0].payload.event, "play");
    s.context.ionViewWillLeave();
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(s.writes.at(-1).payload.event, "pause");
    assert.equal(listeners.size, 0);
    assert.equal(m.paused, true);
});

test("mobile Panda validates the iframe source and sends progress only for the activity key", async() => {
    const s = setup();
    const commands = [];
    const iframe = {contentWindow: {postMessage: (data, origin) => commands.push({data, origin})}};
    s.setIframe(iframe);
    s.context.supervideoPlaybackLoaded({content: {type: "pandavideo", trustedorigin: "https://player.example"},
        config: {viewid: 71, currenttime: 15, datamap: "", progresskey: "c".repeat(88), progressinterval: 5}});
    s.run(0);
    const receive = s.messages.get("message");
    const send = (data, origin = "https://player.example", source = iframe.contentWindow) =>
        receive({source, origin, data});
    send({message: "panda_ready"}, "https://wrong.example");
    send({message: "panda_ready"});
    send({message: "panda_allData", playerData: {duration: 60}});
    assert.equal(commands.length, 1);
    assert.equal(commands[0].data.parameter, 15);
    send({message: "panda_play", currentTime: 15}, "https://wrong.example");
    send({message: "panda_play", currentTime: 15}, "https://player.example", {});
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(s.writes.length, 0);
    send({message: "panda_play", currentTime: 15});
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(s.writes[0].payload.key, "c".repeat(88));
    assert.equal(s.writes[0].payload.view_id, 71);
    s.context.ionViewWillLeave();
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(s.writes.at(-1).payload.event, "pause");
});
