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
 * Batch progress regression coverage.
 * @package mod_supervideo
 * @copyright 2026 Eduardo Kraus
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
const {test} = require("node:test");
const assert = require("node:assert/strict");
const vm = require("node:vm");
const {webcrypto} = require("node:crypto");
const {readAmd} = require("./amd_asset");
const source = readAmd("progress_batcher");

function setup(interval = 10, rejectFirst = false, issuedKey = "a".repeat(88), options = {}) {
    let now = 0;
    let id = 0;
    const timers = new Map();
    const writes = [];
    const map = {};
    const changes = [];
    let api;
    const context = {
        define: (_, factory) => { api = factory(); },
        Date: {now: () => now},
        crypto: webcrypto,
        setTimeout: (fn, ms) => { timers.set(++id, {fn, at: now + ms}); return id; },
        clearTimeout: key => timers.delete(key)
    };
    vm.runInNewContext(source, context);
    const tracker = api.create({
        key: issuedKey, viewid: 8, interval, ...options.config,
        change: (map, percent, time, duration) => changes.push({map: JSON.parse(JSON.stringify(map)), percent, time, duration}),
        send: async payload => {
            writes.push(payload);
            if ((rejectFirst === true && writes.length === 1) ||
                    (typeof rejectFirst === "function" && rejectFirst(payload, writes.length))) {
                throw new Error("Temporary failure");
            }
            if (options.response) {
                return options.response(payload, writes.length);
            }
            Object.assign(map, JSON.parse(payload.map));
            return {success: true, map: JSON.stringify(map), percent: payload.percent};
        }
    });
    async function settle() { await new Promise(resolve => setImmediate(resolve)); }
    async function advance(ms) {
        now += ms;
        for (const [key, value] of [...timers]) {
            if (value.at <= now) {
                timers.delete(key);
                value.fn();
            }
        }
        await settle();
    }
    return {tracker, writes, map, changes, advance, settle};
}

for (const duration of [72, 80, 100, 101, 600]) {
    test("full viewing records every segment of a " + duration + " second video", async() => {
        const s = setup();
        s.tracker.observe(0, duration, "play");
        await s.settle();
        for (let t = .75; t < duration; t += .75) {
            await s.advance(750);
            s.tracker.observe(t, duration);
        }
        await s.advance(750);
        s.tracker.observe(duration, duration, "ended");
        await s.settle();
        assert.equal(Object.keys(s.map).length, Math.min(duration, 100));
        assert.equal(s.writes.at(-1).percent, 100);
        assert.equal(s.writes.at(-1).event, "ended");
        assert.ok(s.writes.length < duration / 2);
        assert.equal(s.writes[0].event, "play");
        assert.ok(s.writes.every(p => p.key === "a".repeat(88) && /^[a-f0-9]{32}$/.test(p.batchid)));
        assert.equal(new Set(s.writes.map(p => p.batchid)).size, s.writes.length);
    });
}

test("seeking leaves the jumped interval unmarked and pause/play flush immediately", async() => {
    const s = setup(15);
    s.tracker.observe(0, 80, "play");
    await s.settle();
    for (let t = 1; t <= 10; t++) {
        await s.advance(1000);
        s.tracker.observe(t, 80);
    }
    s.tracker.discontinuity(40);
    for (let t = 41; t <= 50; t++) {
        await s.advance(1000);
        s.tracker.observe(t, 80);
    }
    s.tracker.observe(50, 80, "pause");
    await s.settle();
    assert.equal(s.writes.at(-1).event, "pause");
    assert.equal(Object.keys(s.map).length, 20);
    assert.equal(s.map[11], undefined);
    assert.equal(s.map[40], undefined);
    assert.equal(s.map[41], 1);
    s.tracker.observe(50, 80, "play");
    await s.settle();
    assert.equal(s.writes.at(-1).event, "play");
    s.tracker.close();
});

test("allowed 2x playback collects all segments", async() => {
    const s = setup();
    s.tracker.observe(0, 72, "play", 2);
    await s.settle();
    for (let t = 2; t <= 72; t += 2) {
        await s.advance(1000);
        s.tracker.observe(t, 72, t === 72 ? "ended" : "progress", 2);
    }
    await s.settle();
    assert.equal(s.writes.at(-1).percent, 100);
});

test("retry reuses the exact batch id and preserves subsequent observations", async() => {
    const s = setup(5, true);
    s.tracker.observe(0, 10, "play");
    await s.settle();
    for (let time = 1; time <= 5; time++) {
        await s.advance(1000);
        s.tracker.observe(time, 10);
    }
    await s.settle();
    assert.equal(s.writes[0].batchid, s.writes[1].batchid);
    s.tracker.observe(5, 10, "pause");
    await s.settle();
    assert.equal(s.writes.at(-1).event, "pause");
    assert.equal(Object.keys(s.map).length, 5);
});

test("server-issued key scopes monotonically increasing batch identifiers", async() => {
    const key = "1234567890abcdef12345678" + "b".repeat(64);
    const s = setup(5, false, key);
    s.tracker.observe(0, 10, "play");
    await s.settle();
    await s.advance(1000);
    s.tracker.observe(1, 10, "pause");
    await s.settle();
    assert.equal(s.writes[0].batchid, key.slice(0, 24) + "00000001");
    assert.equal(s.writes[1].batchid, key.slice(0, 24) + "00000002");
    assert.equal(s.writes[0].key, key);
});

test("old unscoped keys do not send progress", async() => {
    const s = setup(5, false, "a".repeat(64));
    s.tracker.observe(0, 10, "play");
    await s.settle();
    await s.advance(1000);
    s.tracker.observe(1, 10, "pause");
    await s.settle();
    assert.equal(s.writes.length, 0);
});


test("a failed periodic batch keeps its original ID even when newer observations arrive", async() => {
    const s = setup(5, (payload, count) => payload.event === "progress" && count === 2);
    s.tracker.observe(0, 60, "play");
    await s.settle();
    for (let time = 1; time <= 6; time++) {
        await s.advance(1000);
        s.tracker.observe(time, 60);
    }
    assert.equal(s.writes[1].event, "progress");
    const original = s.writes[1].batchid;
    s.tracker.observe(6, 60, "pause");
    assert.equal(s.writes.length, 2);
    await s.advance(5000);
    assert.equal(s.writes[2].batchid, original);
    assert.equal(s.writes.at(-1).event, "pause");
});

test("closing an activity preserves pending batches through a bounded retry", async() => {
    const s = setup(5, true);
    s.tracker.observe(0, 60, "play");
    await s.settle();
    await s.advance(1000);
    s.tracker.observe(1, 60);
    s.tracker.close();
    await s.advance(5000);
    assert.equal(s.writes[0].batchid, s.writes[1].batchid);
    assert.equal(s.writes.at(-1).event, "pause");
    assert.equal(JSON.parse(s.writes.at(-1).map)[1], 1);
});

test("BFCache suspension keeps a session usable when the page is restored", async() => {
    const s = setup(5);
    s.tracker.observe(0, 60, "play");
    await s.settle();
    await s.advance(1000);
    s.tracker.observe(1, 60);
    s.tracker.suspend();
    await s.settle();
    assert.equal(s.writes.at(-1).event, "pause");
    await s.advance(8000);
    s.tracker.observe(2, 60);
    await s.settle();
    assert.equal(s.writes.at(-1).event, "play");
    assert.equal(s.writes.at(-1).batchid.slice(24), "00000003");
});

test("only confirmed coverage is displayed, without dropping unacknowledged candidate segments", async() => {
    const s = setup(5, false, undefined, {response: (payload, count) => ({
        success: true, duration: 10, percent: count < 2 ? 0 : 10, map: count < 2 ? "{}" : '{"1":1}'
    })});
    s.tracker.observe(0, 10, "play");
    await s.settle();
    await s.advance(1000);
    s.tracker.observe(1, 10);
    await s.advance(1000);
    s.tracker.observe(2, 10);
    assert.equal(s.changes.at(-1).percent, 0);
    assert.deepEqual(s.changes.at(-1).map, {});
    s.tracker.observe(2, 10, "pause");
    await s.settle();
    assert.deepEqual(s.changes.at(-1).map, {"1": 1});
    assert.equal(s.changes.at(-1).percent, 10);
    s.tracker.observe(2, 10, "play");
    await s.settle();
    assert.equal(JSON.parse(s.writes.at(-1).map)[2], 1);
    s.tracker.close();
});

test("legacy sparse arrays preserve the stored percent but do not invent watched segments", async() => {
    const s = setup(5, false, undefined, {config: {
        map: {0: 1, 1: true, 2: "1", 3: 0, 5: "false", 73: 1, "-1": 1, "01": 1},
        duration: 72, percent: 66
    }});
    s.tracker.observe(20, 72, "play");
    assert.equal(s.changes.at(-1).percent, 66);
    assert.deepEqual(s.changes.at(-1).map, {"1": 1, "2": 1});
    await s.settle();
    assert.deepEqual(JSON.parse(s.writes[0].map), {"1": 1, "2": 1});
    s.tracker.close();
});

test("provider rounding preserves pinned duration rather than changing the map denominator", async() => {
    const s = setup(5, false, undefined, {config: {duration: 72, percent: 0}});
    s.tracker.observe(0, 71, "play");
    await s.settle();
    await s.advance(1000);
    s.tracker.observe(1, 71, "pause");
    await s.settle();
    assert.equal(s.writes.at(-1).duration, 72);
    assert.equal(JSON.parse(s.writes.at(-1).map)[1], 1);
    s.tracker.observe(12, 20, "play");
    await s.settle();
    assert.equal(s.writes.length, 2);
});

test("acknowledged duration from another tab rebases pending segments conservatively", async() => {
    const s = setup(5, false, undefined, {response: (payload, count) => ({
        success: true, duration: 71, percent: 0, map: "{}"
    })});
    s.tracker.observe(0, 72, "play");
    s.tracker.observe(1, 72, "progress", 1, 1000);
    await s.settle();
    assert.equal(s.changes.at(-1).duration, 71);
    s.tracker.observe(1, 72, "pause", 1, 1000);
    await s.settle();
    assert.equal(s.writes.at(-1).duration, 71);
    assert.deepEqual(JSON.parse(s.writes.at(-1).map), {});
});

test("partial segments survive pauses and buffering without losing the final second", async() => {
    const s = setup(10);
    s.tracker.observe(0, 72, "play");
    await s.settle();
    for (let second = 0; second < 72; second++) {
        await s.advance(400);
        s.tracker.observe(second + 0.4, 72, "pause");
        await s.settle();
        await s.advance(1000);
        s.tracker.observe(second + 0.4, 72, "play");
        await s.settle();
        await s.advance(600);
        s.tracker.observe(second + 1, 72, second === 71 ? "ended" : "progress");
    }
    await s.settle();
    assert.equal(s.writes.at(-1).percent, 100);
    assert.equal(Object.keys(s.map).length, 72);
});

test("a fractional seek leaves a gap until that fraction is actually played", async() => {
    const s = setup();
    s.tracker.observe(0, 5, "play");
    await s.settle();
    await s.advance(400);
    s.tracker.observe(0.4, 5, "pause");
    s.tracker.discontinuity(0.7);
    s.tracker.observe(0.7, 5, "play");
    await s.settle();
    await s.advance(1300);
    s.tracker.observe(2, 5, "pause");
    await s.settle();
    assert.equal(s.map[1], undefined);
    assert.equal(s.map[2], 1);
    s.tracker.observe(0.4, 5, "play");
    await s.settle();
    await s.advance(300);
    s.tracker.observe(0.7, 5, "pause");
    await s.settle();
    assert.equal(s.map[1], 1);
});

test("an explicit discontinuity cannot bridge a long unobserved gap", async() => {
    const s = setup();
    s.tracker.observe(0, 72, "play");
    await s.settle();
    s.tracker.discontinuity(30);
    await s.advance(8000);
    s.tracker.observe(40, 72, "pause");
    await s.settle();
    assert.equal(Object.keys(s.map).length, 0);
});

for (const interval of [5, 10, 15, 20, 30, 60]) {
    test("a continuous 72-second viewing uses bounded requests at interval " + interval, async() => {
        const s = setup(interval);
        s.tracker.observe(0, 72, "play");
        await s.settle();
        for (let time = 0.25; time <= 72; time += 0.25) {
            await s.advance(250);
            s.tracker.observe(time, 72, time === 72 ? "ended" : "progress");
        }
        await s.settle();
        assert.equal(s.writes.at(-1).percent, 100);
        assert.ok(s.writes.length <= Math.ceil(72 / interval) + 2);
    });
}
