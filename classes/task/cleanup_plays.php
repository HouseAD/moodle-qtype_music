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
 * Scheduled task that removes old play counters of the solfege question types.
 *
 * @package    qtype_music
 * @copyright  2026 Roy Huiskes
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
namespace qtype_music\task;

defined('MOODLE_INTERNAL') || die();

class cleanup_plays extends \core\task\scheduled_task {

    /** Default number of days a counter is kept after its last change. */
    const DEFAULT_RETENTION_DAYS = 365;

    public function get_name() {
        return get_string('task_cleanup_plays', 'qtype_music');
    }

    public function execute() {
        global $DB;

        $table = 'qtype_music_plays';
        if (!$DB->get_manager()->table_exists($table)) {
            return;
        }

        // 1. Counters of attempts that no longer exist (deleted quizzes, attempts or users' data).
        $orphans = $DB->count_records_select($table, 'usageid NOT IN (SELECT id FROM {question_usages})');
        if ($orphans) {
            $DB->delete_records_select($table, 'usageid NOT IN (SELECT id FROM {question_usages})');
        }
        mtrace("  Removed {$orphans} play counter(s) of attempts that no longer exist.");

        // Anonymous playing deviations (Playback en check) follow the same retention period.
        $stat = 'qtype_music_pbstat';
        if ($DB->get_manager()->table_exists($stat)) {
            $sdays = get_config('qtype_music', 'playsretentiondays');
            $sdays = ($sdays === false || $sdays === '') ? self::DEFAULT_RETENTION_DAYS : (int) $sdays;
            if ($sdays > 0) {
                $DB->delete_records_select($stat, 'timecreated < :before', array('before' => time() - ($sdays * DAYSECS)));
            }
        }

        // Consent records outlive the recordings by 30 days (0 = keep forever).
        $ctable = 'qtype_music_pbconsent';
        if ($DB->get_manager()->table_exists($ctable)) {
            $adays = get_config('qtype_music', 'audioretentiondays');
            $adays = ($adays === false || $adays === '') ? self::DEFAULT_RETENTION_DAYS : (int) $adays;
            if ($adays > 0) {
                $DB->delete_records_select($ctable, 'timecreated < :before', array('before' => time() - (($adays + 30) * DAYSECS)));
            }
        }

        // 2. Counters that have not changed for longer than the retention period (0 = keep forever).
        $days = get_config('qtype_music', 'playsretentiondays');
        $days = ($days === false || $days === '') ? self::DEFAULT_RETENTION_DAYS : (int) $days;
        if ($days > 0) {
            $before = time() - ($days * DAYSECS);
            $old = $DB->count_records_select($table, 'timemodified < :before', array('before' => $before));
            if ($old) {
                $DB->delete_records_select($table, 'timemodified < :before', array('before' => $before));
            }
            mtrace("  Removed {$old} play counter(s) not changed for more than {$days} days.");
        } else {
            mtrace('  Retention is set to keep counters forever; nothing else removed.');
        }
    }
}
