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
 * Tests for the video source URL parser.
 *
 * @package   mod_supervideo
 * @copyright 2026 Eduardo Kraus {@link https://eduardokraus.com}
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_supervideo;

use advanced_testcase;
use mod_supervideo\util\source_url_parser;

/**
 * Tests for the central video source URL parser.
 *
 * @covers \mod_supervideo\util\source_url_parser::youtube_id
 * @covers \mod_supervideo\util\source_url_parser::drive_id
 * @covers \mod_supervideo\util\source_url_parser::vimeo
 * @covers \mod_supervideo\util\source_url_parser::is_valid
 * @covers \mod_supervideo\util\source_url_parser::is_http_url
 * @covers \mod_supervideo\util\source_url_parser::is_hls
 * @covers \mod_supervideo\util\source_url_parser::iframe_url
 * @covers \mod_supervideo\util\source_url_parser::iframe_urls
 * @covers \mod_supervideo\util\source_url_parser::resume_url
 */
#[\PHPUnit\Framework\Attributes\CoversMethod(\mod_supervideo\util\source_url_parser::class, "youtube_id")]
#[\PHPUnit\Framework\Attributes\CoversMethod(\mod_supervideo\util\source_url_parser::class, "drive_id")]
#[\PHPUnit\Framework\Attributes\CoversMethod(\mod_supervideo\util\source_url_parser::class, "vimeo")]
#[\PHPUnit\Framework\Attributes\CoversMethod(\mod_supervideo\util\source_url_parser::class, "is_valid")]
#[\PHPUnit\Framework\Attributes\CoversMethod(\mod_supervideo\util\source_url_parser::class, "is_http_url")]
#[\PHPUnit\Framework\Attributes\CoversMethod(\mod_supervideo\util\source_url_parser::class, "is_hls")]
#[\PHPUnit\Framework\Attributes\CoversMethod(\mod_supervideo\util\source_url_parser::class, "iframe_url")]
#[\PHPUnit\Framework\Attributes\CoversMethod(\mod_supervideo\util\source_url_parser::class, "resume_url")]
#[\PHPUnit\Framework\Attributes\CoversMethod(\mod_supervideo\util\source_url_parser::class, "iframe_urls")]
final class source_url_parser_test extends advanced_testcase {
    /**
     * YouTube URLs are normalized and foreign hosts are rejected.
     */
    public function test_youtube_formats(): void {
        $this->assertSame("dQw4w9WgXcQ", source_url_parser::youtube_id("https://youtu.be/dQw4w9WgXcQ"));
        $this->assertSame("dQw4w9WgXcQ", source_url_parser::youtube_id("https://www.youtube.com/watch?v=dQw4w9WgXcQ"));
        $this->assertSame("dQw4w9WgXcQ", source_url_parser::youtube_id("https://www.youtube.com/shorts/dQw4w9WgXcQ"));
        $this->assertSame("", source_url_parser::youtube_id("https://example.com/watch?v=dQw4w9WgXcQ"));
    }

    /**
     * Google Drive URLs are normalized.
     */
    public function test_drive_formats(): void {
        $this->assertSame("abc_123-X", source_url_parser::drive_id("https://drive.google.com/file/d/abc_123-X/view"));
        $this->assertSame("abc_123-X", source_url_parser::drive_id("https://drive.google.com/open?id=abc_123-X"));
        $this->assertSame("", source_url_parser::drive_id("https://example.com/file/d/abc_123-X/view"));
    }

    /**
     * Vimeo unlisted hashes are retained.
     */
    public function test_vimeo_unlisted_hash(): void {
        $this->assertSame(
            ["id" => "123456789", "hash" => "abcdef"],
            source_url_parser::vimeo("https://vimeo.com/123456789/abcdef")
        );
        $this->assertNull(source_url_parser::vimeo("https://example.com/123456789"));
    }

    /**
     * Public, embedded and unlisted Vimeo URLs are accepted by the source validator.
     */
    public function test_vimeo_source_validation(): void {
        $urls = [
            "https://vimeo.com/123456789" => "",
            "https://www.vimeo.com/123456789" => "",
            "https://player.vimeo.com/video/123456789" => "",
            "https://vimeo.com/123456789/abcdef" => "abcdef",
            "https://player.vimeo.com/video/123456789?h=abcdef" => "abcdef",
        ];
        foreach ($urls as $url => $hash) {
            $this->assertTrue(source_url_parser::is_valid("vimeo", $url), $url);
            $this->assertSame(["id" => "123456789", "hash" => $hash], source_url_parser::vimeo($url));
        }
        foreach (["", "https://vimeo.com/", "https://vimeo.com/notanid", "https://example.com/123456789"] as $url) {
            $this->assertFalse(source_url_parser::is_valid("vimeo", $url), $url);
        }
    }

    /**
     * HTTP source validation rejects unsupported schemes and detects HLS.
     */
    public function test_http_source_validation(): void {
        $this->assertTrue(source_url_parser::is_valid("embed", "https://example.com/player"));
        $this->assertFalse(source_url_parser::is_valid("embed", "javascript:alert(1)"));
        $this->assertTrue(source_url_parser::is_hls("https://cdn.example.com/video/playlist.m3u8?token=abc"));
        $this->assertTrue(source_url_parser::is_hls("https://cdn.example.com/stream/PLAYLIST.M3U8?token=abc&expires=123"));
        $this->assertFalse(source_url_parser::is_hls("https://cdn.example.com/video.mp4?format=m3u8"));
    }

    /**
     * Preserve valid URL query octets and reject ambiguous markup delimiters.
     */
    public function test_http_url_boundaries(): void {
        foreach ([
            "https://cdn.example.com/v.mp4?signature=a%2Fb%3D&expires=123",
            "https://example.com/player?name=O'Reilly&value=%22%3C%3E",
            "http://example.com:8080/player#section",
            "https://[2001:db8::1]/video.mp4",
        ] as $url) {
            $this->assertTrue(source_url_parser::is_http_url($url), $url);
        }
        foreach ([
            "https://example.com/video\" data-test=\"bad",
            "https://example.com/<video>",
            "https://example.com\\player",
            "https://example.com/video\nnext",
            "//example.com/video",
            "javascript:alert(1)",
        ] as $url) {
            $this->assertFalse(source_url_parser::is_http_url($url), $url);
        }
    }

    /**
     * A resume parameter replaces existing values without modifying signed query octets or the fragment.
     */
    public function test_resume_url(): void {
        $url = "https://example.com/player?sig=a%2fb%3d&name=O'Reilly&t=1&tag=a&tag=b#chapter";
        $this->assertSame($url, source_url_parser::resume_url($url, 0));
        $this->assertSame("https://example.com/player?sig=a%2fb%3d&name=O'Reilly&tag=a&tag=b&t=42#chapter",
            source_url_parser::resume_url($url, 42));
        $this->assertSame("https://example.com/player?t=42#chapter",
            source_url_parser::resume_url("https://example.com/player#chapter", 42));
        $this->assertSame("https://example.com/player?t=42",
            source_url_parser::resume_url("https://example.com/player?t=2&%74=3", 42));
    }

    /**
     * Trusted provider origins are taken from actual iframe elements only.
     */
    public function test_multiple_iframe_urls(): void {
        $html = '<script src="https://unrelated.example/loader.js"></script>' .
            '<iframe src="https://player.example/one?a=1&amp;b=2"></iframe>' .
            '<img src="https://unrelated.example/image.png">' .
            '<iframe src="javascript:alert(1)"></iframe>' .
            '<iframe src="https://player.example/two"></iframe>';
        $this->assertSame(["https://player.example/one?a=1&b=2", "https://player.example/two"],
            source_url_parser::iframe_urls($html));
        $this->assertSame("https://player.example/one?a=1&b=2", source_url_parser::iframe_url($html));
    }

    /**
     * Provider HTML is decoded exactly once and only iframe sources are accepted.
     */
    public function test_iframe_url(): void {
        $url = "https://example.com/player?signature=a%2Fb%3D&name=O'Reilly&literal=&amp;&title=vídeo";
        $html = "<iframe src=\"" . htmlspecialchars($url, ENT_QUOTES, "UTF-8") . "\"></iframe>" .
            "<script src=\"https://example.com/loader.js\"></script>";
        $this->assertSame($url, source_url_parser::iframe_url($html));
        $this->assertSame("", source_url_parser::iframe_url("<img src=\"https://example.com/image.png\">"));
        $this->assertSame("", source_url_parser::iframe_url("<iframe src=\"javascript:alert(1)\"></iframe>"));
        $this->assertSame("", source_url_parser::iframe_url(""));
    }
}
