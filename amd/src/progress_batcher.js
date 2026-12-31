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
    // Preserve one-based positions from both historical JSON arrays and sparse objects.
    function normalizeMap(input, length = 100) {
        const map = {};
        Object.entries(input && typeof input === "object" ? input : {}).forEach(([key, value]) => {
            if (/^[1-9]\d*$/.test(key) && Number(key) <= length && (value === 1 || value === true || value === "1")) {
                map[key] = 1;
            }
        });
        return map;
    }

    function mapPercent(map, duration) {
        const length = Math.min(100, duration);
        return length > 0 ? Math.floor(Object.keys(normalizeMap(map, length)).length * 100 / length) : 0;
    }

    function rebaseMap(map, from, to) {
        const oldLength = Math.min(100, from);
        const newLength = Math.min(100, to);
        const result = {};
        if (oldLength && newLength) {
            for (let i = 1; i <= newLength; i++) {
                const first = Math.floor((i - 1) * oldLength / newLength) + 1;
                const last = Math.ceil(i * oldLength / newLength);
                let covered = true;
                for (let j = first; j <= last; j++) {
                    covered = covered && map[j] === 1;
                }
                if (covered) {
                    result[i] = 1;
                }
            }
        }
        return result;
    }

    /**
     * Create an isolated progress tracker.
     * @param {Object} config Initial data and transport.
     * @returns {Object} Tracker.
     */
    function create(config) {
        let canonical = Math.max(0, Math.floor(Number(config.duration) || 0));
        let map = normalizeMap(config.map, canonical ? Math.min(100, canonical) : 100);
        let confirmed = Object.assign({}, map);
        let confirmedPercent = config.percent == null ? mapPercent(confirmed, canonical) :
            Math.max(0, Math.min(100, Number(config.percent) || 0));
        let durationError = false;
        const interval = 1000 * (Number(config.interval) || 10);
        let last = null;
        let runStart = null;
        let mediaDuration = canonical;
        // Keep partial coverage across pauses and seeks without joining unplayed gaps.
        const partial = new Map();
        let latest = null;
        let timer = null;
        let retry = null;
        let busy = false;
        let closed = false;
        let playing = false;
        let sequence = 0;
        let attempted = null;
        let closeFailures = 0;
        // The server chooses the instance ID; a client cannot invent a new replay namespace.
        const instance = typeof config.key === "string" && /^[a-f0-9]{88}$/.test(config.key) ? config.key.slice(0, 24) : "";
        const queue = [];

        function notify() {
            if (config.change && latest) {
                config.change(Object.assign({}, confirmed), confirmedPercent, latest.currenttime, latest.duration);
            }
        }

        function drain() {
            if (busy || retry !== null || !queue.length || !instance) {
                return;
            }
            busy = true;
            const payload = queue[0];
            attempted = payload;
            Promise.resolve().then(() => config.send(payload)).then(result => {
                if (!result || !result.success) {
                    throw new Error("Progress was not acknowledged.");
                }
                const acknowledged = Math.floor(Number(result.duration) || canonical);
                if (acknowledged > 0 && canonical !== acknowledged) {
                    const previous = canonical;
                    map = rebaseMap(map, previous, acknowledged);
                    // Partial ranges use the old timeline; only complete buckets survive rebasing.
                    partial.clear();
                    if (latest && previous) {
                        latest.currenttime = Math.floor(latest.currenttime * acknowledged / previous);
                        latest.duration = acknowledged;
                        if (last) {
                            last.time *= acknowledged / previous;
                        }
                        if (runStart !== null) {
                            runStart *= acknowledged / previous;
                        }
                    }
                    canonical = acknowledged;
                }
                confirmed = normalizeMap(JSON.parse(result.map || "{}"), Math.min(100, canonical));
                confirmedPercent = result.percent == null ? mapPercent(confirmed, canonical) :
                    Math.max(0, Math.min(100, Number(result.percent) || 0));
                Object.assign(map, confirmed);
                Object.keys(confirmed).forEach(key => partial.delete(Number(key)));
                if (latest) {
                    latest.percent = mapPercent(map, canonical);
                }
                queue.shift();
                attempted = null;
                closeFailures = 0;
                busy = false;
                notify();
                if (config.confirm) {
                    config.confirm(result, payload);
                }
                drain();
            }).catch(error => {
                busy = false;
                if (closed && ++closeFailures > 3) {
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
            if (event === "progress" && queue.length > (attempted === queue[0] ? 1 : 0) &&
                    queue[queue.length - 1].event === "progress") {
                queue[queue.length - 1] = payload;
            } else {
                queue.push(payload);
            }
            drain();
        }

        function discontinuity(time) {
            const position = Number.isFinite(time) && mediaDuration > 0 ?
                Math.min(canonical, Math.max(0, time * canonical / mediaDuration)) : null;
            runStart = position;
            last = position === null ? null : {time: position, at: Date.now(), rate: latest ? latest.rate : 1};
        }

        /**
         * Record only observed ranges, combining touching fragments of the same bucket.
         * Bound the number of disjoint fragments to avoid unbounded growth after repeated seeks.
         * @param {number} index Segment index.
         * @param {number} start Segment start.
         * @param {number} end Segment end.
         * @param {number} from Observed start.
         * @param {number} to Observed end.
         */
        function cover(index, start, end, from, to) {
            if (map[index] || to <= start || from >= end || to <= from) {
                return;
            }
            const ranges = partial.get(index) || [];
            ranges.push([Math.max(start, from), Math.min(end, to)]);
            ranges.sort((a, b) => a[0] - b[0]);
            const merged = [];
            for (const range of ranges) {
                const previous = merged[merged.length - 1];
                if (previous && range[0] <= previous[1] + 0.001) {
                    previous[1] = Math.max(previous[1], range[1]);
                } else {
                    merged.push(range);
                }
            }
            if (merged[0][0] <= start + 0.05 && merged[0][1] >= end - 0.001) {
                map[index] = 1;
                partial.delete(index);
            } else {
                // Keep the earliest ranges. Dropping coverage is conservative.
                partial.set(index, merged.slice(0, 8));
            }
        }

        function observe(time, duration, event = "progress", rate = 1, observedAt = Date.now()) {
            time = Number(time);
            duration = Number(duration);
            rate = Number(rate) || 1;
            if (closed || !Number.isFinite(duration) || duration < 1 || !Number.isFinite(time)) {
                return;
            }
            const reported = Math.floor(duration);
            if (!canonical) {
                canonical = reported;
                map = normalizeMap(map, Math.min(100, canonical));
                confirmed = normalizeMap(confirmed, Math.min(100, canonical));
                if (config.percent == null) {
                    confirmedPercent = mapPercent(confirmed, canonical);
                }
            }
            if (Math.abs(reported - canonical) > 1) {
                suspend();
                if (!durationError && config.error) {
                    config.error(new Error("The reported video duration has changed. Reload the activity."));
                }
                durationError = true;
                return;
            }
            durationError = false;
            mediaDuration = duration;
            const whole = canonical;
            const length = Math.min(100, whole);
            const position = Math.min(whole, Math.max(0, time * whole / duration));
            const now = Number.isFinite(observedAt) ? Math.max(last ? last.at : 0, observedAt) : Date.now();
            const rateChanged = last !== null && last.rate !== rate;
            const implicitPlay = event === "progress" && !playing;
            if (event === "play" && playing) {
                return;
            }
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
                    cover(i, start, end, runStart, position);
                }
            }
            last = {time: position, at: now, rate: rate};
            latest = {currenttime: Math.floor(position), duration: whole, percent: mapPercent(map, whole), rate: rate};
            notify();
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

        function suspend() {
            if (playing) {
                flush("pause");
                playing = false;
                discontinuity();
            }
        }

        function close() {
            suspend();
            closed = true;
            if (timer !== null) {
                clearTimeout(timer);
            }
            // Keep the original in-flight/retry batch alive during SPA navigation.
            // A closed tracker makes at most three additional retries after a failure.
            drain();
        }

        return {observe, discontinuity, suspend, close};
    }
    /**
     * Restore resume position once, when a finite duration is known, without a delayed second seek.
     *
     * @param {HTMLMediaElement} media Media.
     * @param {number} requested Saved position.
     * @returns {Function} Remove the pending listener.
     */
    function restorePosition(media, requested) {
        const time = Number(requested);
        function restore() {
            if (Number.isFinite(media.duration) && media.duration > 0) {
                media.removeEventListener("loadedmetadata", restore);
                if (time > 0 && time < media.duration && media.currentTime === 0) {
                    try {
                        media.currentTime = time;
                    } catch (error) {
                        // A non-seekable source may still be played from its actual position.
                    }
                }
            }
        }
        if (Number.isFinite(time) && time > 0) {
            media.addEventListener("loadedmetadata", restore);
            restore();
        }
        return () => media.removeEventListener("loadedmetadata", restore);
    }

    /**
     * Bind actual HTML media events (including HLS VOD) to a single tracker.
     * A seek, buffer or suppressed position must not be mistaken for played media.
     *
     * @param {HTMLMediaElement} media Native audio/video.
     * @param {Object} adapter Observation, discontinuity and eligibility callbacks.
     * @returns {Object} Disposable binding.
     */
    function bindMedia(media, adapter) {
        let playing = false;
        let waiting = false;
        let stopped = false;
        let ended = false;
        let last = null;

        function sample() {
            const time = Number(media.currentTime);
            const duration = Number(media.duration);
            if (!Number.isFinite(time) || !Number.isFinite(duration) || duration < 1 || time < 0 ||
                    (adapter.validPosition && !adapter.validPosition(time, duration))) {
                return null;
            }
            return {time, duration, rate: media.playbackRate || 1};
        }

        function allowed() {
            return !media.seeking && (!adapter.mayReport || adapter.mayReport());
        }

        function emit(position, event) {
            adapter.observe(position.time, position.duration, event, position.rate);
            last = position;
        }

        function finish(event, position) {
            if (stopped || ended) {
                return;
            }
            if (playing && last) {
                emit(position || last, event);
                playing = false;
                adapter.discontinuity();
            } else if (event === "ended" && last) {
                emit(last, event);
            }
            ended = event === "ended";
        }

        function suspend() {
            finish("pause");
            adapter.discontinuity();
        }

        function start() {
            if (stopped || media.paused || media.ended || waiting || !allowed()) {
                return;
            }
            const position = sample();
            if (position && !playing) {
                ended = false;
                playing = true;
                emit(position, "play");
            }
        }

        function progress() {
            if (stopped || media.paused || media.ended || waiting) {
                return;
            }
            const position = sample();
            if (!position || !allowed()) {
                suspend();
                return;
            }
            if (!playing) {
                start();
            } else {
                emit(position, "progress");
            }
        }

        function onPlaying() {
            waiting = false;
            start();
        }

        function onWaiting() {
            waiting = true;
            finish("pause", allowed() ? sample() : null);
        }

        function onSeeking() {
            suspend();
        }

        function onSeeked() {
            adapter.discontinuity(Number(media.currentTime));
            if (!waiting && !media.paused && !media.ended) {
                start();
            }
        }

        function onPause() {
            finish(media.ended ? "ended" : "pause", allowed() ? sample() : null);
        }

        function onEnded() {
            finish("ended", allowed() ? sample() : null);
        }

        const listeners = {
            play: start, playing: onPlaying, waiting: onWaiting, seeking: onSeeking, seeked: onSeeked,
            timeupdate: progress, ratechange: progress, pause: onPause, ended: onEnded,
            error: suspend, emptied: suspend
        };
        Object.keys(listeners).forEach(event => media.addEventListener(event, listeners[event]));
        // Autoplay may already have begun before the App has bound the media element.
        if (!media.paused && media.readyState >= 2) {
            start();
        }
        return {
            suspend: suspend,
            stop: function() {
                if (!stopped) {
                    suspend();
                    stopped = true;
                    Object.keys(listeners).forEach(event => media.removeEventListener(event, listeners[event]));
                }
            }
        };
    }

    /**
     * Normalise playback messages without treating a paused seek as playback.
     * Providers with no play event may start from real movement before the first lifecycle event.
     *
     * @param {Object} adapter Tracker callbacks.
     * @returns {Object} Provider event adapter.
     */
    function messageEvents(adapter) {
        let playing = false;
        let lifecycle = false;
        let ended = false;
        let seeking = false;
        let last = null;
        let candidate = null;
        let rate = 1;

        function finish(event = "pause", position = null) {
            if (last && !ended && (playing || event === "ended")) {
                const sample = playing && position ? position : last;
                adapter.observe(sample.time, sample.duration, event, rate);
            }
            playing = false;
            ended = ended || event === "ended";
            candidate = null;
            adapter.discontinuity();
        }

        function receive(time, duration, event, reportedRate, allowed = true, observedAt = Date.now()) {
            const speed = Number(reportedRate);
            if (Number.isFinite(speed) && speed > 0 && speed <= 4) {
                rate = speed;
            }
            if (event === "ratechange") {
                return;
            }
            if (event === "seeking" || event === "seeked") {
                const resume = playing;
                // Flush only the last known position, never the seek destination.
                if (event === "seeking") {
                    seeking = true;
                    finish();
                    playing = resume;
                    last = null;
                } else {
                    seeking = false;
                    const t = Number(time);
                    const d = Number(duration);
                    adapter.discontinuity(t);
                    if (resume && allowed && time !== null && time !== "" &&
                            Number.isFinite(t) && Number.isFinite(d) && d >= 1 && t >= 0 && t <= d) {
                        adapter.observe(t, d, "play", rate, observedAt);
                        last = {time: t, duration: d};
                    }
                }
                candidate = null;
                return;
            }
            const t = Number(time);
            const d = Number(duration);
            const position = Number.isFinite(t) && time !== null && time !== "" &&
                Number.isFinite(d) && d >= 1 && t >= 0 && t <= d + 1 ? {time: Math.min(t, d), duration: d} : null;
            if (event === "pause" || event === "ended") {
                lifecycle = true;
                finish(event, allowed && !seeking ? position : null);
                return;
            }
            if (event === "play") {
                lifecycle = true;
                ended = false;
                if (!playing) {
                    last = null;
                }
                playing = true;
            }
            if ((event !== "play" && event !== "progress") || !position || seeking || !allowed) {
                return;
            }
            if (!playing && !lifecycle && event === "progress") {
                const now = observedAt;
                if (!candidate || position.time <= candidate.time || now <= candidate.at ||
                        position.time - candidate.time > (now - candidate.at) / 1000 * rate + 0.6 ||
                        now - candidate.at > 5000) {
                    candidate = {time: position.time, at: now};
                    return;
                }
                playing = true;
            }
            if (!playing) {
                return;
            }
            adapter.observe(position.time, position.duration, last ? "progress" : "play", rate, observedAt);
            last = position;
        }

        return {receive: receive, stop: () => finish(), reset: () => {
            const resume = playing;
            finish();
            playing = resume;
            last = null;
            seeking = false;
        }};
    }

    /**
     * Vimeo emits timeupdate even on paused seeks and bufferload.
     * Only observe confirmed playback; dispose all provider callbacks together.
     *
     * @param {Object} player Vimeo Player.
     * @param {Object} adapter Tracker callbacks.
     * @param {Object} markers Marker controller.
     * @returns {Object} Provider binding.
     */
    function bindVimeo(player, adapter, markers) {
        const events = messageEvents(adapter);
        let active = true;
        let playing = false;
        let seeking = false;
        let buffering = false;
        let pending = null;
        function update(data, event, observedAt = Date.now()) {
            if (!active) {
                return;
            }
            const {seconds, duration} = data || {};
            if (Number.isFinite(seconds) && Number.isFinite(duration)) {
                markers.update(seconds, duration);
            }
            events.receive(seconds, duration, event, undefined,
                !buffering && !seeking && markers.mayReport(seconds, playing), observedAt);
        }

        const handlers = {
            play: data => {
                playing = true;
                update(data, "play");
            },
            playing: data => {
                if (active && !playing) {
                    playing = true;
                    update(data, "play");
                }
            },
            timeupdate: data => {
                if (!active) {
                    return;
                }
                if (playing && !seeking && !buffering) {
                    // Vimeo can emit timeupdate immediately before seeking. Hold one sample
                    // so that the seek event can discard the unplayed destination.
                    if (pending) {
                        update(pending.data, "progress", pending.at);
                    }
                    pending = {data, at: Date.now()};
                } else {
                    markers.update(data.seconds, data.duration);
                }
            },
            pause: data => {
                pending = null;
                playing = false;
                update(data, "pause");
            },
            ended: data => {
                pending = null;
                playing = false;
                update(data, "ended");
            },
            seeking: data => {
                pending = null;
                seeking = true;
                update(data, "seeking");
            },
            seeked: data => {
                pending = null;
                seeking = false;
                update(data, "seeked");
            },
            bufferstart: () => {
                pending = null;
                buffering = true;
                events.reset();
            },
            bufferend: () => { buffering = false; },
            playbackratechange: data => {
                if (pending && playing && !seeking && !buffering) {
                    update(pending.data, "progress", pending.at);
                    pending = null;
                }
                events.receive(null, null, "ratechange", data.playbackRate);
            },
        };
        Object.keys(handlers).forEach(event => player.on(event, handlers[event]));
        if (player.getPlaybackRate) {
            Promise.resolve(player.getPlaybackRate()).then(rate => {
                if (active) {
                    events.receive(null, null, "ratechange", rate);
                }
            }).catch(() => {});
        }
        return {
            seek: time => {
                pending = null;
                events.reset();
                return player.setCurrentTime(time);
            },
            stop: () => {
                if (active) {
                    active = false;
                    pending = null;
                    events.stop();
                    Object.keys(handlers).forEach(event => player.off(event, handlers[event]));
                }
            }
        };
    }

    /**
     * Translate Panda's documented event names and track readiness before seeking.
     *
     * @param {Object} adapter Tracker callbacks.
     * @param {Function} seek Authorised iframe command.
     * @param {number} resume Initial position.
     * @param {Object} markers Marker controller.
     * @returns {Object} Provider binding.
     */
    function bindPanda(adapter, seek, resume, markers) {
        const events = messageEvents(adapter);
        let duration = 0;
        let resumePending = Number(resume) > 0;
        function restore() {
            if (resumePending) {
                resumePending = false;
                events.reset();
                seek(Number(resume));
            }
        }
        function receive(data) {
            if (!data || typeof data !== "object") {
                return;
            }
            const playerData = data.playerData || {};
            const reportedDuration = Number(data.duration || playerData.duration);
            if (Number.isFinite(reportedDuration) && reportedDuration >= 1) {
                duration = reportedDuration;
            }
            const rate = data.playbackRate ?? data.speed ?? data.rate ?? playerData.playbackRate ?? playerData.speed;
            if (data.message === "panda_ready" || data.message === "panda_allData") {
                events.receive(null, null, "ratechange", rate);
                restore();
                return;
            }
            const names = {
                panda_play: "play", panda_pause: "pause", panda_ended: "ended",
                panda_timeupdate: "progress", panda_seeking: "seeking", panda_seeked: "seeked",
                panda_speed_update: "ratechange", panda_error: "pause"
            };
            const event = names[data.message];
            if (!event) {
                return;
            }
            const time = Number(data.currentTime);
            if (Number.isFinite(time) && duration > 0) {
                markers.update(time, duration);
            }
            events.receive(data.currentTime, duration, event, rate,
                markers.mayReport(time, event === "play" || event === "progress"));
        }
        return {receive, seek: time => {
            events.reset();
            return seek(time);
        }, stop: events.stop};
    }

    /**
     * Use a single timeline on both web and mobile for an OTTFlix sequence.
     * Only translate a clip-local position when its supplied duration identifies that clip.
     *
     * @param {Array|string} identifiers Provider descriptors.
     * @returns {Function} Normalize a message or reject an ambiguous item.
     */
    function ottflixTimeline(identifiers) {
        const items = (Array.isArray(identifiers) ? identifiers : [identifiers])
            .filter(Boolean).map(item => typeof item === "string" ? {identifier: item} : item);
        const byId = new Map();
        let total = 0;
        const complete = items.length > 0 && items.every(item =>
            item.identifier && Number.isFinite(Number(item.duration)) && Number(item.duration) > 0);
        items.forEach(item => {
            const duration = Number(item.duration);
            byId.set(item.identifier, {offset: total, duration});
            if (complete) {
                total += duration;
            }
        });
        return data => {
            if (!data || data.origem !== "OTTFLIX-player" || !byId.has(data.identifier) ||
                    !["play", "pause", "ended", "progress"].includes(data.name)) {
                return null;
            }
            const item = byId.get(data.identifier);
            let time = Number(data.currentTime);
            let duration = Number(data.duration);
            if (!Number.isFinite(time) || data.currentTime === null || data.currentTime === "") {
                return null;
            }
            if (complete && items.length > 1) {
                if (!Number.isFinite(duration) || duration <= 0 || Math.abs(duration - total) <= 1) {
                    // The legacy aggregate event omits duration when the descriptor supplies it.
                    duration = total;
                } else if (Math.abs(duration - item.duration) <= 1 && time <= item.duration + 1) {
                    time += item.offset;
                    duration = total;
                } else {
                    return null;
                }
            } else if (items.length === 1 && complete && (!Number.isFinite(duration) || duration <= 0)) {
                duration = total;
            } else if (items.length > 1) {
                // Unspecified clip durations cannot safely be combined into one viewing map.
                return null;
            }
            if (!Number.isFinite(duration) || duration < 1 || time < 0 || time > duration + 1) {
                return null;
            }
            return {
                time: Math.min(time, duration), duration, identifier: data.identifier,
                event: data.name === "ended" && time < duration - 1 ? "pause" : data.name,
                rate: data.playbackRate ?? data.rate
            };
        };
    }

    return {create, bindMedia, messageEvents, restorePosition, bindVimeo, bindPanda, ottflixTimeline};
});
