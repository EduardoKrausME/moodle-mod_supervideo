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
 * Collect contiguous watched segments and send cumulative batches with a scoped server key.
 * @module mod_supervideo/progress_batcher
 * @copyright 2026 Eduardo Kraus
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define([], function() {
    /**
     * Create an isolated progress tracker.
     * @param {Object} config Initial data and transport.
     * @returns {Object} Tracker.
     */
    function create(config) {
        const map = Object.assign({}, config.map || {});
        const interval = 1000 * (Number(config.interval) || 10);
        let last = null;
        let runStart = null;
        let latest = null;
        let timer = null;
        let retry = null;
        let busy = false;
        let closed = false;
        let playing = false;
        let sequence = 0;
        // The server chooses the instance ID; a client cannot invent a new replay namespace.
        const instance = typeof config.key === "string" && /^[a-f0-9]{88}$/.test(config.key) ? config.key.slice(0, 24) : "";
        const queue = [];

        function drain() {
            if (busy || !queue.length || !instance) {
                return;
            }
            busy = true;
            const payload = queue[0];
            Promise.resolve().then(() => config.send(payload)).then(result => {
                if (!result || !result.success) {
                    throw new Error("Progress was not acknowledged.");
                }
                Object.assign(map, JSON.parse(result.map || "{}"));
                queue.shift();
                busy = false;
                if (config.confirm) {
                    config.confirm(result, payload);
                }
                drain();
            }).catch(error => {
                busy = false;
                if (closed) {
                    queue.length = 0;
                } else if (retry === null) {
                    retry = setTimeout(() => {
                        retry = null;
                        drain();
                    }, Math.min(interval, 5000));
                }
                if (config.error) {
                    config.error(error);
                }
            });
        }

        function flush(event) {
            if (timer !== null) {
                clearTimeout(timer);
                timer = null;
            }
            if (!latest || !instance || sequence >= 0xffffffff) {
                return;
            }
            const payload = Object.assign({}, latest, {
                view_id: config.viewid,
                key: config.key,
                batchid: instance + (++sequence).toString(16).padStart(8, "0"),
                event: event,
                map: JSON.stringify(map)
            });
            // Replace only unsent periodic updates; preserve the order of lifecycle events.
            if (event === "progress" && queue.length > (busy ? 1 : 0) &&
                    queue[queue.length - 1].event === "progress") {
                queue[queue.length - 1] = payload;
            } else {
                queue.push(payload);
            }
            drain();
        }

        function discontinuity(time) {
            last = null;
            runStart = Number.isFinite(time) ? time : null;
        }

        function observe(time, duration, event = "progress", rate = 1) {
            time = Number(time);
            duration = Number(duration);
            rate = Number(rate) || 1;
            if (closed || !Number.isFinite(duration) || duration < 1 || !Number.isFinite(time)) {
                return;
            }
            const whole = Math.floor(duration);
            const length = Math.min(100, whole);
            const position = Math.min(whole, Math.max(0, time));
            const now = Date.now();
            const rateChanged = last !== null && last.rate !== rate;
            const implicitPlay = event === "progress" && !playing;
            if (event === "play" || implicitPlay) {
                runStart = implicitPlay && position <= rate ? 0 : position;
                last = {time: runStart, at: now, rate: rate};
                playing = true;
            }
            if (playing && event !== "play") {
                const elapsed = last ? Math.max(0, (now - last.at) / 1000) : 0;
                const delta = last ? position - last.time : 0;
                // A seek or an unobserved gap never fills intervening buckets.
                if ((last && (delta < 0 || delta > elapsed * Math.max(rate, last.rate) + (implicitPlay ? rate : 0.6) ||
                        elapsed > 5)) || (!last && runStart === null)) {
                    runStart = position;
                }
                if (runStart === null) {
                    runStart = position;
                }
                for (let i = 1; i <= length; i++) {
                    const start = (i - 1) * whole / length;
                    const end = i * whole / length;
                    if (start + 0.05 >= runStart && end <= position + 0.001) {
                        map[i] = 1;
                    }
                }
            }
            last = {time: position, at: now, rate: rate};
            const count = Array.from({length}, (_, i) => map[i + 1] ? 1 : 0).reduce((a, b) => a + b, 0);
            latest = {currenttime: Math.floor(position), duration: whole, percent: Math.floor(count * 100 / length), rate: rate};
            if (config.change) {
                config.change(map, latest.percent, latest.currenttime, whole);
            }
            if (event === "play" || implicitPlay) {
                flush("play");
                timer = setTimeout(() => {
                    timer = null;
                    if (playing) {
                        flush("progress");
                    }
                }, interval);
            } else if (event === "pause" || event === "ended") {
                flush(event);
                playing = false;
                discontinuity();
            } else if (rateChanged) {
                flush("progress");
            } else if (timer === null) {
                timer = setTimeout(() => {
                    timer = null;
                    flush("progress");
                }, interval);
            }
        }

        function close() {
            if (playing) {
                flush("pause");
            }
            closed = true;
            if (timer !== null) {
                clearTimeout(timer);
            }
            if (retry !== null) {
                clearTimeout(retry);
            }
        }

        return {observe, discontinuity, close};
    }
    return {create};
});
