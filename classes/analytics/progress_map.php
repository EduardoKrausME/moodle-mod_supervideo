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

namespace mod_supervideo\analytics;

/**
 * Canonical one-based watched segments, including legacy JSON arrays and objects.
 *
 * @package mod_supervideo
 * @copyright 2026 Eduardo Kraus
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class progress_map {
    /**
     * Number of segments in a recording's timeline.
     *
     * @param int $duration Recorded duration.
     * @return int
     */
    public static function length(int $duration): int {
        return max(0, min(100, $duration));
    }

    /**
     * Read a stored map without inventing coverage from a saved percentage.
     * Empty/null legacy maps are empty; malformed nonempty JSON is distinguishable.
     *
     * @param string|null $json Stored map.
     * @param int $duration Recorded duration (zero if not known).
     * @return array|null Normalized segments, or null for unreadable history.
     */
    public static function decode(?string $json, int $duration): ?array {
        if ($json === null || trim($json) === "") {
            return [];
        }
        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            return null;
        }
        return self::normalize($decoded, $duration, true);
    }

    /**
     * Accept only one-based watched segments, not arbitrary truthy values or indices.
     * Legacy persisted string "1" is tolerated; incoming client maps remain strict.
     *
     * @param array $map Input map.
     * @param int $duration Recorded duration (zero if not known).
     * @param bool $legacy Whether the map came from storage.
     * @return array
     */
    public static function normalize(array $map, int $duration, bool $legacy = false): array {
        $length = $duration > 0 ? self::length($duration) : 100;
        $result = [];
        foreach ($map as $position => $watched) {
            if (is_int($position) && $position >= 1 && $position <= $length &&
                    ($watched === 1 || $watched === true || ($legacy && $watched === "1"))) {
                $result[$position] = 1;
            }
        }
        ksort($result);
        return $result;
    }

    /**
     * Encode a sparse map as a JSON object even when empty.
     *
     * @param array $map Watched segments.
     * @return string
     */
    public static function encode(array $map): string {
        ksort($map);
        return json_encode((object)$map);
    }

    /**
     * Clamp an existing academic percentage without manufacturing watched segments.
     *
     * @param mixed $percent Stored percentage.
     * @return int
     */
    public static function clamp_percent($percent): int {
        return max(0, min(100, (int)$percent));
    }

    /**
     * Compute percentage from normalized one-based segments.
     *
     * @param array $map Watched segments.
     * @param int $duration Recorded duration.
     * @return int
     */
    public static function percent(array $map, int $duration): int {
        $length = self::length($duration);
        return $length ? intdiv(count(self::normalize($map, $duration)) * 100, $length) : 0;
    }

    /**
     * Translate a map between two compatible provider rounding dimensions.
     * A target segment is retained only if every overlapping source segment was watched.
     *
     * @param array $map Observed segments.
     * @param int $from Reported duration.
     * @param int $to Canonical duration.
     * @return array
     */
    public static function rebase(array $map, int $from, int $to): array {
        $map = self::normalize($map, $from);
        $oldlength = self::length($from);
        $newlength = self::length($to);
        if (!$oldlength || !$newlength) {
            return [];
        }
        if ($oldlength === $newlength) {
            return $map;
        }
        $result = [];
        for ($target = 1; $target <= $newlength; $target++) {
            $first = intdiv(($target - 1) * $oldlength, $newlength) + 1;
            $last = intdiv($target * $oldlength + $newlength - 1, $newlength);
            for ($source = $first; $source <= $last; $source++) {
                if (empty($map[$source])) {
                    continue 2;
                }
            }
            $result[$target] = 1;
        }
        return $result;
    }

    /**
     * Resume an incomplete viewing at its position, or at the first missing segment
     * if the player already reached the end. This does not change the historical row.
     *
     * @param int $currenttime Last saved position.
     * @param int $duration Recorded duration.
     * @param array $map Watched segments.
     * @return int
     */
    public static function resume(int $currenttime, int $duration, array $map): int {
        if ($duration < 1) {
            return 0;
        }
        $length = self::length($duration);
        if ($currenttime < $duration - 1) {
            $currenttime = max(0, $currenttime);
            // Only complete segments are persisted. Resume at the start of an
            // unfinished bucket, otherwise the unrecorded prefix can never be recovered.
            $segment = min($length, (int)floor($currenttime * (float)$length / $duration) + 1);
            if (empty($map[$segment])) {
                return (int)floor(($segment - 1) * $duration / $length);
            }
            return $currenttime;
        }
        for ($segment = 1; $segment <= $length; $segment++) {
            if (empty($map[$segment])) {
                return (int)floor(($segment - 1) * $duration / $length);
            }
        }
        return 0;
    }
}
