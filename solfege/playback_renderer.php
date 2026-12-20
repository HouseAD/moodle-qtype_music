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
// Renderer voor het vraagtype "Playback en check".
defined('MOODLE_INTERNAL') || die();

require_once(dirname(dirname(__FILE__)) . '/renderer.php');
require_once(__DIR__ . '/solfege_helper.php');
require_once(__DIR__ . '/playback_helper.php');

class qtype_music_playback_rhythm_renderer extends qtype_music_renderer {

    public function formulation_and_controls(question_attempt $qa, question_display_options $options) {
        global $PAGE;

        $question = $qa->get_question();
        $inputname = $qa->get_qt_field_name('answer');
        $current = (string) $qa->get_last_qt_var('answer');
        $base = qtype_music_solfege_helper::BASEURL;

        $attempts = array();
        foreach ($question->check_attempts($current) as $r) {
            $attempts[] = $r;
        }
        $strings = array();
        foreach (array('headphones', 'record', 'stop', 'retry', 'optexample', 'optclick', 'optcountin', 'sensitivity', 'status_idle',
                'status_calibrate', 'status_countin', 'status_play', 'status_check', 'status_nomic', 'status_error', 'attempts',
                'attempt', 'score', 'hits', 'extra', 'early', 'late', 'legend', 'needheadphones', 'level', 'offset', 'noattempts',
                'status_silent', 'needconsent', 'live_count', 'audio_title', 'audio_uploading', 'audio_failed', 'testlevel', 'teststop', 'opthpf', 'opthpf_help', 'lg_level', 'lg_peak', 'lg_floor', 'lg_thr',
                'adv_wait', 'adv_good', 'adv_strong', 'adv_soft', 'adv_near', 'adv_clip', 'adv_noise', 'listen_exercise', 'listen_answer',
                'listen_stop', 'withclick', 'instrument', 'plays', 'limit_reached', 'attempts_limit', 'attempts_left', 'loading_sound',
                'sound_failed', 'gaplegend', 'transpose', 'transpose_0', 'transpose_m2', 'transpose_m3', 'transpose_m7', 'transpose_m9',
                'transpose_m12', 'transpose_p12', 'note_heard', 'note_none', 'pitch_hits', 'tune', 'wrongpitch', 'legend_melody', 'not_played', 'no_tone', 'extra_label',
                'tuner_played', 'tuner_in_exercise', 'tuner_not_in', 'tuner_range', 'tuner_octave', 'tuner_oct1', 'tuner_octn', 'tuner_lower',
                'tuner_higher', 'tuner_oct_free', 'tuner_oct_counts', 'tuner_outside', 'src_label', 'srcsel_mic', 'srcsel_midi', 'midi_found',
                'midi_none', 'midi_unsupported', 'testkeyboard', 'optkeys', 'midi_count', 'midi_latency', 'midi_latency_high', 'status_midi_play', 'status_midi_silent', 'midi_test_hint', 'share_hp_ok', 'share_hp_todo', 'share_consent_ok', 'share_consent_todo', 'share_change', 'share_goto') as $k) {
            $strings[$k] = get_string('playback_' . $k, 'qtype_music');
        }

        $saveaudio = $question->get_saveaudio() && !$options->readonly;
        $audiobase = '';
        $consent = '';
        if ($question->get_saveaudio()) {
            $quba = question_engine::load_questions_usage_by_activity($qa->get_usage_id());
            $audiobase = moodle_url::make_pluginfile_url($quba->get_owning_context()->id, 'qtype_music', 'playback_audio',
                    $qa->get_usage_id(), '/' . $qa->get_slot() . '/', '')->out(false);
            $consent = qtype_music_playback_helper::consent_text();
        }

        global $USER;
        $usageid = $qa->get_usage_id();
        $slot = $qa->get_slot();
        $h = 'qtype_music_solfege_helper';
        $cfg = array(
            'id'          => html_writer::random_id('playback'),
            'inputname'   => $inputname,
            'readonly'    => (bool) $options->readonly,
            'abc'         => qtype_music_solfege_helper::make_abc($question->get_correct_body(), $question->get_timesignature(),
                                $question->get_key(), $question->is_melodic(), $question->get_keys_or_null(), $question->get_bar_roster(),
                                $question->get_pickup_lead(), $question->get_tempos_or_null()),
            'melodic'     => $question->is_melodic(),
            'octaveFree'  => $question->get_octave_free(),
            'pitchTol'    => (int) round($question->get_pitch_options(0)['tol'] * 100),
            'body'        => $question->get_correct_body(),
            'grouping'    => $question->get_beatgrouping(),
            'perLine'     => $question->get_measuresperline(),
            'tempo'       => $question->get_tempo(),
            'measures'    => $question->get_measurecount(),
            'pickup'      => $question->get_pickup(),
            'lead'        => $question->get_pickup_lead(),
            'barCount'    => qtype_music_solfege_helper::bar_index_at($question->get_bar_roster(),
                                max(0, $question->get_total_units() + $question->get_pickup_lead() - 1)) + 1,
            'rooster'     => $question->get_roster_cfg(),
            'tempoMarks'  => $question->get_show_tempo(),
            'tempoAdjust' => $question->get_tempo_adjust($usageid . '-' . $slot),
            'barUnits'    => qtype_music_solfege_helper::bar_units($question->get_timesignature()),
            'beatStarts'  => $question->get_beat_starts(),
            'totalMs'     => $question->get_total_ms(),
            'expected'    => $question->get_expected_onsets(),
            'countIn'     => $question->get_countin(),
            'click'       => $question->get_click_mode() !== 0,
            'clickMode'   => $question->get_click_mode(),
            'maxAttempts' => $options->readonly ? 0 : $question->get_max_attempts(),
            'hasGaps'     => (bool) $question->get_gaps(),
            'gapIdx'      => $question->get_gap_note_indexes(),
            'abcBlack'    => $question->get_black_abc(),
            'msPerMeasure' => $question->get_ms_per_measure(),
            'instruments' => $question->get_instruments(),
            'defaultInstrument' => (string) $h::default_instrument($question->is_melodic()),
            'soundFontUrl' => $h::soundfont_url(),
            'maxPlaysExercise' => $options->readonly ? 0 : $question->get_maxplays_exercise(),
            'maxPlaysAnswer'   => $options->readonly ? 0 : $question->get_maxplays_answer(),
            'playsExercise' => $h::get_plays($USER->id, $usageid, $slot, 'exercise'),
            'playsAnswer'   => $h::get_plays($USER->id, $usageid, $slot, 'answer'),
            'playUrl'     => (new moodle_url($base . 'play.php'))->out(false),
            'example'     => $question->get_example_default(),
            'exampleMode' => $question->get_example_mode(),
            'attempts'    => $attempts,
            'initial'     => $current,
            'source'      => $question->get_source(),
            'saveAudio'   => $saveaudio,
            'audioBase'   => $audiobase,
            'audioUrl'    => (new moodle_url($base . 'playback_audio.php'))->out(false),
            'consentText' => $consent,
            'serverUrl'   => (new moodle_url($base . 'playback.php'))->out(false),
            'sesskey'     => sesskey(),
            'usageid'     => $usageid,
            'slot'        => $slot,
            'strings'     => $strings,
        );

        $PAGE->requires->js(qtype_music_solfege_helper::abcjs_url());
        // Versienummer (wijzigingstijd) achter de scriptnaam, zodat een browser geen oude kopie blijft gebruiken.
        $jsv = function($file) {
            $path = __DIR__ . '/js/' . $file;
            return is_readable($path) ? '?v=' . filemtime($path) : '';
        };
        $PAGE->requires->js(new moodle_url($base . 'js/solfege.js' . $jsv('solfege.js')));   // voor het groeperen (balken) van achtsten en zestienden
        $PAGE->requires->js(new moodle_url($base . 'js/playback.js' . $jsv('playback.js')));
        $PAGE->requires->js_init_code('window.qtypePlayback.init(' . json_encode($cfg) . ');', true);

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

    public function specific_feedback(question_attempt $qa) {
        return '';
    }

    public function correct_response(question_attempt $qa) {
        return '';
    }
}
