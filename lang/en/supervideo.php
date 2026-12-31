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
 * lang file
 *
 * @package   mod_supervideo
 * @copyright 2024 Eduardo Kraus {@link https://eduardokraus.com}
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die;

$string['autoplay'] = 'Play automatically';
$string['autoplay_desc'] = 'Automatically play the player load';
$string['caption_download'] = 'Download transcript';
$string['caption_follow'] = 'Follow playback';
$string['caption_invalid'] = 'Invalid caption configuration. Check the tracks and reload the form if necessary.';
$string['caption_invalidfile'] = 'Select one valid UTF-8 WebVTT (.vtt) or SubRip (.srt) file (maximum 5 MiB and 50,000 cues).';
$string['caption_invalidlanguage'] = 'Enter a valid language tag.';
$string['caption_invalidurl'] = 'Enter an absolute HTTPS URL without embedded credentials.';
$string['caption_loaderror'] = 'Unable to load this caption track. Check the file or remote server access.';
$string['caption_loading'] = 'Loading captions…';
$string['caption_more'] = 'Show more';
$string['caption_noresults'] = 'No matching transcript entries.';
$string['caption_previous'] = 'Previous entries';
$string['caption_search'] = 'Search transcript';
$string['caption_show'] = 'Show captions';
$string['caption_singledefault'] = 'Only one track may be the default.';
$string['caption_transcript'] = 'Transcript';
$string['captionadd'] = 'Add caption';
$string['captioncc'] = 'Closed captions (CC)';
$string['captiondefault'] = 'Default track';
$string['captiondelete'] = 'Delete this track on save';
$string['captionfile'] = 'Local WebVTT or SRT file';
$string['captionheader'] = 'Captions and transcript';
$string['captionkind'] = 'Caption type';
$string['captionlabel'] = 'Caption label';
$string['captionlanguage'] = 'Language tag (e.g. en, pt-BR)';
$string['captionnotice'] = 'Configure up to 20 tracks for uploaded or linked media, YouTube and Vimeo. Local files may be WebVTT (.vtt) or SubRip (.srt, converted to WebVTT on save); external URLs must be WebVTT. For YouTube and Vimeo the text is shown as a transcript below the player. Only one default track is allowed. External URLs are requested by the viewer, not by Moodle.';
$string['captionorder'] = 'Display order';
$string['captionrow'] = 'Caption {$a}';
$string['captionsource'] = 'Caption source';
$string['captionsubtitles'] = 'Subtitles';
$string['captionurl'] = 'External HTTPS URL';
$string['completiondetail:completionpercent'] = 'You have to watch {$a}% of the video';
$string['completionpercent'] = 'Requires percentage';
$string['completionpercent_error'] = 'Accept values from 1 to 100';
$string['completionpercent_help'] = 'Set complete when student views set percentage of video. Accept values from 1 to 100.';
$string['completionpercent_label'] = 'Enable:&nbsp;';
$string['controls'] = 'Controles';
$string['controls_captions'] = 'Captions';
$string['controls_current-time'] = 'Current Time';
$string['controls_desc'] = 'Define which controls will be displayed for uploads or files.';
$string['controls_duration'] = 'Duration';
$string['controls_fastForward'] = 'Fast Forward';
$string['controls_fullscreen'] = 'Fullscreen';
$string['controls_mute'] = 'Mute';
$string['controls_pause'] = 'Pause';
$string['controls_pip'] = 'Picture-in-Picture';
$string['controls_play'] = 'Play';
$string['controls_progress'] = 'Progress';
$string['controls_restart'] = 'Restart';
$string['controls_rewind'] = 'Rewind';
$string['controls_settings'] = 'Settings';
$string['controls_volume'] = 'Volume';
$string['distractionfreemode'] = 'Distraction-free mode for videos';
$string['distractionfreemode_desc'] = 'This option allows videos to be displayed in distraction-free mode, hiding interface elements that may divert attention, providing a more focused viewing experience.<br>If the embed is from Google Drive with PDF/DOC/XLS sizes, it will not be enabled.';
$string['distractionfreemode_h5p'] = 'Distraction-free experience for OttFlix\'s H5P';
$string['distractionfreemode_h5p_desc'] = 'This option allows you to display the H5Ps created in OttFlix in distraction-free mode, hiding interface elements that could divert attention and ensuring a cleaner, more focused viewing experience.';
$string['dnduploadlabel-mp3'] = 'Add Audio with Super Video';
$string['dnduploadlabel-mp4'] = 'Add Video with Super Video';
$string['dnduploadlabeltext'] = 'Add video with Super Video';
$string['error_default'] = 'An unknown error occurred.';
$string['error_media_err_aborted'] = 'You aborted the video playback.';
$string['error_media_err_decode'] = 'The video playback was aborted due to a corruption problem or because the video used features your browser did not support.';
$string['error_media_err_network'] = 'A network error caused the video download to fail part-way.';
$string['error_media_err_src_not_supported'] = 'The video could not be loaded, either because the server or network failed or because the format is not supported.';
$string['filenotfound'] = 'File not found!';
$string['freemode_focus'] = 'Focus';
$string['freemode_focusmode'] = 'Modo foco';
$string['grade_approval'] = 'Set grade for';
$string['grade_approval_0'] = 'No grades';
$string['grade_approval_1'] = 'Grade based on percentage of video views';
$string['hls_auto'] = 'Auto';
$string['hls_error'] = 'Unable to play the stream. Check access, network and the streaming server configuration.';
$string['hls_libraryerror'] = 'Unable to load the streaming player. Check your connection and reload the activity.';
$string['hls_live'] = 'Live stream: percentage progress is unavailable.';
$string['hls_unknown'] = 'Checking whether this stream has a fixed duration. Percentage progress is unavailable until confirmed.';
$string['hls_unsupported'] = 'This device does not support HLS playback.';
$string['idnotfound'] = 'Unrecognized link like Youtube, Google Drive or Vimeo';
$string['kapture_aborted_upload_ottflix'] = 'Upload to OttFlix was aborted!';
$string['kapture_app_title'] = 'OTTFlix Kapture';
$string['kapture_approve_permission'] = 'Select <b><i>Allow</i></b> when your browser requests permissions.';
$string['kapture_camera'] = 'Camera';
$string['kapture_camera_size'] = 'Camera size';
$string['kapture_contact_support_error'] = 'Contact support and report the error ';
$string['kapture_countdown'] = 'Countdown';
$string['kapture_erro_camera_microfone.'] = 'An error occurred while requesting access to the Camera and Microphone.';
$string['kapture_error'] = 'Error:';
$string['kapture_error_accessing_camera'] = 'Error accessing camera or capturing screen';
$string['kapture_finish'] = 'Finish';
$string['kapture_finish_recording'] = 'Finish recording';
$string['kapture_fullscreen'] = 'Full Screen';
$string['kapture_inverter_camera'] = 'Flip Camera';
$string['kapture_layout_1'] = 'Layout 1';
$string['kapture_layout_2'] = 'Layout 2';
$string['kapture_layout_3'] = 'Layout 3';
$string['kapture_layout_4'] = 'Layout 4';
$string['kapture_layout_5'] = 'Layout 5';
$string['kapture_layout_6'] = 'Layout 6';
$string['kapture_layout_cam'] = 'Camera Layout';
$string['kapture_layout_presentation'] = 'Presentation Layout';
$string['kapture_loading_documents'] = 'Loading documents...';
$string['kapture_logo_title'] = 'Logo';
$string['kapture_microfone'] = 'Microphone';
$string['kapture_none_camera'] = 'Do not use the camera';
$string['kapture_not_supported_mobile'] = 'Not supported on mobile';
$string['kapture_or'] = 'or';
$string['kapture_ottflix'] = 'OttFlix';
$string['kapture_ottflix_upload_failure'] = 'Upload to OttFlix failed';
$string['kapture_processing'] = 'Processing...';
$string['kapture_requires_camera'] = 'Kapture needs access to your microphone and camera.';
$string['kapture_round_camera'] = 'Round Camera';
$string['kapture_save_computer'] = 'Save to Computer';
$string['kapture_save_ottflix'] = 'Send to OttFlix';
$string['kapture_save_recording_ottflix'] = 'Save your recording to OttFlix';
$string['kapture_search_files'] = 'Search files';
$string['kapture_select_presentation'] = 'Select the presentation';
$string['kapture_select_slide'] = 'Select Slide';
$string['kapture_send_new'] = 'Send new';
$string['kapture_share_audio_system'] = 'Share system audio';
$string['kapture_start_recording'] = 'Start recording';
$string['kapture_start_recording_fullscreen'] = 'Start recording in Full Screen';
$string['kapture_switched_off'] = 'off';
$string['kapture_this_tab'] = 'This tab';
$string['kapture_title_too_short'] = 'Title too short!';
$string['kapture_upload_completed'] = 'Upload completed. Awaiting processing!';
$string['kapture_video_default_title'] = 'Vídeo title';
$string['kapture_video_title'] = 'Capture ';
$string['kapture_video_title_desc'] = 'Choose a name that\'s easy to find later.';
$string['markers'] = 'Video markers';
$string['markers_add'] = 'Add marker';
$string['markers_destination'] = 'Destination:';
$string['markers_duplicate'] = 'Duplicate marker time.';
$string['markers_error'] = 'Check the marker times and labels. Times must be unique and may use seconds, MM:SS, or HH:MM:SS.';
$string['markers_help'] = 'Use the controls to add the marker time and label. Enable the jump option when students should be allowed to move directly from that marker to the next one. Time may be entered as seconds, MM:SS, or HH:MM:SS, and markers are ordered automatically.';
$string['markers_jump'] = 'Jump to next marker';
$string['markers_jumperror'] = 'Unable to jump to the marker. Try again.';
$string['markers_label'] = 'Label';
$string['markers_nodestination'] = 'No following marker is available.';
$string['markers_remove'] = 'Remove';
$string['markers_skip'] = 'Allow jump to next marker';
$string['markers_time'] = 'Time';
$string['maxwidth'] = 'Maximum Width for Video Player';
$string['maxwidth_desc'] = 'Maximum width, in pixels, that the video player can expand to. Values below 500 pixels will be considered.<br>This value is completely ignored when the video is in "Distraction-Free Mode."';
$string['mobile_openbrowser'] = 'Open activity in browser';
$string['mobile_retry'] = 'Try again';
$string['mobile_youtubebrowserhelp'] = 'If playback works in your browser, Moodle will continue recording your viewing progress there.';
$string['mobile_youtubeembedding'] = 'The video owner does not allow embedded playback.';
$string['mobile_youtubeerror153'] = 'YouTube could not play this video in the app.';
$string['mobile_youtubeinvalid'] = 'The YouTube video or player parameters are invalid.';
$string['mobile_youtubeloaderror'] = 'The YouTube player could not be loaded.';
$string['mobile_youtubeplaybackerror'] = 'YouTube encountered a playback error.';
$string['mobile_youtubeunavailable'] = 'This video is unavailable.';
$string['modulename'] = 'Super Video';
$string['modulename_help'] = 'This module adds a Super Video within Moodle.';
$string['modulenameplural'] = 'Super Videos';
$string['no_data'] = 'No records';
$string['nosupervideos'] = 'There are no Super Videos in this course.';
$string['origem_drive'] = 'Video from Google Drive';
$string['origem_drive_help'] = 'Link to a video stored in your Google Drive. Make sure to adjust the sharing settings to allow access to the video.';
$string['origem_embed'] = 'Custom Embed (iframe)';
$string['origem_embed_help'] = 'Use this option to embed a custom video player via iframe. Paste the full URL of your embed player page (e.g. https://example.com/embed/player/?src=https://example.com/video.m3u8).';
$string['origem_link'] = 'Link to a Video';
$string['origem_link_help'] = 'Use this option to provide a direct URL to any video source. Ensure the link is valid and accessible.';
$string['origem_name'] = 'Video Source';
$string['origem_ottflix'] = 'OttFlix Link or Identifier';
$string['origem_ottflix_help'] = 'Use this option to link to a video available on OttFlix. You can enter either the link or the video identifier.';
$string['origem_pandavideo'] = 'Video from Panda Video';
$string['origem_pandavideo_help'] = 'Link to a video stored in your Panda Video.';
$string['origem_upload'] = 'Upload a Video';
$string['origem_upload_help'] = 'Select this option to upload a video file directly from your device. Supported formats include MP3, MP4, WEBM, M4V, MOV, AAC and M4A.';
$string['origem_vimeo'] = 'Video from Vimeo';
$string['origem_vimeo_help'] = 'Provide the URL of a Vimeo video. Ensure that the video is publicly accessible and not password protected.';
$string['origem_youtube'] = 'Video from YouTube';
$string['origem_youtube_help'] = 'Enter the URL of a public YouTube video. Make sure the video is not set to private or restricted.';
$string['ottflix'] = 'Super Video Module';
$string['ottflix_ia'] = 'Show available AI features on Ottflix';
$string['ottflix_ia_accordion'] = 'Glossary';
$string['ottflix_ia_advancedtext'] = 'Digital Book';
$string['ottflix_ia_desc'] = 'When you select any of the AI options below, the video will be displayed in <strong>H5P</strong> format in your activity. All chosen features will be automatically embedded into the H5P content.<br>
- If you enable <strong>only</strong> <a target="_blank" href="https://h5p.org/interactive-video" target="_blank" rel="noopener">Interactive Video</a>, the result will be a simple H5P interactive video.<br>
- If you enable other items in addition to Interactive Video, the content will be delivered in the <a target="_blank" href="https://h5p.org/content-types/interactive-book" target="_blank" rel="noopener">Interactive Book</a> format, with Interactive Video as the first element.';
$string['ottflix_ia_dialogcards'] = 'Flashcards';
$string['ottflix_ia_dragtext'] = 'Drag the Words Game';
$string['ottflix_ia_interactivevideo'] = 'Interactive Video';
$string['ottflix_ia_questionset'] = 'Quizzes';
$string['ottflix_privacy_desc'] = 'When the standard OttFlix player is used, Super Video sends the user\'s full name, email address, Moodle user ID, course module ID and video identifier to the configured service to request playback. Review the service\'s data handling and your institution\'s privacy policy before configuring the integration.';
$string['ottflix_title'] = 'Integration with OttFlix';
$string['ottflix_token'] = 'OttFlix Access Token';
$string['ottflix_token_desc'] = 'Enter the OttFlix access token for request authentication.';
$string['ottflix_url'] = 'OttFlix URL';
$string['ottflix_url_desc'] = 'Enter the OttFlix URL for integration.';
$string['overview_requiredviewing'] = 'Required viewing';
$string['pandavideo_title'] = 'Integration with Panda Videos';
$string['pandavideo_title_desc'] = 'Use Super Video to embed videos hosted on Panda Videos and track student progress in Moodle. Enter the video link when creating an activity or install the <a href="https://moodle.org/plugins/repository_pandavideo" target="_blank" rel="noopener noreferrer">Panda Video repository</a> to select videos directly from your library. Learn more about Panda Videos at <a href="https://pandavideo.com.br/?ref=mjy1ndz" target="_blank" rel="noopener noreferrer">pandavideo.com.br</a>.';
$string['playersize'] = 'Video size';
$string['pluginadministration'] = 'Super Videos';
$string['pluginname'] = 'Super Video';
$string['plyr_advertisement'] = 'Ad';
$string['plyr_all'] = 'All';
$string['plyr_buffered'] = 'Buffered';
$string['plyr_captions'] = 'Captions';
$string['plyr_currenttime'] = 'Current time';
$string['plyr_disablecaptions'] = 'Disable captions';
$string['plyr_disabled'] = 'Disabled';
$string['plyr_download'] = 'Download';
$string['plyr_duration'] = 'Duration';
$string['plyr_enablecaptions'] = 'Enable captions';
$string['plyr_enabled'] = 'Enabled';
$string['plyr_end'] = 'End';
$string['plyr_enterfullscreen'] = 'Enter fullscreen';
$string['plyr_exitfullscreen'] = 'Exit fullscreen';
$string['plyr_fastforward'] = 'Forward {seektime}s';
$string['plyr_frametitle'] = 'Player for {title}';
$string['plyr_loop'] = 'Loop';
$string['plyr_menuback'] = 'Go back to previous menu';
$string['plyr_mute'] = 'Mute';
$string['plyr_normal'] = 'Normal';
$string['plyr_pause'] = 'Pause';
$string['plyr_pip'] = 'PIP';
$string['plyr_play'] = 'Play';
$string['plyr_played'] = 'Played';
$string['plyr_quality'] = 'Quality';
$string['plyr_reset'] = 'Reset';
$string['plyr_restart'] = 'Restart';
$string['plyr_rewind'] = 'Rewind {seektime}s';
$string['plyr_seek'] = 'Seek';
$string['plyr_seeklabel'] = '{currentTime} of {duration}';
$string['plyr_settings'] = 'Settings';
$string['plyr_speed'] = 'Speed';
$string['plyr_start'] = 'Start';
$string['plyr_unmute'] = 'Unmute';
$string['plyr_volume'] = 'Volume';
$string['privacy:metadata'] = 'Super Video stores viewing progress locally and may send personal data to external video services depending on the integration used.';
$string['privacy:metadata:externalcaptions'] = 'External caption URLs configured by the teacher may be requested directly by the viewer browser. No Moodle user identifier is sent by the caption controller.';
$string['privacy:metadata:externalcaptions:connection'] = 'Ordinary connection metadata, such as IP address and client information, may be visible to the external caption host.';
$string['privacy:metadata:ottflix'] = 'When the OttFlix integration is configured and a user opens an activity using its standard video player, Super Video sends the following data to the configured service to request playback.';
$string['privacy:metadata:ottflix:enrollment'] = 'The ID of the Moodle course module associated with the video activity, not the enrolment ID.';
$string['privacy:metadata:ottflix:identifier'] = 'The identifier of the video content requested from OttFlix.';
$string['privacy:metadata:ottflix:safetyplayer'] = 'The Moodle user ID sent as the player user identifier.';
$string['privacy:metadata:ottflix:student_email'] = 'The email address of the user accessing the video.';
$string['privacy:metadata:ottflix:student_name'] = 'The full name of the user accessing the video.';
$string['privacy:metadata:supervideo_view'] = 'A record of the user\'s interaction with the video player, such as play and pause events.';
$string['privacy:metadata:supervideo_view:cm_id'] = 'The ID of the course module where the video is located.';
$string['privacy:metadata:supervideo_view:currenttime'] = 'The current playback time in the video when the interaction was recorded.';
$string['privacy:metadata:supervideo_view:duration'] = 'The total duration of the video in seconds.';
$string['privacy:metadata:supervideo_view:map'] = 'A map of the user\'s video interaction, including pauses, replays, and skips.';
$string['privacy:metadata:supervideo_view:percent'] = 'The percentage of the video watched by the user.';
$string['privacy:metadata:supervideo_view:progresssecret'] = 'Random server-side secret used to validate the viewing progress key.';
$string['privacy:metadata:supervideo_view:progressstate'] = 'Server-side playback clock, time allowance and recently processed batch identifiers.';
$string['privacy:metadata:supervideo_view:timecreated'] = 'The timestamp when the video interaction record was created.';
$string['privacy:metadata:supervideo_view:timemodified'] = 'The timestamp when the video interaction record was last modified.';
$string['privacy:metadata:supervideo_view:user_id'] = 'The ID of the user who interacted with the video.';
$string['privacy:progress'] = 'Video viewing progress';
$string['progressinterval'] = 'Progress send interval';
$string['progressinterval_desc'] = 'Progress is sent whenever playback is paused, started or ends, and every selected number of seconds during playback. The player stores watched progress and sends it together in a single batch.';
$string['progressinterval_seconds'] = '{$a} seconds';
$string['record_kapture'] = 'Record your video with Kapture';
$string['report'] = 'Report';
$string['report_all'] = 'All views for this student';
$string['report_assistiu'] = 'Watched when';
$string['report_comecou'] = 'Started watching when';
$string['report_duracao'] = 'Video duration';
$string['report_email'] = 'Email';
$string['report_filename'] = 'Super Video Plugin video preview - {$a}';
$string['report_filename_geral'] = 'General';
$string['report_map'] = 'View Map';
$string['report_nome'] = 'Full name';
$string['report_porcentagem'] = 'Percentage seen';
$string['report_tempo'] = 'Watched time';
$string['report_terminou'] = 'Finished watching when';
$string['report_title'] = 'Report';
$string['report_userid'] = 'User ID';
$string['report_visualizacoes'] = 'Visualizations';
$string['repository_ottflix_disable'] = 'The OttFlix repository is installed but not enabled. <a href="{$a}/admin/repository.php">Click here to enable it</a> and make it easier to organize your videos and files.';
$string['repository_ottflix_notinstall'] = 'The OttFlix repository is not installed. We recommend <a href="https://moodle.org/plugins/repository_ottflix">clicking here</a> to install it and simplify access and organization of your videos and files.';
$string['repository_pandavideo_disable'] = 'The Panda Video repository is installed but not enabled. <a href="{$a}/admin/repository.php">Click here to enable it</a> and optimize the use of your videos.';
$string['repository_pandavideo_notinstall'] = 'The Panda Video repository is not installed. We recommend <a href="https://moodle.org/plugins/repository_pandavideo">clicking here</a> to install it and make it easier to find and use your videos.';
$string['resetviews'] = 'Delete all Super Video viewing history';
$string['settings_obrigatorio_desmarcado'] = 'It will be disabled for everyone and there is no way to edit it on the FORM';
$string['settings_obrigatorio_marcado'] = 'It will be activated for everyone and there is no way to edit it on the FORM';
$string['settings_opcional_desmarcado'] = 'The FORM will appear deactivated and the teacher can activate or deactivate';
$string['settings_opcional_marcado'] = 'On the FORM it will appear activated and the teacher can activate or deactivate it';
$string['showcontrols'] = 'Display controls';
$string['showcontrols_desc'] = 'Display player controls for YouTube and Vimeo.';
$string['showmap'] = 'Show Map';
$string['showmap_desc'] = 'If checked, show the map after the video player!';
$string['sourceurl_invalid'] = 'The value does not match the selected video source.';
$string['speed'] = 'Speed control';
$string['speed_0_5'] = 'Speed 0.5x';
$string['speed_0_75'] = 'Speed 0.75x';
$string['speed_1'] = 'Normal speed';
$string['speed_1_25'] = 'Speed 1.25x';
$string['speed_1_5'] = 'Speed 1.5x';
$string['speed_1_75'] = 'Speed 1.75x';
$string['speed_2'] = 'Speed 2x';
$string['speed_4'] = 'Speed 4x';
$string['speed_desc'] = 'Define which speed options will be displayed in the player';
$string['supervideo:addinstance'] = 'Create new activities with Super Video';
$string['supervideo:view'] = 'View and interact with Super Video';
$string['supervideo:view_report'] = 'View SuperVideo reports';
$string['transcriptdownload'] = 'Offer transcript download';
$string['transcriptenabled'] = 'Enable interactive transcript';
$string['videofile'] = 'Or select an MP3, MP4 or WebM file';
$string['videofile_help'] = 'You can upload an MP3 or MP4 file, host it on MoodleData and show it in the Super Video player';
$string['videourl_error'] = 'Super Video URL';
$string['videourl_help'] = '<h4>Youtube</h4>
<div>Add a Youtube URL that you used. want to add to the course:</div>
<div><strong>Ex:</strong> https://www.youtube.com/watch?v=SNhUMChfolc</div>
<div><strong>Ex:</strong> https://youtu.be/kwjhXQUpyvA</div>
<h4>Google Drive</h4>
<div>In Google Drive, click share video and set permissions and paste the link here.</div>
<h4>Vimeo</h4>
<div>Add a Vimeo URL that you used. want to add to the course:</div>
<div><strong>Ex:</strong> https://vimeo.com/300138942</div>
<h4>External video or audio</h4>
<div>Add a URL of a video you have hosted on your own server:</div>
<div><strong>Ex:</strong> https://host.com.br/file/video.mp4</div>
<div><strong>Ex:</strong> https://host.com.br/file/video.mp3</div>';
$string['your_map_view'] = 'Your View map:';
