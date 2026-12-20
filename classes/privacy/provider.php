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
 * Privacy provider of the music theory question type.
 *
 * @package    qtype_music
 * @copyright  2026 Roy Huiskes
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
namespace qtype_music\privacy;

defined('MOODLE_INTERNAL') || die();

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

class provider implements
        \core_privacy\local\metadata\provider,
        \core_privacy\local\request\plugin\provider,
        \core_privacy\local\request\core_userlist_provider {

    const COMPONENT = 'qtype_music';
    const AREA = 'playback_audio';

    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('qtype_music_plays', array(
            'userid' => 'privacy:metadata:plays:userid',
            'usageid' => 'privacy:metadata:plays:usageid',
            'slot' => 'privacy:metadata:plays:slot',
            'kind' => 'privacy:metadata:plays:kind',
            'plays' => 'privacy:metadata:plays:plays',
            'timemodified' => 'privacy:metadata:plays:timemodified',
        ), 'privacy:metadata:plays');
        $collection->add_database_table('qtype_music_pbconsent', array(
            'userid' => 'privacy:metadata:consent:userid',
            'usageid' => 'privacy:metadata:consent:usageid',
            'slot' => 'privacy:metadata:consent:slot',
            'consenttext' => 'privacy:metadata:consent:consenttext',
            'granted' => 'privacy:metadata:consent:granted',
            'timecreated' => 'privacy:metadata:consent:timecreated',
        ), 'privacy:metadata:consent');
        $collection->add_subsystem_link('core_files', array(), 'privacy:metadata:files');
        // Without local soundfonts the notation player loads its instrument sounds from the abcjs website.
        $collection->add_external_location_link('soundfonts', array(
            'ipaddress' => 'privacy:metadata:soundfonts:ipaddress',
        ), 'privacy:metadata:soundfonts');
        return $collection;
    }

    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        $sql = "SELECT DISTINCT f.contextid
                  FROM {files} f
                 WHERE f.component = :component AND f.filearea = :area AND f.userid = :userid AND f.filename <> '.'";
        $contextlist->add_from_sql($sql, array('component' => self::COMPONENT, 'area' => self::AREA, 'userid' => $userid));
        $sql = "SELECT DISTINCT qu.contextid
                  FROM {qtype_music_plays} p
                  JOIN {question_usages} qu ON qu.id = p.usageid
                 WHERE p.userid = :userid";
        $contextlist->add_from_sql($sql, array('userid' => $userid));
        $sql = "SELECT DISTINCT qu.contextid
                  FROM {qtype_music_pbconsent} c
                  JOIN {question_usages} qu ON qu.id = c.usageid
                 WHERE c.userid = :userid";
        $contextlist->add_from_sql($sql, array('userid' => $userid));
        return $contextlist;
    }

    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();
        $sql = "SELECT f.userid FROM {files} f
                 WHERE f.contextid = :contextid AND f.component = :component AND f.filearea = :area AND f.filename <> '.'";
        $userlist->add_from_sql('userid', $sql, array('contextid' => $context->id, 'component' => self::COMPONENT,
            'area' => self::AREA));
        $sql = "SELECT p.userid
                  FROM {qtype_music_plays} p
                  JOIN {question_usages} qu ON qu.id = p.usageid
                 WHERE qu.contextid = :contextid";
        $userlist->add_from_sql('userid', $sql, array('contextid' => $context->id));
        $sql = "SELECT c.userid
                  FROM {qtype_music_pbconsent} c
                  JOIN {question_usages} qu ON qu.id = c.usageid
                 WHERE qu.contextid = :contextid";
        $userlist->add_from_sql('userid', $sql, array('contextid' => $context->id));
    }

    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        if (empty($contextlist->count())) {
            return;
        }
        $userid = $contextlist->get_user()->id;
        $fs = get_file_storage();
        foreach ($contextlist->get_contexts() as $context) {
            $subcontext = array(get_string('pluginname', 'qtype_music'));
            foreach ($fs->get_area_files($context->id, self::COMPONENT, self::AREA, false, 'itemid, filepath, filename', false) as $file) {
                if ((int) $file->get_userid() === (int) $userid) {
                    writer::with_context($context)->export_file(array_merge($subcontext, array(get_string('privacy:recordings',
                        'qtype_music'))), $file);
                }
            }
            $sql = "SELECT p.id, p.usageid, p.slot, p.kind, p.plays, p.timemodified
                      FROM {qtype_music_plays} p
                      JOIN {question_usages} qu ON qu.id = p.usageid
                     WHERE p.userid = :userid AND qu.contextid = :contextid";
            $rows = $DB->get_records_sql($sql, array('userid' => $userid, 'contextid' => $context->id));
            if ($rows) {
                $data = array();
                foreach ($rows as $row) {
                    $data[] = (object) array(
                        'usageid' => $row->usageid,
                        'slot' => $row->slot,
                        'kind' => $row->kind,
                        'plays' => $row->plays,
                        'timemodified' => \core_privacy\local\request\transform::datetime($row->timemodified),
                    );
                }
                writer::with_context($context)->export_data(array_merge($subcontext, array(get_string('privacy:plays',
                    'qtype_music'))), (object) array('plays' => $data));
            }
            $sql = "SELECT c.id, c.usageid, c.slot, c.consenttext, c.granted, c.timecreated
                      FROM {qtype_music_pbconsent} c
                      JOIN {question_usages} qu ON qu.id = c.usageid
                     WHERE c.userid = :userid AND qu.contextid = :contextid
                  ORDER BY c.id";
            $rows = $DB->get_records_sql($sql, array('userid' => $userid, 'contextid' => $context->id));
            if ($rows) {
                $data = array();
                foreach ($rows as $row) {
                    $data[] = (object) array(
                        'usageid' => $row->usageid,
                        'slot' => $row->slot,
                        'consenttext' => $row->consenttext,
                        'granted' => (int) $row->granted === 1 ? get_string('yes') : get_string('no'),
                        'time' => \core_privacy\local\request\transform::datetime($row->timecreated),
                    );
                }
                writer::with_context($context)->export_data(array_merge($subcontext, array(get_string('privacy:consent',
                    'qtype_music'))), (object) array('consent' => $data));
            }
        }
    }

    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;
        get_file_storage()->delete_area_files($context->id, self::COMPONENT, self::AREA);
        $DB->execute("DELETE FROM {qtype_music_plays}
                       WHERE usageid IN (SELECT id FROM {question_usages} WHERE contextid = :contextid)",
                array('contextid' => $context->id));
        $DB->execute("DELETE FROM {qtype_music_pbconsent}
                       WHERE usageid IN (SELECT id FROM {question_usages} WHERE contextid = :contextid)",
                array('contextid' => $context->id));
    }

    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;
        if (empty($contextlist->count())) {
            return;
        }
        $userid = $contextlist->get_user()->id;
        $fs = get_file_storage();
        foreach ($contextlist->get_contexts() as $context) {
            foreach ($fs->get_area_files($context->id, self::COMPONENT, self::AREA, false, 'itemid, filepath, filename', false) as $file) {
                if ((int) $file->get_userid() === (int) $userid) {
                    $file->delete();
                }
            }
            $DB->execute("DELETE FROM {qtype_music_plays}
                           WHERE userid = :userid AND usageid IN (SELECT id FROM {question_usages} WHERE contextid = :contextid)",
                    array('userid' => $userid, 'contextid' => $context->id));
            $DB->execute("DELETE FROM {qtype_music_pbconsent}
                           WHERE userid = :userid AND usageid IN (SELECT id FROM {question_usages} WHERE contextid = :contextid)",
                    array('userid' => $userid, 'contextid' => $context->id));
        }
    }

    public static function delete_data_for_users(approved_userlist $userlist) {
        global $DB;
        $context = $userlist->get_context();
        $userids = $userlist->get_userids();
        if (!$userids) {
            return;
        }
        $fs = get_file_storage();
        foreach ($fs->get_area_files($context->id, self::COMPONENT, self::AREA, false, 'itemid, filepath, filename', false) as $file) {
            if (in_array((int) $file->get_userid(), array_map('intval', $userids), true)) {
                $file->delete();
            }
        }
        list($insql, $inparams) = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $DB->execute("DELETE FROM {qtype_music_plays}
                       WHERE userid $insql AND usageid IN (SELECT id FROM {question_usages} WHERE contextid = :contextid)",
                $inparams + array('contextid' => $context->id));
        $DB->execute("DELETE FROM {qtype_music_pbconsent}
                       WHERE userid $insql AND usageid IN (SELECT id FROM {question_usages} WHERE contextid = :contextid)",
                $inparams + array('contextid' => $context->id));
    }
}
