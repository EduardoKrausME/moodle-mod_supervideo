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
use mod_supervideo\service\progress;

/**
 * Validate the authoritative progress batch service.
 *
 * @package mod_supervideo
 * @copyright 2026 Eduardo Kraus
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \mod_supervideo\analytics\supervideo_view
 * @covers \mod_supervideo\service\progress
 */
#[\PHPUnit\Framework\Attributes\CoversClass(supervideo_view::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(progress::class)]
final class progress_batch_test extends advanced_testcase {
    /**
     * Set up a viewing owned by an enrolled student.
     *
     * @return object
     */
    private function viewing(): object {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');
        $video = $this->getDataGenerator()->create_module('supervideo', [
            'course' => $course->id,
            'name' => 'Progress batch test',
            'origem' => 'link',
            'videourl' => 'https://example.com/video.mp4',
            'ottflix_ia' => [],
            'grade_approval' => 0,
            'completionpercent' => 100,
        ]);
        $cm = get_coursemodule_from_instance('supervideo', $video->id);
        $this->setUser($student);
        return supervideo_view::create($cm->id);
    }

    /**
     * Move the server clock back to simulate an elapsed playback interval without a real sleep.
     *
     * @param int $viewid Viewing record.
     * @param int $seconds Seconds elapsed.
     */
    private function elapse(int $viewid, int $seconds): void {
        global $DB;
        $state = json_decode($DB->get_field('supervideo_view', 'progressstate', ['id' => $viewid]), true);
        $state['clock'] = (int)round(microtime(true) * 1000) - $seconds * 1000;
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
            $batchid ?? bin2hex(random_bytes(16)), $event, 1);
    }

    /**
     * All segments in a normal viewing are accepted, including the final two.
     */
    public function test_complete_batched_viewing(): void {
        $view = $this->viewing();
        $key = supervideo_view::progress_key($view->id);
        $this->assertSame(64, strlen($key));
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
     * Invalid keys cannot change a viewing.
     */
    public function test_invalid_key_rejected(): void {
        $view = $this->viewing();
        supervideo_view::progress_key($view->id);
        $this->expectException(invalid_parameter_exception::class);
        $this->batch($view->id, str_repeat('a', 64), 72, array_fill(1, 72, 1), 'ended');
    }

    /**
     * Excess segments, replayed batches and paused time cannot be used to bypass the elapsed time budget.
     */
    public function test_budget_and_replay(): void {
        $view = $this->viewing();
        $key = supervideo_view::progress_key($view->id);
        $this->batch($view->id, $key, 0, [], 'play');
        $this->elapse($view->id, 2);
        $batchid = bin2hex(random_bytes(16));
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
     * The select only allows supported values.
     */
    public function test_progress_interval(): void {
        $this->resetAfterTest();
        set_config('progressinterval', 15, 'supervideo');
        $this->assertSame(15, supervideo_view::progress_interval());
        set_config('progressinterval', 900, 'supervideo');
        $this->assertSame(10, supervideo_view::progress_interval());
    }
}
