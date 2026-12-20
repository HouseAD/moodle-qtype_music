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
// Renderers voor de solfege-vraagtypes.
// Wordt geladen bovenaan de root question.php, bij de andere renderers:
//     require_once(__DIR__ . '/solfege/solfege_renderer.php');
defined('MOODLE_INTERNAL') || die();

require_once(dirname(dirname(__FILE__)) . '/renderer.php');
require_once(__DIR__ . '/solfege_helper.php');

abstract class qtype_music_solfege_renderer_base extends qtype_music_renderer {

    public function formulation_and_controls(question_attempt $qa, question_display_options $options) {
        global $PAGE, $USER;

        $question = $qa->get_question();
        $inputname = $qa->get_qt_field_name('answer');
        $current = (string)$qa->get_last_qt_var('answer');
        $base = qtype_music_solfege_helper::BASEURL;
        list($low, $high) = $question->get_pitch_range();

        $usageid = $qa->get_usage_id();
        $slot = $qa->get_slot();

        $cfg = array(
            'id'            => html_writer::random_id('solfege'),
            'inputname'     => $inputname,
            'timesignature' => $question->get_timesignature(),
            'key'           => $question->get_key(),
            'melodic'       => $question->is_melodic(),
            'measurecount'  => $question->get_measurecount(),
            'msPerMeasure'  => $question->get_ms_per_measure(),
            'pitchlow'      => $low,
            'pitchhigh'     => $high,
            'readonly'      => (bool)$options->readonly,
            'initial'       => $current,
            'correct'       => $options->rightanswer ? $question->get_correct_body() : '',
            'imgbase'       => (new moodle_url($base . 'images/'))->out(false),
            'allowAccidentals' => $question->get_allowaccidentals(),
            'pianoNames'    => $question->get_pianonames(),
            'wrong'         => ($options->readonly && $options->correctness) ? $question->get_wrong_notes((string) $current) : array(),
            'swing'         => $question->get_swing(),
            'showLabels'    => $question->get_showlabels(),
            'namePos'       => $question->get_notenamepos(),
            'nameStyle'     => $question->get_notenamestyle(),
            'usedButtons'   => $question->get_used_buttons(),
            'beatgrouping'  => $question->get_beatgrouping(),
            'rooster'       => $question->get_roster_cfg(),
            'tempoMarks'    => $question->get_show_tempo(),
            'tempoAdjust'   => $question->get_tempo_adjust($usageid . '-' . $slot),
            'measuresperline' => $question->get_measuresperline(),
            'firstbar'      => $question->get_firstbar(),
            'pickup'        => $question->get_pickup(),
            'pickupEnd'     => $question->get_pickup_end(),
            'tuplets'       => $question->get_tuplets(),
            'gaps'          => $question->get_gaps(),
            'template'      => $question->get_template(),
            'keySound'      => $question->get_keysound(),
            'defaultVolume' => (int) qtype_music_solfege_helper::setting('defaultvolume', 60),
            'defaultInstrument' => (string) qtype_music_solfege_helper::default_instrument($question->is_melodic()),
            'instruments'   => $question->get_instruments(),
            'countIn'       => $question->get_countin(),
            'click'         => $question->get_click(),
            'soundFontUrl'  => qtype_music_solfege_helper::soundfont_url(),
            // Bij review (alleen-lezen) geldt geen limiet.
            'maxPlaysExercise' => $options->readonly ? 0 : $question->get_maxplays_exercise(),
            'maxPlaysAnswer'   => $options->readonly ? 0 : $question->get_maxplays_answer(),
            // De oefening zelf (ABC) staat niet in de pagina: de server geeft die mee bij elke toegekende afspeelbeurt.
            'serverUrl'     => (new moodle_url($base . 'play.php'))->out(false),
            'sesskey'       => sesskey(),
            'usageid'       => $usageid,
            'slot'          => $slot,
            'playsExercise' => qtype_music_solfege_helper::get_plays($USER->id, $usageid, $slot, 'exercise'),
            'playsAnswer'   => qtype_music_solfege_helper::get_plays($USER->id, $usageid, $slot, 'answer'),
            'strings'       => qtype_music_solfege_helper::js_strings(),
            'inputhelp'     => $options->readonly ? '' : $this->output->help_icon('solfege_inputmode', 'qtype_music'),
        );

        $PAGE->requires->js(qtype_music_solfege_helper::abcjs_url());
        $PAGE->requires->js(new moodle_url($base . 'js/solfege.js'));
        $PAGE->requires->js_init_code('window.qtypeSolfege.init(' . json_encode($cfg) . ');', true);

        $result = html_writer::tag('div', $question->format_questiontext($qa), array('class' => 'qtext'));
        $result .= html_writer::empty_tag('input', array(
            'type' => 'hidden', 'name' => $inputname, 'id' => $inputname, 'value' => $current));
        $result .= html_writer::div(get_string('javascriptrequired', 'qtype_music'),
                'ablock', array('id' => $cfg['id']));

        if ($qa->get_state() == question_state::$invalid) {
            $result .= html_writer::nonempty_tag('div',
                    $question->get_validation_error(array('answer' => $current)),
                    array('class' => 'validationerror'));
        }
        return $result;
    }

    /** Na afloop bij deelpunten: welke maten of tellen goed waren. */
    public function specific_feedback(question_attempt $qa) {
        $question = $qa->get_question();
        if (!$qa->get_state()->is_finished()) {
            return '';
        }
        $report = $question->get_partial_report((string) $qa->get_last_qt_var('answer'));
        return $this->report_html($report);
    }

    /** Verslag van één stem of melodie als HTML (leeg als er niets te melden valt). */
    protected function report_html($report) {
        if (!$report || empty($report['results'])) {
            return '';
        }
        $results = $report['results'];
        // Bij vragen met lege plekken tellen alleen de maten of tellen met een lege plek mee (de rest is null).
        $counted = array_filter($results, function($v) {
            return $v !== null;
        });
        if (!$counted) {
            return '';
        }
        $a = (object) array('ok' => count(array_filter($counted)), 'total' => count($counted));

        if ($report['type'] === 'measure') {
            $good = array();
            $bad = array();
            foreach ($results as $i => $right) {
                if ($right === null) {
                    continue;
                }
                $item = (!empty($report['pickup']) && $i === 0) ? get_string('solfege_report_item_pickup', 'qtype_music')
                        : get_string('solfege_report_item_measure', 'qtype_music', !empty($report['pickup']) ? $i : $i + 1);
                if ($right) {
                    $good[] = $item;
                } else {
                    $bad[] = $item;
                }
            }
            $html = html_writer::tag('p', get_string('solfege_report_measures', 'qtype_music', $a));
            if ($good) {
                $html .= html_writer::tag('p', get_string('solfege_report_good', 'qtype_music', implode(', ', $good)));
            }
            if ($bad) {
                $html .= html_writer::tag('p', get_string('solfege_report_bad', 'qtype_music', implode(', ', $bad)));
            }
            return $html;
        }

        $lines = array();
        $chunks = array();
        if (!empty($report['beatsperbar'])) {
            // Maatwisselingen: het aantal tellen verschilt per maat.
            $per = $report['beatsperbar'];
            $at = 0;
            $bi = 0;
            while ($at < count($results)) {
                $n = max(1, (int) (isset($per[$bi]) ? $per[$bi] : end($per)));
                $chunks[] = array_slice($results, $at, $n);
                $at += $n;
                $bi++;
            }
        } else {
            $chunks = array_chunk($results, max(1, (int) $report['beatspermeasure']));
        }
        foreach ($chunks as $m => $beats) {
            $good = array();
            $bad = array();
            foreach ($beats as $b => $right) {
                if ($right === null) {
                    continue;
                }
                if ($right) {
                    $good[] = $b + 1;
                } else {
                    $bad[] = $b + 1;
                }
            }
            if (!$good && !$bad) {
                continue;
            }
            $label = (!empty($report['pickup']) && $m === 0) ? get_string('solfege_report_item_pickup', 'qtype_music')
                    : get_string('solfege_report_item_measure', 'qtype_music', !empty($report['pickup']) ? $m : $m + 1);
            $line = (object) array('measure' => $label, 'good' => implode(', ', $good), 'bad' => implode(', ', $bad));
            if (!$bad) {
                $lines[] = get_string('solfege_report_beats_all', 'qtype_music', $label);
            } else if (!$good) {
                $lines[] = get_string('solfege_report_beats_none', 'qtype_music', $label);
            } else {
                $lines[] = get_string('solfege_report_beats_some', 'qtype_music', $line);
            }
        }
        return html_writer::tag('p', get_string('solfege_report_beats', 'qtype_music', $a)) . html_writer::alist($lines);
    }

    public function correct_response(question_attempt $qa) {
        // De juiste oplossing wordt als notenbalk getoond door solfege.js (cfg.correct),
        // dus hier hoeft geen tekst te komen (feedback() in de basisrenderer roept dit aan).
        return '';
    }
}

class qtype_music_solfege_rhythm_renderer extends qtype_music_solfege_renderer_base {}
class qtype_music_solfege_rhythm_random_renderer extends qtype_music_solfege_renderer_base {}
class qtype_music_solfege_melody_renderer extends qtype_music_solfege_renderer_base {}
class qtype_music_solfege_melody_random_renderer extends qtype_music_solfege_renderer_base {}

/** Meerstemmig (vast): partituur met meerdere notenbalken tonen en afspelen (poly.js), en de leerling laten invullen (solfege.js). */
class qtype_music_solfege_poly_renderer extends qtype_music_solfege_renderer_base {

    public function formulation_and_controls(question_attempt $qa, question_display_options $options) {
        $question = $qa->get_question();
        if ($question->get_entry_mode() !== 'none') {
            return $this->entry_html($qa, $options);
        }
        return $this->view_html($qa, $options);
    }

    /** Na afloop: per in te vullen balk een eigen verslag. */
    public function specific_feedback(question_attempt $qa) {
        $question = $qa->get_question();
        if (!$qa->get_state()->is_finished()) {
            return '';
        }
        $reports = $question->get_partial_report((string) $qa->get_last_qt_var('answer'));
        if (!$reports) {
            return '';
        }
        $html = '';
        foreach ($reports as $i => $report) {
            if ($report['type'] === 'all') {
                $body = html_writer::tag('p', get_string($report['ok'] ? 'poly_report_all_ok' : 'poly_report_all_bad', 'qtype_music'));
            } else {
                $body = $this->report_html($report);
            }
            if ($body === '') {
                continue;
            }
            $html .= html_writer::tag('h5', $this->staff_label($question, $i), array('class' => 'mt-2')) . $body;
        }
        return $html;
    }

    /** "Bovenste balk", "Onderste balk" of "Balk 3". */
    private function staff_label($question, $i) {
        if (count($question->get_voices()) === 2) {
            $s = get_string($i === 0 ? 'poly_staff_top' : 'poly_staff_bottom', 'qtype_music');
        } else {
            $s = str_replace('%a', $i + 1, get_string('poly_staff_n', 'qtype_music'));
        }
        return core_text::strtoupper(core_text::substr($s, 0, 1)) . core_text::substr($s, 1);
    }

    private function js_ver($file) {
        $path = __DIR__ . '/js/' . $file;
        return is_readable($path) ? '?v=' . filemtime($path) : '';
    }

    /** De leerling vult een of meer balken in. */
    private function entry_html(question_attempt $qa, question_display_options $options) {
        global $PAGE, $USER;
        $question = $qa->get_question();
        $inputname = $qa->get_qt_field_name('answer');
        $current = (string) $qa->get_last_qt_var('answer');
        $base = qtype_music_solfege_helper::BASEURL;
        $helper = 'qtype_music_solfege_helper';
        list($low, $high) = $question->get_pitch_range();
        $usageid = $qa->get_usage_id();
        $slot = $qa->get_slot();

        $cfg = array(
            'id'            => html_writer::random_id('solfege'),
            'inputname'     => $inputname,
            'timesignature' => $question->get_timesignature(),
            'key'           => $question->get_key(),
            'melodic'       => true,
            'measurecount'  => $question->get_measurecount(),
            'pickup'        => $question->get_pickup(),
            'pickupEnd'     => $question->get_pickup_end(),
            'rooster'       => $question->get_roster_cfg(),
            'tempoMarks'    => $question->get_show_tempo(),
            'tempoAdjust'   => $question->get_tempo_adjust($usageid . '-' . $slot),
            'totalUnits'    => $question->get_total_units(),
            'msPerMeasure'  => $question->get_ms_per_measure(),
            'pitchlow'      => $low,
            'pitchhigh'     => $high,
            'readonly'      => (bool) $options->readonly,
            'initial'       => '',
            'correct'       => '',
            'imgbase'       => (new moodle_url($base . 'images/'))->out(false),
            'allowAccidentals' => true,
            'pianoNames'    => $question->get_pianonames(),
            'wrong'         => array(),
            'swing'         => 0,
            'showLabels'    => $question->get_showlabels(),
            'namePos'       => $question->get_notenamepos(),
            'nameStyle'     => $question->get_notenamestyle(),
            'usedButtons'   => $question->get_used_buttons(),
            'beatgrouping'  => $question->get_beatgrouping(),
            'measuresperline' => $question->get_measuresperline(),
            'firstbar'      => 1,
            'tuplets'       => $question->get_tuplets(),
            'gaps'          => array(),
            'template'      => '',
            'keySound'      => $question->get_keysound(),
            'defaultVolume' => (int) $helper::setting('defaultvolume', 60),
            'defaultInstrument' => (string) $helper::default_instrument(true),
            'instruments'   => $question->get_instruments(),
            'countIn'       => $question->get_countin(),
            'click'         => $question->get_click(),
            'soundFontUrl'  => $helper::soundfont_url(),
            'maxPlaysExercise' => $options->readonly ? 0 : $question->get_maxplays_exercise(),
            'maxPlaysAnswer'   => $options->readonly ? 0 : $question->get_maxplays_answer(),
            'serverUrl'     => (new moodle_url($base . 'play.php'))->out(false),
            'sesskey'       => sesskey(),
            'usageid'       => $usageid,
            'slot'          => $slot,
            'playsExercise' => $helper::get_plays($USER->id, $usageid, $slot, 'exercise'),
            'playsAnswer'   => $helper::get_plays($USER->id, $usageid, $slot, 'answer'),
            'strings'       => $helper::js_strings(),
            'inputhelp'     => $options->readonly ? '' : $this->output->help_icon('solfege_inputmode', 'qtype_music'),
            'poly'          => array(
                'voices'  => $question->get_given_voices(),
                'entered' => $question->get_entered_voices(),
                'gaps'    => (object) $question->get_poly_gaps(),
                'clefs'   => $question->get_clefs(),
                'brace'   => $question->get_brace(),
                'answer'  => $current,
                'correct' => $options->rightanswer ? $question->get_voices() : array(),
                'wrong'   => ($options->readonly && $options->correctness) ? (object) $question->get_wrong_notes($current) : (object) array(),
                'strings' => array(
                    'active' => get_string('poly_active', 'qtype_music'),
                    'top'    => get_string('poly_staff_top', 'qtype_music'),
                    'bottom' => get_string('poly_staff_bottom', 'qtype_music'),
                    'staffn' => get_string('poly_staff_n', 'qtype_music'),
                    'hint'   => get_string('poly_switchhint', 'qtype_music'),
                ),
            ),
        );

        $PAGE->requires->js($helper::abcjs_url());
        $PAGE->requires->js(new moodle_url($base . 'js/solfege.js' . $this->js_ver('solfege.js')));
        $PAGE->requires->js(new moodle_url($base . 'js/poly.js' . $this->js_ver('poly.js')));
        $PAGE->requires->js_init_code('window.qtypePoly.initEntry(' . json_encode($cfg) . ');', true);

        $result = html_writer::tag('div', $question->format_questiontext($qa), array('class' => 'qtext'));
        $result .= html_writer::empty_tag('input', array(
            'type' => 'hidden', 'name' => $inputname, 'id' => $inputname, 'value' => $current));
        $result .= html_writer::div(get_string('javascriptrequired', 'qtype_music'), 'ablock', array('id' => $cfg['id']));
        if ($qa->get_state() == question_state::$invalid) {
            $result .= html_writer::nonempty_tag('div', $question->get_validation_error(array('answer' => $current)),
                    array('class' => 'validationerror'));
        }
        return $result;
    }

    /** Alleen bekijken en beluisteren. */
    private function view_html(question_attempt $qa, question_display_options $options) {
        global $PAGE, $USER;

        $question = $qa->get_question();
        $inputname = $qa->get_qt_field_name('answer');
        $current = (string) $qa->get_last_qt_var('answer');
        $base = qtype_music_solfege_helper::BASEURL;
        $usageid = $qa->get_usage_id();
        $slot = $qa->get_slot();
        $helper = 'qtype_music_solfege_helper';

        $cfg = array(
            'id'            => html_writer::random_id('poly'),
            'inputname'     => $inputname,
            'timesignature' => $question->get_timesignature(),
            'key'           => $question->get_key(),
            'measurecount'  => $question->get_measurecount(),
            'measuresperline' => $question->get_measuresperline(),
            'pickup'        => $question->get_pickup(),
            'pickupEnd'     => $question->get_pickup_end(),
            'rooster'       => $question->get_roster_cfg(),
            'tempoMarks'    => $question->get_show_tempo(),
            'tempoAdjust'   => $question->get_tempo_adjust($usageid . '-' . $slot),
            'totalUnits'    => $question->get_total_units(),
            'msPerMeasure'  => $question->get_ms_per_measure(),
            'body'          => $question->get_correct_body(),
            'clefs'         => $question->get_clefs(),
            'brace'         => $question->get_brace(),
            'soundFontUrl'  => $helper::soundfont_url(),
            'maxPlaysExercise' => $options->readonly ? 0 : $question->get_maxplays_exercise(),
            'serverUrl'     => (new moodle_url($base . 'play.php'))->out(false),
            'sesskey'       => sesskey(),
            'usageid'       => $usageid,
            'slot'          => $slot,
            'playsExercise' => $helper::get_plays($USER->id, $usageid, $slot, 'exercise'),
            'strings'       => $helper::js_strings(),
        );

        $PAGE->requires->js($helper::abcjs_url());
        $PAGE->requires->js(new moodle_url($base . 'js/solfege.js' . $this->js_ver('solfege.js')));   // alleen voor het groeperen (balken)
        $PAGE->requires->js(new moodle_url($base . 'js/poly.js' . $this->js_ver('poly.js')));
        $PAGE->requires->js_init_code('window.qtypePoly.init(' . json_encode($cfg) . ');', true);

        $result = html_writer::tag('div', $question->format_questiontext($qa), array('class' => 'qtext'));
        $result .= html_writer::empty_tag('input', array(
            'type' => 'hidden', 'name' => $inputname, 'id' => $inputname, 'value' => $current));
        $result .= html_writer::div(get_string('javascriptrequired', 'qtype_music'), 'ablock', array('id' => $cfg['id']));
        return $result;
    }
}
