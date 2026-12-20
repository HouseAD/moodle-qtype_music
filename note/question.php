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
 * This file defines question and grading strategy classes for music theory
 * question subtypes related to notes/pitch.
 *
 * @package    qtype
 * @subpackage music
 * @copyright  2014 Eric Brisson
 * @copyright  2026 Roy Huiskes (extensions: solfege, playback)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();

/**
 * Helper for the random note subtypes: picks a random accidental from the
 * accidentals that the teacher ticked for this question.
 *
 * The selection is expected in $this->musictheory_accidentals_random, either as
 * a comma separated string (e.g. "bb,b,#,x") or as an array. When nothing valid
 * is selected (e.g. questions made before this option existed), the original
 * behaviour is kept and the standard randomiser is used.
 */
trait qtype_music_allowed_accidentals {

    /**
     * @return array The selected accidentals, a subset of bb, b, #, x.
     */
    protected function get_allowed_accidentals() {
        $valid = array('bb', 'b', '#', 'x');
        $raw = isset($this->musictheory_accidentals_random) ? $this->musictheory_accidentals_random : '';
        if (!is_array($raw)) {
            $raw = ($raw === null || $raw === '') ? array() : explode(',', (string) $raw);
        }
        $raw = array_map('trim', $raw);
        return array_values(array_intersect($valid, $raw));
    }

    /**
     * @return string A random accidental code: bb, b, #, x (or whatever the
     *                standard randomiser returns when none is selected).
     */
    protected function get_random_allowed_accidental() {
        $allowed = $this->get_allowed_accidentals();
        if (empty($allowed)) {
            return qtype_music_randomiser::get_random_accidental();
        }
        return $allowed[random_int(0, count($allowed) - 1)];
    }

}

/**
 * The music theory note writing question subtype.
 *
 * @copyright  2014 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_music_note_write extends qtype_music_question implements qtype_music_subtype {

    use qtype_music_allowed_accidentals;

    public function get_supported_grading_strategies() {
        return array(
            'qtype_music_strategy_note_allornothing'
        );
    }

    public function get_expected_data() {
        return array('answer' => PARAM_CLEANHTML);
    }

    public function grade_response(array $response) {
        $correctresponse = $this->get_correct_response();
        $params = array();
        $params['considerregister'] = $this->musictheory_considerregister;
        $params['includealterations'] = $this->musictheory_includealterations;

        return $this->gradingstrategy->grade($response, $correctresponse, $params);
    }

    public function get_correct_response() {
        $ltr = $this->musictheory_givennoteletter;
        if ($this->musictheory_includealterations) {
            $acc = $this->musictheory_givennoteaccidental;
        } else {
            $acc = 'n';
        }
        if ($this->musictheory_considerregister) {
            $reg = $this->musictheory_givennoteregister;
        } else {
            $reg = 4;
        }
        if ($this->musictheory_clef === 'grandstaff') {
            if ($reg >= 4) {
                $clef = 'treble';
            } else {
                $clef = 'bass';
            }
        } else {
            $clef = $this->musictheory_clef;
        }
        return array('answer' => $ltr . $acc . $reg . '-' . $clef);
    }

    public function is_complete_response(array $response) {
        if (!isset($response['answer'])) {
            return false;
        }
        if ($this->musictheory_considerregister &&
                $this->musictheory_includealterations) {
            $regex = '/^([A-G](n|\#|b|x|bb)[1-6]-(treble|bass|alto|tenor)){1}$/';
        } else if ($this->musictheory_considerregister) {
            $regex = '/^([A-G](n|\#|b|x|bb)?[1-6]-(treble|bass|alto|tenor)){1}$/';
        } else if ($this->musictheory_includealterations) {
            $regex = '/^([A-G](n|\#|b|x|bb)[1-6]?-(treble|bass|alto|tenor)){1}$/';
        } else {
            $regex = '/^([A-G](n|\#|b|x|bb)?[1-6]?-(treble|bass|alto|tenor)){1}$/';
        }

        return preg_match($regex, $response['answer']);
    }

    public function is_same_response(array $prevresponse, array $newresponse) {
        return question_utils::arrays_same_at_key_missing_is_blank(
                        $prevresponse, $newresponse, 'answer');
    }

    public function summarise_response(array $response) {
        if (!array_key_exists('answer', $response)) {
            return null;
        } else {
            $ans = str_replace(' ', '', $response['answer']);
            $ltr = substr($ans, 0, 1);
            $acc = substr($ans, 1, strpos($ans, '-') - 2);
            $reg = substr($ans, strpos($ans, '-') - 1, 1);
            $clef = substr($ans, strpos($ans, '-') + 1);
            $resp = $ltr;
            $resp .= ($this->musictheory_includealterations) ? $acc : '';
            $resp .= ($this->musictheory_considerregister) ? $reg : '';
            if ($this->musictheory_clef === 'grandstaff') {
                $resp .= '-' . $clef;
            }
            return $resp;
        }
    }

    public function get_validation_error(array $response) {
        if (empty($response['answer'])) {
            return get_string('validationerror_empty', 'qtype_music');
        } else if (preg_match('/\s/', $response['answer'])) {
            return get_string('validationerror_whitespace', 'qtype_music');
        }

        $regex = '/^([A-G](n|\#|b|x|bb)[1-6]-(treble|bass),){1}([A-G](n|\#|b|x|bb)[1-6]-(treble|bass)){1}$/';
        if (preg_match($regex, $response['answer'])) {
            return get_string('validationerror_notewrite_twonotesingrandstaff', 'qtype_music');
        }

        global $OUTPUT;
        $help = $OUTPUT->help_icon('note_write_questionastext', 'qtype_music', true);
        return get_string('validationerror_invalidsyntax', 'qtype_music') . $help;
    }

    public function get_question_text() {
        $qtext = qtype_music_solfege_helper::question_text_string('note_write');
        switch ($this->musictheory_givennoteaccidental) {
            case 'n':
                $acc = '';
                break;
            case 'b':
            case 'x':
            case 'bb':
                $acc = get_string('acc_' . $this->musictheory_givennoteaccidental, 'qtype_music');
                break;
            case '#':
                $acc = get_string('acc_sharp', 'qtype_music');
                break;
        }

        $note = get_string('note' . strtolower($this->musictheory_givennoteletter), 'qtype_music');

        if ($this->musictheory_includealterations) {
            $note .= $acc;
        }
        if ($this->musictheory_considerregister) {
            $note .= $this->musictheory_givennoteregister;
        }

        return $qtext . ': <b>' . $note . '</b>';
    }

}

/**
 * The music theory random note writing question subtype.
 *
 * @copyright  2014 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_music_note_write_random extends qtype_music_note_write {

    public function start_attempt(question_attempt_step $step, $variant) {
        $this->musictheory_clef = qtype_music_randomiser::get_random_field($this->musictheory_clef_random);
        $this->musictheory_givennoteletter = qtype_music_randomiser::get_random_letter_name();
        if ($this->musictheory_includealterations) {
            $this->musictheory_givennoteaccidental = $this->get_random_allowed_accidental();
        } else {
            $this->musictheory_givennoteaccidental = 'n';
        }
        $this->musictheory_givennoteregister = qtype_music_randomiser::get_random_register(
                        $this->musictheory_clef, $this->musictheory_givennoteletter);
        $this->musictheory_optionsxml = $this->qtype->get_options_xml($this, 'note-write');
        $this->questiontext = $this->get_question_text();
        $step->set_qt_var('_var_clef', $this->musictheory_clef);
        $step->set_qt_var('_var_considerregister', $this->musictheory_considerregister);
        $step->set_qt_var('_var_includealterations', $this->musictheory_includealterations);
        $step->set_qt_var('_var_givennoteletter', $this->musictheory_givennoteletter);
        $step->set_qt_var('_var_givennoteaccidental', $this->musictheory_givennoteaccidental);
        $step->set_qt_var('_var_givennoteregister', $this->musictheory_givennoteregister);
        $step->set_qt_var('_var_optionsxml', $this->musictheory_optionsxml);
        $step->set_qt_var('_var_questiontext', $this->questiontext);
        parent::start_attempt($step, $variant);
    }

    public function apply_attempt_state(question_attempt_step $step) {
        $this->musictheory_clef = $step->get_qt_var('_var_clef');
        $this->musictheory_considerregister = $step->get_qt_var('_var_considerregister');
        $this->musictheory_includealterations = $step->get_qt_var('_var_includealterations');
        $this->musictheory_givennoteletter = $step->get_qt_var('_var_givennoteletter');
        $this->musictheory_givennoteaccidental = $step->get_qt_var('_var_givennoteaccidental');
        $this->musictheory_givennoteregister = $step->get_qt_var('_var_givennoteregister');
        $this->musictheory_optionsxml = $step->get_qt_var('_var_optionsxml');
        $this->questiontext = $step->get_qt_var('_var_questiontext');
        parent::apply_attempt_state($step);
    }

}

/*
 * The music theory note identification question subtype.
 *
 * @copyright  2014 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

class qtype_music_note_identify extends qtype_music_question implements qtype_music_subtype {

    use qtype_music_allowed_accidentals;

    public function get_supported_grading_strategies() {
        return array(
            'qtype_music_strategy_all_or_nothing'
        );
    }

    public function get_expected_data() {
        $expdata = array();
        $expdata['musictheory_answer_ltr'] = PARAM_TEXT;

        if ($this->musictheory_includealterations) {
            $expdata['musictheory_answer_acc'] = PARAM_TEXT;
        }
        if ($this->musictheory_considerregister) {
            $expdata['musictheory_answer_reg'] = PARAM_TEXT;
        }

        return $expdata;
    }

    public function grade_response(array $response) {

        $correctresponse = $this->get_correct_response();
        return $this->gradingstrategy->grade($response, $correctresponse);
    }

    public function get_correct_response() {
        $resp = array();
        $resp['musictheory_answer_ltr'] = $this->musictheory_givennoteletter;

        if ($this->musictheory_includealterations) {
            $resp['musictheory_answer_acc'] = $this->musictheory_givennoteaccidental;
        }
        if ($this->musictheory_considerregister) {
            $resp['musictheory_answer_reg'] = $this->musictheory_givennoteregister;
        }
        return $resp;
    }

    public function is_complete_response(array $response) {

        if (!isset($response['musictheory_answer_ltr'])) {
            return false;
        }
        if ($this->musictheory_includealterations) {
            if (!isset($response['musictheory_answer_acc'])) {
                return false;
            }
        }
        if ($this->musictheory_considerregister) {
            if (!isset($response['musictheory_answer_reg'])) {
                return false;
            }
        }

        if ($this->musictheory_considerregister &&
                $this->musictheory_includealterations) {
            return (!empty($response['musictheory_answer_ltr']) &&
                    !empty($response['musictheory_answer_acc']) &&
                    !empty($response['musictheory_answer_reg']));
        } else if ($this->musictheory_includealterations) {
            return (!empty($response['musictheory_answer_ltr']) &&
                    !empty($response['musictheory_answer_acc']));
        } else if ($this->musictheory_considerregister) {
            return (!empty($response['musictheory_answer_ltr']) &&
                    !empty($response['musictheory_answer_reg']));
        } else {
            return (!empty($response['musictheory_answer_ltr']));
        }
    }

    public function is_same_response(array $prevresponse, array $newresponse) {

        $sameltr = question_utils::arrays_same_at_key_missing_is_blank(
                        $prevresponse, $newresponse, 'musictheory_answer_ltr');

        $sameacc = true;
        if ($this->musictheory_includealterations) {
            $sameacc = question_utils::arrays_same_at_key_missing_is_blank(
                            $prevresponse, $newresponse, 'musictheory_answer_acc');
        }

        $samereg = true;
        if ($this->musictheory_considerregister) {
            $samereg = question_utils::arrays_same_at_key_missing_is_blank(
                            $prevresponse, $newresponse, 'musictheory_answer_reg');
        }

        return ($sameltr && $sameacc && $samereg);
    }

    public function summarise_response(array $response) {
        if (!isset($response['musictheory_answer_ltr']) ||
                empty($response['musictheory_answer_ltr'])) {
            return '';
        }

        if ($this->musictheory_includealterations) {
            if (!isset($response['musictheory_answer_acc']) ||
                    empty($response['musictheory_answer_acc'])) {
                return '';
            }
        }

        if ($this->musictheory_considerregister) {
            if (!isset($response['musictheory_answer_reg']) ||
                    empty($response['musictheory_answer_reg'])) {
                return '';
            }
        }

        $note = get_string('note' . strtolower($response['musictheory_answer_ltr']), 'qtype_music');
        $acc = '';
        if ($this->musictheory_includealterations) {
            $acckey = 'acc_' . str_replace('#', 'sharp', $response['musictheory_answer_acc']);
            $acc = get_string($acckey, 'qtype_music');
        }
        $reg = '';
        if ($this->musictheory_considerregister) {
            $reg = $response['musictheory_answer_reg'];
        }

        return $note . $acc . $reg;
    }

    public function get_validation_error(array $response) {
        if ($this->musictheory_considerregister &&
                $this->musictheory_includealterations) {
            return get_string('validationerror_note_identify', 'qtype_music');
        } else if ($this->musictheory_includealterations) {
            return get_string('validationerror_note_identify_ltr_acc', 'qtype_music');
        } else if ($this->musictheory_considerregister) {
            return get_string('validationerror_note_identify_ltr_reg', 'qtype_music');
        } else {
            return get_string('validationerror_empty', 'qtype_music');
        }
    }

    public function get_question_text() {
        $qtext = qtype_music_solfege_helper::question_text_string('note_identify');
        return $qtext . ':';
    }

}

/**
 * The music theory random note identification question subtype.
 *
 * @copyright  2014 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_music_note_identify_random extends qtype_music_note_identify {

    public function start_attempt(question_attempt_step $step, $variant) {
        $this->musictheory_clef = qtype_music_randomiser::get_random_field($this->musictheory_clef_random);
        $this->musictheory_givennoteletter = qtype_music_randomiser::get_random_letter_name();
        if ($this->musictheory_includealterations) {
            $this->musictheory_givennoteaccidental = $this->get_random_allowed_accidental();
        } else {
            $this->musictheory_givennoteaccidental = 'n';
        }
        $this->musictheory_givennoteregister = qtype_music_randomiser::get_random_register(
                        $this->musictheory_clef, $this->musictheory_givennoteletter);
        $this->musictheory_optionsxml = $this->qtype->get_options_xml($this, 'note-identify');
        $this->questiontext = $this->get_question_text();
        $step->set_qt_var('_var_clef', $this->musictheory_clef);
        $step->set_qt_var('_var_considerregister', $this->musictheory_considerregister);
        $step->set_qt_var('_var_includealterations', $this->musictheory_includealterations);
        $step->set_qt_var('_var_givennoteletter', $this->musictheory_givennoteletter);
        $step->set_qt_var('_var_givennoteaccidental', $this->musictheory_givennoteaccidental);
        $step->set_qt_var('_var_givennoteregister', $this->musictheory_givennoteregister);
        $step->set_qt_var('_var_optionsxml', $this->musictheory_optionsxml);
        $step->set_qt_var('_var_questiontext', $this->questiontext);
        parent::start_attempt($step, $variant);
    }

    public function apply_attempt_state(question_attempt_step $step) {
        $this->musictheory_clef = $step->get_qt_var('_var_clef');
        $this->musictheory_considerregister = $step->get_qt_var('_var_considerregister');
        $this->musictheory_includealterations = $step->get_qt_var('_var_includealterations');
        $this->musictheory_givennoteletter = $step->get_qt_var('_var_givennoteletter');
        $this->musictheory_givennoteaccidental = $step->get_qt_var('_var_givennoteaccidental');
        $this->musictheory_givennoteregister = $step->get_qt_var('_var_givennoteregister');
        $this->musictheory_optionsxml = $step->get_qt_var('_var_optionsxml');
        $this->questiontext = $step->get_qt_var('_var_questiontext');
        parent::apply_attempt_state($step);
    }

}

/**
 * A grading strategy that applies the all-or-nothing approach for a note
 * question, considering the alterations and the register as appropriate.
 *
 * @copyright  2014 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_music_strategy_note_allornothing implements qtype_music_grading_strategy {

    public function grade($response, $correctresponse, $params = null) {

        $fraction = 1;
        foreach ($response as $key => $answer) {
            if (strpos($key, '_var_') === false) {
                $ansltr = substr($answer, 0, 1);
                $ansacc = substr($answer, 1, strpos($answer, '-') - 2);
                $ansreg = substr($answer, strpos($answer, '-') - 1, 1);
                $respltr = substr($correctresponse[$key], 0, 1);
                $respacc = substr($correctresponse[$key], 1, strpos($correctresponse[$key], '-') - 2);
                $respreg = substr($correctresponse[$key], strpos($correctresponse[$key], '-') - 1, 1);

                $ans = $ansltr;
                $resp = $respltr;
                if ($params['includealterations']) {
                    $ans .= $ansacc;
                    $resp .= $respacc;
                }
                if ($params['considerregister']) {
                    $ans .= $ansreg;
                    $resp .= $respreg;
                }
                if ($ans !== $resp) {
                    $fraction = 0;
                }
            }
        }
        return array($fraction, question_state::graded_state_for_fraction($fraction));
    }

}
