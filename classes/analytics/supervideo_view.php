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
     * Lock writes to one authenticated viewing record.
     *
     * @param int $viewid Viewing record.
     * @return \core\lock\lock
     */
    private static function lock(int $viewid) {
        $factory = \core\lock\lock_config::get_lock_factory('mod_supervideo_progress');
        $lock = $factory->get_lock((string)$viewid, 10);
        if (!$lock) {
            throw new moodle_exception('locktimeout', 'error');
        }
        return $lock;
    }

    /**
     * Derive a scoped key without exposing the stored random secret.
     *
     * @param object $view Owned viewing record.
     * @return string
     */
    private static function key(object $view): string {
        return hash_hmac('sha256', "{$view->id}:{$view->user_id}:{$view->cm_id}", $view->progresssecret);
    }

    /**
     * Issue the progress key when rendering authorised playback, including upgraded views.
     *
     * @param int $viewid Viewing record.
     * @return string
     */
    public static function progress_key(int $viewid): string {
        global $DB, $USER;
        if (!$viewid) {
            return '';
        }
        $lock = self::lock($viewid);
        try {
            $view = $DB->get_record('supervideo_view', ['id' => $viewid, 'user_id' => $USER->id], '*', MUST_EXIST);
            if (empty($view->progresssecret)) {
                $view->progresssecret = bin2hex(random_bytes(32));
                $DB->set_field('supervideo_view', 'progresssecret', $view->progresssecret, ['id' => $viewid]);
            }
            return self::key($view);
        } finally {
            $lock->release();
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

        $sql = "SELECT * FROM {supervideo_view} WHERE cm_id = :cm_id AND user_id = :user_id ORDER BY id DESC LIMIT 1";
        $supervideoview = $DB->get_record_sql($sql, ["cm_id" => $cmid, "user_id" => $USER->id]);

        if ($supervideoview) {
            if ($supervideoview->percent < 100) {
                if ($supervideoview->duration > 0 && $supervideoview->currenttime >= $supervideoview->duration - 1) {
                    // A previous incomplete viewing may have reached the end; allow the missing segments to be replayed.
                    $supervideoview->currenttime = 0;
                }
                return $supervideoview;
            }
        }

        return self::internal_create($cmid);
    }

    /**
     * Function internal_create
     *
     * @param $cmid
     *
     * @return object
     */
    private static function internal_create($cmid) {
        global $USER, $DB;

        $supervideoview = (object)[
            "cm_id" => $cmid,
            "user_id" => $USER->id,
            "currenttime" => 0,
            "duration" => 0,
            "percent" => 0,
            "map" => "{}",
            "timecreated" => time(),
            "timemodified" => time(),
        ];

        try {
            $supervideoview->id = $DB->insert_record("supervideo_view", $supervideoview);
        } catch (dml_exception $e) {
            return (object)['id' => 0];
        }

        return $supervideoview;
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

        $lock = self::lock($viewid);
        try {
            $view = $DB->get_record('supervideo_view', ['id' => $viewid, 'user_id' => $USER->id], '*', MUST_EXIST);
            if (empty($view->progresssecret) || !hash_equals(self::key($view), $key)) {
                throw new \invalid_parameter_exception('Invalid progress key. Reload the activity.');
            }

            // A stable duration is essential: segment indices must keep their original meaning.
            if ($view->duration > 0 && $duration > 0 && abs($duration - (int)$view->duration) > 1) {
                throw new \invalid_parameter_exception('The reported video duration has changed.');
            }
            $duration = (int)$view->duration ?: $duration;
            $currenttime = min($currenttime, $duration);
            $length = min(100, $duration);
            $stored = json_decode($view->map ?? '{}', true);
            $map = is_array($stored) ? $stored : [];
            $state = json_decode($view->progressstate ?? '{}', true) ?: [];
            $batches = $state['batches'] ?? [];
            if (in_array($batchid, $batches, true)) {
                return ['success' => true, 'exec' => 'OK', 'map' => $view->map, 'percent' => (int)$view->percent];
            }
            $now = (int)round(microtime(true) * 1000);
            $rate = max(0.25, min(self::maximum_rate(), $rate));
            $last = (int)($state['clock'] ?? $now);
            $playing = !empty($state['playing']);
            $credit = (float)($state['credit'] ?? 0);
            $cost = $length > 0 ? $duration * 1000 / $length : 1000;
            // Keep only a bounded reserve: a paused or abandoned player cannot bank unlimited credit.
            $window = max(30, 2 * self::progress_interval()) * 1000;
            if ($playing) {
                $previousrate = max(0.25, min(self::maximum_rate(), (float)($state['rate'] ?? 1)));
                $elapsed = max(0, min($window, $now - $last));
                $credit += $elapsed * $previousrate;
            }
            // Allow one bounded initial rounding/network tolerance, not one per request.
            if ($playing && $now > $last && empty($state['tolerance'])) {
                $credit += min(500, $cost);
                $state['tolerance'] = true;
            }
            $credit = min($credit, max($cost, $window * self::maximum_rate()));
            if ($length > 0 && $playing && $event !== 'play') {
                foreach ($incomingmap as $position => $watched) {
                    if ($position < 1 || $position > $length || !$watched || !empty($map[$position])) {
                        continue;
                    }
                    if ($credit + 0.001 < $cost) {
                        break;
                    }
                    $map[$position] = 1;
                    $credit -= $cost;
                }
            }
            ksort($map);
            $view->duration = $duration;
            $view->currenttime = $currenttime;
            $view->map = json_encode($map);
            $view->percent = max((int)$view->percent, self::calculate_percent_from_map($view->map, $duration));
            $view->timemodified = time();
            $view->progressstate = json_encode([
                'clock' => $now,
                'playing' => in_array($event, ['play', 'progress'], true),
                'rate' => $rate,
                'credit' => max(0, $credit),
                'tolerance' => !empty($state['tolerance']),
                'batches' => array_slice(array_merge($batches, [$batchid]), -64),
            ]);
            $DB->update_record('supervideo_view', $view);

            require_once("{$CFG->dirroot}/mod/supervideo/classes/grade/grades_util.php");
            grades_util::update($view->cm_id, $view->percent);
            return ['success' => true, 'exec' => 'OK', 'map' => $view->map, 'percent' => (int)$view->percent];
        } finally {
            $lock->release();
        }
    }

    /**
     * Calculate the watched percentage using the saved view map.
     *
     * @param string $map
     * @param int $duration
     *
     * @return int
     */
    private static function calculate_percent_from_map($map, $duration) {
        $duration = (int)$duration;
        if ($duration <= 0) {
            return 0;
        }

        $viewmap = json_decode($map, true);
        if (!is_array($viewmap)) {
            return 0;
        }

        $progresslength = $duration <= 100 ? $duration : 100;
        if ($progresslength <= 0) {
            return 0;
        }

        $watched = 0;
        for ($i = 1; $i <= $progresslength; $i++) {
            if (!empty($viewmap[$i])) {
                $watched++;
            }
        }

        return min(100, (int)floor($watched / $progresslength * 100));
    }
}
