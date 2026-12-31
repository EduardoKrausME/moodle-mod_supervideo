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
 * player_create.js
 *
 * @package   mod_supervideo
 * @copyright 2026 Eduardo Kraus {@link https://eduardokraus.com}
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define(["jquery", "core/ajax", "core/notification", "mod_supervideo/player_render", "jqueryui", "mod_supervideo/caption_controller", "mod_supervideo/marker_controller", "mod_supervideo/progress_batcher"], function ($, Ajax, Notification, PlayerRender, jqueryui, Captions, Markers, Progress) {

    /**
     * Apply Moodle's translated Plyr labels, preserving provider-specific settings.
     * @param {Object} config Player configuration.
     * @returns {Object} Player configuration with localized labels.
     */
    function withStrings(config) {
        const keys = [
            "restart",
            "rewind",
            "play",
            "pause",
            "fastForward",
            "seek",
            "seekLabel",
            "played",
            "buffered",
            "currentTime",
            "duration",
            "volume",
            "mute",
            "unmute",
            "enableCaptions",
            "disableCaptions",
            "download",
            "enterFullscreen",
            "exitFullscreen",
            "frameTitle",
            "captions",
            "settings",
            "pip",
            "menuBack",
            "speed",
            "normal",
            "quality",
            "loop",
            "start",
            "end",
            "all",
            "reset",
            "disabled",
            "enabled",
            "advertisement",
        ];
        const strings = (window.M && window.M.str && window.M.str.mod_supervideo) || {};
        const i18n = {};
        keys.forEach(key => {
            const value = strings["plyr_" + key.toLowerCase()];
            if (typeof value === "string") {
                i18n[key] = value;
            }
        });
        config.i18n = Object.assign(i18n, config.i18n || {});
        return config;
    }
    var youtubeApiCallbacks = [];
    var youtubeApiHooked = false;
    var youtubeApiRequested = false;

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

    var player_create = {
        /**
         * Create the optional button that jumps from a marker to the next one.
         *
         * @param {String} elementId Player element ID.
         * @param {Object} markerConfig Normalised marker configuration.
         * @param {Function} seekTo Player-specific seek callback.
         * @param {HTMLElement} preferredHost Optional element which should own the button.
         * @returns {Object} Marker controller.
         */
        _markers_create: function(elementId, markerConfig, seekTo, preferredHost, position) {
            var element = document.getElementById(elementId);
            return Markers.attach(preferredHost || (element && element.parentElement), markerConfig, {
                seek: seekTo,
                position: position
            });
        },

        /**
         * Get marker points in the format expected by Plyr.
         *
         * @param {Object} markerConfig Normalised marker configuration.
         * @returns {Array} Marker points.
         */
        _markers_points: function(markerConfig) {
            if (!markerConfig || !Array.isArray(markerConfig.points)) {
                return [];
            }
            return markerConfig.points.map(function(point) {
                return {time: Number(point.time), label: point.label};
            });
        },

        /**
         * Get the caption panel, moved below the player area, which has a fixed height and hides its overflow.
         *
         * @param {String} elementId Player element ID.
         * @returns {HTMLElement|null} Panel.
         */
        _captions_panel: function(elementId) {
            const panel = document.getElementById(elementId + "-captions");
            const area = panel && panel.closest("#supervideo_area_embed");
            if (area) {
                area.after(panel);
            }
            return panel;
        },

        _cleanup_when_removed: function(elementId, callback) {
            var observer = new MutationObserver(function() {
                var element = document.getElementById(elementId);
                if (!element || !document.documentElement.contains(element)) {
                    observer.disconnect();
                    callback();
                }
            });
            observer.observe(document.documentElement, {childList: true, subtree: true});
            return observer;
        },

        _youtube_when_ready: function(callback) {
            if (window.YT && window.YT.Player) {
                callback();
                return;
            }

            youtubeApiCallbacks.push(callback);

            if (!youtubeApiHooked) {
                youtubeApiHooked = true;

                var previousReady = window.onYouTubeIframeAPIReady;
                window.onYouTubeIframeAPIReady = function() {
                    if (typeof previousReady === "function") {
                        previousReady();
                    }

                    var callbacks = youtubeApiCallbacks.slice(0);
                    youtubeApiCallbacks = [];

                    callbacks.forEach(function(cb) {
                        cb();
                    });
                };
            }

            if (!youtubeApiRequested &&
                !document.querySelector('script[src="https://www.youtube.com/iframe_api"]')) {
                youtubeApiRequested = true;

                var tag = document.createElement("script");
                tag.src = "https://www.youtube.com/iframe_api";
                document.head.appendChild(tag);
            }
        },

        ottflix: function (view_id, start_currenttime, elementId, identifier, allowedOrigins) {
            player_create._internal_view_id = view_id;

            const adapter = player_create._progress_adapter(view_id);
            const timeline = Progress.ottflixTimeline(identifier);
            let events = Progress.messageEvents(adapter);
            let previous = null;
            const wrapper = document.getElementById(elementId);
            const origins = new Set((Array.isArray(allowedOrigins) ? allowedOrigins : []).filter(Boolean));

            function receiveMessage(event) {
                if (!adapter.active() || !wrapper || !event || !origins.has(event.origin) ||
                        !Array.from(wrapper.querySelectorAll("iframe")).some(frame => frame.contentWindow === event.source)) {
                    return;
                }
                const sample = timeline(event.data);
                if (!sample) {
                    return;
                }
                if (previous !== null && sample.identifier !== previous) {
                    events.stop();
                    events = Progress.messageEvents(adapter);
                }
                previous = sample.identifier;
                events.receive(sample.time, sample.duration, sample.event, sample.rate);
            }

            window.addEventListener("message", receiveMessage);
            player_create._cleanup_when_removed(elementId, function() {
                window.removeEventListener("message", receiveMessage);
                events.stop();
            });
        },

        youtube: function (view_id, start_currenttime, elementId, videoid, playersize, showcontrols, autoplay, markerConfig, captionConfig) {
            player_create._internal_view_id = view_id;

            const adapter = player_create._progress_adapter(view_id);
            const events = Progress.messageEvents(adapter);
            var playerVars = {
                rel: 0,
                controls: showcontrols,
                autoplay: autoplay,
                playsinline: 1,
                start: start_currenttime ? start_currenttime : 0,
            };

            var player = null;
            var progressInterval = null;
            var markerInterval = null;
            var captionInterval = null;
            var onYoutubeSeek = function(event) {
                if (player && player.seekTo) {
                    events.reset();
                    player.seekTo(event.detail.goCurrentTime);
                }
            };
            const captionController = Captions.attachRemote(player_create._captions_panel(elementId), captionConfig, {
                canSeek: Boolean(showcontrols),
                seek: function(time) {
                    if (player && player.seekTo) {
                        events.reset();
                        player.seekTo(time, true);
                    }
                }
            });
            var markerController = player_create._markers_create(elementId, markerConfig, function(time) {
                if (player && player.seekTo) {
                    events.reset();
                    player.seekTo(time, true);
                    return true;
                }
                return false;
            }, null, function() {
                return {time: player ? player.getCurrentTime() : NaN, duration: player ? player.getDuration() : NaN};
            });

            var showApiError = function() {
                if (!adapter.active() || !document.getElementById(elementId)) {
                    return;
                }
                var html =
                    `<div class="alert alert-danger">
                        Error loading the YouTube iframe API.
                     </div>`;
                $("#supervideo_area_embed").html(html);
            };

            var initPlayer = function() {
                if (!adapter.active() || !document.getElementById(elementId)) {
                    markerController.stop();
                    captionController.stop();
                    return;
                }
                if (!(window.YT && window.YT.Player)) {
                    showApiError();
                    return;
                }

                player = new window.YT.Player(elementId, {
                    suggestedQuality: "large",
                    videoId: videoid,
                    width: "100%",
                    playerVars: playerVars,
                    events: {
                        "onReady": function () {
                            if (!adapter.active()) {
                                return;
                            }
                            var sizes = playersize.split("x");

                            if (sizes && sizes[1]) {
                                player_create._internal_resize(sizes[0], sizes[1]);
                            } else {
                                player_create._internal_resize(16, 9);
                            }

                            document.addEventListener("setCurrentTime", onYoutubeSeek);
                            if (markerConfig && markerConfig.allowed && markerConfig.points.length) {
                                markerInterval = window.setInterval(function() {
                                    markerController.update(player.getCurrentTime(), player.getDuration());
                                }, 250);
                            }
                            if (captionConfig && captionConfig.tracks.length) {
                                captionInterval = window.setInterval(function() {
                                    captionController.update(player.getCurrentTime());
                                }, 250);
                            }
                        },
                        "onStateChange": function(event) {
                            if (!adapter.active() || !player) {
                                return;
                            }
                            const state = window.YT.PlayerState;
                            const rate = () => player.getPlaybackRate ? player.getPlaybackRate() : 1;
                            const report = (name, allow) => {
                                const time = player.getCurrentTime();
                                events.receive(time, player.getDuration(), name, rate(), allow &&
                                    markerController.mayReport(time, name === "play" || name === "progress"));
                            };
                            if (event.data === state.PLAYING && progressInterval === null) {
                                report("play", true);
                                progressInterval = window.setInterval(function() {
                                    if (adapter.active()) {
                                        report("progress", true);
                                    }
                                }, 1000);
                            } else if (event.data !== state.PLAYING) {
                                if (progressInterval !== null) {
                                    window.clearInterval(progressInterval);
                                    progressInterval = null;
                                    report(event.data === state.ENDED ? "ended" : "pause", event.data !== state.BUFFERING);
                                } else if (event.data === state.ENDED) {
                                    report("ended", true);
                                }
                            }
                        },
                        "onError": function() {
                            if (progressInterval !== null) {
                                window.clearInterval(progressInterval);
                                progressInterval = null;
                            }
                            events.stop();
                        },
                        "onPlaybackRateChange": function(event) {
                            events.receive(null, null, "ratechange", event.data);
                            if (adapter.active() && progressInterval !== null) {
                                const time = player.getCurrentTime();
                                events.receive(time, player.getDuration(), "progress", event.data,
                                    markerController.mayReport(time, true));
                            }
                        }
                    }
                });
                player_create._cleanup_when_removed(elementId, function() {
                    if (progressInterval) {
                        window.clearInterval(progressInterval);
                        progressInterval = null;
                    }
                    document.removeEventListener("setCurrentTime", onYoutubeSeek);
                    if (markerInterval !== null) {
                        window.clearInterval(markerInterval);
                    }
                    if (captionInterval !== null) {
                        window.clearInterval(captionInterval);
                    }
                    events.stop();
                    markerController.stop();
                    captionController.stop();
                    if (player && player.destroy) {
                        player.destroy();
                    }
                });
            };

            player_create._youtube_when_ready(initPlayer);

            window.setTimeout(function() {
                if (!player && !(window.YT && window.YT.Player)) {
                    showApiError();
                }
            }, 8000);

        },

        resource_audio: function (view_id, start_currenttime, elementId, markerConfig, captionConfig) {
            player_create._internal_view_id = view_id;

            var $element = $(`#${elementId}`);
            var fullurl = $element.attr("data-videourl");
            var autoplay = $element.attr("data-autoplay");
            var showcontrols = $element.attr("data-showcontrols");
            var controls = $element.attr("data-controls");
            var speed = $element.attr("data-speed");

            var embedparameters = "";
            if (showcontrols === "1") {
                embedparameters += "controls ";
            }
            if (autoplay === "true") {
                embedparameters += "autoplay ";
            }

            var embed = `<audio ${embedparameters} crossorigin playsinline id="${elementId}_audio"></audio>`;
            $element.html(embed);
            player_create._error_load(`${elementId}_audio`);
            $(`#${elementId}_audio`).attr("src", fullurl);

            var config = {
                controls: controls.split(","),
                tooltips: {controls: showcontrols, seek: showcontrols},
                settings: ["speed", "loop"],
                autoplay: autoplay === "true",
                storage: {enabled: true, key: "id-" + view_id},
                speed: {selected: speed.length > 3, options: speed.split(",")},
                markers: {
                    enabled: player_create._markers_points(markerConfig).length > 0,
                    points: player_create._markers_points(markerConfig),
                },
            };
            var player = new PlayerRender(`#${elementId} audio`, withStrings(config));
            const media = document.getElementById(elementId + "_audio");
            const captionController = Captions.attach(media, player_create._captions_panel(elementId), captionConfig, {
                player: player, canSeek: showcontrols === "1" && config.controls.includes("progress")
            });
            var markerController = Markers.native(media, player.elements.container, markerConfig, {
                canSeek: showcontrols === "1" && config.controls.includes("progress"),
                seek: Captions.seek, settle: Captions.settleSeek
            });
            const restore = Progress.restorePosition(media, start_currenttime);
            const onAudioSeek = event => { player.currentTime = event.detail.goCurrentTime; };
            document.addEventListener("setCurrentTime", onAudioSeek);
            const tracking = Progress.bindMedia(media, Object.assign(player_create._progress_adapter(view_id), {
                mayReport: () => Captions.mayReport(media)
            }));
            player_create._cleanup_when_removed(elementId, function() {
                document.removeEventListener("setCurrentTime", onAudioSeek);
                tracking.stop();
                restore();
                captionController.stop();
                markerController.stop();
                player.destroy();
            });
        },

        resource_hls: function(viewId, resume, elementId, markerConfig, captionConfig) {
            const host = document.getElementById(elementId);
            if (!host) {
                return;
            }
            const video = document.createElement("video");
            video.crossOrigin = "anonymous";
            video.playsInline = true;
            video.controls = host.dataset.showcontrols === "1";
            video.autoplay = host.dataset.autoplay === "true";
            host.prepend(video);
            const status = host.querySelector("[data-hls-status]");
            let player = null;
            let mode = "unknown";
            let disposed = false;
            let tracking = null;
            let marker = null;
            let captionController = null;
            const map = document.getElementById("map-visualization");
            const initialMapHidden = map ? map.hidden : false;

            const updateMode = function(value) {
                mode = value;
                if (value !== "vod" && tracking) {
                    tracking.suspend();
                }
                if (marker) {
                    marker.setAvailable(value === "vod");
                }
                if (captionController) {
                    captionController.setAvailable(value === "vod");
                }
                if (map && player_create._internal_view_id === viewId) {
                    map.hidden = value !== "vod" || initialMapHidden;
                }
                if (status) {
                    status.textContent = value === "vod" ? "" : host.dataset[value === "live" ? "hlsLive" : "hlsUnknown"];
                    status.hidden = value === "vod";
                }
            };

            const controller = createHlsController(video, host.dataset.videourl, {
                resume: resume,
                mode: updateMode,
                error: function(key) {
                    if (tracking) {
                        tracking.stop();
                    }
                    if (marker) {
                        marker.stop();
                        marker = null;
                    }
                    if (captionController) {
                        captionController.stop();
                    }
                    if (status) {
                        status.textContent = host.dataset[key === "hls_unsupported" ? "hlsUnsupported" :
                            key === "hls_libraryerror" ? "hlsLibraryerror" : "hlsError"];
                        status.hidden = false;
                    }
                },
                ready: function(hls) {
                    if (disposed || player) {
                        return;
                    }
                    const config = {
                        controls: host.dataset.controls.split(","),
                        autoplay: video.autoplay,
                        settings: ["captions", "speed", "loop"],
                        captions: {update: true},
                        storage: {enabled: true, key: "id-" + viewId},
                        speed: {selected: host.dataset.speed.length > 3, options: host.dataset.speed.split(",")},
                        markers: {
                            enabled: player_create._markers_points(markerConfig).length > 0,
                            points: player_create._markers_points(markerConfig)
                        }
                    };
                    if (hls) {
                        const qualities = [...new Set(hls.levels.map(level => level.height).filter(Boolean))].sort((a, b) => b - a);
                        if (qualities.length) {
                            config.settings.unshift("quality");
                            config.i18n = {qualityLabel: {0: host.dataset.hlsAuto}};
                            config.quality = {
                                default: 0,
                                options: [0].concat(qualities),
                                forced: true,
                                onChange: function(quality) {
                                    const level = Number(quality) === 0 ? -1 :
                                        hls.levels.findIndex(item => item.height === Number(quality));
                                    if (Number(quality) === 0 || level >= 0) {
                                        hls.currentLevel = level;
                                    }
                                }
                            };
                        }
                    }
                    player = new PlayerRender(video, withStrings(config));
                    captionController = Captions.attach(video, player_create._captions_panel(elementId), captionConfig, {
                        player: player, available: mode === "vod",
                        canSeek: host.dataset.showcontrols === "1" && config.controls.includes("progress")
                    });
                    marker = Markers.native(video, player.elements.container, markerConfig, {
                        available: mode === "vod",
                        canSeek: host.dataset.showcontrols === "1" && config.controls.includes("progress"),
                        seek: Captions.seek, settle: Captions.settleSeek
                    });
                }
            });

            tracking = Progress.bindMedia(video, Object.assign(player_create._progress_adapter(viewId), {
                validPosition: controller.validPosition,
                mayReport: () => Captions.mayReport(video)
            }));
            const seek = function(event) {
                if (mode === "vod" && player_create._internal_view_id === viewId &&
                        Number.isFinite(event.detail.goCurrentTime)) {
                    video.currentTime = event.detail.goCurrentTime;
                }
            };
            const resize = function() {
                if (video.videoWidth && video.videoHeight) {
                    player_create._internal_resize(video.videoWidth, video.videoHeight);
                }
            };
            video.addEventListener("loadedmetadata", resize);
            document.addEventListener("setCurrentTime", seek);
            player_create._cleanup_when_removed(elementId, function() {
                disposed = true;
                document.removeEventListener("setCurrentTime", seek);
                tracking.stop();
                video.removeEventListener("loadedmetadata", resize);
                if (captionController) {
                    captionController.stop();
                }
                if (marker) {
                    marker.stop();
                }
                controller.stop();
                if (player) {
                    player.destroy();
                }
            });
            controller.start();
        },

        resource_video: function (view_id, start_currenttime, elementId, isHls, markerConfig, captionConfig) {
            player_create._internal_view_id = view_id;
            if (isHls) {
                player_create.resource_hls(view_id, start_currenttime, elementId, markerConfig, captionConfig);
                return;
            }

            const $element = $(`#${elementId}`);
            const fullurl = $element.attr("data-videourl");
            const autoplay = $element.attr("data-autoplay");
            const showcontrols = $element.attr("data-showcontrols");
            const controls = $element.attr("data-controls");
            const speed = $element.attr("data-speed");

            var embedparameters = "";
            if (showcontrols === "1") {
                embedparameters += "controls ";
            }
            if (autoplay === "true") {
                embedparameters += "autoplay ";
            }

            $element.html(`<video ${embedparameters} crossorigin playsinline id="${elementId}_video"></video>`);
            player_create._error_load(`${elementId}_video`);
            $(`#${elementId}_video`).attr("src", fullurl);

            const config = {
                controls: controls.split(","),
                autoplay: autoplay === "true",
                tooltips: {controls: showcontrols, seek: showcontrols},
                settings: ["captions", "speed", "loop"],
                captions: {update: true},
                storage: {enabled: true, key: "id-" + view_id},
                speed: {selected: speed.length > 3, options: speed.split(",")},
                markers: {
                    enabled: player_create._markers_points(markerConfig).length > 0,
                    points: player_create._markers_points(markerConfig),
                },
            };

            let captionController = null;
            function playerReady(player) {
                var markerController = Markers.native(video, player.elements.container, markerConfig, {
                    canSeek: showcontrols === "1" && config.controls.includes("progress"),
                    seek: Captions.seek, settle: Captions.settleSeek
                });
                const restore = Progress.restorePosition(video, start_currenttime);
                player.on("ready", function() {
                    player_create._internal_resize(16, 9);
                });
                const onVideoSeek = event => { player.currentTime = event.detail.goCurrentTime; };
                document.addEventListener("setCurrentTime", onVideoSeek);
                const tracking = Progress.bindMedia(video, Object.assign(player_create._progress_adapter(view_id), {
                    mayReport: () => Captions.mayReport(video)
                }));
                player_create._cleanup_when_removed(elementId, function() {
                    document.removeEventListener("setCurrentTime", onVideoSeek);
                    tracking.stop();
                    restore();
                    markerController.stop();
                    if (captionController) {
                        captionController.stop();
                    }
                    player.destroy();
                });
            }

            const video = document.querySelector(`#${elementId} video`);

            const player = new PlayerRender(video, withStrings(config));
            captionController = Captions.attach(video, player_create._captions_panel(elementId), captionConfig, {
                player: player, canSeek: showcontrols === "1" && config.controls.includes("progress")
            });
            playerReady(player);

            video.addEventListener("loadedmetadata", function (event) {
                player_create._internal_resize(video.videoWidth, video.videoHeight);
            });
        },

        vimeo: function (view_id, start_currenttime, vimeoid, elementId, markerConfig, captionConfig, canSeek) {
            player_create._internal_view_id = view_id;

            const iframe = document.getElementById(elementId);
            if (!iframe) {
                return;
            }
            const player = new Vimeo.Player(iframe);
            const adapter = player_create._progress_adapter(view_id);
            let tracking;
            const markerController = player_create._markers_create(elementId, markerConfig, time => tracking.seek(time));
            tracking = Progress.bindVimeo(player, adapter, markerController);
            const captionController = Captions.attachRemote(player_create._captions_panel(elementId), captionConfig, {
                canSeek: Boolean(canSeek),
                seek: time => tracking.seek(time).catch(() => {})
            });
            const onVimeoTime = data => captionController.update(data.seconds);
            ["timeupdate", "seeked"].forEach(event => player.on(event, onVimeoTime));
            Promise.all([player.getCurrentTime(), player.getDuration()]).then(values => {
                if (adapter.active()) {
                    markerController.update(values[0], values[1]);
                }
            }).catch(() => {});

            if (start_currenttime > 0) {
                tracking.seek(start_currenttime).catch(() => {});
            }

            const onVimeoSeek = event => tracking.seek(event.detail.goCurrentTime).catch(() => {});
            document.addEventListener("setCurrentTime", onVimeoSeek);
            Promise.all([player.getVideoWidth(), player.getVideoHeight()]).then(dimensions => {
                if (adapter.active()) {
                    player_create._internal_resize(dimensions[0], dimensions[1]);
                }
            }).catch(() => {});
            player_create._cleanup_when_removed(elementId, function() {
                document.removeEventListener("setCurrentTime", onVimeoSeek);
                tracking.stop();
                markerController.stop();
                ["timeupdate", "seeked"].forEach(event => player.off(event, onVimeoTime));
                captionController.stop();
            });
        },

        drive: function (view_id, elementId, playersize) {
            $("#map-visualization").hide();

            player_create._internal_view_id = view_id;

            if (playersize == "4x3") {
                player_create._internal_resize(4, 3);
            } else if (playersize == "16x9") {
                player_create._internal_resize(16, 9);
            } else {
                $("body").removeClass("distraction-free-mode");

                player_create._internal_resize(100, 640);
            }
        },

        embed: function (view_id, start_currenttime, elementId, playersize, markerConfig, trustedOrigin) {
            player_create._internal_view_id = view_id;

            if (playersize == "4x3") {
                player_create._internal_resize(4, 3);
            } else if (playersize == "16x9") {
                player_create._internal_resize(16, 9);
            } else {
                player_create._internal_resize(16, 9);
            }

            const iframe = document.getElementById(elementId);
            if (!iframe || !trustedOrigin) {
                return;
            }
            const adapter = player_create._progress_adapter(view_id);
            const events = Progress.messageEvents(adapter);
            function seek(time) {
                if (!adapter.active() || !iframe.contentWindow) {
                    return false;
                }
                events.reset();
                iframe.contentWindow.postMessage({type: "player:seekTo", currentTime: time}, trustedOrigin);
                return true;
            }
            const markerController = player_create._markers_create(elementId, markerConfig, seek);
            const onEmbedSeek = event => seek(event.detail.goCurrentTime);
            document.addEventListener("setCurrentTime", onEmbedSeek);
            function receiveEmbedMessage(event) {
                if (!adapter.active() || event.source !== iframe.contentWindow || event.origin !== trustedOrigin ||
                        !event.data || event.data.origem !== "supervideo-embed") {
                    return;
                }
                const data = event.data;
                if (data.name === "dimensions" && data.width && data.height) {
                    player_create._internal_resize(data.width, data.height);
                }
                if (["progress", "play", "pause", "ended", "seeking", "seeked"].includes(data.name)) {
                    markerController.update(Number(data.currentTime), Number(data.duration));
                    events.receive(data.currentTime, data.duration, data.name, data.playbackRate ?? data.rate,
                        markerController.mayReport(Number(data.currentTime), data.name === "progress" || data.name === "play"));
                }
            }
            window.addEventListener("message", receiveEmbedMessage);
            player_create._cleanup_when_removed(elementId, function() {
                document.removeEventListener("setCurrentTime", onEmbedSeek);
                window.removeEventListener("message", receiveEmbedMessage);
                events.stop();
                markerController.stop();
            });
        },

        pandavideo: function (view_id, currenttime, elementId, size, markerConfig, trustedOrigin) {
            player_create._internal_resize(size.width, size.height);

            player_create._internal_view_id = view_id;

            const element = document.getElementById(elementId);
            if (!element || !trustedOrigin) {
                return;
            }
            const adapter = player_create._progress_adapter(view_id);
            const seek = time => {
                if (!adapter.active() || !element.contentWindow) {
                    return false;
                }
                element.contentWindow.postMessage({type: "currentTime", parameter: time}, trustedOrigin);
                return true;
            };
            let tracking;
            const markerController = player_create._markers_create(elementId, markerConfig, time => tracking.seek(time));
            tracking = Progress.bindPanda(adapter, seek, currenttime, markerController);
            const receivePandaMessage = event => {
                if (adapter.active() && event.source === element.contentWindow && event.origin === trustedOrigin) {
                    tracking.receive(event.data);
                }
            };
            const onPandaSeek = event => tracking.seek(event.detail.goCurrentTime);
            document.addEventListener("setCurrentTime", onPandaSeek);
            window.addEventListener("message", receivePandaMessage, false);
            player_create._cleanup_when_removed(elementId, function() {
                document.removeEventListener("setCurrentTime", onPandaSeek);
                window.removeEventListener("message", receivePandaMessage, false);
                tracking.stop();
                markerController.stop();
            });
        },

        _error_load: function (elementId) {
            function errorF(e) {
                $(`#${elementId}, #map-visualization`).hide();
                //$("body").removeClass("distraction-free-mode");

                switch (e.target.error.code) {
                    case e.target.error.MEDIA_ERR_ABORTED:
                        $("#error_media_err_aborted").show();
                        break;
                    case e.target.error.MEDIA_ERR_NETWORK:
                        $("#error_media_err_network").show();
                        break;
                    case e.target.error.MEDIA_ERR_DECODE:
                        $("#error_media_err_decode").show();
                        break;
                    case e.target.error.MEDIA_ERR_SRC_NOT_SUPPORTED:
                        $("#error_media_err_src_not_supported").show();
                        break;
                    default:
                        $("#error_default").show();
                        break;
                }
            }

            var videoElem = document.getElementById(elementId);
            videoElem.addEventListener("error", errorF);
        },

        _internal_resize__width: 0,
        _internal_resize__height: 0,
        _internal_resize: function (width, height) {
            player_create._internal_resize__width = width;
            player_create._internal_resize__height = height;

            $(window).resize(player_create._internal_max_height__resizePage);
            player_create._internal_max_height__resizePage();
        },

        _internal_max_height__resizePage: function () {
            var $supervideoArea = $("#supervideo_area_embed");
            if (!$supervideoArea.length) {
                return;
            }

            var mediaWidth = Number(player_create._internal_resize__width);
            var mediaHeight = Number(player_create._internal_resize__height);

            if (!mediaWidth || !mediaHeight || mediaWidth <= 0 || mediaHeight <= 0) {
                return;
            }

            // visualViewport is more accurate on mobile when browser bars are visible.
            var windowHeight = window.visualViewport ?
                window.visualViewport.height :
                (window.innerHeight || $(window).height());

            var maxHeight;

            if ($("body").hasClass("distraction-free-mode")) {
                var style = window.getComputedStyle($supervideoArea[0]);

                var marginTop = parseFloat(style.marginTop) || 0;
                var marginBottom = parseFloat(style.marginBottom) || 0;

                maxHeight = windowHeight - marginTop - marginBottom -90; // 90 of the map.
            } else {
                // Moodle Boost and most Boost-based themes.
                var headerHeight = $("nav.navbar.fixed-top:visible").outerHeight() || 0;

                // Fallback for themes that use another header structure.
                if (!headerHeight) {
                    headerHeight = $("#header:visible").outerHeight() || 0;
                }

                maxHeight = windowHeight - headerHeight;
            }
            maxHeight = Math.max(1, maxHeight);

            // Used by Drive when the requested size is a fixed 640px height.
            var fixedHeightMode = mediaWidth === 100 && mediaHeight === 640;

            // The area always has the shape of the video, so the player adds no black bars and hides no controls.
            // It follows its container (e.g. when a drawer opens), but can NEVER be taller than the visible area.
            $supervideoArea.css({
                "width": fixedHeightMode ? "100%" : `min(100%, ${maxHeight * mediaWidth / mediaHeight}px)`,
                "height": fixedHeightMode ? Math.min(mediaHeight, maxHeight) : "auto",
                "max-height": maxHeight,
                "padding-bottom": 0,
                "margin-left": "auto",
                "margin-right": "auto",
                "aspect-ratio": fixedHeightMode ? "auto" : `${mediaWidth} / ${mediaHeight}`,
            });

            $supervideoArea.find("video, iframe").css({
                "max-height": maxHeight,
            });
        },

        _internal_view_id: 0,
        _internal_progress_length: 100,
        _internal_sizenum: -1,
        _internal_tracker: null,
        _internal_config: null,
        _internal_map_created: false,

        configure_progress: function(key, interval, map, duration = 0, percent = null) {
            if (player_create._internal_tracker) {
                player_create._internal_tracker.close();
            }
            player_create._internal_tracker = null;
            player_create._internal_map_created = false;
            $("#map-visualization .map, #map-visualization .clique").empty();
            let savedMap = {};
            try {
                savedMap = JSON.parse(map || "{}");
            } catch (error) {
                // Old malformed maps are not evidence of watched segments.
            }
            player_create._internal_config = {key, interval, map: savedMap, duration, percent};
            if (!player_create._internal_pagehide) {
                player_create._internal_pagehide = event => {
                    if (player_create._internal_tracker) {
                        if (event.persisted) {
                            player_create._internal_tracker.suspend();
                        } else {
                            player_create._internal_tracker.close();
                        }
                    }
                };
                window.addEventListener("pagehide", player_create._internal_pagehide);
            }
        },

        _internal_saveprogress: function(currenttime, duration, event = "progress", rate = 1, observedAt = Date.now()) {
            if (!player_create._internal_config || !Number.isFinite(Number(duration)) || duration < 1) {
                return;
            }
            if (!player_create._internal_tracker) {
                const config = player_create._internal_config;
                let errorNotified = false;
                player_create._internal_tracker = Progress.create({
                    key: config.key,
                    interval: config.interval,
                    map: config.map,
                    duration: config.duration,
                    percent: config.percent,
                    viewid: player_create._internal_view_id,
                    send: payload => Ajax.call([{methodname: "mod_supervideo_progress_save", args: payload}])[0],
                    change: (map, percent, time, total) => {
                        if (player_create._internal_config === config) {
                            player_create._internal_showprogress(map, percent, time, total);
                        }
                    },
                    confirm: () => {
                        errorNotified = false;
                    },
                    error: error => {
                        if (!errorNotified && player_create._internal_config === config) {
                            errorNotified = true;
                            Notification.exception(error);
                        }
                    }
                });
            }
            player_create._internal_tracker.observe(currenttime, duration, event, rate, observedAt);
        },

        _progress_adapter: function(viewid) {
            const config = player_create._internal_config;
            const active = () => config === player_create._internal_config && viewid === player_create._internal_view_id;
            return {
                active: active,
                observe: (time, duration, event, rate, observedAt) => {
                    if (active()) {
                        player_create._internal_saveprogress(time, duration, event, rate, observedAt);
                    }
                },
                discontinuity: time => {
                    if (active()) {
                        player_create._internal_reset_sample(time);
                    }
                }
            };
        },

        _internal_reset_sample: function(time) {
            if (player_create._internal_tracker) {
                player_create._internal_tracker.discontinuity(time);
            }
        },

        _internal_showprogress: function(map, percent, currenttime, duration) {
            if (!player_create._internal_map_created || player_create._internal_map_duration !== duration) {
                $("#map-visualization .map, #map-visualization .clique").empty();
                player_create._internal_map_duration = duration;
                player_create._internal_map_created = true;
                player_create._internal_progress_create(duration);
            }
            for (let j = 1; j <= player_create._internal_progress_length; j++) {
                $(`#map-visualization-${j}`).css({opacity: map[j] ? 1 : ""});
            }
            if ($("body").hasClass("distraction-free-mode")) {
                var $map = $("#map-visualization");
                if ($map.length && !$map.is(":hidden")) {
                    if (currenttime > (duration * .90)) {
                        if (player_create._internal_sizenum != 1) {
                            $(".activity-navigation").hide();
                            $map.addClass("fixed-booton");
                            player_create._internal_max_height__resizePage();
                            player_create._internal_sizenum = 1;
                        }
                    } else {
                        if (player_create._internal_sizenum != 2) {
                            $(".activity-navigation").show();
                            $map.removeClass("fixed-booton");
                            player_create._internal_max_height__resizePage();
                            player_create._internal_sizenum = 2;
                        }
                    }
                } else {
                    if (player_create._internal_sizenum != 3) {
                        $(".activity-navigation").show();
                        $map.removeClass("fixed-booton");
                        player_create._internal_max_height__resizePage();
                        player_create._internal_sizenum = 3;
                    }
                }
            }

            $("#your-map-view span").html(`${percent}%`);
        },

        _internal_progress_create: function (duration) {

            var $map = $("#map-visualization .map");
            if (!$map.length) {
                return;
            }

            player_create._internal_progress_length = Math.min(100, Math.floor(duration));
            for (let i = 1; i <= player_create._internal_progress_length; i++) {
                var $map_item = $(`<div id="map-visualization-${i}">`);
                $map.append($map_item);

                // Map Clik
                var mapTitle = Math.floor(duration / player_create._internal_progress_length * i);

                var hours = Math.floor(mapTitle / 3600);
                var minutes = (Math.floor(mapTitle / 60)) % 60;
                var seconds = mapTitle % 60;

                var tempo = minutes + ":" + seconds;
                if (hours) {
                    tempo = hours + ":" + minutes + ":" + seconds;
                }
                var $map_clique =
                    $("<div></div>")
                        .attr("title", tempo)
                        .attr("data-currenttime", mapTitle)
                        .click(function () {
                            var _setCurrentTime = $(this).attr("data-currenttime");
                            _setCurrentTime = parseInt(_setCurrentTime);

                            var event = document.createEvent("CustomEvent");
                            event.initCustomEvent("setCurrentTime", true, true, {goCurrentTime: _setCurrentTime});
                            document.dispatchEvent(event);
                        });
                $("#map-visualization .clique").append($map_clique);
            }
        }
    };
    return player_create;
});
