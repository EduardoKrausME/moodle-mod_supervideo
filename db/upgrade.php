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
 * Upgrade file
 *
 * @package   mod_supervideo
 * @copyright 2024 Eduardo Kraus {@link https://eduardokraus.com}
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * function xmldb_supervideo_upgrade
 *
 * @param int $oldversion
 *
 * @return bool
 *
 * @throws Exception
 */
function xmldb_supervideo_upgrade($oldversion) {
    global $DB;

    $dbman = $DB->get_manager();

    if ($oldversion < 2019010303) {

        $tablesupervideo = new xmldb_table("supervideo");

        $fieldurl = new xmldb_field("supervideoid", XMLDB_TYPE_CHAR, 255);
        if ($dbman->field_exists($tablesupervideo, $fieldurl)) {
            $dbman->rename_field($tablesupervideo, $fieldurl, "url");
        }

        upgrade_mod_savepoint(true, 2019010303, "supervideo");
    }

    if ($oldversion < 2023032506) {

        $tablesupervideoview = new xmldb_table("supervideo_view");

        $tablesupervideoview->add_field("id", XMLDB_TYPE_INTEGER, "10", null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $tablesupervideoview->add_field("cm_id", XMLDB_TYPE_INTEGER, "10", null, XMLDB_NOTNULL);
        $tablesupervideoview->add_field("user_id", XMLDB_TYPE_INTEGER, "10", null, XMLDB_NOTNULL);
        $tablesupervideoview->add_field("currenttime", XMLDB_TYPE_INTEGER, "10", null, XMLDB_NOTNULL);
        $tablesupervideoview->add_field("duration", XMLDB_TYPE_INTEGER, "10", null, XMLDB_NOTNULL);
        $tablesupervideoview->add_field("percent", XMLDB_TYPE_INTEGER, "10", null, XMLDB_NOTNULL);
        $tablesupervideoview->add_field("mapa", XMLDB_TYPE_CHAR, null, null, XMLDB_NOTNULL);
        $tablesupervideoview->add_field("timecreated", XMLDB_TYPE_INTEGER, "20", null, XMLDB_NOTNULL);
        $tablesupervideoview->add_field("timemodified", XMLDB_TYPE_INTEGER, "20", null, XMLDB_NOTNULL);

        $tablesupervideoview->add_key("primary", XMLDB_KEY_PRIMARY, ["id"]);

        if (!$dbman->table_exists($tablesupervideoview)) {
            $dbman->create_table($tablesupervideoview);
        }

        $tablesupervideo = new xmldb_table("supervideo");

        $fieldgradeapproval = new xmldb_field("grade_approval", XMLDB_TYPE_INTEGER, 10);
        if (!$dbman->field_exists($tablesupervideo, $fieldgradeapproval)) {
            $dbman->add_field($tablesupervideo, $fieldgradeapproval);
        }

        $fieldcompletpercent = new xmldb_field("completionpercent", XMLDB_TYPE_INTEGER, 10);
        if (!$dbman->field_exists($tablesupervideo, $fieldcompletpercent)) {
            $dbman->add_field($tablesupervideo, $fieldcompletpercent);
        }

        upgrade_mod_savepoint(true, 2023032506, "supervideo");
    }

    if ($oldversion < 2023071800) {

        $table = new xmldb_table("supervideo");
        $field = new xmldb_field("showshowinfo", XMLDB_TYPE_INTEGER, 10, null, null, null, null, null, 0, "showcontrols");
        if ($dbman->field_exists($table, $field)) {
            $dbman->rename_field($table, $field, "showinfo");
        }

        upgrade_mod_savepoint(true, 2023071800, "supervideo");
    }

    if ($oldversion < 2023072700) {

        $table = new xmldb_table("supervideo");
        $field = new xmldb_field("complet_percent", XMLDB_TYPE_INTEGER, 10, null, null, null, null, null, 0, "grade_approval");
        if ($dbman->field_exists($table, $field)) {
            $dbman->rename_field($table, $field, "completionpercent");
        }

        upgrade_mod_savepoint(true, 2023072700, "supervideo");
    }

    if ($oldversion < 2023080701) {

        $table = new xmldb_table("supervideo");

        $index = new xmldb_index("showrel", XMLDB_INDEX_NOTUNIQUE, ["showrel"]);
        if ($dbman->index_exists($table, $index)) {
            $dbman->drop_index($table, $index);
        }

        $field = new xmldb_field("showrel", XMLDB_TYPE_INTEGER, 10);
        if ($dbman->field_exists($table, $field)) {
            $dbman->drop_field($table, $field);
        }

        upgrade_mod_savepoint(true, 2023080701, "supervideo");
    }

    if ($oldversion < 2023081100) {

        $table = new xmldb_table("supervideo");

        $index = new xmldb_index("showinfo", XMLDB_INDEX_NOTUNIQUE, ["showinfo"]);
        if ($dbman->index_exists($table, $index)) {
            $dbman->drop_index($table, $index);
        }

        $field = new xmldb_field("showinfo", XMLDB_TYPE_INTEGER, 10);
        if ($dbman->field_exists($table, $field)) {
            $dbman->drop_field($table, $field);
        }

        upgrade_mod_savepoint(true, 2023081100, "supervideo");
    }

    if ($oldversion < 2023081602) {

        $table = new xmldb_table("supervideo");

        $field1 = new xmldb_field("playersize", XMLDB_TYPE_CHAR, 15, null, false, false, "", "videourl");
        if (!$dbman->field_exists($table, $field1)) {
            $dbman->add_field($table, $field1);

            $sql = "UPDATE {supervideo} SET playersize = videosize";
            $DB->execute($sql);
        }

        $index = new xmldb_index("videosize", XMLDB_INDEX_NOTUNIQUE, ["videosize"]);
        if ($dbman->index_exists($table, $index)) {
            $dbman->drop_index($table, $index);
        }

        $field2 = new xmldb_field("videosize", XMLDB_TYPE_CHAR, 15);
        if ($dbman->field_exists($table, $field2)) {
            $dbman->drop_field($table, $field2);
        }

        upgrade_mod_savepoint(true, 2023081602, "supervideo");
    }

    if ($oldversion < 2024083102) {

        $table = new xmldb_table("supervideo");

        $origem = new xmldb_field("origem", XMLDB_TYPE_CHAR, 10, null, false, false, "", "introformat");
        if (!$dbman->field_exists($table, $origem)) {
            $dbman->add_field($table, $origem);
        }

        $supervideos = $DB->get_records("supervideo");
        foreach ($supervideos as $supervideo) {
            $origem = xmldb_supervideo_upgrade_parse($supervideo->videourl);
            if ($origem) {
                $supervideo->origem = $origem;
            }

            if ($supervideo->origem == "link") {
                $supervideo->videourl = str_replace("[link]:", "", $supervideo->videourl);
            }

            $DB->update_record("supervideo", $supervideo);
        }

        upgrade_mod_savepoint(true, 2024083102, "supervideo");
    }

    if ($oldversion < 2024100800) {

        $table = new xmldb_table("supervideo_auth");
        if ($dbman->table_exists($table)) {
            $dbman->drop_table($table);
        }

        upgrade_mod_savepoint(true, 2024100800, "supervideo");
    }

    if ($oldversion < 2024101100) {

        $sql = "
            SELECT cm.id AS cm_id, c.id AS c_id, cm.instance AS cm_instance
              FROM {course_modules} cm
              JOIN {modules}        m ON m.id = cm.module
              JOIN {context}        c ON c.instanceid = cm.id
             WHERE m.name      LIKE 'supervideo'
               AND c.contextlevel = :contextlevel";
        $modules = $DB->get_records_sql($sql, ["contextlevel" => CONTEXT_MODULE]);

        foreach ($modules as $module) {
            $files = $DB->get_records("files", ["contextid" => $module->c_id]);
            foreach ($files as $file) {
                if ($file->itemid != $module->cm_instance) {
                    $file->itemid = $module->cm_instance;
                    $file->pathnamehash = get_file_storage()->get_pathname_hash(
                        $file->contextid, $file->component, $file->filearea, $file->itemid,
                        $file->filepath, $file->filename);
                    $DB->update_record("files", $file);
                }
            }
        }

        upgrade_mod_savepoint(true, 2024101100, "supervideo");
    }

    if ($oldversion < 2025041600) {

        $table = new xmldb_table("supervideo");

        $origem = new xmldb_field("ottflix_ia", XMLDB_TYPE_CHAR, 100, null, false, false, "", "videourl");
        if (!$dbman->field_exists($table, $origem)) {
            $dbman->add_field($table, $origem);
        }

        upgrade_mod_savepoint(true, 2025041600, "supervideo");
    }

    if ($oldversion < 2025080400) {

        $sql = "UPDATE {supervideo} SET origem = 'pandavideo' WHERE origem LIKE 'panda'";
        $DB->execute($sql);

        upgrade_mod_savepoint(true, 2025080400, "supervideo");
    }

    if ($oldversion < 2026051800) {

        $table = new xmldb_table('supervideo_view');
        $oldfield = new xmldb_field('mapa', XMLDB_TYPE_TEXT);
        if ($dbman->field_exists($table, $oldfield)) {
            $dbman->rename_field($table, $oldfield, 'map');
        }

        $showmap = get_config("supervideo", "showmapa");
        if ($showmap === false) {
            $showmap = get_config("supervideo", "showmap");
        }
        if ($showmap === false) {
            $showmap = 1;
        }
        set_config("showmap", !empty($showmap) ? 1 : 0, "supervideo");

        upgrade_mod_savepoint(true, 2026051800, "supervideo");
    }

    if ($oldversion < 2026061801) {

        $legacyshowmap = get_config("supervideo", "showmapa");
        $showmap = get_config("supervideo", "showmap");

        if ($legacyshowmap !== false) {
            set_config("showmap", !empty($legacyshowmap) ? 1 : 0, "supervideo");
        } else if ($showmap === false || $showmap === "") {
            set_config("showmap", 1, "supervideo");
        }

        upgrade_mod_savepoint(true, 2026061801, "supervideo");
    }

    if ($oldversion < 2026072200) {
        $table = new xmldb_table('supervideo');

        // Store long signed or parameterised video URLs without truncation.
        $videourl = new xmldb_field('videourl', XMLDB_TYPE_TEXT, null, null, null, null, null, 'origem');
        if ($dbman->field_exists($table, $videourl)) {
            $dbman->change_field_type($table, $videourl);
        }

        // The supervideo_add_instance has populated this value for years, but the...
        // field was missing from the install schema.
        $timecreated = new xmldb_field(
            'timecreated',
            XMLDB_TYPE_INTEGER,
            '10',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'completionpercent'
        );
        if (!$dbman->field_exists($table, $timecreated)) {
            $dbman->add_field($table, $timecreated);
            $DB->execute('UPDATE {supervideo} SET timecreated = timemodified WHERE timecreated = 0');
        }

        // Most progress and report lookups filter by activity and user.
        $viewtable = new xmldb_table('supervideo_view');
        $cmuserindex = new xmldb_index('cm_user', XMLDB_INDEX_NOTUNIQUE, ['cm_id', 'user_id']);
        if (!$dbman->index_exists($viewtable, $cmuserindex)) {
            $dbman->add_index($viewtable, $cmuserindex);
        }

        upgrade_mod_savepoint(true, 2026072200, 'supervideo');
    }

    if ($oldversion < 2026072201) {
        $table = new xmldb_table('supervideo');
        $markers = new xmldb_field('markers', XMLDB_TYPE_TEXT);
        if (!$dbman->field_exists($table, $markers)) {
            $dbman->add_field($table, $markers);
        }

        upgrade_mod_savepoint(true, 2026072201, 'supervideo');
    }

    if ($oldversion < 2026112404) {
        $table = new xmldb_table("supervideo");
        foreach (["transcriptenabled", "transcriptdownload"] as $name) {
            $field = new xmldb_field($name, XMLDB_TYPE_INTEGER, "1", null, XMLDB_NOTNULL, null, "0");
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        $table = new xmldb_table("supervideo_caption");
        $table->add_field("id", XMLDB_TYPE_INTEGER, "10", null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $table->add_field("supervideoid", XMLDB_TYPE_INTEGER, "10", null, XMLDB_NOTNULL, null);
        $table->add_field("label", XMLDB_TYPE_CHAR, "255", null, XMLDB_NOTNULL, null);
        $table->add_field("language", XMLDB_TYPE_CHAR, "63", null, XMLDB_NOTNULL, null);
        $table->add_field("kind", XMLDB_TYPE_CHAR, "15", null, XMLDB_NOTNULL, null);
        $table->add_field("source", XMLDB_TYPE_CHAR, "10", null, XMLDB_NOTNULL, null);
        $table->add_field("url", XMLDB_TYPE_TEXT, null, null, null, null);
        $table->add_field("isdefault", XMLDB_TYPE_INTEGER, "1", null, XMLDB_NOTNULL, null, "0");
        $table->add_field("sortorder", XMLDB_TYPE_INTEGER, "10", null, XMLDB_NOTNULL, null, "0");
        $table->add_field("timecreated", XMLDB_TYPE_INTEGER, "10", null, XMLDB_NOTNULL, null, "0");
        $table->add_field("timemodified", XMLDB_TYPE_INTEGER, "10", null, XMLDB_NOTNULL, null, "0");
        $table->add_key("primary", XMLDB_KEY_PRIMARY, ["id"]);
        $table->add_key("supervideo", XMLDB_KEY_FOREIGN, ["supervideoid"], "supervideo", ["id"]);
        $table->add_index("activityorder", XMLDB_INDEX_NOTUNIQUE, ["supervideoid", "sortorder"]);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }
        upgrade_mod_savepoint(true, 2026112404, "supervideo");
    }

    if ($oldversion < 2026122000) {
        $table = new xmldb_table("supervideo_view");
        $secret = new xmldb_field("progresssecret", XMLDB_TYPE_CHAR, "64", null, null, null, null, "timemodified");
        $state = new xmldb_field("progressstate", XMLDB_TYPE_TEXT, null, null, null, null, null, "progresssecret");
        foreach ([$secret, $state] as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        upgrade_mod_savepoint(true, 2026122000, "supervideo");
    }

    return true;
}

/**
 * Function xmldb_supervideo_upgrade_parse
 *
 * @param $videourl
 *
 * @return bool|string
 */
function xmldb_supervideo_upgrade_parse($videourl) {

    if (strpos($videourl, "ottflix.com") > 1) {
        return "ottflix";
    }
    if (strpos($videourl, "[link]:") === 0) {
        return "link";
    }
    if (strpos($videourl, "[resource-file") === 0) {
        return "upload";
    }
    if (strpos($videourl, "youtu")) {
        if (preg_match('/youtu(\.be|be\.com)\/(watch\?v=|embed\/|live\/|shorts\/)?([a-z0-9_\-]{11})/i', $videourl, $output)) {
            return "youtube";
        }
    }
    if (strpos($videourl, "vimeo")) {
        return "vimeo";
    }
    if (strpos($videourl, "docs.google.com") || strpos($videourl, "drive.google.com")) {
        return "drive";
    }

    if (preg_match('/^https?.*\.(mp3|mp4|m3u8|webm)/i', $videourl, $output)) {
        return "link";
    }

    return false;
}
