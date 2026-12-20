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
// Server-aanroep voor de solfege-vraagtypes: kent een afspeelbeurt toe (of weigert die) en
// geeft bij de opgave de ABC-tekst pas mee op het moment dat de beurt is toegekend.
//
// Verzoek (POST): sesskey, usageid, slot, kind = exercise | answer
// Antwoord (JSON): allowed (bool), plays (int, aantal gebruikt), max (int), abc (alleen bij exercise)
define('AJAX_SCRIPT', true);

require_once(__DIR__ . '/../../../../config.php');
require_once($CFG->libdir . '/questionlib.php');
require_once(__DIR__ . '/solfege_helper.php');

require_login(null, false);
require_sesskey();

$usageid = required_param('usageid', PARAM_INT);
$slot = required_param('slot', PARAM_INT);
$kind = required_param('kind', PARAM_ALPHA);
if ($kind !== 'exercise' && $kind !== 'answer') {
    throw new moodle_exception('invalidparameter', 'debug');
}

$quba = question_engine::load_questions_usage_by_activity($usageid);
$qa = $quba->get_question_attempt($slot);
$question = $qa->get_question();
if (!($question instanceof qtype_music_solfege_base)) {
    throw new moodle_exception('invalidparameter', 'debug');
}

// ---- Wie mag dit? ------------------------------------------------------------------
// $role: 'owner' = de deelnemer zelf (limiet geldt), 'reviewer' = docent die meekijkt (geen limiet).
$context = $quba->get_owning_context();
$component = $quba->get_owning_component();
$role = 'owner';

if ($component === 'mod_quiz') {
    $attempt = $DB->get_record('quiz_attempts', array('uniqueid' => $usageid), 'id, userid, quiz', MUST_EXIST);
    $cm = get_coursemodule_from_instance('quiz', $attempt->quiz, 0, false, MUST_EXIST);
    $course = $DB->get_record('course', array('id' => $cm->course), '*', MUST_EXIST);
    require_login($course, false, $cm);
    if ((int) $attempt->userid !== (int) $USER->id) {
        if (!has_capability('mod/quiz:viewreports', $context)) {
            throw new moodle_exception('nopermissions', 'error', '', 'solfege');
        }
        $role = 'reviewer';
    }
} else if ($component === 'core_question_preview') {
    if (!has_capability('moodle/question:useall', $context) && !has_capability('moodle/question:usemine', $context)) {
        throw new moodle_exception('nopermissions', 'error', '', 'solfege');
    }
} else {
    // Onbekende component: we kunnen de eigenaar niet controleren, wel de toegang tot de cursus.
    $coursecontext = $context->get_course_context(false);
    if ($coursecontext) {
        require_login($coursecontext->instanceid, false);
    }
}

// ---- Limiet --------------------------------------------------------------------------
$max = ($kind === 'exercise') ? $question->get_maxplays_exercise() : $question->get_maxplays_answer();
// Na afloop (review) en voor meekijkende docenten geldt geen limiet en wordt er niet geteld.
$unlimited = ($role === 'reviewer') || $qa->get_state()->is_finished();

$allowed = true;
if ($kind === 'exercise' && $max < 0 && $role !== 'reviewer') {
    // De docent heeft het afspelen van de opgave uitgezet (media staat in de vraagtekst):
    // de ABC-tekst wordt dan nooit aan deelnemers gegeven, ook niet na afloop.
    $unlimited = false;
}
$plays = qtype_music_solfege_helper::get_plays($USER->id, $usageid, $slot, $kind);

if (!$unlimited) {
    if ($max < 0) {
        $allowed = false;                       // afspelen niet toegestaan
    } else if ($max > 0) {
        $lockfactory = \core\lock\lock_config::get_lock_factory('qtype_music_plays');
        $lock = $lockfactory->get_lock("u{$USER->id}_{$usageid}_{$slot}_{$kind}", 10);
        if (!$lock) {
            throw new moodle_exception('locktimeout');
        }
        try {
            $plays = qtype_music_solfege_helper::get_plays($USER->id, $usageid, $slot, $kind);
            if ($plays >= $max) {
                $allowed = false;
            } else {
                $plays = qtype_music_solfege_helper::add_play($USER->id, $usageid, $slot, $kind);
            }
        } finally {
            $lock->release();
        }
    }
}

$result = array('allowed' => $allowed, 'plays' => $plays, 'max' => max(0, $max));
if ($allowed && $kind === 'exercise') {
    $result['abc'] = $question->get_exercise_abc();
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo json_encode($result);
