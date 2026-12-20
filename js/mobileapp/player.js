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
 * player.js
 *
 * @package   mod_supervideo
 * @copyright 2026 Eduardo Kraus {@link https://eduardokraus.com}
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

var that = this;
var supervideoCleanup = [];
var supervideoTracker = null;
var youtubeStop = null;
var youtubeDispatchTimer = null;
var youtubeResume = 0;
var hlsDispatchTimer = null;
var hlsStop = null;
var playbackDispatchTimer = null;
var playbackRevision = 0;
var playbackLeft = false;
var playbackSiteId = that.CoreSitesProvider.getCurrentSiteId();
this.supervideoHlsError = "";
this.supervideoHlsMode = "";

this.supervideoLoading = true;
this.supervideoError = '';
this.supervideoData = null;
this.supervideoPercent = null;
this.supervideoYoutubeError = "";
this.supervideoYoutubeBrowser = false;
this.supervideoYoutubeRetry = false;

function cleanup() {
    playbackRevision++;
    if (playbackDispatchTimer !== null) {
        clearTimeout(playbackDispatchTimer);
        playbackDispatchTimer = null;
    }
    if (hlsDispatchTimer !== null) {
        clearTimeout(hlsDispatchTimer);
        hlsDispatchTimer = null;
    }
    if (hlsStop) {
        hlsStop();
    }
    if (youtubeDispatchTimer !== null) {
        clearTimeout(youtubeDispatchTimer);
        youtubeDispatchTimer = null;
    }
    if (youtubeStop) {
        youtubeStop();
    }
    supervideoCleanup.forEach(function(fn) {
        try { fn(); } catch (e) { /* Ignore stale player cleanup. */ }
    });
    supervideoCleanup = [];
    if (supervideoTracker) {
        supervideoTracker.close();
        supervideoTracker = null;
    }
}

function currentSite() {
    return that.CoreSitesProvider.getSite(playbackSiteId);
}

function decodeMap(encoded) {
    try {
        var parsed = JSON.parse(atob(encoded || ''));
        return Array.isArray(parsed) ? parsed : Object.assign([], parsed || {});
    } catch (e) {
        return [];
    }
}

function progressAdapter(data) {
    const tracker = supervideoTracker;
    const active = () => !playbackLeft && tracker && supervideoTracker === tracker && that.supervideoData === data;
    return {
        active: active,
        observe: (time, duration, event, rate, observedAt) => {
            if (active()) {
                tracker.observe(time, duration, event, rate, observedAt);
            }
        },
        discontinuity: time => {
            if (active()) {
                tracker.discontinuity(time);
            }
        }
    };
}

function waitFor(selector, callback, resolve = element => element) {
    let active = true;
    let timer = null;
    let attempts = 0;
    function stop() {
        active = false;
        if (timer !== null) {
            clearTimeout(timer);
        }
    }
    function find() {
        if (!active) {
            return;
        }
        const host = document.querySelector(selector);
        const element = host && resolve(host);
        if (element) {
            callback(element);
        } else if (++attempts < 60) {
            timer = setTimeout(find, 100);
        }
    }
    supervideoCleanup.push(stop);
    find();
}

function loadScript(src, test, callback, integrity) {
    if (test()) {
        callback();
        return;
    }
    let script = document.querySelector('script[src="' + src + '"]');
    const existing = Boolean(script);
    if (!script) {
        script = document.createElement('script');
        script.src = src;
        if (integrity) {
            script.integrity = integrity;
            script.crossOrigin = 'anonymous';
        }
    }
    const loaded = () => {
        script.removeEventListener("load", loaded);
        callback();
    };
    script.addEventListener("load", loaded, {once: true});
    supervideoCleanup.push(() => script.removeEventListener("load", loaded));
    if (!existing) {
        script.addEventListener("error", () => {
            if (script.parentNode) {
                script.parentNode.removeChild(script);
            }
        }, {once: true});
        document.head.appendChild(script);
    }
}

/**
 * Own one HLS playback lifecycle. Only confirmed VOD may report watched segments.
 * @param {HTMLVideoElement} media Video element.
 * @param {String} url Original playlist URL.
 * @param {Object} callbacks Player hooks.
 * @returns {Object} Controller.
 */
function createHlsController(media, url, callbacks) {
    var active = true;
    var hls = null;
    var mode = "unknown";
    var timer = null;
    var poll = null;
    var abort = null;
    var inspectionTimer = null;
    var script = null;
    var ready = false;
    var restored = false;
    var networkRecovery = false;
    var mediaRecovery = false;
    var native = false;
    var scriptUrl = "https://cdn.jsdelivr.net/npm/hls.js@1.7.3/dist/hls.min.js";

    function setMode(value) {
        if (!active || mode === "live" || mode === value) {
            return;
        }
        mode = value;
        callbacks.mode(mode);
        restore();
    }

    function validPosition(time, duration) {
        return active && mode === "vod" && Number.isFinite(time) && Number.isFinite(duration) &&
            time >= 0 && duration >= 1 && time <= duration + 1 && duration < 4294967296;
    }

    function restore() {
        if (!restored && validPosition(0, media.duration) && media.readyState >= 1) {
            restored = true;
            var time = Number(callbacks.resume);
            if (Number.isFinite(time) && time > 0 && time < media.duration) {
                try {
                    media.currentTime = time;
                } catch (error) {
                    // Seeking is optional when the media does not expose a seekable range yet.
                }
            }
        }
    }

    function onMetadata() {
        restore();
        if (native) {
            loaded();
        }
    }

    function clearLoading() {
        if (timer !== null) {
            clearTimeout(timer);
            timer = null;
        }
        if (poll !== null) {
            clearTimeout(poll);
            poll = null;
        }
    }

    function loaded() {
        if (!active || ready) {
            return;
        }
        ready = true;
        clearLoading();
        callbacks.ready(hls);
    }

    function stop() {
        if (!active) {
            return;
        }
        active = false;
        clearLoading();
        if (abort) {
            abort.abort();
        }
        if (inspectionTimer !== null) {
            clearTimeout(inspectionTimer);
        }
        if (script) {
            script.removeEventListener("error", libraryFailed);
        }
        media.removeEventListener("loadedmetadata", onMetadata);
        media.removeEventListener("durationchange", restore);
        media.removeEventListener("error", nativeError);
        if (hls) {
            hls.destroy();
            hls = null;
        }
        media.pause();
        media.removeAttribute("src");
        media.load();
    }

    function fail(key) {
        if (active) {
            stop();
            callbacks.error(key);
        }
    }

    function nativeError() {
        if (native) {
            fail("hls_error");
        }
    }

    function libraryFailed() {
        if (script && script.parentNode && !window.Hls) {
            script.parentNode.removeChild(script);
        }
        fail("hls_libraryerror");
    }

    // Native media APIs do not reliably distinguish a finite live DVR window from VOD.
    // Only an ended media playlist is sufficient evidence; failure to inspect it is not a playback error.
    async function inspectNativePlaylist(address, depth) {
        if (!active || !abort) {
            return;
        }
        var response = await fetch(address, {signal: abort.signal, credentials: "same-origin"});
        if (!response.ok) {
            return;
        }
        var text = await response.text();
        if (!active || text.length > 2097152 || !text.trimStart().startsWith("#EXTM3U")) {
            return;
        }
        if (/^#EXTINF:/m.test(text)) {
            setMode(/^#EXT-X-ENDLIST\s*$/m.test(text) ? "vod" : "live");
            return;
        }
        if (depth === 0) {
            var lines = text.split(/\r?\n/);
            for (var index = 0; index < lines.length - 1; index++) {
                if (lines[index].startsWith("#EXT-X-STREAM-INF:")) {
                    var next = new URL(lines[index + 1].trim(), response.url || address);
                    if (next.protocol === "https:" || next.protocol === "http:") {
                        await inspectNativePlaylist(next.href, 1);
                    }
                    return;
                }
            }
        }
    }

    function initialise() {
        if (!active) {
            return;
        }
        if (window.Hls && typeof window.Hls.isSupported === "function") {
            if (!window.Hls.isSupported()) {
                fail("hls_unsupported");
                return;
            }
            var Hls = window.Hls;
            hls = new Hls({enableWebVTT: true, renderTextTracksNatively: true});
            hls.on(Hls.Events.LEVEL_LOADED, function(event, data) {
                if (data.details && typeof data.details.live === "boolean") {
                    setMode(data.details.live ? "live" : "vod");
                }
            });
            hls.on(Hls.Events.MANIFEST_PARSED, function() {
                loaded();
            });
            hls.on(Hls.Events.ERROR, function(event, data) {
                if (!active || !data.fatal) {
                    return;
                }
                if (data.type === Hls.ErrorTypes.MEDIA_ERROR && !mediaRecovery) {
                    mediaRecovery = true;
                    hls.recoverMediaError();
                } else if (data.type === Hls.ErrorTypes.NETWORK_ERROR && !networkRecovery &&
                        !(data.response && [401, 403].includes(data.response.code))) {
                    networkRecovery = true;
                    hls.startLoad();
                } else {
                    fail("hls_error");
                }
            });
            hls.loadSource(url);
            hls.attachMedia(media);
        } else {
            poll = setTimeout(initialise, 100);
        }
    }

    function start() {
        callbacks.mode("unknown");
        media.addEventListener("loadedmetadata", onMetadata);
        media.addEventListener("durationchange", restore);
        media.addEventListener("error", nativeError);
        timer = setTimeout(function() {
            fail(native || hls ? "hls_error" : "hls_libraryerror");
        }, 20000);
        native = Boolean(media.canPlayType("application/vnd.apple.mpegurl") ||
            media.canPlayType("application/x-mpegURL"));
        if (native) {
            if (typeof fetch === "function" && typeof AbortController === "function") {
                abort = new AbortController();
                inspectionTimer = setTimeout(function() { abort.abort(); }, 10000);
                inspectNativePlaylist(url, 0).catch(function() {
                    // Playback can succeed even when the manifest cannot be inspected through CORS.
                }).finally(function() {
                    clearTimeout(inspectionTimer);
                    inspectionTimer = null;
                });
            }
            media.src = url;
            return;
        }
        if (!window.Hls) {
            script = document.querySelector('script[src="' + scriptUrl + '"]');
            if (!script) {
                script = document.createElement("script");
                script.src = scriptUrl;
                script.integrity = "sha256-oS5+4c1kpp3NsxQVfkXa/LpwW/sLFEC3k1yyZdN0Qj4=";
                script.crossOrigin = "anonymous";
                script.addEventListener("error", libraryFailed);
                document.head.appendChild(script);
            } else {
                script.addEventListener("error", libraryFailed);
            }
        }
        initialise();
    }

    return {start: start, stop: stop, validPosition: validPosition};
}

/**
 * Bind the shared caption controller using the authenticated mobile site service.
 */
function bindMobileCaptions(media, data, available) {
    if (typeof supervideoCaptions === "undefined") {
        return {stop: function() {}, setAvailable: function() {}};
    }
    const cmid = that.supervideoCmid;
    const panel = document.getElementById("mod-supervideo-mobile-" + cmid + "-captions");
    return supervideoCaptions.attach(media, panel, data.captions, {
        available: available,
        canSeek: Boolean(data.config.showcontrols),
        read: async function(track) {
            const site = await currentSite();
            const result = await site.read("mod_supervideo_get_caption", {cmid: cmid, captionid: track.id},
                {getFromCache: false, saveToCache: false});
            return result.text;
        }
    });
}

function captionMayReport(media) {
    return typeof supervideoCaptions === "undefined" || supervideoCaptions.mayReport(media);
}

/**
 * Find the marker controls belonging to this activity.
 *
 * @returns {HTMLElement} Host.
 */
function markerHost() {
    return document.getElementById("mod-supervideo-markers-" + that.supervideoCmid);
}

/**
 * Attach shared native-media navigation without modifying caption tracks.
 */
function bindNativeMarkers(media, data, available) {
    if (typeof supervideoMarkers === "undefined" || typeof supervideoCaptions === "undefined") {
        return {stop: function() {}, setAvailable: function() {}};
    }
    return supervideoMarkers.native(media, markerHost(), data.markers, {
        mobile: true, available: available, canSeek: Boolean(data.config.showcontrols),
        seek: supervideoCaptions.seek, settle: supervideoCaptions.settleSeek
    });
}

function bindExternalMarkers(data, seek, position) {
    if (typeof supervideoMarkers === "undefined" || !data.markers || !data.markers.allowed) {
        return {update: function() {}, stop: function() {}, mayReport: function() { return true; }};
    }
    return supervideoMarkers.attach(markerHost(), data.markers, {mobile: true, seek: seek, position: position});
}

function bindHls(data) {
    var active = true;
    var controller = null;
    var timer = null;
    var media = null;
    var attempts = 0;
    var tracking = null;
    var cleanupMedia = function() {};
    var captionController = null;
    var markers = null;

    function stop() {
        active = false;
        if (timer !== null) {
            clearTimeout(timer);
        }
        cleanupMedia();
        if (markers) {
            markers.stop();
        }
        if (captionController) {
            captionController.stop();
        }
        if (controller) {
            controller.stop();
        }
        if (hlsStop === stop) {
            hlsStop = null;
        }
    }

    function findMedia() {
        if (!active || that.supervideoData !== data) {
            return;
        }
        media = document.querySelector("#mod-supervideo-hls-" + that.supervideoCmid);
        if (!media) {
            if (++attempts < 50) {
                timer = setTimeout(findMedia, 100);
            } else {
                that.supervideoHlsError = "plugin.mod_supervideo.hls_error";
                stop();
            }
            return;
        }
        captionController = bindMobileCaptions(media, data, false);
        markers = bindNativeMarkers(media, data, false);
        controller = createHlsController(media, data.content.fileurl, {
            resume: data.config.currenttime,
            ready: function() {},
            mode: function(value) {
                that.supervideoHlsMode = value;
                captionController.setAvailable(value === "vod");
                markers.setAvailable(value === "vod");
                if (value !== "vod") {
                    that.supervideoPercent = null;
                    if (tracking) {
                        tracking.suspend();
                    }
                }
            },
            error: function(key) {
                that.supervideoHlsError = "plugin.mod_supervideo." + key;
                stop();
            }
        });
        tracking = supervideoProgress.bindMedia(media, Object.assign(progressAdapter(data), {
            validPosition: controller.validPosition,
            mayReport: () => captionMayReport(media)
        }));
        cleanupMedia = () => tracking.stop();
        controller.start();
    }

    hlsStop = stop;
    findMedia();
}

function bindHtml5() {
    const data = that.supervideoData;
    const adapter = progressAdapter(data);
    waitFor('#mod-supervideo-media-' + that.supervideoCmid, function(media) {
        if (!adapter.active()) {
            return;
        }
        const restore = supervideoProgress.restorePosition(media, data.config.currenttime);
        const captionController = bindMobileCaptions(media, data, true);
        const markers = bindNativeMarkers(media, data, true);
        const tracking = supervideoProgress.bindMedia(media, Object.assign(adapter, {
            mayReport: () => captionMayReport(media)
        }));
        supervideoCleanup.push(function() {
            tracking.stop();
            restore();
            captionController.stop();
            markers.stop();
            media.pause();
        });
    });
}

/**
 * Bind one YouTube player attempt. Never change the WebView identity or manufacture progress.
 */
function bindYoutube() {
    if (youtubeStop || !that.supervideoData || that.supervideoData.content.type !== "youtube") {
        return;
    }

    var data = that.supervideoData;
    const adapter = progressAdapter(data);
    const events = supervideoProgress.messageEvents(adapter);
    var active = true;
    var player = null;
    var mount = null;
    var script = null;
    var ownScript = false;
    var poll = null;
    var deadline = null;
    var interval = null;
    var played = false;
    var markerTimer = null;
    var markerPlaying = false;
    var markers = bindExternalMarkers(data, function(time) {
        if (!valid() || !player) {
            return false;
        }
        events.reset();
        player.seekTo(time, true);
        return true;
    }, function() {
        return {time: player ? player.getCurrentTime() : NaN, duration: player ? player.getDuration() : NaN};
    });

    function valid() {
        return active && adapter.active();
    }

    function stopPolling() {
        if (poll !== null) {
            clearTimeout(poll);
            poll = null;
        }
        if (deadline !== null) {
            clearTimeout(deadline);
            deadline = null;
        }
        if (script) {
            script.removeEventListener("error", loadFailed);
        }
    }

    function flushObserved() {
        events.stop();
    }

    function stop() {
        if (!active) {
            return;
        }
        active = false;
        stopPolling();
        if (interval !== null) {
            clearInterval(interval);
            interval = null;
        }
        flushObserved();
        if (markerTimer !== null) {
            clearInterval(markerTimer);
        }
        markers.stop();
        if (player && player.destroy) {
            try {
                player.destroy();
            } catch (error) {
                // The iframe may already have been removed by Angular.
            }
        }
        if (mount && mount.parentNode) {
            mount.parentNode.removeChild(mount);
        }
        if (ownScript && script && script.parentNode && !(window.YT && window.YT.Player)) {
            script.parentNode.removeChild(script);
        }
        if (youtubeStop === stop) {
            youtubeStop = null;
        }
    }

    function fail(key, browser, retry) {
        if (!valid()) {
            return;
        }
        stop();
        that.supervideoYoutubeError = "plugin.mod_supervideo." + key;
        that.supervideoYoutubeBrowser = browser;
        that.supervideoYoutubeRetry = retry;
    }

    function loadFailed() {
        fail("mobile_youtubeloaderror", true, true);
    }

    function observe(event) {
        if (!valid() || !played || !player) {
            return;
        }
        const time = Number(player.getCurrentTime());
        const duration = Number(player.getDuration());
        const rate = player.getPlaybackRate ? player.getPlaybackRate() : 1;
        const allowed = markers.mayReport(time, event === "play" || event === "progress");
        if (allowed && Number.isFinite(time) && Number.isFinite(duration) && duration >= 1 && time >= 0) {
            youtubeResume = Math.min(time, duration);
        }
        events.receive(time, duration, event, rate, allowed);
    }

    function initialise(host) {
        stopPolling();
        // Keep Angular's host intact: the IFrame API replaces only this child.
        mount = document.createElement("div");
        host.appendChild(mount);
        deadline = setTimeout(loadFailed, 15000);
        try {
            player = new window.YT.Player(mount, {
                videoId: data.content.providerid,
                playerVars: {
                    rel: 0,
                    playsinline: 1,
                    controls: data.config.showcontrols,
                    autoplay: data.config.autoplay,
                    start: Math.floor(youtubeResume)
                },
                events: {
                    onReady: function() {
                        if (valid()) {
                            stopPolling();
                            if (data.markers && data.markers.allowed && data.markers.points.length) {
                                markerTimer = setInterval(function() {
                                    if (valid() && player) {
                                        markers.update(player.getCurrentTime(), player.getDuration());
                                    }
                                }, 250);
                            }
                        }
                    },
                    onError: function(event) {
                        switch (Number(event.data)) {
                            case 153:
                                fail("mobile_youtubeerror153", true, true);
                                break;
                            case 2:
                                fail("mobile_youtubeinvalid", false, false);
                                break;
                            case 100:
                                fail("mobile_youtubeunavailable", false, false);
                                break;
                            case 101:
                            case 150:
                                fail("mobile_youtubeembedding", false, false);
                                break;
                            case 5:
                                fail("mobile_youtubeplaybackerror", true, true);
                                break;
                            default:
                                loadFailed();
                        }
                    },
                    onStateChange: function(event) {
                        if (!valid()) {
                            return;
                        }
                        markerPlaying = event.data === window.YT.PlayerState.PLAYING;
                        if (markerPlaying) {
                            played = true;
                            if (interval === null) {
                                observe("play");
                                interval = setInterval(function() {
                                    observe("progress");
                                }, 1000);
                            }
                        } else if (interval !== null) {
                            clearInterval(interval);
                            interval = null;
                            if (event.data === window.YT.PlayerState.BUFFERING) {
                                flushObserved();
                            } else {
                                observe(event.data === window.YT.PlayerState.ENDED ? "ended" : "pause");
                            }
                        } else if (event.data === window.YT.PlayerState.ENDED && played) {
                            observe("ended");
                        }
                    },
                    onPlaybackRateChange: function(event) {
                        if (valid()) {
                            events.receive(null, null, "ratechange", event.data);
                            if (interval !== null) {
                                observe("progress");
                            }
                        }
                    }
                }
            });
            // A synchronous error callback can dispose the attempt before construction returns.
            if (!valid() && player && player.destroy) {
                player.destroy();
            }
        } catch (error) {
            loadFailed();
        }
    }

    function waitForApi() {
        if (!valid()) {
            return;
        }
        var host = document.getElementById("mod-supervideo-api-player-" + that.supervideoCmid);
        if (host && window.YT && typeof window.YT.Player === "function") {
            initialise(host);
            return;
        }
        poll = setTimeout(waitForApi, 100);
    }

    youtubeStop = stop;
    that.supervideoYoutubeError = "";
    that.supervideoYoutubeBrowser = false;
    that.supervideoYoutubeRetry = false;
    if (!(window.YT && typeof window.YT.Player === "function")) {
        script = document.querySelector('script[src="https://www.youtube.com/iframe_api"]');
        if (!script) {
            script = document.createElement("script");
            script.src = "https://www.youtube.com/iframe_api";
            ownScript = true;
        }
        script.addEventListener("error", loadFailed);
        if (ownScript) {
            document.head.appendChild(script);
        }
    }
    deadline = setTimeout(loadFailed, 15000);
    waitForApi();
}

this.supervideoRetryYoutube = function() {
    if (this.supervideoYoutubeRetry && !youtubeStop && this.supervideoData &&
            this.supervideoData.content.type === "youtube") {
        bindYoutube();
    }
};

function getCoreIframe(callback) {
    waitFor('#mod-supervideo-frame-' + that.supervideoCmid, callback, component =>
        component.querySelector ? component.querySelector('iframe') : null);
}

function bindVimeo() {
    const data = that.supervideoData;
    const adapter = progressAdapter(data);
    getCoreIframe(function(iframe) {
        loadScript('https://player.vimeo.com/api/player.js', function() {
            return !!(window.Vimeo && window.Vimeo.Player);
        }, function() {
            if (!adapter.active()) {
                return;
            }
            const player = new window.Vimeo.Player(iframe);
            let tracking;
            const markers = bindExternalMarkers(data, time => tracking.seek(time));
            tracking = supervideoProgress.bindVimeo(player, adapter, markers);
            if (data.config.currenttime > 0) {
                tracking.seek(data.config.currenttime).catch(() => {});
            }
            Promise.all([player.getCurrentTime(), player.getDuration()]).then(values => {
                if (adapter.active()) {
                    markers.update(values[0], values[1]);
                }
            }).catch(() => {});
            supervideoCleanup.push(function() {
                tracking.stop();
                markers.stop();
                if (player.pause) {
                    player.pause().catch(() => {});
                }
            });
        });
    });
}

function bindMessages(type) {
    const playback = that.supervideoData;
    const adapter = progressAdapter(playback);
    getCoreIframe(function(iframe) {
        if (!adapter.active()) {
            return;
        }
        const trustedOrigin = playback.content.trustedorigin;
        if (!trustedOrigin) {
            return;
        }
        let providerData = {};
        try { providerData = JSON.parse(playback.content.providerdata || '{}'); } catch (e) {}
        let tracking;
        let markers;
        let events;
        let timeline;
        let previous = null;
        function seek(time) {
            if (!adapter.active() || !iframe.contentWindow) {
                return false;
            }
            iframe.contentWindow.postMessage(type === "pandavideo" ?
                {type: "currentTime", parameter: time} : {type: "player:seekTo", currentTime: time}, trustedOrigin);
            return true;
        }

        if (type === "pandavideo") {
            markers = bindExternalMarkers(playback, time => tracking.seek(time));
            tracking = supervideoProgress.bindPanda(adapter, seek, playback.config.currenttime, markers);
        } else if (type === "ottflix") {
            timeline = supervideoProgress.ottflixTimeline(providerData.identifiers || []);
            events = supervideoProgress.messageEvents(adapter);
        } else {
            events = supervideoProgress.messageEvents(adapter);
            markers = bindExternalMarkers(playback, time => {
                events.reset();
                return seek(time);
            });
        }

        function receive(event) {
            if (!adapter.active() || !event || !event.data || event.source !== iframe.contentWindow ||
                    event.origin !== trustedOrigin) {
                return;
            }
            const data = event.data;
            if (type === "pandavideo") {
                tracking.receive(data);
            } else if (type === "ottflix") {
                const sample = timeline(data);
                if (sample) {
                    if (previous !== null && sample.identifier !== previous) {
                        events.stop();
                        events = supervideoProgress.messageEvents(adapter);
                    }
                    previous = sample.identifier;
                    events.receive(sample.time, sample.duration, sample.event, sample.rate);
                }
            } else if (data.origem === "supervideo-embed" &&
                    ["progress", "play", "pause", "ended", "seeking", "seeked"].includes(data.name)) {
                markers.update(Number(data.currentTime), Number(data.duration));
                events.receive(data.currentTime, data.duration, data.name, data.playbackRate ?? data.rate,
                    markers.mayReport(Number(data.currentTime), data.name === "progress" || data.name === "play"));
            }
        }
        window.addEventListener("message", receive);
        supervideoCleanup.push(function() {
            window.removeEventListener("message", receive);
            if (tracking) {
                tracking.stop();
            }
            if (events) {
                events.stop();
            }
            if (markers) {
                markers.stop();
            }
        });
    });
}

this.supervideoPlaybackLoaded = function(result) {
    if (playbackLeft) {
        return;
    }
    cleanup();
    this.supervideoLoading = false;
    this.supervideoError = '';
    this.supervideoData = result;
    this.supervideoCmid = Number((this.CONTENT_OTHERDATA && this.CONTENT_OTHERDATA.cmid) || this.supervideoCmid || 0);
    supervideoTracker = supervideoProgress.create({
        viewid: result.config.viewid,
        key: result.config.progresskey,
        interval: result.config.progressinterval,
        map: decodeMap(result.config.datamap),
        send: payload => currentSite().then(site => site.write("mod_supervideo_progress_save_mobile", payload)),
        change: (map, percent) => { if (that.supervideoData === result) { that.supervideoPercent = percent; } },
        confirm: (response, payload) => {
            if (that.supervideoData === result && (payload.event === "pause" || payload.event === "ended")) {
                that.supervideoPercent = response.percent;
            }
        },
        error: error => console.warn("mod_supervideo progress could not be saved", error)
    });
    this.supervideoPercent = null;
    this.supervideoYoutubeError = "";
    this.supervideoYoutubeBrowser = false;
    this.supervideoYoutubeRetry = false;
    youtubeResume = Math.max(0, Number(result.config.currenttime) || 0);

    // cmid is injected below by the PHP template before this code is evaluated.
    var type = result.content.type;
    this.supervideoHlsError = "";
    this.supervideoHlsMode = "";
    if ((type === "file" || type === "link") && result.content.ishls) {
        hlsDispatchTimer = setTimeout(function() {
            hlsDispatchTimer = null;
            if (that.supervideoData === result) {
                bindHls(result);
            }
        }, 0);
        return;
    }
    if (type === "youtube") {
        youtubeDispatchTimer = setTimeout(function() {
            youtubeDispatchTimer = null;
            if (that.supervideoData === result) {
                bindYoutube();
            }
        }, 0);
        return;
    }
    playbackDispatchTimer = setTimeout(function() {
        playbackDispatchTimer = null;
        if (that.supervideoData !== result || playbackLeft) {
            return;
        }
        if (type === 'file' || type === 'link') {
            bindHtml5();
        } else if (type === 'vimeo') {
            bindVimeo();
        } else if (type === 'drive') {
            // Google Drive provides no verified progress events.
        } else if (type === 'pandavideo' || type === 'ottflix' || type === 'embed') {
            bindMessages(type);
        }
    }, 0);
};

this.supervideoPlaybackError = function(error) {
    if (playbackLeft) {
        return;
    }
    cleanup();
    this.supervideoLoading = false;
    this.supervideoData = null;
    this.supervideoYoutubeError = "";
    this.supervideoYoutubeBrowser = false;
    this.supervideoYoutubeRetry = false;
    this.supervideoError = error && error.message ? error.message : 'Unable to load Super Video.';
};

// The handler PHP sets this value in otherdata/template context via literal replacement.
this.supervideoCmid = Number((this.CONTENT_OTHERDATA && this.CONTENT_OTHERDATA.cmid) || 0);

this.ionViewWillLeave = function() {
    cleanup();
    playbackLeft = true;
    // Remove hidden media and frames rather than letting playback continue after leaving the activity.
    this.supervideoData = null;
};

this.ionViewDidEnter = function() {
    if (!playbackLeft) {
        return;
    }
    playbackLeft = false;
    const revision = ++playbackRevision;
    this.supervideoLoading = true;
    // A fresh server key is required; restarting sequence numbers with the previous key would discard progress.
    currentSite().then(site => site.read("mod_supervideo_get_playback_data",
        {cmid: that.supervideoCmid}, {getFromCache: false, saveToCache: false})).then(result => {
        if (!playbackLeft && playbackRevision === revision) {
            that.supervideoPlaybackLoaded(result);
        }
    }).catch(error => {
        if (!playbackLeft && playbackRevision === revision) {
            that.supervideoPlaybackError(error);
        }
    });
};

this.ionViewWillUnload = this.ionViewWillLeave;
