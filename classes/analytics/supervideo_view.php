<?php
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
 * Supervideo View implementation for mod_supervideo.
 *
 * @package   mod_supervideo
 * @copyright 2024 Eduardo Kraus {@link https://eduardokraus.com}
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_supervideo\analytics;

use coding_exception;
use dml_exception;
use mod_supervideo\grade\grades_util;
use moodle_exception;

/**
 * Supervideo View implementation for mod_supervideo.
 */
class supervideo_view {
    /** @var int Default batch interval in seconds. */
    const DEFAULT_PROGRESS_INTERVAL = 10;
    /** @var int[] Admin-selectable batch intervals, in seconds. */
    const PROGRESS_INTERVALS = [5, 10, 15, 20, 30, 60];
    /** @var int Number of concurrent authorised player instances per viewing. */
    const MAX_PROGRESS_SESSIONS = 16;
    /** @var int Lifetime of an issued player key, in milliseconds. */
    const PROGRESS_SESSION_LIFETIME = 86400000;
    /** @var int Maximum media duration representable by the progress service. */
    const MAX_PROGRESS_DURATION = 2147483647;

    /**
     * Return the configured batch interval.
     *
     * @return int
     */
    public static function progress_interval(): int {
        $interval = (int)get_config('supervideo', 'progressinterval');
        return in_array($interval, self::PROGRESS_INTERVALS, true) ? $interval : self::DEFAULT_PROGRESS_INTERVAL;
    }

    /**
     * Serialize creation, progress and academic writes for one user and activity.
     *
     * @param int $cmid Course module.
     * @param int $userid User.
     * @return \core\lock\lock
     */
    public static function lock(int $cmid, int $userid) {
        $factory = \core\lock\lock_config::get_lock_factory('mod_supervideo_progress');
        $lock = $factory->get_lock("activity:{$cmid}:{$userid}", 10);
        if (!$lock) {
            throw new moodle_exception('locktimeout', 'error');
        }
        return $lock;
    }

    /**
     * Fingerprint the server-configured source, not a URL supplied by the player.
     * Uploaded files include their Moodle content hashes; historical views remain intact.
     *
     * @param int $cmid Course module ID.
     * @return string
     */
    private static function source_hash(int $cmid): string {
        global $DB;
        $cm = get_coursemodule_from_id('supervideo', $cmid, 0, false, MUST_EXIST);
        $activity = $DB->get_record('supervideo', ['id' => $cm->instance], 'id, origem, videourl, ottflix_ia', MUST_EXIST);
        $source = [(string)$activity->origem, (string)$activity->videourl, (string)$activity->ottflix_ia];
        if ($activity->origem === 'upload') {
            $context = \context_module::instance($cmid);
            $files = get_file_storage()->get_area_files($context->id, 'mod_supervideo', 'content', false,
                'filepath, filename, itemid', false);
            foreach ($files as $file) {
                $source[] = [$file->get_filepath(), $file->get_filename(), $file->get_contenthash()];
            }
        }
        return hash('sha256', serialize($source));
    }

    /**
     * Decode internal state without trusting legacy or malformed session data.
     *
     * @param object $view Viewing record.
     * @return array
     */
    private static function state(object $view): array {
        $state = json_decode($view->progressstate ?? '{}', true);
        return is_array($state) ? $state : [];
    }

    /**
     * Derive a scoped player key without exposing the stored random secret.
     *
     * @param object $view Owned viewing record.
     * @param string $sessionid Server-issued player instance ID.
     * @param string $source Current source fingerprint.
     * @return string
     */
    private static function key(object $view, string $sessionid, string $source): string {
        $scope = "{$view->id}:{$view->user_id}:{$view->cm_id}:{$sessionid}:{$source}";
        return $sessionid . hash_hmac('sha256', $scope, $view->progresssecret);
    }

    /**
     * Issue a new bounded player session on authorised playback.
     *
     * @param int $viewid Viewing record.
     * @return string
     */
    public static function progress_key(int $viewid): string {
        global $DB, $USER;
        if (!$viewid) {
            return '';
        }
        $identity = $DB->get_record('supervideo_view', ['id' => $viewid, 'user_id' => $USER->id], 'cm_id', MUST_EXIST);
        $lock = self::lock((int)$identity->cm_id, (int)$USER->id);
        try {
            $view = $DB->get_record('supervideo_view',
                ['id' => $viewid, 'user_id' => $USER->id, 'cm_id' => $identity->cm_id], '*', MUST_EXIST);
            require_capability('mod/supervideo:view', \context_module::instance($view->cm_id));
            $source = self::source_hash((int)$view->cm_id);
            $state = self::state($view);
            if (!empty($state['source']) && !hash_equals((string)$state['source'], $source)) {
                throw new \invalid_parameter_exception('The video source has changed. Reload the activity.');
            }
            $now = (int)round(microtime(true) * 1000);
            if (empty($view->progresssecret)) {
                $view->progresssecret = bin2hex(random_bytes(32));
            }
            // Old keys and their unbound clock are not carried into the new protocol.
            if (!isset($state['sessions']) || !is_array($state['sessions'])) {
                $state = [
                    'source' => $source,
                    'clock' => $now,
                    'credit' => 0,
                    'tolerance' => !empty($state['tolerance']),
                    'endtolerance' => !empty($state['endtolerance']),
                    'sessions' => [],
                ];
            }
            $state['source'] = $source;
            $sessions = array_filter($state['sessions'], static function($session) use ($now) {
                return is_array($session) && (int)($session['expires'] ?? 0) > $now;
            });
            // Evict the oldest idle/least recently used session, never reuse its identifier.
            uasort($sessions, static function($first, $second) {
                $active = (int)!empty($first['playing']) <=> (int)!empty($second['playing']);
                return $active ?: ((int)($first['lastseen'] ?? 0) <=> (int)($second['lastseen'] ?? 0));
            });
            $sessions = array_slice($sessions, -(self::MAX_PROGRESS_SESSIONS - 1), null, true);
            $sessionid = bin2hex(random_bytes(12));
            $sessions[$sessionid] = [
                'sequence' => 0,
                'expires' => $now + self::PROGRESS_SESSION_LIFETIME,
                'lastseen' => $now,
                'playing' => false,
                'rate' => 1,
            ];
            $state['sessions'] = $sessions;
            $view->progressstate = json_encode($state);
            $DB->update_record('supervideo_view', $view);
            return self::key($view, $sessionid, $source);
        } finally {
            $lock->release();
        }
    }

    /**
     * Validate media dimensions and lifecycle values before granting time credit.
     *
     * @param int $currenttime Current position.
     * @param int $duration Media duration.
     * @param string $event Player event.
     * @param float $rate Requested playback rate.
     * @return void
     */
    public static function validate_batch(int $currenttime, int $duration, string $event, float $rate): void {
        if ($duration < 1 || $duration > self::MAX_PROGRESS_DURATION || $currenttime < 0 || $currenttime > $duration) {
            throw new \invalid_parameter_exception('Invalid video duration or playback position.');
        }
        if (!in_array($event, ['play', 'pause', 'progress', 'ended'], true)) {
            throw new \invalid_parameter_exception('Invalid playback event.');
        }
        if (!is_finite($rate) || $rate <= 0 || $rate > 4) {
            throw new \invalid_parameter_exception('Invalid playback rate.');
        }
    }

    /**
     * Return the maximum permitted playback multiplier.
     *
     * @return float
     */
    public static function maximum_rate(): float {
        $rates = array_map('floatval', explode(',', (string)get_config('supervideo', 'speed')));
        return max(1.0, min(4.0, max($rates)));
    }

    /**
     * Create function.
     *
     * @param $cmid
     *
     * @return object
     *
     * @throws dml_exception
     */
    public static function create($cmid) {
        global $USER, $DB;

        // Two tabs loading together must not create separate incomplete records and separate time budgets.
        $lock = self::lock((int)$cmid, (int)$USER->id);
        try {
            $source = self::source_hash((int)$cmid);
            $records = $DB->get_records('supervideo_view', ['cm_id' => $cmid, 'user_id' => $USER->id], 'id DESC',
                '*', 0, 1);
            $supervideoview = reset($records);
            // Old releases created a new empty row when the previous attempt reached the end.
            // Recover the newest substantive attempt behind those unused legacy placeholders,
            // without merging independent attempts or modifying any historical row.
            if ($supervideoview && (int)$supervideoview->duration === 0 && (int)$supervideoview->percent === 0 &&
                    empty($supervideoview->progresssecret) && empty(self::state($supervideoview)) &&
                    progress_map::decode($supervideoview->map, 0) === []) {
                $older = $DB->get_records_select('supervideo_view',
                    'cm_id = :cmid AND user_id = :userid AND id < :viewid AND (duration > 0 OR percent > 0)',
                    ['cmid' => $cmid, 'userid' => $USER->id, 'viewid' => $supervideoview->id], 'id DESC', '*', 0, 1);
                if ($older) {
                    $supervideoview = reset($older);
                }
            }
            if ($supervideoview && progress_map::clamp_percent($supervideoview->percent) < 100) {
                $state = self::state($supervideoview);
                $duration = (int)$supervideoview->duration;
                $map = progress_map::decode($supervideoview->map, $duration);
                // Unreadable maps or evidence without a timeline remain intact as history.
                if ($map !== null && $duration >= 0 && $duration <= self::MAX_PROGRESS_DURATION &&
                        ($duration > 0 || (!$map && !(int)$supervideoview->percent)) &&
                        (empty($state['source']) || hash_equals((string)$state['source'], $source))) {
                    $supervideoview->map = progress_map::encode($map);
                    $supervideoview->percent = progress_map::clamp_percent($supervideoview->percent);
                    $supervideoview->currenttime = progress_map::resume((int)$supervideoview->currenttime, $duration, $map);
                    return $supervideoview;
                }
            }

            // A different source receives new progress; old records, grades and completion are not deleted.
            return self::internal_create($cmid, $source);
        } finally {
            $lock->release();
        }
    }

    /**
     * Function internal_create
     *
     * @param int $cmid Course module.
     * @param string $source Source fingerprint.
     * @return object
     */
    private static function internal_create($cmid, string $source) {
        global $USER, $DB;

        $supervideoview = (object)[
            "cm_id" => $cmid,
            "user_id" => $USER->id,
            "currenttime" => 0,
            "duration" => 0,
            "percent" => 0,
            "map" => "{}",
            "progressstate" => json_encode(['source' => $source]),
            "timecreated" => time(),
            "timemodified" => time(),
        ];

        $supervideoview->id = $DB->insert_record("supervideo_view", $supervideoview);

        return $supervideoview;
    }

    /**
     * Highest recorded academic progress across attempts, including pre-batching history.
     *
     * @param int $cmid Course module.
     * @param int $userid User.
     * @return int
     */
    public static function best_percent(int $cmid, int $userid): int {
        global $DB;
        return progress_map::clamp_percent($DB->get_field_sql(
            "SELECT MAX(percent) FROM {supervideo_view} WHERE cm_id = :cmid AND user_id = :userid",
            ['cmid' => $cmid, 'userid' => $userid]
        ));
    }

    /**
     * Return the canonical acknowledged map, never candidate or arbitrary legacy keys.
     *
     * @param object $view Stored viewing.
     * @return array
     */
    private static function acknowledgement(object $view): array {
        $duration = (int)$view->duration;
        $map = progress_map::decode($view->map, $duration) ?? [];
        return [
            'success' => true,
            'exec' => 'OK',
            'map' => progress_map::encode($map),
            'percent' => progress_map::clamp_percent($view->percent),
            'duration' => $duration,
        ];
    }

    /**
     * Merge the batch under a record lock. The browser cannot set the grade or percentage.
     * Credit is based on server-observed elapsed time, only while playback is active.
     *
     * @param int $viewid Viewing record.
     * @param int $currenttime Reported position in seconds.
     * @param int $duration Reported media duration.
     * @param array $incomingmap Candidate watched segments.
     * @param string $key Server-issued playback key.
     * @param string $batchid Unique batch identifier.
     * @param string $event Playback event.
     * @param float $rate Reported playback speed, bounded by site policy.
     * @return array Authoritative acknowledgement.
     */
    public static function update(
        int $viewid,
        int $currenttime,
        int $duration,
        array $incomingmap,
        string $key,
        string $batchid,
        string $event,
        float $rate
    ): array {
        global $DB, $USER, $CFG;

        self::validate_batch($currenttime, $duration, $event, $rate);
        if (!preg_match('/^[a-f0-9]{88}$/D', $key) || !preg_match('/^[a-f0-9]{32}$/D', $batchid)) {
            throw new \invalid_parameter_exception('Invalid progress key or batch identifier. Reload the activity.');
        }
        $sessionid = substr($key, 0, 24);
        if (!hash_equals($sessionid, substr($batchid, 0, 24))) {
            throw new \invalid_parameter_exception('Progress batch does not belong to this player.');
        }
        $sequence = hexdec(substr($batchid, 24));
        if ($sequence < 1) {
            throw new \invalid_parameter_exception('Invalid progress batch sequence.');
        }

        $identity = $DB->get_record('supervideo_view', ['id' => $viewid, 'user_id' => $USER->id], 'cm_id', MUST_EXIST);
        $lock = self::lock((int)$identity->cm_id, (int)$USER->id);
        try {
            $view = $DB->get_record('supervideo_view',
                ['id' => $viewid, 'user_id' => $USER->id, 'cm_id' => $identity->cm_id], '*', MUST_EXIST);
            $state = self::state($view);
            $source = self::source_hash((int)$view->cm_id);
            $now = (int)round(microtime(true) * 1000);
            $sessions = $state['sessions'] ?? [];
            if (empty($view->progresssecret) || empty($state['source']) || !hash_equals((string)$state['source'], $source) ||
                    !hash_equals(self::key($view, $sessionid, $source), $key) ||
                    !isset($sessions[$sessionid]) || (int)$sessions[$sessionid]['expires'] <= $now) {
                throw new \invalid_parameter_exception('Invalid or expired progress key. Reload the activity.');
            }
            $session = $sessions[$sessionid];
            // A high-water mark per server-issued session rejects any replay, even after thousands of batches.
            if ($sequence <= (int)$session['sequence']) {
                return self::acknowledgement($view);
            }

            // Stable duration preserves the meaning of stored segment indices. A new source gets a new view.
            if ($view->duration > 0 && abs($duration - (int)$view->duration) > 1) {
                throw new \invalid_parameter_exception('The reported video duration has changed.');
            }
            $reported = $duration;
            $duration = (int)$view->duration ?: $duration;
            if ($duration !== $reported) {
                $incomingmap = progress_map::rebase($incomingmap, $reported, $duration);
                $currenttime = (int)floor($currenttime * (float)$duration / $reported);
            } else {
                $incomingmap = progress_map::normalize($incomingmap, $duration);
            }
            $currenttime = min($currenttime, $duration);
            $length = progress_map::length($duration);
            $map = progress_map::decode($view->map, (int)$view->duration);
            if ($map === null || ((int)$view->duration < 1 && ($map || (int)$view->percent > 0))) {
                throw new \invalid_parameter_exception('The historical progress has no usable timeline. Reopen the activity.');
            }
            $rate = min(self::maximum_rate(), $rate);
            // A server clock adjustment must not allow an interval to earn credit twice.
            $last = (int)($state['clock'] ?? $now);
            $now = max($now, $last);
            $playing = !empty($session['playing']);
            $credit = max(0.0, (float)($state['credit'] ?? 0));
            $cost = $duration * 1000 / $length;
            $window = max(30, 2 * self::progress_interval()) * 1000;

            // Use a single non-additive budget for all tabs. No session may bank time beyond its last heartbeat.
            $earned = 0.0;
            foreach ($sessions as $id => $player) {
                if (!empty($player['playing'])) {
                    $until = min($now, (int)$player['lastseen'] + $window, (int)$player['expires']);
                    $from = max($last, (int)$player['lastseen']);
                    $elapsed = max(0, $until - $from);
                    $previousrate = max(0.0, min(self::maximum_rate(), (float)$player['rate']));
                    $earned = max($earned, $elapsed * $previousrate);
                }
                if ((int)$player['expires'] <= $now) {
                    unset($sessions[$id]);
                }
            }
            $credit += $earned;
            if ($earned > 0 && empty($state['tolerance'])) {
                $credit += min(500, $cost);
                $state['tolerance'] = true;
            }
            // Spend credit before bounding the unused balance. A long segment can become
            // affordable between heartbeats; capping first discards part of that heartbeat.
            if ($playing && $event !== 'play') {
                ksort($incomingmap);
                foreach ($incomingmap as $position => $watched) {
                    if (!is_int($position) || $position < 1 || $position > $length ||
                            ($watched !== 1 && $watched !== true) || !empty($map[$position])) {
                        continue;
                    }
                    if ($credit + 0.001 < $cost) {
                        // Network latency can make the final receipt slightly earlier than the
                        // play receipt plus the media duration. Allow at most 499 additional
                        // milliseconds once per view, only for the last candidate at the end.
                        // Together with the initial allowance this remains below one second.
                        if ($event !== 'ended' || $currenttime !== $duration || count($map) !== $length - 1 ||
                                $earned <= 0 || !empty($state['endtolerance']) || $cost - $credit > 499) {
                            break;
                        }
                        $credit = $cost;
                        $state['endtolerance'] = true;
                    }
                    $map[$position] = 1;
                    $credit -= $cost;
                }
            }
            // A progress or ended request cannot start a session. It must first send play.
            $resumeowner = $state['resumeowner'] ?? null;
            if ($event === 'play') {
                $resumeowner = $sessionid;
            } else if ($playing && $event === 'progress' && $resumeowner !== $sessionid) {
                $owner = $sessions[$resumeowner] ?? null;
                if (!$owner || empty($owner['playing']) || (int)$owner['lastseen'] + $window <= $now) {
                    $resumeowner = $sessionid;
                }
            } else if ($resumeowner === null && $playing) {
                $resumeowner = $sessionid;
            }
            $session['playing'] = $event === 'play' || ($event === 'progress' && $playing);
            $session['rate'] = $rate;
            $session['lastseen'] = $now;
            $session['sequence'] = $sequence;
            $sessions[$sessionid] = $session;
            $anyplaying = false;
            foreach ($sessions as $player) {
                if (!empty($player['playing']) && (int)$player['lastseen'] + $window > $now) {
                    $anyplaying = true;
                    break;
                }
            }
            // Bound only unused credit. Leave room for one unfinished segment plus
            // a heartbeat window, and keep at most one earned segment across a pause.
            $credit = min($credit, $anyplaying ? $cost + $window * self::maximum_rate() : $cost);

            ksort($map);
            // Unstarted sessions cannot establish or change the canonical duration/position.
            if ($event === 'play' || $playing) {
                $view->duration = $duration;
                if ($resumeowner === $sessionid) {
                    $view->currenttime = $currenttime;
                }
                $view->map = progress_map::encode($map);
                $view->percent = max(progress_map::clamp_percent($view->percent), progress_map::percent($map, $duration));
                $view->timemodified = time();
            }
            $view->progressstate = json_encode([
                'source' => $source,
                'clock' => $now,
                'credit' => max(0, $credit),
                'tolerance' => !empty($state['tolerance']),
                'endtolerance' => !empty($state['endtolerance']),
                'sessions' => $sessions,
                'resumeowner' => $resumeowner,
            ]);
            // Persist the sequence and resulting grade in the same delegated transaction.
            $transaction = $DB->start_delegated_transaction();
            try {
                $DB->update_record('supervideo_view', $view);
                if ($event === 'play' || $playing) {
                    require_once("{$CFG->dirroot}/mod/supervideo/classes/grade/grades_util.php");
                    grades_util::update($view->cm_id);
                }
                $transaction->allow_commit();
            } catch (\Throwable $exception) {
                $transaction->rollback($exception);
            }
            return self::acknowledgement($view);
        } finally {
            $lock->release();
        }
    }

}
