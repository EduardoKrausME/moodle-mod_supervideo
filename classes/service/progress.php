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

namespace mod_supervideo\service;

use coding_exception;
use context_module;
use dml_exception;
use external_api;
use external_function_parameters;
use external_single_structure;
use external_value;
use invalid_parameter_exception;
use mod_supervideo\analytics\supervideo_view;
use moodle_exception;

defined('MOODLE_INTERNAL') || die;

global $CFG;
require_once("{$CFG->libdir}/externallib.php");

/**
 * Service progress for mod_supervideo.
 *
 * @package   mod_supervideo
 * @copyright 2024 Eduardo Kraus {@link https://eduardokraus.com}
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class progress extends external_api {
    /**
     * Describes the parameters for save
     *
     * @return external_function_parameters
     */
    public static function save_parameters() {
        return new external_function_parameters([
            'view_id' => new external_value(PARAM_INT, 'The instance id', VALUE_REQUIRED),
            'currenttime' => new external_value(PARAM_INT, 'The current time', VALUE_REQUIRED),
            'duration' => new external_value(PARAM_INT, 'The duration', VALUE_REQUIRED),
            'percent' => new external_value(PARAM_INT, 'The percent', VALUE_REQUIRED),
            'map' => new external_value(PARAM_RAW, 'The map', VALUE_REQUIRED),
            'key' => new external_value(PARAM_RAW, 'Server-issued progress key', VALUE_REQUIRED),
            'batchid' => new external_value(PARAM_RAW, 'Unique batch identifier', VALUE_REQUIRED),
            'event' => new external_value(PARAM_ALPHA, 'Playback event', VALUE_REQUIRED),
            'rate' => new external_value(PARAM_FLOAT, 'Playback speed', VALUE_DEFAULT, 1),
        ]);
    }

    /**
     * Record watch time
     *
     * @param int $viewid
     * @param int $currenttime
     * @param int $duration
     * @param int $percent
     *
     * @param string $map Candidate segments.
     * @param string $key Server-issued progress key.
     * @param string $batchid Unique batch identifier.
     * @param string $event Playback event.
     * @param float $rate Playback speed.
     *
     * @return array
     *
     * @throws coding_exception
     * @throws dml_exception
     * @throws invalid_parameter_exception
     * @throws moodle_exception
     */
    public static function save($viewid, $currenttime, $duration, $percent, $map, $key, $batchid, $event, $rate = 1) {
        global $DB, $USER;

        $params = self::validate_parameters(self::save_parameters(), [
            'view_id' => $viewid,
            'currenttime' => $currenttime,
            'duration' => $duration,
            'percent' => $percent,
            'map' => $map,
            'key' => $key,
            'batchid' => $batchid,
            'event' => $event,
            'rate' => $rate,
        ]);
        $viewid = $params['view_id'];
        $currenttime = $params['currenttime'];
        $duration = $params['duration'];
        $map = $params['map'];

        $view = $DB->get_record('supervideo_view', [
            'id' => $viewid,
            'user_id' => $USER->id,
        ], 'id, cm_id', MUST_EXIST);
        $cm = get_coursemodule_from_id('supervideo', $view->cm_id, 0, false, MUST_EXIST);
        $context = context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/supervideo:view', $context);

        $currenttime = max(0, (int)$currenttime);
        $duration = max(0, (int)$duration);
        if ($duration > 0) {
            $currenttime = min($currenttime, $duration);
        }

        // A progress map has at most 100 watched segments plus index zero.
        // Normalising it here avoids oversized or malformed payloads.
        if (strlen($map) > 10000) {
            throw new invalid_parameter_exception('The progress map is too large.');
        }
        $decodedmap = json_decode($map, true);
        if (!is_array($decodedmap)) {
            throw new invalid_parameter_exception('The progress map is invalid.');
        }
        if (!preg_match('/^[a-f0-9]{64}$/D', $params['key'])) {
            throw new invalid_parameter_exception('Invalid progress key. Reload the activity.');
        }
        if (!preg_match('/^[a-f0-9]{32}$/D', $params['batchid'])) {
            throw new invalid_parameter_exception('Invalid progress batch identifier.');
        }
        if (!in_array($params['event'], ['play', 'pause', 'progress', 'ended'], true)) {
            throw new invalid_parameter_exception('Invalid playback event.');
        }
        $normalisedmap = [];
        foreach ($decodedmap as $position => $watched) {
            if (is_int($position) && $position >= 1 && $position <= 100 && ($watched === 1 || $watched === true)) {
                $normalisedmap[$position] = 1;
            }
        }
        ksort($normalisedmap);
        // Never trust the client percentage. The analytics layer validates the key and elapsed-time budget.
        return supervideo_view::update($viewid, $currenttime, $duration, $normalisedmap,
            $params['key'], $params['batchid'], $params['event'], $params['rate']);
    }

    /**
     * Describes the save return value.
     *
     * @return external_single_structure
     */
    public static function save_returns() {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL),
            'exec' => new external_value(PARAM_RAW),
            'map' => new external_value(PARAM_RAW, 'Accepted segments'),
            'percent' => new external_value(PARAM_INT, 'Accepted percentage'),
        ]);
    }
}
