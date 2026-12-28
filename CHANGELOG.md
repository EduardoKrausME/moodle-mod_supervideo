# Changelog

This changelog records verified changes between consecutive published GitHub release tags. Earlier releases remain available in the GitHub release history.

## Unreleased (3.4.4)

- Show the searchable, synchronized transcript below YouTube and Vimeo videos on the web, from the same activity-owned caption tracks as uploaded and linked media.
- Accept SubRip (.srt) caption files and convert them to WebVTT on save.
- Move the caption panel out of the fixed-height player area, which hid it from view.
- Keep the player area in the shape of the video: no black bars or cut-off controls for Vimeo, and the size follows the page when a drawer opens.
- Batch watched segments at a configurable interval (default 10 seconds), and flush on playback start, pause and end.
- Validate a server-issued progress key against the authenticated viewing record and bound new progress by elapsed playback time; keep unconfirmed segments pending and merge under a Moodle lock (#115).

## Unreleased (3.4.1)

- Declared personal data sent to the configured OttFlix service during standard video playback in the Moodle Privacy API, and clarified the administrator-facing privacy notice and English, Portuguese and Spanish translations (#103).
- Added regression tests for the local viewing metadata and the external OttFlix metadata without changing playback or the existing data transfer.

- Fixed a Mustache comment that leaked closing braces into the Moodle App's Angular template and prevented activity rendering (#107).
- Made native video and audio players responsive in the Moodle App (#92), added regression tests for the rendered mobile template, and documented mobile cache troubleshooting.

- Added translated YouTube mobile playback errors, a retry action and a native Moodle App browser fallback to the same activity for error 153 and recoverable player failures. The fallback does not grant viewing credit or change completion rules (#92).
- Added regression coverage for the fallback and YouTube player lifecycle, including stale callbacks, load failures and observed progress.

- Added regression coverage for creating and editing Vimeo activities without a local upload, conditional file validation, and supported Vimeo URL formats (#49). Removed an obsolete filemanager comment without changing the form behaviour or upload limits.

- Stabilised HLS playback on web and mobile with isolated player instances, native playback detection, bounded recovery, embedded caption tracks and adaptive quality (#53). Only confirmed on-demand playlists with finite duration report percentage progress; live and unclassified streams do not.

- Added activity-owned WebVTT caption configuration, local draft-file validation, HTTPS URL tracks, transcript settings, and mapped backup/restore support (#53).

- Integrated configured WebVTT tracks and searchable, synchronized text transcripts in HTML5/HLS Web and Moodle App players. Added authenticated local-track reads, conditional export, seek guards and external caption privacy disclosure (#53).

- Refined optional marker jumps with reachable destinations, accessible controls, position confirmation, shared Web/App lifecycle, YouTube and Vimeo adapters and seek progress guards (#89).

- Escaped iframe URL attributes and distraction-free navigation output, retained raw query strings until rendering, validated URL syntax and extracted Panda Video iframe URLs from provider markup without double-escaping query parameters (#93, #96, #104).

## 3.4.2 - 2026-11-25

- Added WebVTT caption configuration, local draft-file validation, HTTPS tracks, transcript settings and caption backup/restore support. Integrated searchable, synchronized transcripts and caption playback on the web and in the Moodle App, with authenticated local-track access and conditional transcript export (#53).
- Improved HLS playback isolation and recovery on web and mobile; restricted percentage progress to confirmed on-demand streams with finite duration (#53).
- Fixed mobile template rendering and responsive media players, and added translated YouTube playback recovery, retry and browser fallback without awarding viewing credit (#92, #107).
- Improved marker jump navigation and validation, including duplicate times and missing skip destinations, and shared marker navigation with the Moodle App (#89).
- Corrected player URL attribute escaping while preserving raw query strings (#93, #96, #104).
- Declared OttFlix and external-caption data transfers in the Privacy API and clarified privacy notices (#103).
- Added regression coverage for Vimeo activity forms, conditional uploads, caption storage and access, restoration, transcript navigation and mobile playback.

**Comparison:** [3.4.0...3.4.2](https://github.com/EduardoKrausME/moodle-mod_supervideo/compare/3.4.0...3.4.2)

## 3.4.0 - 2026-11-21

- Added an orphaned viewing-record detector and a CLI utility that reports invalid Super Video viewing records without deleting them by default, with an explicit batched deletion option.
- Added course reset integration for deleting Super Video viewing history and updated activity deletion to resolve its course module within the correct course.
- Corrected privacy-provider deletion of viewing records by course module ID, including when the original course module no longer exists.
- Added lifecycle regression tests and a generator for viewing records, a security reporting policy, and release workflow concurrency configuration.

**Comparison:** [3.3.10...3.4.0](https://github.com/EduardoKrausME/moodle-mod_supervideo/compare/3.3.10...3.4.0)
