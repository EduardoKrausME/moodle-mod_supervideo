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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace mod_supervideo;

use advanced_testcase;
use invalid_parameter_exception;
use mod_supervideo\analytics\supervideo_view;
use mod_supervideo\analytics\progress_map;
use mod_supervideo\service\progress;

#[\PHPUnit\Framework\Attributes\CoversClass(supervideo_view::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(progress::class)]
/**
 * Validate the authoritative progress batch service.
 *
 * @package mod_supervideo
 * @copyright 2026 Eduardo Kraus
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \mod_supervideo\analytics\supervideo_view
 * @covers \mod_supervideo\service\progress
 */
final class progress_batch_test extends advanced_testcase {
    /**
     * The progress service loads the supported external API without legacy debugging notices.
     */
    public function test_progress_service_schema(): void {
        $parameters = progress::save_parameters();
        $returns = progress::save_returns();
        $this->assertInstanceOf(\core_external\external_function_parameters::class, $parameters);
        $this->assertInstanceOf(\core_external\external_single_structure::class, $returns);
        $this->assertSame([
            "view_id", "currenttime", "duration", "percent", "map", "key", "batchid", "event", "rate",
        ], array_keys($parameters->keys));
        $this->assertSame(["success", "exec", "map", "percent", "duration"], array_keys($returns->keys));
    }

    /** @var array Per-player sequence counters. */
    private $sequences = [];

    /**
     * Return the next batch identifier for the issued player key.
     *
     * @param string $key Player key.
     * @return string
     */
    private function next_batchid(string $key): string {
        $sessionid = substr($key, 0, 24);
        $this->sequences[$sessionid] = ($this->sequences[$sessionid] ?? 0) + 1;
        return $sessionid . sprintf('%08x', $this->sequences[$sessionid]);
    }
    /**
     * Set up a viewing owned by an enrolled student.
     *
     * @return object
     */
    private function viewing(array $options = []): object {
        global $CFG;
        $this->resetAfterTest();
        require_once("{$CFG->libdir}/completionlib.php");
        set_config('enablecompletion', 1);
        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');
        $video = $this->getDataGenerator()->create_module('supervideo', array_replace([
            'course' => $course->id,
            'name' => 'Progress batch test',
            'origem' => 'link',
            'videourl' => 'https://example.com/video.mp4',
            'ottflix_ia' => [],
            'grade_approval' => 0,
            'completionpercent' => 100,
        ], $options));
        $cm = get_coursemodule_from_instance('supervideo', $video->id);
        $this->setUser($student);
        return supervideo_view::create($cm->id);
    }

    /**
     * Move the server clock back to simulate an elapsed playback interval without a real sleep.
     *
     * @param int $viewid Viewing record.
     * @param float $seconds Seconds elapsed.
     */
    private function elapse(int $viewid, float $seconds): void {
        global $DB;
        $state = json_decode($DB->get_field('supervideo_view', 'progressstate', ['id' => $viewid]), true);
        $state['clock'] = (int)round(microtime(true) * 1000) - (int)round($seconds * 1000);
        foreach ($state['sessions'] as &$session) {
            $session['lastseen'] = min((int)$session['lastseen'], $state['clock']);
        }
        unset($session);
        $DB->set_field('supervideo_view', 'progressstate', json_encode($state), ['id' => $viewid]);
    }

    /**
     * Save a unique batch using the external API.
     *
     * @param int $viewid Viewing record.
     * @param string $key Authorisation key.
     * @param int $time Playback time.
     * @param array $map Candidate segments.
     * @param string $event Lifecycle event.
     * @param string|null $batchid Optional replay identifier.
     * @return array
     */
    private function batch(int $viewid, string $key, int $time, array $map, string $event, ?string $batchid = null): array {
        return progress::save($viewid, $time, 72, 100, json_encode($map), $key,
            $batchid ?? $this->next_batchid($key), $event, 1);
    }

    /**
     * All segments in a normal viewing are accepted, including the final two.
     */
    public function test_complete_batched_viewing(): void {
        $view = $this->viewing();
        $key = supervideo_view::progress_key($view->id);
        $this->assertSame(88, strlen($key));
        $result = $this->batch($view->id, $key, 0, [], 'play');
        $this->assertSame(0, $result['percent']);

        for ($position = 10; $position <= 70; $position += 10) {
            $this->elapse($view->id, 10);
            $result = $this->batch($view->id, $key, $position, array_fill(1, $position, 1), 'progress');
            $this->assertSame((int)floor($position / 72 * 100), $result['percent']);
        }
        $this->elapse($view->id, 2);
        $result = $this->batch($view->id, $key, 72, array_fill(1, 72, 1), 'ended');
        $this->assertSame(100, $result['percent']);
        $this->assertCount(72, json_decode($result['map'], true));
    }

    /**
     * A bounded terminal allowance absorbs subsecond receipt jitter only once.
     */
    public function test_terminal_receipt_jitter(): void {
        global $CFG;
        require_once("{$CFG->libdir}/completionlib.php");
        $view = $this->viewing(['completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionpercent' => 100]);
        $key = supervideo_view::progress_key($view->id);
        $this->batch($view->id, $key, 0, [], 'play');
        for ($position = 10; $position <= 70; $position += 10) {
            $this->elapse($view->id, 10);
            $this->batch($view->id, $key, $position, array_fill(1, $position, 1), 'progress');
        }
        $this->elapse($view->id, 1.25);
        $result = $this->batch($view->id, $key, 72, array_fill(1, 72, 1), 'ended');
        $this->assertSame(100, $result['percent']);
        $this->assertCount(72, json_decode($result['map'], true));
        $cm = get_coursemodule_from_id('supervideo', $view->cm_id);
        $completion = new \completion_info(get_course($cm->course));
        $this->assertEquals(COMPLETION_COMPLETE, $completion->get_data($cm, false, $view->user_id)->completionstate);
    }

    /**
     * The terminal allowance cannot complete a substantially unwatched video.
     */
    public function test_terminal_shortcut_rejected(): void {
        $view = $this->viewing();
        $key = supervideo_view::progress_key($view->id);
        $map = array_fill(1, 72, 1);
        $this->batch($view->id, $key, 0, [], 'play');
        $this->elapse($view->id, 1);
        $result = $this->batch($view->id, $key, 72, $map, 'ended');
        $this->assertCount(1, json_decode($result['map'], true));
        $this->elapse($view->id, 60);
        $this->assertSame($result, $this->batch($view->id, $key, 72, $map, 'ended'));
    }

    /**
     * Earned fractions survive a pause without crediting idle time.
     */
    public function test_fractional_playback_across_pause(): void {
        $view = $this->viewing();
        $key = supervideo_view::progress_key($view->id);
        $this->batch($view->id, $key, 0, [], 'play');
        $this->elapse($view->id, 0.4);
        $paused = $this->batch($view->id, $key, 0, [], 'pause');
        $this->assertSame(0, $paused['percent']);
        $this->elapse($view->id, 60);
        $this->batch($view->id, $key, 0, [], 'play');
        $this->elapse($view->id, 0.6);
        $resumed = $this->batch($view->id, $key, 1, array_fill(1, 72, 1), 'pause');
        $this->assertCount(1, json_decode($resumed['map'], true));
    }

    /**
     * A video whose buckets exceed the heartbeat window keeps the earned remainder.
     */
    public function test_long_buckets_keep_earned_credit(): void {
        $view = $this->viewing();
        set_config('speed', '1', 'supervideo');
        set_config('progressinterval', 10, 'supervideo');
        $key = supervideo_view::progress_key($view->id);
        $duration = 18500;
        $this->analytics_batch($view->id, $key, 0, [], 'play', null, $duration);
        for ($position = 10; $position <= 370; $position += 10) {
            $this->elapse($view->id, 10);
            $map = $position >= 185 ? array_fill(1, intdiv($position, 185), 1) : [];
            $result = $this->analytics_batch($view->id, $key, $position, $map, 'progress', null, $duration);
        }
        $this->assertCount(2, json_decode($result['map'], true));
    }

    /**
     * Reopen a recording at the start of an unfinished bucket.
     */
    public function test_resume_inside_unfinished_segment(): void {
        $this->assertSame(48, progress_map::resume(52, 600, array_fill(1, 8, 1)));
        $this->assertSame(52, progress_map::resume(52, 600, array_fill(1, 9, 1)));
        $this->assertSame(40, progress_map::resume(40, 72, array_fill(1, 40, 1)));
    }

    /**
     * Invalid keys cannot change a viewing.
     */
    public function test_invalid_key_rejected(): void {
        $view = $this->viewing();
        supervideo_view::progress_key($view->id);
        $this->expectException(invalid_parameter_exception::class);
        $this->batch($view->id, str_repeat('a', 88), 72, array_fill(1, 72, 1), 'ended');
    }

    /**
     * Excess segments, replayed batches and paused time cannot be used to bypass the elapsed time budget.
     */
    public function test_budget_and_replay(): void {
        $view = $this->viewing();
        $key = supervideo_view::progress_key($view->id);
        $this->batch($view->id, $key, 0, [], 'play');
        $this->elapse($view->id, 2);
        $batchid = $this->next_batchid($key);
        $map = array_fill(1, 72, 1);
        $result = $this->batch($view->id, $key, 72, $map, 'pause', $batchid);
        $this->assertCount(2, json_decode($result['map'], true));
        $this->elapse($view->id, 60);
        $this->assertSame($result, $this->batch($view->id, $key, 72, $map, 'pause', $batchid));
        $this->batch($view->id, $key, 2, [], 'play');
        $this->elapse($view->id, 1);
        $next = $this->batch($view->id, $key, 72, $map, 'pause');
        $this->assertCount(3, json_decode($next['map'], true));
    }

    /**
     * Submit directly to analytics for security tests without relying on the webservice wrapper.
     *
     * @param int $viewid Viewing record.
     * @param string $key Authorised player key.
     * @param int $time Reported position.
     * @param array $map Candidate segments.
     * @param string $event Player event.
     * @param string|null $batchid Batch identifier, including a replay.
     * @param int $duration Media duration.
     * @param float $rate Playback rate.
     * @return array
     */
    private function analytics_batch(
        int $viewid,
        string $key,
        int $time,
        array $map,
        string $event,
        ?string $batchid = null,
        int $duration = 72,
        float $rate = 1.0
    ): array {
        return supervideo_view::update($viewid, $time, $duration, $map, $key,
            $batchid ?? $this->next_batchid($key), $event, $rate);
    }

    /**
     * Paused or unstarted sessions cannot be activated by a progress message.
     */
    public function test_progress_without_play_earns_nothing(): void {
        global $DB;
        $view = $this->viewing();
        $key = supervideo_view::progress_key($view->id);
        $forgedmap = array_fill(1, 72, 1);
        $this->analytics_batch($view->id, $key, 72, $forgedmap, 'progress');
        $this->elapse($view->id, 30);
        $result = $this->analytics_batch($view->id, $key, 72, $forgedmap, 'ended');
        $this->assertSame(0, $result['percent']);
        $this->assertSame(0, (int)$DB->get_field('supervideo_view', 'duration', ['id' => $view->id]));
    }

    /**
     * A stale play batch cannot restart the player after more than 64 writes.
     */
    public function test_old_sequence_cannot_reopen_paused_session(): void {
        $view = $this->viewing();
        $key = supervideo_view::progress_key($view->id);
        $first = $this->next_batchid($key);
        $this->analytics_batch($view->id, $key, 0, [], 'play', $first);
        $this->elapse($view->id, 1);
        $this->analytics_batch($view->id, $key, 1, [1 => 1], 'pause');
        for ($i = 0; $i < 70; $i++) {
            $this->analytics_batch($view->id, $key, 1, [1 => 1], 'pause');
        }
        $replay = $this->analytics_batch($view->id, $key, 0, [], 'play', $first);
        $this->elapse($view->id, 15);
        $result = $this->analytics_batch($view->id, $key, 72, array_fill(1, 72, 1), 'progress');
        $this->assertSame($replay, $result);
        $this->assertCount(1, json_decode($result['map'], true));
    }

    /**
     * Two authorised tabs share one budget and cannot multiply elapsed time.
     */
    public function test_concurrent_players_share_budget(): void {
        $view = $this->viewing();
        $this->assertSame((int)$view->id, (int)supervideo_view::create($view->cm_id)->id);
        $first = supervideo_view::progress_key($view->id);
        $second = supervideo_view::progress_key($view->id);
        $this->assertNotSame($first, $second);
        $this->analytics_batch($view->id, $first, 0, [], 'play');
        $this->analytics_batch($view->id, $second, 20, [], 'play');
        $this->elapse($view->id, 10);
        $this->analytics_batch($view->id, $first, 10, array_fill(1, 10, 1), 'progress');
        $result = $this->analytics_batch($view->id, $second, 30, array_fill(21, 10, 1), 'progress');
        $this->assertCount(10, json_decode($result['map'], true));
    }

    /**
     * A batch identifier from another player session cannot be reused.
     */
    public function test_batch_requires_matching_session(): void {
        $view = $this->viewing();
        $first = supervideo_view::progress_key($view->id);
        $second = supervideo_view::progress_key($view->id);
        $this->expectException(invalid_parameter_exception::class);
        $this->analytics_batch($view->id, $first, 0, [], 'play', $this->next_batchid($second));
    }

    /**
     * Expired keys are rejected, even when their signature is valid.
     */
    public function test_expired_key_rejected(): void {
        global $DB;
        $view = $this->viewing();
        $key = supervideo_view::progress_key($view->id);
        $state = json_decode($DB->get_field('supervideo_view', 'progressstate', ['id' => $view->id]), true);
        $state['sessions'][substr($key, 0, 24)]['expires'] = 1;
        $DB->set_field('supervideo_view', 'progressstate', json_encode($state), ['id' => $view->id]);
        $this->expectException(invalid_parameter_exception::class);
        $this->analytics_batch($view->id, $key, 0, [], 'play');
    }

    /**
     * Source replacement invalidates old keys without deleting historical views.
     */
    public function test_source_change_invalidates_key_and_preserves_view(): void {
        global $DB;
        $view = $this->viewing();
        $key = supervideo_view::progress_key($view->id);
        $this->analytics_batch($view->id, $key, 0, [], 'play');
        $this->elapse($view->id, 3);
        $this->analytics_batch($view->id, $key, 3, array_fill(1, 3, 1), 'pause');
        $cm = get_coursemodule_from_id('supervideo', $view->cm_id);
        $DB->set_field('supervideo', 'videourl', 'https://example.com/replacement.mp4', ['id' => $cm->instance]);
        $newview = supervideo_view::create($view->cm_id);
        $this->assertNotSame((int)$view->id, (int)$newview->id);
        $this->assertSame(4, (int)$DB->get_field('supervideo_view', 'percent', ['id' => $view->id]));
        $this->assertSame(0, (int)$newview->percent);
        $this->expectException(invalid_parameter_exception::class);
        $this->analytics_batch($view->id, $key, 72, array_fill(1, 72, 1), 'ended');
    }

    /**
     * Duration cannot be replaced by a smaller denominator once the session starts.
     */
    public function test_duration_change_rejected(): void {
        $view = $this->viewing();
        $key = supervideo_view::progress_key($view->id);
        $this->analytics_batch($view->id, $key, 0, [], 'play');
        $this->expectException(invalid_parameter_exception::class);
        $this->analytics_batch($view->id, $key, 1, [1 => 1], 'ended', null, 1);
    }

    /**
     * Invalid rates cannot influence the server budget.
     */
    public function test_invalid_rate_rejected(): void {
        $view = $this->viewing();
        $key = supervideo_view::progress_key($view->id);
        $this->expectException(invalid_parameter_exception::class);
        $this->analytics_batch($view->id, $key, 0, [], 'play', null, 72, 20);
    }

    /**
     * A requested multiplier cannot exceed the administrator's configured maximum.
     */
    public function test_configured_rate_limit(): void {
        $view = $this->viewing();
        set_config('speed', '1', 'supervideo');
        $key = supervideo_view::progress_key($view->id);
        $this->analytics_batch($view->id, $key, 0, [], 'play', null, 72, 4);
        $this->elapse($view->id, 5);
        $result = $this->analytics_batch($view->id, $key, 72, array_fill(1, 72, 1), 'pause', null, 72, 4);
        $this->assertCount(5, json_decode($result['map'], true));
    }

    /**
     * An abandoned player cannot earn unlimited credit while no heartbeat reaches the server.
     */
    public function test_abandoned_player_credit_is_bounded(): void {
        $view = $this->viewing();
        set_config('speed', '1', 'supervideo');
        set_config('progressinterval', 5, 'supervideo');
        $key = supervideo_view::progress_key($view->id);
        $this->analytics_batch($view->id, $key, 0, [], 'play');
        $this->elapse($view->id, 60);
        $result = $this->analytics_batch($view->id, $key, 72, array_fill(1, 72, 1), 'pause');
        $this->assertCount(30, json_decode($result['map'], true));
    }

    /**
     * The select only allows supported values.
     */
    public function test_progress_interval(): void {
        $this->resetAfterTest();
        set_config('progressinterval', 15, 'supervideo');
        $this->assertSame(15, supervideo_view::progress_interval());
        set_config('progressinterval', 900, 'supervideo');
        $this->assertSame(10, supervideo_view::progress_interval());
    }

    /**
     * Old empty placeholders must not hide an incomplete historical map.
     */
    public function test_resume_legacy_attempt_behind_empty_placeholder(): void {
        global $DB;
        $view = $this->viewing();
        $map = '[null,1,0,1]';
        $DB->update_record('supervideo_view', (object)[
            'id' => $view->id, 'duration' => 72, 'currenttime' => 72, 'percent' => 66,
            'map' => $map, 'progressstate' => null, 'progresssecret' => null,
        ]);
        $placeholder = clone $view;
        unset($placeholder->id);
        $placeholder->progressstate = null;
        $placeholder->progresssecret = null;
        $placeholderid = $DB->insert_record('supervideo_view', $placeholder);

        $resumed = supervideo_view::create($view->cm_id);
        $this->assertEquals($view->id, $resumed->id);
        $this->assertSame(1, $resumed->currenttime);
        $this->assertSame(66, $resumed->percent);
        $this->assertSame(['1' => 1, '3' => 1], json_decode($resumed->map, true));
        $this->assertSame($map, $DB->get_field('supervideo_view', 'map', ['id' => $view->id]));
        $key = supervideo_view::progress_key($view->id);
        $this->analytics_batch($view->id, $key, 1, [], 'play');
        $this->elapse($view->id, 1);
        $result = $this->analytics_batch($view->id, $key, 2, [2 => 1], 'pause');
        $this->assertSame(66, $result['percent']);
        $this->assertCount(3, json_decode($result['map'], true));
        $this->assertTrue($DB->record_exists('supervideo_view', ['id' => $placeholderid]));
    }

    /**
     * Malformed historical maps remain untouched and retain their academic achievement.
     */
    public function test_unreadable_history_is_preserved(): void {
        global $DB;
        $view = $this->viewing();
        $DB->update_record('supervideo_view', (object)[
            'id' => $view->id, 'duration' => 72, 'currenttime' => 50,
            'percent' => 65, 'map' => 'broken',
        ]);
        $next = supervideo_view::create($view->cm_id);
        $this->assertNotEquals($view->id, $next->id);
        $this->assertSame('broken', $DB->get_field('supervideo_view', 'map', ['id' => $view->id]));
        $this->assertSame(65, supervideo_view::best_percent($view->cm_id, $view->user_id));
        $this->assertSame(0, $next->percent);
    }

    /**
     * A delayed pause from a different tab cannot overwrite the active resume position.
     */
    public function test_concurrent_delayed_pause_does_not_rewind_resume(): void {
        global $DB;
        $view = $this->viewing();
        $first = supervideo_view::progress_key($view->id);
        $second = supervideo_view::progress_key($view->id);
        $this->analytics_batch($view->id, $first, 0, [], 'play');
        $this->analytics_batch($view->id, $second, 20, [], 'play');
        $this->elapse($view->id, 10);
        $this->analytics_batch($view->id, $second, 30, array_fill(21, 10, 1), 'progress');
        $this->elapse($view->id, 5);
        $result = $this->analytics_batch($view->id, $first, 5, array_fill(1, 5, 1), 'pause');
        $this->assertCount(15, json_decode($result['map'], true));
        $this->assertEquals(30, $DB->get_field('supervideo_view', 'currenttime', ['id' => $view->id]));
        $this->assertSame(30, supervideo_view::create($view->cm_id)->currenttime);
    }

    /**
     * The same timeline can survive small duration rounding changes and malformed legacy keys.
     */
    public function test_legacy_map_normalization_and_duration_rounding(): void {
        $this->assertSame([1 => 1, 3 => 1], progress_map::decode('{"0":1,"1":"1","3":true,"5":2,"73":1}', 72));
        $this->assertNull(progress_map::decode('false', 72));
        $this->assertSame([1 => 1], progress_map::rebase([1 => 1, 2 => 1], 72, 71));
        $this->assertCount(71, progress_map::rebase(array_fill(1, 72, 1), 72, 71));
        $view = $this->viewing();
        $key = supervideo_view::progress_key($view->id);
        $this->analytics_batch($view->id, $key, 0, [], 'play', null, 71);
        $this->elapse($view->id, 2);
        $result = $this->analytics_batch($view->id, $key, 2, [1 => 1, 2 => 1], 'pause', null, 72);
        $this->assertSame(71, $result['duration']);
        $this->assertSame([1 => 1], json_decode($result['map'], true));
    }

    /**
     * Keep the best academic percentage on a repeat viewing and respect grade overrides.
     */
    public function test_grade_and_completion_preserved_across_attempts(): void {
        global $CFG, $DB;
        require_once("{$CFG->libdir}/completionlib.php");
        $view = $this->viewing([
            'grade_approval' => 1, 'completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionpercent' => 50,
        ]);
        require_once("{$CFG->libdir}/gradelib.php");
        $cm = get_coursemodule_from_id('supervideo', $view->cm_id);
        $activity = $DB->get_record('supervideo', ['id' => $cm->instance], '*', MUST_EXIST);
        $course = get_course($cm->course);
        $key = supervideo_view::progress_key($view->id);
        $this->analytics_batch($view->id, $key, 0, [], 'play');
        for ($position = 10; $position <= 70; $position += 10) {
            $this->elapse($view->id, 10);
            $this->analytics_batch($view->id, $key, $position, array_fill(1, $position, 1), 'progress');
        }
        $this->elapse($view->id, 2);
        $this->analytics_batch($view->id, $key, 72, array_fill(1, 72, 1), 'ended');
        $item = \grade_item::fetch([
            'courseid' => $course->id, 'itemtype' => 'mod', 'itemmodule' => 'supervideo',
            'iteminstance' => $activity->id, 'itemnumber' => 0,
        ]);
        $criteria = ['itemid' => $item->id, 'userid' => $view->user_id];
        $grade = \grade_grade::fetch($criteria);
        $this->assertEquals(100, $grade->rawgrade);
        $completion = new \completion_info($course);
        $this->assertEquals(COMPLETION_COMPLETE, $completion->get_data($cm, false, $view->user_id)->completionstate);

        $next = supervideo_view::create($view->cm_id);
        $this->assertNotEquals($view->id, $next->id);
        $grade->finalgrade = 42;
        $grade->overridden = time();
        $grade->update();
        $key = supervideo_view::progress_key($next->id);
        $this->analytics_batch($next->id, $key, 0, [], 'play');
        $this->elapse($next->id, 2);
        $this->analytics_batch($next->id, $key, 2, [1 => 1, 2 => 1], 'pause');
        supervideo_update_grades($activity, $view->user_id);
        $saved = \grade_grade::fetch($criteria);
        $this->assertEquals(100, $saved->rawgrade);
        $this->assertEquals(42, $saved->finalgrade);
        $this->assertNotEmpty($saved->overridden);
        $this->assertEquals(COMPLETION_COMPLETE, $completion->get_data($cm, false, $view->user_id)->completionstate);
    }

    /**
     * Playback must not trigger completion when the course module is manually tracked.
     */
    public function test_manual_completion_is_not_changed_by_progress(): void {
        global $CFG;
        require_once("{$CFG->libdir}/completionlib.php");
        $view = $this->viewing(['completion' => COMPLETION_TRACKING_MANUAL, 'completionpercent' => 0]);
        $cm = get_coursemodule_from_id('supervideo', $view->cm_id);
        $key = supervideo_view::progress_key($view->id);
        $this->analytics_batch($view->id, $key, 0, [], 'play');
        $this->elapse($view->id, 2);
        $this->analytics_batch($view->id, $key, 2, [1 => 1, 2 => 1], 'pause');
        $completion = new \completion_info(get_course($cm->course));
        $this->assertEquals(COMPLETION_INCOMPLETE, $completion->get_data($cm, false, $view->user_id)->completionstate);
    }
}
