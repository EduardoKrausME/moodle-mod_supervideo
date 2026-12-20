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

namespace mod_supervideo\grade;

use coding_exception;
use completion_info;
use dml_exception;
use moodle_exception;
use mod_supervideo\analytics\supervideo_view;

/**
 * Grades implementation for mod_supervideo.
 *
 * @package   mod_supervideo
 * @copyright 2024 Eduardo Kraus {@link https://eduardokraus.com}
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class grades_util {

    /**
     * Synchronize the activity's best historical grade and automatic completion.
     * The caller holds the activity/user progress lock and delegated transaction.
     *
     * @param int $cmid Course module.
     * @param int|null $percent Legacy caller argument; the persisted best percent is authoritative.
     * @return void
     */
    public static function update($cmid, $percent = null): void {
        global $DB, $CFG, $USER;
        require_once("{$CFG->libdir}/completionlib.php");

        $cm = get_coursemodule_from_id('supervideo', $cmid, 0, false, MUST_EXIST);
        $course = get_course($cm->course);
        $supervideo = $DB->get_record('supervideo', ['id' => $cm->instance], '*', MUST_EXIST);
        $best = supervideo_view::best_percent((int)$cmid, (int)$USER->id);

        self::write_grade($supervideo, (int)$USER->id, $best);

        $completion = new completion_info($course);
        $threshold = (int)$supervideo->completionpercent;
        if ($threshold > 0 && $best >= $threshold && $completion->is_enabled($cm) == COMPLETION_TRACKING_AUTOMATIC) {
            // Let Moodle evaluate view, grade, custom rules and overrides together.
            $completion->update_state($cm, COMPLETION_COMPLETE, $USER->id);
        }
    }

    /**
     * Synchronize a user's grade from all saved attempts when Moodle requests an update.
     *
     * @param object $supervideo Activity.
     * @param int $cmid Course module.
     * @param int $userid User.
     * @return void
     */
    public static function sync_user_grade(object $supervideo, int $cmid, int $userid): void {
        $lock = supervideo_view::lock($cmid, $userid);
        try {
            self::write_grade($supervideo, $userid, supervideo_view::best_percent($cmid, $userid));
        } finally {
            $lock->release();
        }
    }

    /**
     * Update the raw grade only when it increases, never overwrite overrides or locked grades.
     * A gradebook failure other than an intentional lock must be surfaced to the caller.
     *
     * @param object $supervideo Activity.
     * @param int $userid User.
     * @param int $percent Best persisted progress.
     * @return void
     */
    private static function write_grade(object $supervideo, int $userid, int $percent): void {
        global $CFG;
        if (empty($supervideo->grade_approval) || $percent <= 0) {
            return;
        }
        require_once("{$CFG->libdir}/gradelib.php");
        $item = \grade_item::fetch([
            'courseid' => $supervideo->course,
            'itemtype' => 'mod',
            'itemmodule' => 'supervideo',
            'iteminstance' => $supervideo->id,
            'itemnumber' => 0,
        ]);
        if ($item && $item->is_locked()) {
            return;
        }
        $grade = $item ? \grade_grade::fetch(['itemid' => $item->id, 'userid' => $userid]) : false;
        if ($grade && ($grade->is_locked() || $grade->is_overridden() ||
                ($grade->rawgrade !== null && (float)$grade->rawgrade >= $percent))) {
            return;
        }

        $newgrade = ['userid' => $userid, 'rawgrade' => $percent];
        $status = $item ?
            grade_update('mod/supervideo', $supervideo->course, 'mod', 'supervideo', $supervideo->id, 0, $newgrade) :
            self::grade_item_update($supervideo, $newgrade);
        if ($status === GRADE_UPDATE_OK || $status === GRADE_UPDATE_ITEM_LOCKED) {
            return;
        }
        // A teacher could have locked the individual's grade between the read and grade_update().
        $grade = $item ? \grade_grade::fetch(['itemid' => $item->id, 'userid' => $userid]) : false;
        if ($grade && ($grade->is_locked() || $grade->is_overridden())) {
            return;
        }
        throw new coding_exception("Super Video grade update failed with status {$status}.");
    }

    /**
     * Function grade_item_update
     *
     * @param $supervideo
     * @param null $grades
     *
     * @return int
     */
    public static function grade_item_update($supervideo, $grades = null) {
        global $CFG;

        require_once("{$CFG->dirroot}/lib/gradelib.php");

        if (!defined('GRADE_TYPE_VALUE')) {
            define('GRADE_TYPE_VALUE', 1);
        }

        $params = [
            'itemname' => $supervideo->name,
            'gradetype' => GRADE_TYPE_VALUE,
            'grademax' => 100,
            'grademin' => 0,
        ];

        if (isset($supervideo->cmidnumber)) {
            $params['idnumber'] = $supervideo->cmidnumber;
        }

        if ($grades === 'reset') {
            $params['reset'] = true;
            $grades = null;
        }

        return grade_update('mod/supervideo', $supervideo->course, 'mod', 'supervideo', $supervideo->id, 0, $grades, $params);
    }
}
