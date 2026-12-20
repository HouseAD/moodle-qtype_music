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
 * Scheduled task that removes old recordings of "Playback en check".
 *
 * @package    qtype_music
 * @copyright  2026 Roy Huiskes
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
namespace qtype_music\task;

defined('MOODLE_INTERNAL') || die();

class cleanup_playback_audio extends \core\task\scheduled_task {

    /** Default number of days a recording is kept after it was made. */
    const DEFAULT_RETENTION_DAYS = 365;

    public function get_name() {
        return get_string('task_cleanup_playback_audio', 'qtype_music');
    }

    public function execute() {
        global $DB;

        $fs = get_file_storage();
        $params = array('component' => 'qtype_music', 'filearea' => 'playback_audio');

        // 1. Unfinished uploads (temporary parts) older than one day.
        $sql = "SELECT * FROM {files} WHERE component = :component AND filearea = :filearea
                   AND filename <> '.' AND filepath LIKE :tmp AND timecreated < :before";
        $removed = 0;
        $rs = $DB->get_recordset_sql($sql, $params + array('tmp' => '%/tmp/%', 'before' => time() - DAYSECS));
        foreach ($rs as $record) {
            $file = $fs->get_file_instance($record);
            if ($file) {
                $file->delete();
                $removed++;
            }
        }
        $rs->close();
        mtrace("  Removed {$removed} unfinished recording part(s).");

        // 2. Recordings older than the retention period (0 = keep forever).
        $days = get_config('qtype_music', 'audioretentiondays');
        $days = ($days === false || $days === '') ? self::DEFAULT_RETENTION_DAYS : (int) $days;
        if ($days <= 0) {
            mtrace('  Retention is set to keep recordings forever; nothing else removed.');
            return;
        }
        $sql = "SELECT * FROM {files} WHERE component = :component AND filearea = :filearea
                   AND filename <> '.' AND timecreated < :before";
        $removed = 0;
        $rs = $DB->get_recordset_sql($sql, $params + array('before' => time() - ($days * DAYSECS)));
        foreach ($rs as $record) {
            $file = $fs->get_file_instance($record);
            if ($file) {
                $file->delete();
                $removed++;
            }
        }
        $rs->close();
        mtrace("  Removed {$removed} recording(s) older than {$days} days.");
    }
}
