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
 * One-off migration of data from the older plugin qtype_musictheory to qtype_music.
 *
 * Runs automatically when qtype_music is installed on a site that still has qtype_musictheory
 * and can be run again safely (existing rows are skipped) with cli/migrate_from_musictheory.php.
 *
 * @package    qtype_music
 * @copyright  2026 Roy Huiskes
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
namespace qtype_music\local;

defined('MOODLE_INTERNAL') || die();

class migrate_from_musictheory {

    /** Old and new component and question type names. */
    const OLDCOMPONENT = 'qtype_musictheory';
    const NEWCOMPONENT = 'qtype_music';
    const OLDQTYPE = 'musictheory';
    const NEWQTYPE = 'music';

    /** Tables that are copied (without the Moodle prefix). */
    const TABLES = array('', '_plays', '_pbstat', '_pbconsent');

    /**
     * Copy everything from the old plugin to the new one.
     *
     * @return array counters for the log: 'tables' (table => rows copied), 'questions', 'files',
     *               'config', 'prefs' and 'skipped' (list of messages). Empty array if there is nothing to migrate.
     */
    public static function run() {
        global $DB;

        $dbman = $DB->get_manager();
        $result = array('tables' => array(), 'questions' => 0, 'files' => 0, 'config' => 0, 'prefs' => 0,
            'skipped' => array());

        $found = false;
        foreach (self::TABLES as $suffix) {
            if ($dbman->table_exists(self::OLDCOMPONENT . $suffix)) {
                $found = true;
            }
        }
        $oldquestions = $DB->count_records('question', array('qtype' => self::OLDQTYPE));
        if (!$found && !$oldquestions) {
            return array();
        }

        // 1. The tables, with the same ids, only the columns both versions have.
        foreach (self::TABLES as $suffix) {
            $old = self::OLDCOMPONENT . $suffix;
            $new = self::NEWCOMPONENT . $suffix;
            if (!$dbman->table_exists($old)) {
                continue;
            }
            if (!$dbman->table_exists($new)) {
                $result['skipped'][] = 'Table ' . $new . ' does not exist, ' . $old . ' was not copied.';
                continue;
            }
            $result['tables'][$new] = self::copy_table($old, $new);
        }

        // The grading strategy column holds a class name, so it must get the new prefix too
        // (also for rows copied by an earlier run).
        $result['strategies'] = self::fix_strategy_names();

        // 2. The question type of the existing questions.
        $result['questions'] = $oldquestions;
        if ($oldquestions) {
            $DB->set_field('question', 'qtype', self::NEWQTYPE, array('qtype' => self::OLDQTYPE));
        }

        // 3. Files (music files, recordings): the component is part of the path hash.
        $result['files'] = self::move_files($result['skipped']);

        // 4. Plugin settings and the Expert preference of the teachers.
        $result['config'] = self::copy_config();
        $result['prefs'] = self::copy_user_preferences();

        return $result;
    }

    /**
     * Copy the rows of one table with their ids.
     *
     * @param string $old old table name
     * @param string $new new table name
     * @return int number of rows copied
     */
    protected static function copy_table($old, $new) {
        global $DB;

        $oldcols = array_keys($DB->get_columns($old));
        $newcols = array_keys($DB->get_columns($new));
        $common = array_intersect($newcols, $oldcols);
        $count = 0;

        $rs = $DB->get_recordset($old);
        foreach ($rs as $row) {
            if ($DB->record_exists($new, array('id' => $row->id))) {
                continue;
            }
            $record = new \stdClass();
            foreach ($common as $col) {
                $record->$col = $row->$col;
            }
            $DB->import_record($new, $record);
            $count++;
        }
        $rs->close();

        // The sequence must continue after the highest copied id (needed on PostgreSQL).
        $DB->get_manager()->reset_sequence(new \xmldb_table($new));
        return $count;
    }

    /**
     * Change class names qtype_musictheory_strategy_* in the options table to qtype_music_strategy_*.
     *
     * @return int number of rows changed
     */
    protected static function fix_strategy_names() {
        global $DB;

        $table = self::NEWCOMPONENT;
        if (!$DB->get_manager()->table_exists($table)) {
            return 0;
        }
        $count = 0;
        $rows = $DB->get_records($table, null, '', 'id, musictheory_gradingstrategy');
        foreach ($rows as $row) {
            $name = (string) $row->musictheory_gradingstrategy;
            if (strpos($name, self::OLDCOMPONENT . '_') === 0) {
                $DB->set_field($table, 'musictheory_gradingstrategy',
                    self::NEWCOMPONENT . '_' . substr($name, strlen(self::OLDCOMPONENT) + 1), array('id' => $row->id));
                $count++;
            }
        }
        return $count;
    }

    /**
     * Give stored files the new component and the matching path hash.
     *
     * @param array $skipped list that receives messages for files that could not be moved
     * @return int number of files moved
     */
    protected static function move_files(array &$skipped) {
        global $DB;

        $moved = 0;
        $files = $DB->get_records('files', array('component' => self::OLDCOMPONENT), '',
            'id, contextid, filearea, itemid, filepath, filename');
        foreach ($files as $f) {
            $hash = \file_storage::get_pathname_hash($f->contextid, self::NEWCOMPONENT, $f->filearea,
                $f->itemid, $f->filepath, $f->filename);
            if ($DB->record_exists('files', array('pathnamehash' => $hash))) {
                $skipped[] = 'File ' . $f->id . ' (' . $f->filepath . $f->filename . ') already exists under ' .
                    self::NEWCOMPONENT . '.';
                continue;
            }
            $DB->update_record('files', (object) array('id' => $f->id, 'component' => self::NEWCOMPONENT,
                'pathnamehash' => $hash));
            $moved++;
        }
        return $moved;
    }

    /**
     * Copy the admin settings of the old plugin that the new plugin does not have yet.
     *
     * @return int number of settings copied
     */
    protected static function copy_config() {
        global $DB;

        $count = 0;
        $rows = $DB->get_records('config_plugins', array('plugin' => self::OLDCOMPONENT));
        foreach ($rows as $row) {
            if ($row->name === 'version') {
                continue;
            }
            if (get_config(self::NEWCOMPONENT, $row->name) !== false) {
                continue;
            }
            set_config($row->name, $row->value, self::NEWCOMPONENT);
            $count++;
        }
        return $count;
    }

    /**
     * Rename the user preference of the Expert settings.
     *
     * @return int number of preferences moved
     */
    protected static function copy_user_preferences() {
        global $DB;

        $count = 0;
        $old = self::OLDCOMPONENT . '_expert';
        $new = self::NEWCOMPONENT . '_expert';
        $rows = $DB->get_records('user_preferences', array('name' => $old));
        foreach ($rows as $row) {
            if ($DB->record_exists('user_preferences', array('userid' => $row->userid, 'name' => $new))) {
                continue;
            }
            $DB->set_field('user_preferences', 'name', $new, array('id' => $row->id));
            $count++;
        }
        return $count;
    }
}
