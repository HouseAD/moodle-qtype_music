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
// Server-aanroep voor "Playback en check": vergelijkt de aanslagen van één poging met de opgave.
// Verzoek (POST): sesskey, usageid, slot, onsets (JSON-lijst met ms vanaf het begin van maat 1)
// Antwoord (JSON): score, offset, tol, hits (per verwachte aanslag), extras
define('AJAX_SCRIPT', true);

require_once(__DIR__ . '/../../../../config.php');
require_once($CFG->libdir . '/questionlib.php');
require_once(__DIR__ . '/solfege_helper.php');
require_once(__DIR__ . '/playback_helper.php');

require_login(null, false);
require_sesskey();

$usageid = required_param('usageid', PARAM_INT);
$slot = required_param('slot', PARAM_INT);
$onsets = json_decode(required_param('onsets', PARAM_RAW), true);
if (!is_array($onsets)) {
    throw new moodle_exception('invalidparameter', 'debug');
}

$quba = question_engine::load_questions_usage_by_activity($usageid);
$qa = $quba->get_question_attempt($slot);
$question = $qa->get_question();
if (!($question instanceof qtype_music_playback_rhythm)) {
    throw new moodle_exception('invalidparameter', 'debug');
}

$context = $quba->get_owning_context();
$component = $quba->get_owning_component();
if ($component === 'mod_quiz') {
    $attempt = $DB->get_record('quiz_attempts', array('uniqueid' => $usageid), 'id, userid, quiz', MUST_EXIST);
    $cm = get_coursemodule_from_instance('quiz', $attempt->quiz, 0, false, MUST_EXIST);
    $course = $DB->get_record('course', array('id' => $cm->course), '*', MUST_EXIST);
    require_login($course, false, $cm);
    if ((int) $attempt->userid !== (int) $USER->id && !has_capability('mod/quiz:viewreports', $context)) {
        throw new moodle_exception('nopermissions', 'error', '', 'playback');
    }
} else if ($component === 'core_question_preview') {
    if (!has_capability('moodle/question:useall', $context) && !has_capability('moodle/question:usemine', $context)) {
        throw new moodle_exception('nopermissions', 'error', '', 'playback');
    }
}

$onsets = array_slice(array_values(array_filter($onsets, 'is_numeric')), 0, 2000);
// Vertraging van eerdere goede pogingen, meegestuurd door de pagina (zelfde regel als bij het nakijken).
$priorraw = optional_param('prior', '', PARAM_RAW);
$prior = is_numeric($priorraw) ? (float) $priorraw : null;
$pitches = null;
$popts = null;
if ($question->is_melodic()) {
    // Toonhoogte per aanslag (MIDI, kommagetal; 0 = onbekend) en hoeveel halve tonen het instrument anders klinkt dan genoteerd.
    $pitches = json_decode(optional_param('pitches', '[]', PARAM_RAW), true);
    $pitches = is_array($pitches) ? array_slice(array_values($pitches), 0, 2000) : array();
    $shift = max(-24, min(24, optional_param('shift', 0, PARAM_INT)));
    $popts = $question->get_pitch_options($shift);
}
$res = qtype_music_playback_helper::compare($question->get_expected_onsets(), $onsets, $question->get_strictness(), $prior,
        $pitches, $popts);

// Afwijkingen anoniem vastleggen (alleen echte toetspogingen, geen voorbeelden van docenten).
if ($component === 'mod_quiz') {
    $src = optional_param('src', 'mic', PARAM_ALPHA);
    qtype_music_playback_helper::log_stats($DB, $question->get_strictness(), $src, $question->is_melodic(), $res, $popts);
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo json_encode($res);
