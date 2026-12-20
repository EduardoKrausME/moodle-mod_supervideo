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
    var siteId = that.CoreSitesProvider.getCurrentSiteId();
    return that.CoreSitesProvider.getSite(siteId);
}

function decodeMap(encoded) {
    try {
        var parsed = JSON.parse(atob(encoded || ''));
        return Array.isArray(parsed) ? parsed : Object.assign([], parsed || {});
    } catch (e) {
        return [];
    }
}

function saveProgress(currentTime, duration, event = "progress", rate = 1) {
    if (!supervideoTracker || !that.supervideoData) {
        return;
    }
    supervideoTracker.observe(currentTime, duration, event, rate);
}

function resetProgressSample(time) {
    if (supervideoTracker) {
        supervideoTracker.discontinuity(time);
    }
}

function waitFor(selector, callback, attempts) {
    var element = document.querySelector(selector);
    if (element) {
        callback(element);
        return;
    }
    if ((attempts || 0) >= 30) {
        return;
    }
    setTimeout(function() { waitFor(selector, callback, (attempts || 0) + 1); }, 100);
}

function loadScript(src, test, callback, integrity) {
    if (test()) {
        callback();
        return;
    }
    var existing = document.querySelector('script[src="' + src + '"]');
    if (existing) {
        existing.addEventListener('load', callback, {once: true});
        return;
    }
    var script = document.createElement('script');
    script.src = src;
    if (integrity) {
        script.integrity = integrity;
        script.crossOrigin = 'anonymous';
    }
    script.onload = callback;
    document.head.appendChild(script);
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
    var played = false;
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
                    resetProgressSample();
                }
            },
            error: function(key) {
                that.supervideoHlsError = "plugin.mod_supervideo." + key;
                stop();
            }
        });
        var onPlaying = function() {
            played = true;
            if (controller.validPosition(media.currentTime, media.duration)) {
                saveProgress(media.currentTime, media.duration, "play", media.playbackRate);
            }
        };
        var onProgress = function(event) {
            if (active && played && !media.seeking && that.supervideoData === data &&
                    (event.type !== "timeupdate" || !media.paused) &&
                    controller.validPosition(media.currentTime, media.duration) && captionMayReport(media)) {
                saveProgress(media.currentTime, media.duration, event.type === "timeupdate" ? "progress" : event.type, media.playbackRate);
            }
        };
        media.addEventListener("playing", onPlaying);
        media.addEventListener("seeking", resetProgressSample);
        const hlsSeeked = () => resetProgressSample(media.currentTime);
        const hlsRate = () => onProgress({type: "timeupdate"});
        media.addEventListener("seeked", hlsSeeked);
        media.addEventListener("ratechange", hlsRate);
        ["timeupdate", "pause", "ended"].forEach(function(event) {
            media.addEventListener(event, onProgress);
        });
        cleanupMedia = function() {
            media.removeEventListener("playing", onPlaying);
            media.removeEventListener("seeking", resetProgressSample);
            media.removeEventListener("seeked", hlsSeeked);
            media.removeEventListener("ratechange", hlsRate);
            ["timeupdate", "pause", "ended"].forEach(function(event) {
                media.removeEventListener(event, onProgress);
            });
        };
        controller.start();
    }

    hlsStop = stop;
    findMedia();
}

function bindHtml5() {
    const data = that.supervideoData;
    let active = true;
    supervideoCleanup.push(function() { active = false; });
    waitFor('#mod-supervideo-media-' + that.supervideoCmid, function(media) {
        if (!active || that.supervideoData !== data) {
            return;
        }
        if (that.supervideoData.config.currenttime > 0) {
            media.currentTime = that.supervideoData.config.currenttime;
        }
        const captionController = bindMobileCaptions(media, data, true);
        const markers = bindNativeMarkers(media, data, true);
        var onTime = function() {
            if (!media.paused && !media.seeking && captionMayReport(media)) {
                saveProgress(media.currentTime, media.duration, "progress", media.playbackRate);
            }
        };
        var onPause = function() {
            if (captionMayReport(media)) {
                saveProgress(media.currentTime, media.duration, "pause", media.playbackRate);
            }
        };
        var onEnded = function() {
            if (captionMayReport(media)) {
                saveProgress(media.duration, media.duration, "ended", media.playbackRate);
            }
        };
        var onPlay = function() {
            saveProgress(media.currentTime, media.duration, "play", media.playbackRate);
        };
        media.addEventListener('play', onPlay);
        media.addEventListener('seeking', resetProgressSample);
        const seeked = () => resetProgressSample(media.currentTime);
        media.addEventListener('seeked', seeked);
        media.addEventListener('ratechange', onTime);
        media.addEventListener('timeupdate', onTime);
        media.addEventListener('pause', onPause);
        media.addEventListener('ended', onEnded);
        supervideoCleanup.push(function() {
            media.removeEventListener('play', onPlay);
            media.removeEventListener('seeking', resetProgressSample);
            media.removeEventListener('seeked', seeked);
            media.removeEventListener('ratechange', onTime);
            media.removeEventListener('timeupdate', onTime);
            media.removeEventListener('pause', onPause);
            media.removeEventListener('ended', onEnded);
            captionController.stop();
            markers.stop();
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
    var active = true;
    var player = null;
    var mount = null;
    var script = null;
    var ownScript = false;
    var poll = null;
    var deadline = null;
    var interval = null;
    var last = null;
    var played = false;
    var markerTimer = null;
    var markerPlaying = false;
    var markers = bindExternalMarkers(data, function(time) {
        if (!valid() || !player) {
            return false;
        }
        flushObserved();
        player.seekTo(time, true);
        return true;
    }, function() {
        return {time: player ? player.getCurrentTime() : NaN, duration: player ? player.getDuration() : NaN};
    });

    function valid() {
        return active && that.supervideoData === data;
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
        if (last && that.supervideoData === data) {
            saveProgress(last.time, last.duration, "pause");
            last = null;
        }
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

    function observe(force, event = "pause") {
        if (!valid() || !played || !player) {
            return;
        }
        var time = Number(player.getCurrentTime());
        var duration = Number(player.getDuration());
        if (!Number.isFinite(time) || !Number.isFinite(duration) || duration <= 0 || time <= 0) {
            return;
        }
        if (!markers.mayReport(time, markerPlaying && !force)) {
            return;
        }
        youtubeResume = Math.min(time, duration);
        last = {time: youtubeResume, duration: duration};
        saveProgress(last.time, last.duration, force ? event : "progress", player.getPlaybackRate ? player.getPlaybackRate() : 1);
        if (force) {
            last = null;
        }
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
                                saveProgress(player.getCurrentTime(), player.getDuration(), "play",
                                    player.getPlaybackRate ? player.getPlaybackRate() : 1);
                                interval = setInterval(function() {
                                    observe(false);
                                }, 1000);
                            }
                        } else if (interval !== null) {
                            clearInterval(interval);
                            interval = null;
                            observe(true, event.data === window.YT.PlayerState.ENDED ? "ended" : "pause");
                        } else if (event.data === window.YT.PlayerState.ENDED && played) {
                            observe(true, "ended");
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
    waitFor('#mod-supervideo-frame-' + that.supervideoCmid, function(component) {
        var find = function(count) {
            var iframe = component.querySelector ? component.querySelector('iframe') : null;
            if (iframe) { callback(iframe); return; }
            if (count < 30) { setTimeout(function() { find(count + 1); }, 100); }
        };
        find(0);
    });
}

function bindVimeo() {
    const data = that.supervideoData;
    let active = true;
    supervideoCleanup.push(function() { active = false; });
    getCoreIframe(function(iframe) {
        loadScript('https://player.vimeo.com/api/player.js', function() { return !!(window.Vimeo && window.Vimeo.Player); }, function() {
            if (!active || that.supervideoData !== data) {
                return;
            }
            var player = new window.Vimeo.Player(iframe);
            var markers = bindExternalMarkers(data, time => player.setCurrentTime(time));
            var playing = false;
            var playbackRate = 1;
            var onRate = position => { playbackRate = position.playbackRate || 1; };
            var onPlay = function(position) {
                playing = true;
                saveProgress(position.seconds, position.duration, "play", playbackRate);
            };
            var onPause = function(position) {
                playing = false;
                saveProgress(position.seconds, position.duration, "pause", playbackRate);
            };
            var onSeeked = function(position) {
                resetProgressSample(position.seconds);
                onMarker(position);
            };
            var onMarker = function(position) { markers.update(position.seconds, position.duration); };
            if (data.config.currenttime > 0) {
                player.setCurrentTime(data.config.currenttime).catch(function() {});
            }
            var onTime = function(position) {
                onMarker(position);
                if (active && that.supervideoData === data && markers.mayReport(position.seconds, playing)) {
                    saveProgress(position.seconds, position.duration, "progress", playbackRate);
                }
            };
            var onEnded = function(position) {
                playing = false;
                if (active && that.supervideoData === data && markers.mayReport(position.duration, false)) {
                    saveProgress(position.duration, position.duration, "ended", playbackRate);
                }
            };
            player.on("play", onPlay);
            player.on("playbackratechange", onRate);
            player.on("pause", onPause);
            player.on("seeked", onSeeked);
            player.on('timeupdate', onTime);
            player.on('ended', onEnded);
            Promise.all([player.getCurrentTime(), player.getDuration()]).then(values => {
                if (active) {
                    markers.update(values[0], values[1]);
                }
            }).catch(function() {});
            supervideoCleanup.push(function() {
                markers.stop();
                player.off("play", onPlay);
                player.off("playbackratechange", onRate);
                player.off("pause", onPause);
                player.off("seeked", onSeeked);
                player.off('timeupdate', onTime);
                player.off('ended', onEnded);
            });
        });
    });
}

function bindMessages(type) {
    getCoreIframe(function(iframe) {
        var trustedOrigin = that.supervideoData.content.trustedorigin;
        var providerData = {};
        try { providerData = JSON.parse(that.supervideoData.content.providerdata || '{}'); } catch (e) {}
        var identifiers = new Set((providerData.identifiers || []).map(function(item) {
            return typeof item === 'string' ? item : item.identifier;
        }).filter(Boolean));
        var duration = 0;

        var receive = function(event) {
            if (!event || !event.data || event.source !== iframe.contentWindow ||
                    !trustedOrigin || event.origin !== trustedOrigin) {
                return;
            }
            var data = event.data;
            if (type === 'pandavideo') {
                if (data.message === 'panda_allData' && data.playerData) {
                    duration = Number(data.playerData.duration) || 0;
                } else if (['panda_timeupdate', 'panda_play', 'panda_pause', 'panda_ended'].includes(data.message) && duration) {
                    saveProgress(data.currentTime, duration, data.message === "panda_timeupdate" ? "progress" : data.message.slice(6));
                }
            } else if (type === 'ottflix') {
                if (data.origem === 'OTTFLIX-player' && identifiers.has(data.identifier) && ['progress', 'play', 'pause', 'ended'].includes(data.name)) {
                    saveProgress(data.currentTime, data.duration, data.name);
                }
            } else if (type === 'embed' && data.origem === 'supervideo-embed' && ['progress', 'play', 'pause', 'ended'].includes(data.name)) {
                saveProgress(data.currentTime, data.duration, data.name);
            }
        };
        window.addEventListener('message', receive);
        supervideoCleanup.push(function() { window.removeEventListener('message', receive); });

        if (type === 'pandavideo' && trustedOrigin) {
            iframe.contentWindow.postMessage({type: 'currentTime', parameter: that.supervideoData.config.currenttime || 0}, trustedOrigin);
        }
    });
}

this.supervideoPlaybackLoaded = function(result) {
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
    setTimeout(function() {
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
};
