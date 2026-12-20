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
 * @package    qtype_music
 * @copyright  2026 Roy Huiskes
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
// Toegangscontrole voor de opnames van "Playback en check".
defined('MOODLE_INTERNAL') || die();

class qtype_music_playback_access {

    /**
     * Laadt de vraagpoging en controleert wie er bij mag.
     * @param int $usageid
     * @param int $slot
     * @param bool $write true: alleen de eigenaar van de poging (of iemand die de vraag test) mag schrijven
     * @return array(quba, qa, question, context)
     */
    public static function load($usageid, $slot, $write) {
        global $DB, $USER;
        $quba = question_engine::load_questions_usage_by_activity($usageid);
        $qa = $quba->get_question_attempt($slot);
        $question = $qa->get_question();
        if (!($question instanceof qtype_music_playback_rhythm)) {
            throw new moodle_exception('invalidparameter', 'debug');
        }
        $context = $quba->get_owning_context();
        $component = $quba->get_owning_component();
        $isowner = false;
        $canview = false;
        if ($component === 'mod_quiz') {
            $attempt = $DB->get_record('quiz_attempts', array('uniqueid' => $usageid), 'id, userid, quiz', MUST_EXIST);
            $cm = get_coursemodule_from_instance('quiz', $attempt->quiz, 0, false, MUST_EXIST);
            $course = $DB->get_record('course', array('id' => $cm->course), '*', MUST_EXIST);
            require_login($course, false, $cm);
            $isowner = ((int) $attempt->userid === (int) $USER->id);
            $canview = has_capability('mod/quiz:viewreports', $context);
        } else if ($component === 'core_question_preview') {
            require_login(null, false);
            $canview = has_capability('moodle/question:useall', $context) || has_capability('moodle/question:usemine', $context);
            $isowner = $canview;
        } else {
            throw new moodle_exception('nopermissions', 'error', '', 'playback');
        }
        if ($write ? !$isowner : (!$isowner && !$canview)) {
            throw new moodle_exception('nopermissions', 'error', '', 'playback');
        }
        return array($quba, $qa, $question, $context);
    }
}
