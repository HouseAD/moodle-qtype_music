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
// Vraagtype "Playback en check" (fase 1: ritme met microfoon).
defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/solfege_question.php');
require_once(__DIR__ . '/playback_helper.php');

class qtype_music_playback_rhythm extends qtype_music_solfege_rhythm {

    public function get_question_text() {
        return get_string('questiontext_playback_rhythm', 'qtype_music');
    }

    /** Hoe de eindscore uit de pogingen komt: last, best, average of first. */
    public function get_scoring() {
        if ($this->gradingstrategy instanceof qtype_music_strategy_playback_mode) {
            return $this->gradingstrategy->get_mode();
        }
        $m = isset($this->musictheory_pbscoring) ? (string) $this->musictheory_pbscoring : 'last';
        return in_array($m, qtype_music_playback_helper::modes(), true) ? $m : 'last';
    }

    /** Hoe nauwkeurig de timing moet zijn: strict, normal of loose. */
    public function get_strictness() {
        $m = isset($this->musictheory_pbstrict) ? (string) $this->musictheory_pbstrict : 'normal';
        return in_array($m, qtype_music_playback_helper::levels(), true) ? $m : 'normal';
    }

    /** Voorbeeld (de te spelen aanslagen als tikjes): 0 uit, 1 aan, 2 aan en de leerling kan het uitzetten. */
    public function get_example_mode() {
        return isset($this->musictheory_pbexamplemode) ? max(0, min(2, (int) $this->musictheory_pbexamplemode)) : 2;
    }

    /** Moet de audio van de pogingen worden bewaard? */
    public function get_saveaudio() {
        return !empty($this->musictheory_pbsave);
    }

    public function get_example_default() {
        return $this->get_example_mode() !== 0;
    }

    public function get_expected_onsets() {
        $bar = $this->get_bar_roster();   // een getal bij één maatsoort, anders de lengtes per maat
        return qtype_music_playback_helper::expected_onsets($this->get_correct_body(), $this->get_tempo(), $this->get_gaps(),
                $this->is_melodic(), $this->get_key_arg(), $bar, $this->get_pickup_lead(), $this->get_tempos_or_null());
    }

    /** Nauwkeurigheid van de toonhoogte (alleen melodie): strict, normal of loose. */
    public function get_pitch_precision() {
        $m = isset($this->musictheory_pbpitchprec) ? (string) $this->musictheory_pbpitchprec : 'normal';
        return in_array($m, qtype_music_playback_helper::levels(), true) ? $m : 'normal';
    }

    /** Maakt het octaaf niet uit (alleen melodie)? Standaard ja. */
    public function get_octave_free() {
        return !isset($this->musictheory_pboctave) || (int) $this->musictheory_pboctave !== 0;
    }

    /** Opties voor de beoordeling van de toonhoogte; $shift = halve tonen die het instrument anders klinkt dan genoteerd. */
    public function get_pitch_options($shift = 0) {
        $lv = qtype_music_playback_helper::pitch_levels();
        return array('shift' => (int) $shift, 'octave' => $this->get_octave_free(), 'tol' => $lv[$this->get_pitch_precision()]);
    }

    /** Metronoom tijdens de opname: 0 uit, 1 aan, 2 aan en de leerling kan het uitzetten. Oudere vragen: het vinkje. */
    public function get_click_mode() {
        if (isset($this->musictheory_pbclickmode) && $this->musictheory_pbclickmode !== '') {
            return max(0, min(2, (int) $this->musictheory_pbclickmode));
        }
        return !empty($this->musictheory_click) ? 2 : 0;
    }

    /** Maximaal aantal opname-pogingen (0 = onbeperkt). */
    public function get_max_attempts() {
        return isset($this->musictheory_pbmaxattempts) ? max(0, min(10, (int) $this->musictheory_pbmaxattempts)) : 0;
    }

    /** Waarmee de leerling opneemt: 0 microfoon, 1 MIDI-keyboard, 2 de leerling kiest (MIDI als er een keyboard is aangesloten). */
    public function get_source() {
        return isset($this->musictheory_pbsource) ? max(0, min(2, (int) $this->musictheory_pbsource)) : 0;
    }

    /** Indexen van de events die de leerling zelf speelt (blauwe noten). */
    public function get_gap_note_indexes() {
        $out = array();
        $body = $this->get_correct_body();
        $events = qtype_music_solfege_helper::parse($body);
        foreach (array_keys(qtype_music_playback_helper::gap_flags($body, $this->get_gaps())) as $i) {
            if (!$events[$i]['rest']) {
                $out[] = $i;
            }
        }
        return $out;
    }

    /** ABC van de opgave met stilte op de blauwe noten (alleen de gegeven noten klinken); leeg zonder lege plekken. */
    public function get_black_abc() {
        $gaps = $this->get_gaps();
        if (!$gaps) {
            return '';
        }
        return qtype_music_solfege_helper::make_abc(
                qtype_music_solfege_helper::mask_body($this->get_correct_body(), $gaps, 'z'),
                $this->get_timesignature(), $this->get_key(), $this->is_melodic(), $this->get_keys_or_null(), $this->get_bar_roster(),
                $this->get_pickup_lead(), $this->get_tempos_or_null());
    }

    public function get_total_ms() {
        return qtype_music_playback_helper::total_ms($this->get_correct_body(), $this->get_tempo(), $this->get_bar_roster(), $this->get_pickup_lead(),
                $this->get_tempos_or_null());
    }

    /** Beginposities (in 1/32 vanaf maatbegin) van de tellen in één maat. */
    public function get_beat_starts() {
        $pattern = qtype_music_solfege_helper::beat_pattern($this->get_timesignature(), $this->get_beatgrouping());
        $pattern = is_array($pattern) ? $pattern : array((int) $pattern);
        $starts = array();
        $pos = 0;
        foreach ($pattern as $b) {
            $starts[] = $pos;
            $pos += $b;
        }
        return $starts;
    }

    /** Resultaat van elke poging voor een antwoord: lijst van compare()-uitkomsten. */
    public function check_attempts($answer) {
        $expected = $this->get_expected_onsets();
        $out = array();
        $max = $this->get_max_attempts();
        $all = qtype_music_playback_helper::parse_attempts($answer);
        if ($max > 0) {
            $all = array_slice($all, 0, $max);   // pogingen boven het maximum tellen niet mee
        }
        foreach ($all as $a) {
            $prior = qtype_music_playback_helper::prior_offset($out);
            $pitches = null;
            $popts = null;
            if ($this->is_melodic()) {
                $pitches = ($a['pitches'] === null) ? array_fill(0, count($a['onsets']), 0) : $a['pitches'];
                $popts = $this->get_pitch_options($a['shift']);
            }
            $out[] = qtype_music_playback_helper::compare($expected, $a['onsets'], $this->get_strictness(), $prior, $pitches, $popts);
        }
        return $out;
    }

    public function get_supported_grading_strategies() {
        return array('qtype_music_strategy_playback_last', 'qtype_music_strategy_playback_best',
            'qtype_music_strategy_playback_average', 'qtype_music_strategy_playback_first');
    }

    public function grade_response(array $response) {
        $answer = isset($response['answer']) ? $response['answer'] : '';
        $scores = array();
        foreach ($this->check_attempts($answer) as $r) {
            $scores[] = $r['score'];
        }
        return $this->gradingstrategy->grade($response, $this->get_correct_response(),
                array('scores' => $scores, 'mode' => $this->get_scoring()));
    }

    public function is_complete_response(array $response) {
        return !empty($response['answer']) && count(qtype_music_playback_helper::parse_answer($response['answer'])) > 0;
    }

    public function summarise_response(array $response) {
        if (empty($response['answer'])) {
            return null;
        }
        return count(qtype_music_playback_helper::parse_answer($response['answer'])) . ' poging(en)';
    }

    public function get_validation_error(array $response) {
        return get_string('validationerror_playback_none', 'qtype_music');
    }

    public function get_partial_report($given) {
        return null;
    }

    public function get_wrong_notes($given) {
        return array();
    }
}

/** Playback en check: melodie met de microfoon (ritme en toonhoogte). */
class qtype_music_playback_melody extends qtype_music_playback_rhythm {
    protected $melodic = true;

    public function get_question_text() {
        return get_string('questiontext_playback_melody', 'qtype_music');
    }
}

class qtype_music_strategy_playback_score implements qtype_music_grading_strategy {

    public function grade($response, $correctresponse, $params = null) {
        $scores = !empty($params['scores']) ? $params['scores'] : array();
        $mode = !empty($params['mode']) ? $params['mode'] : 'last';
        $fraction = qtype_music_playback_helper::combine($scores, $mode);
        return array($fraction, question_state::graded_state_for_fraction($fraction));
    }
}

/** Beoordelingsstrategie met vaste regel voor welke poging telt: laatste, beste, gemiddelde of eerste. */
abstract class qtype_music_strategy_playback_mode implements qtype_music_grading_strategy {

    abstract public function get_mode();

    public function grade($response, $correctresponse, $params = null) {
        $scores = !empty($params['scores']) ? $params['scores'] : array();
        $fraction = qtype_music_playback_helper::combine($scores, $this->get_mode());
        return array($fraction, question_state::graded_state_for_fraction($fraction));
    }
}

class qtype_music_strategy_playback_last extends qtype_music_strategy_playback_mode {
    public function get_mode() {
        return 'last';
    }
}

class qtype_music_strategy_playback_best extends qtype_music_strategy_playback_mode {
    public function get_mode() {
        return 'best';
    }
}

class qtype_music_strategy_playback_average extends qtype_music_strategy_playback_mode {
    public function get_mode() {
        return 'average';
    }
}

class qtype_music_strategy_playback_first extends qtype_music_strategy_playback_mode {
    public function get_mode() {
        return 'first';
    }
}
