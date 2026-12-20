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
 * This defines renderer classes for music theory question subtypes related
 * to key signatures.
 *
 * @package    qtype
 * @subpackage music
 * @copyright  2013 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();

require_once(dirname(dirname(__FILE__)) . '/renderer.php');

/**
 * Renders music theory key signature writing questions.
 *
 * @copyright  2013 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_music_keysignature_write_renderer extends qtype_music_renderer {

    public function formulation_and_controls(question_attempt $qa, question_display_options $options) {

        global $PAGE, $OUTPUT;

        $PAGE->requires->yui_module('moodle-qtype_music-musictheoryui', 'M.qtype_music.musictheoryui.init');

        $inputname = $qa->get_qt_field_name('answer');
        $question = $qa->get_question();
        $initialinput = $qa->get_last_qt_var('answer');
        if ($options->rightanswer) {
            $correctresponsearray = $question->get_correct_response();
            $correctresponse = $correctresponsearray['answer'];
        } else {
            $correctresponse = null;
        }

        $moduleparams = array(
            array(
                'inputname'        => $inputname,
                'optionsxml'       => $question->musictheory_optionsxml,
                'readonly'         => $options->readonly,
                'initialinput'     => $initialinput,
                'correctresponse'  => $correctresponse,
                'correctrespstr'   => get_string('correctansweris', 'qtype_music'),
                'additionalparams' => array(
                )
            )
        );

        $qtypemod = 'moodle-qtype_music-musictheoryqtype';
        $rendernamespace = 'M.qtype_music.musictheoryqtype.initQuestionRender';
        $PAGE->requires->yui_module($qtypemod, $rendernamespace, $moduleparams);

        $inputattributes = array(
            'type'  => 'text',
            'name'  => $inputname,
            'value' => $initialinput,
            'id'    => $inputname,
            'size'  => 30
        );

        if ($options->readonly) {
            $inputattributes['readonly'] = 'readonly';
        }

        $questiontext = $question->format_questiontext($qa);
        $input = '<b>' . get_string($question->musictheory_clef . 'clef', 'qtype_music') . ':</b> ';
        $input .= html_writer::empty_tag('input', $inputattributes);
        $result = html_writer::tag('div', $questiontext, array('class' => 'qtext'));

        $nonjavascriptdivattr = array(
            'id'    => 'musictheory_div_replacedbycanvas_' . $inputname,
            'class' => 'ablock'
        );

        $result .= html_writer::start_tag('div', $nonjavascriptdivattr);
        $result .= $input;
        if (!$options->readonly) {
            $result .= $OUTPUT->help_icon('keysignature_write_questionastext', 'qtype_music', '');
        }
        $result .= html_writer::end_tag('div');

        $javascriptdivattr = array(
            'id'    => 'musictheory_div_canvas_' . $inputname,
            'class' => 'ablock',
            'style' => 'display:none'
        );
        $result .= html_writer::start_tag('div', $javascriptdivattr);
        if (!$options->readonly) {
            $result .= $OUTPUT->help_icon('keysignature_write_questionasui', 'qtype_music', '');
        }
        $result .= html_writer::end_tag('div');

        if ($qa->get_state() == question_state::$invalid) {
            $result .= html_writer::nonempty_tag('div', $question->get_validation_error(array('answer' => $initialinput)),
                                                                                        array('class' => 'validationerror'));
        }

        return $result;
    }

    public function correct_response(question_attempt $qa) {
        $question = $qa->get_question();
        $correctresponsearray = $question->get_correct_response();
        return get_string('correctansweris', 'qtype_music') . ' ' .
                $correctresponsearray['answer'];
    }

}

/**
 * Renders music theory key signature identification questions.
 *
 * @copyright  2013 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_music_keysignature_identify_renderer extends qtype_music_renderer {

    public function formulation_and_controls(question_attempt $qa, question_display_options $options) {

        global $PAGE;

        $PAGE->requires->yui_module('moodle-qtype_music-musictheoryui', 'M.qtype_music.musictheoryui.init');

        $inputname = $qa->get_qt_field_name('answer');
        $question = $qa->get_question();

        $tonic = new Note(substr($question->musictheory_keymode, 0, 1), substr($question->musictheory_keymode, 1, 1), 4);

        $ismajor = (substr($question->musictheory_keymode, 2, 1) == "M");
        $keysign = new KeySignature($tonic, $ismajor, $question->musictheory_clef);
        $correctanswer = (string) $keysign;

        $currans = $qa->get_last_qt_var('answer');

        $moduleparams = array(
            array(
                'inputname'        => $inputname,
                'optionsxml'       => $question->musictheory_optionsxml,
                'readonly'         => true,
                'initialinput'     => $correctanswer,
                'correctresponse'  => null,
                'correctrespstr'   => get_string('correctansweris', 'qtype_music'),
                'additionalparams' => array(
                )
            )
        );

        $qtypemod = 'moodle-qtype_music-musictheoryqtype';
        $rendernamespace = 'M.qtype_music.musictheoryqtype.initQuestionRender';
        $PAGE->requires->yui_module($qtypemod, $rendernamespace, $moduleparams);

        $selectattributes = array(
            'name' => $inputname,
            'id'   => $inputname,
        );

        if ($options->readonly) {
            $selectattributes['disabled'] = 'true';
        }

        if ($ismajor) {
            $selectoptionskeymode = array(
                ''    => get_string('selectakey', 'qtype_music'),
                'CnM' => get_string('cnmajor', 'qtype_music'),
                'GnM' => get_string('gnmajor', 'qtype_music'),
                'DnM' => get_string('dnmajor', 'qtype_music'),
                'AnM' => get_string('anmajor', 'qtype_music'),
                'EnM' => get_string('enmajor', 'qtype_music'),
                'BnM' => get_string('bnmajor', 'qtype_music'),
                'F#M' => get_string('fsharpmajor', 'qtype_music'),
                'C#M' => get_string('csharpmajor', 'qtype_music'),
                'FnM' => get_string('fnmajor', 'qtype_music'),
                'BbM' => get_string('bbmajor', 'qtype_music'),
                'EbM' => get_string('ebmajor', 'qtype_music'),
                'AbM' => get_string('abmajor', 'qtype_music'),
                'DbM' => get_string('dbmajor', 'qtype_music'),
                'GbM' => get_string('gbmajor', 'qtype_music'),
                'CbM' => get_string('cbmajor', 'qtype_music')
            );
        } else {
            $selectoptionskeymode = array(
                ''    => get_string('selectakey', 'qtype_music'),
                'Anm' => get_string('anminor', 'qtype_music'),
                'Enm' => get_string('enminor', 'qtype_music'),
                'Bnm' => get_string('bnminor', 'qtype_music'),
                'F#m' => get_string('fsharpminor', 'qtype_music'),
                'C#m' => get_string('csharpminor', 'qtype_music'),
                'G#m' => get_string('gsharpminor', 'qtype_music'),
                'D#m' => get_string('dsharpminor', 'qtype_music'),
                'A#m' => get_string('asharpminor', 'qtype_music'),
                'Dnm' => get_string('dnminor', 'qtype_music'),
                'Gnm' => get_string('gnminor', 'qtype_music'),
                'Cnm' => get_string('cnminor', 'qtype_music'),
                'Fnm' => get_string('fnminor', 'qtype_music'),
                'Bbm' => get_string('bbminor', 'qtype_music'),
                'Ebm' => get_string('ebminor', 'qtype_music'),
                'Abm' => get_string('abminor', 'qtype_music')
            );
        }

        if ($options->correctness) {
            $corrresp = $question->get_correct_response();
            if (!is_null($currans)) {
                if ($currans === $corrresp['answer']) {
                    $selectattributes['class'] = $this->feedback_class(1);
                } else {
                    $selectattributes['class'] = $this->feedback_class(0);
                }
            }
        }

        $questiontext = $question->format_questiontext($qa);
        $result = html_writer::tag('div', $questiontext, array('class' => 'qtext'));

        $nonjavascriptdivattr = array(
            'id' => 'musictheory_div_replacedbycanvas_' . $inputname
        );
        $correctanswertext = ($correctanswer == '') ?
                get_string('emptykeysignature', 'qtype_music') :
                $correctanswer;
        $correctanswertext = str_replace('#', '&#9839;', $correctanswertext);
        $correctanswertext = str_replace('b', '&#9837;', $correctanswertext);
        $clef = get_string($question->musictheory_clef . 'clef', 'qtype_music');
        $musicquestionastext = '<b>' . $clef . ': ' . $correctanswertext . '</b>';
        $result .= html_writer::tag('div', $musicquestionastext, $nonjavascriptdivattr);

        $javascriptdivattr = array(
            'id'    => 'musictheory_div_canvas_' . $inputname,
            'class' => 'ablock',
            'style' => 'display:none'
        );
        $result .= html_writer::tag('div', '', $javascriptdivattr);

        $input = html_writer::select($selectoptionskeymode, $inputname, $currans, true, $selectattributes);
        $result .= html_writer::start_tag('div', array('class' => 'ablock'));
        $result .= $input;
        $result .= html_writer::end_tag('div');

        if ($qa->get_state() == question_state::$invalid) {
            $currentanswer = $qa->get_last_qt_var('answer');
            $result .= html_writer::nonempty_tag('div', $question->get_validation_error(array('answer' => $currentanswer)),
                                                                                        array('class' => 'validationerror'));
        }

        return $result;
    }

    public function correct_response(question_attempt $qa) {
        $question = $qa->get_question();
        $correctresponsearray = $question->get_correct_response();
        $keyindex = str_replace('#', 'sharp', $correctresponsearray['answer']);
        if (strpos($keyindex, 'M') !== false) {
            $keyindex = str_replace('M', 'major', $keyindex);
        } else {
            $keyindex = str_replace('m', 'minor', $keyindex);
        }
        $correctresponse = get_string(strtolower($keyindex), 'qtype_music');
        return get_string('correctansweris', 'qtype_music') . ' <b>' . $correctresponse . '</b>';
    }

}
