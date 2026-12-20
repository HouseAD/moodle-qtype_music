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
 * @package    qtype
 * @subpackage music
 * @copyright  2013 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();

/**
 * The musictheory question type.
 *
 * @copyright  2013 Eric Brisson
 * @copyright  2026 Roy Huiskes (extensions: solfege, playback)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_music extends question_type {

    public function extra_question_fields() {
        return array(
            'qtype_music',
            'musictheory_musicqtype',
            'musictheory_gradingstrategy',
            'musictheory_optionsxml',
            'musictheory_randomoptionsxml'
        );
    }

    /**
     * Load the options and translate class names stored by the older plugin qtype_musictheory.
     *
     * @param object $question the question
     * @return bool
     */
    public function get_question_options($question) {
        $result = parent::get_question_options($question);
        if (isset($question->options->musictheory_gradingstrategy)) {
            $question->options->musictheory_gradingstrategy = str_replace('qtype_musictheory_', 'qtype_music_',
                (string) $question->options->musictheory_gradingstrategy);
        }
        return $result;
    }

    protected function make_question_instance($questiondata) {
        question_bank::load_question_definition_classes($this->name());

        switch ($questiondata->options->musictheory_musicqtype) {
            case 'note-write':
                $class = 'qtype_music_note_write';
                break;
            case 'note-write-random';
                $class = 'qtype_music_note_write_random';
                break;
            case 'note-identify':
                $class = 'qtype_music_note_identify';
                break;
            case 'note-identify-random':
                $class = 'qtype_music_note_identify_random';
                break;
            case 'keyboard-input':
                $class = 'qtype_music_keyboard_input';
                break;
            case 'keysignature-write':
                $class = 'qtype_music_keysignature_write';
                break;
            case 'keysignature-write-random':
                $class = 'qtype_music_keysignature_write_random';
                break;
            case 'keysignature-identify':
                $class = 'qtype_music_keysignature_identify';
                break;
            case 'keysignature-identify-random':
                $class = 'qtype_music_keysignature_identify_random';
                break;
            case 'interval-write':
                $class = 'qtype_music_interval_write';
                break;
            case 'interval-write-random':
                $class = 'qtype_music_interval_write_random';
                break;
            case 'interval-identify':
                $class = 'qtype_music_interval_identify';
                break;
            case 'interval-identify-random':
                $class = 'qtype_music_interval_identify_random';
                break;
            case 'scale-write':
                $class = 'qtype_music_scale_write';
                break;
            case 'scale-write-random':
                $class = 'qtype_music_scale_write_random';
                break;
            case 'scale-identify':
                $class = 'qtype_music_scale_identify';
                break;
            case 'scale-identify-random':
                $class = 'qtype_music_scale_identify_random';
                break;
            case 'chordquality-write':
                $class = 'qtype_music_chordquality_write';
                break;
            case 'chordquality-write-random':
                $class = 'qtype_music_chordquality_write_random';
                break;
            case 'chordquality-identify':
                $class = 'qtype_music_chordquality_identify';
                break;
            case 'chordquality-identify-random':
                $class = 'qtype_music_chordquality_identify_random';
                break;
            case 'harmonicfunction-write':
                $class = 'qtype_music_harmonicfunction_write';
                break;
            case 'harmonicfunction-write-random':
                $class = 'qtype_music_harmonicfunction_write_random';
                break;
            case 'harmonicfunction-identify':
                $class = 'qtype_music_harmonicfunction_identify';
                break;
            case 'harmonicfunction-identify-random':
                $class = 'qtype_music_harmonicfunction_identify_random';
                break;
            case 'playback-rhythm':
                $class = 'qtype_music_playback_rhythm';
                break;
            case 'playback-melody':
                $class = 'qtype_music_playback_melody';
                break;
            case 'solfege-rhythm':
                $class = 'qtype_music_solfege_rhythm';
                break;
            case 'solfege-rhythm-random':
                $class = 'qtype_music_solfege_rhythm_random';
                break;
            case 'solfege-melody':
                $class = 'qtype_music_solfege_melody';
                break;
            case 'solfege-melody-random':
                $class = 'qtype_music_solfege_melody_random';
                break;
            case 'solfege-poly':
                $class = 'qtype_music_solfege_poly';
                break;
        }

        $gradingstrategyname = $questiondata->options->musictheory_gradingstrategy;
        $gradingstrategy = new $gradingstrategyname();
        return new $class($gradingstrategy);
    }

    public function set_default_options($question) {
        $question->musictheory_musicqtype = 'solfege-rhythm';
        $question->musictheory_gradingStrategy = 'all_or_nothing';
        $question->musictheory_clef = 'treble';
        $question->musictheory_keymode = 'GnM';
        $question->musictheory_displaykeysignature = '0';
        $question->musictheory_considerregister = '0';
        $question->musictheory_includealterations = '0';
        $question->musictheory_direction = 'above';
        $question->musictheory_givennoteletter = 'C';
        $question->musictheory_givennoteaccidental = 'n';
        $question->musictheory_givennoteregister = '4';
        $question->musictheory_staticnoteletter = 'C';
        $question->musictheory_staticnoteaccidental = 'n';
        $question->musictheory_staticnoteregister = '4';
        $question->musictheory_quality = 'P';
        $question->musictheory_size = '5';
        $question->musictheory_scaletype = 'major';
        $question->musictheory_chordquality = 'major';
        $question->musictheory_hfprimary = 'I';
        $question->musictheory_hfinvext = '';
        $question->musictheory_hfsecondary = '';
        $question->musictheory_timesignature = '4/4';
        $question->musictheory_abctempo = 80;
        $question->musictheory_tempounit = 'q';
        $question->musictheory_meterchanges = '';
        $question->musictheory_keychanges = '';
        $question->musictheory_tempochanges = '';
        $question->musictheory_showtempomarks = 0;
        $question->musictheory_studenttempo = 0;
        $question->musictheory_measurecount = 2;
        $question->musictheory_key = 'C';
        $question->musictheory_abcbody = '';
        $question->musictheory_durations_random = array(16, 8);
        $question->musictheory_allowrests = 0;
        $question->musictheory_restdurations_random = array(8, 4);
        $question->musictheory_restprobability = 20;
        $question->musictheory_tupletprobability = 20;
        $question->musictheory_pitchlow = 'C';
        $question->musictheory_pitchhigh = 'c';
        $question->musictheory_maxstep = 2;
        $question->musictheory_maxplays_exercise = 0;
        $question->musictheory_maxplays_answer = 0;
        $question->musictheory_countin = 2;   // nieuwe vraag: aftellen aan, leerling kan het uitzetten
        $question->musictheory_pianonames = 1;
        $question->musictheory_keysound = 1;
        $question->musictheory_showlabels = 0;
        $question->musictheory_notenamepos = 'none';
        $question->musictheory_notenamestyle = 'letters';
        $question->musictheory_usedonly = 0;
        $question->musictheory_swing = 0;
        $question->musictheory_beatgrouping = '';
        $question->musictheory_measuresperline = 4;
        $question->musictheory_tuplets = 0;
        $question->musictheory_tupletlist = array();
        $question->musictheory_firstbar = 1;
        $question->musictheory_pickup = 0;
        $question->musictheory_pickupend = 0;
        $question->musictheory_gaps = '';
        $question->musictheory_gapsplay = 1;
        $question->musictheory_instruments = array();
        $question->musictheory_click = 1;   // nieuwe vraag: begeleidende tik standaard aan
        $question->musictheory_pbscoring = 'best';
        $question->musictheory_pbstrict = 'normal';
        $question->musictheory_pbexamplemode = 2;
        $question->musictheory_pbsave = 0;
        $question->musictheory_pbclickmode = 2;
        $question->musictheory_pbmaxattempts = 0;
        $question->musictheory_pbsource = 2;   // nieuwe vraag: MIDI-keyboard als er een is aangesloten, anders microfoon
        $question->musictheory_pbpitchprec = 'normal';
        $question->musictheory_pboctave = 1;
        $question->musictheory_allowaccidentals = 0;
        $question->musictheory_accidentalprobability = 20;
        $question->musictheory_enharmonic = 1;
        $question->musictheory_accidentals_random = array('random');
    }

    protected function initialise_question_instance(question_definition $question, $questiondata) {
        parent::initialise_question_instance($question, $questiondata);
        $this->initialise_options_from_xml($question);
        $this->initialise_random_options_from_xml($question);
        /* Standaardtekst alleen als de docent niets heeft ingevuld. */
        if (strpos($question->musictheory_musicqtype, 'solfege') === 0 || strpos($question->musictheory_musicqtype, 'playback') === 0) {
            if (!qtype_music_solfege_helper::has_text($question->questiontext)) {
                $question->questiontext = '<p>' . $question->get_question_text() . '</p>';
            }
        } else if (strpos($question->musictheory_musicqtype, 'random') === false) {
            if (empty($question->questiontext)) {
                $question->questiontext = '<p>' . $question->get_question_text() . '</p>';
            }
        }
    }

    /**
     * Parses additional music subtype options stored in the
     * question's musictheory_optionsxml database field, and sets them as options
     * to the question. Given that the options for various subtypes are variable,
     * storing the additional options as XML in the database allows a greater
     * amount of option flexibility. Also, changes of options in future versions
     * will not necessitate altering the structure of the options database table.
     *
     * @param question_definition $question The question definition whose options
     * are to be set.
     * @return question_definition The question definition passed as argument to the
     * method, after the additional options have been added.
     */
    public function initialise_options_from_xml($question) {
        if (!isset($question->musictheory_optionsxml)) {
            return;
        }
        if (empty($question->musictheory_optionsxml)) {
            return;
        }

        $optionsxml = new SimpleXMLElement($question->musictheory_optionsxml);
        $children = $optionsxml->children();
        $options = $children[0];

        if (qtype_music_solfege_helper::uses_entrysound($question->musictheory_musicqtype)) {
            $question->musictheory_entrysound = (((string) $options->entrysound) === 'true') ? 1 : 0;
        }

        switch ($question->musictheory_musicqtype) {
            case 'note-write':
            case 'note-identify';
                $considerreg = (((string) $options->considerregister) == 'true') ? 1 : 0;
                $question->musictheory_considerregister = $considerreg;
                $includealterations = (((string) $options->includealterations) == 'true') ? 1 : 0;
                $question->musictheory_includealterations = $includealterations;
                $question->musictheory_clef = (string) $options->clef;
                $question->musictheory_givennoteletter = (string) $options->note[0]->letter;
                $question->musictheory_givennoteaccidental = (string) $options->note[0]->accidental;
                $question->musictheory_givennoteregister = (string) $options->note[0]->register;
                // Toegestane voortekens (zichtbaar voor de leerling). Zonder opgeslagen keuze: alle vier aan.
                $question->musictheory_accidentals_random = array();
                if (isset($options->allowedaccidentals)) {
                    foreach ($options->allowedaccidentals->children() as $acc) {
                        array_push($question->musictheory_accidentals_random, (string) $acc);
                    }
                }
                $tickall = empty($question->musictheory_accidentals_random);
                foreach (array('bb' => 'bb', 'b' => 'b', 'sharp' => '#', 'x' => 'x') as $fieldkey => $acccode) {
                    $ticked = $tickall || in_array($acccode, $question->musictheory_accidentals_random);
                    $question->{'musictheory_accidental_' . $fieldkey} = $ticked ? 1 : 0;
                }
                break;
            case 'keyboard-input':
                $includestaticnote = (((string) $options->includestaticnote) == 'true') ? 1 : 0;
                $question->musictheory_includestaticnote = $includestaticnote;
                if ($includestaticnote) {
                    $question->musictheory_staticnoteletter = (string) $options->staticnote[0]->letter;
                    $question->musictheory_staticnoteaccidental = (string) $options->staticnote[0]->accidental;
                    $question->musictheory_staticnoteregister = (string) $options->staticnote[0]->register;
                }
                $considerreg = (((string) $options->considerregister) == 'true') ? 1 : 0;
                $question->musictheory_considerregister = $considerreg;
                $question->musictheory_givennoteletter = (string) $options->note[0]->letter;
                $question->musictheory_givennoteaccidental = (string) $options->note[0]->accidental;
                $question->musictheory_givennoteregister = (string) $options->note[0]->register;
                break;
            case 'keysignature-write':
            case 'keysignature-identify':
                $question->musictheory_clef = (string) $options->clef;
                $question->musictheory_keymode = (string) $options->key;
                break;
            case 'interval-write':
            case 'interval-identify':
                $question->musictheory_clef = (string) $options->clef;
                $question->musictheory_givennoteletter = (string) $options->givennote[0]->letter;
                $question->musictheory_givennoteaccidental = (string) $options->givennote[0]->accidental;
                $question->musictheory_givennoteregister = (string) $options->givennote[0]->register;
                $question->musictheory_direction = (string) $options->direction;
                $question->musictheory_quality = (string) $options->quality;
                $question->musictheory_size = (string) $options->size;
                break;
            case 'scale-identify':
                $question->musictheory_possiblescalesinresponse = array();
                $possiblescales = 'possiblescalesinresponse';
                foreach ($options->$possiblescales->children() as $scaletype) {
                    array_push($question->musictheory_possiblescalesinresponse, (string) $scaletype);
                }
            case 'scale-write':
                $question->musictheory_clef = (string) $options->clef;
                $question->musictheory_givennoteletter = (string) $options->tonic[0]->letter;
                $question->musictheory_givennoteaccidental = (string) $options->tonic[0]->accidental;
                $question->musictheory_givennoteregister = (string) $options->tonic[0]->register;
                $displayks = (((string) $options->displaykeysignature) == 'true') ? 1 : 0;
                $question->musictheory_displaykeysignature = $displayks;
                $question->musictheory_scaletype = (string) $options->scaletype;
                break;
            case 'chordquality-write':
            case 'chordquality-identify':
                $question->musictheory_clef = (string) $options->clef;
                $question->musictheory_givennoteletter = (string) $options->chordroot[0]->letter;
                $question->musictheory_givennoteaccidental = (string) $options->chordroot[0]->accidental;
                $question->musictheory_chordquality = (string) $options->chordquality;
                break;
            case 'harmonicfunction-identify':
                $question->musictheory_hfidentifyresponsetypes = array();
                $hfresponsetypes = 'harmonicfunction-responsetypes';
                foreach ($options->$hfresponsetypes->children() as $hf) {
                    array_push($question->musictheory_hfidentifyresponsetypes, (string) $hf);
                }
            case 'harmonicfunction-write':
                $question->musictheory_clef = (string) $options->clef;
                $question->musictheory_keymode = (string) $options->key;
                $displayks = (((string) $options->displaykeysignature) == 'true') ? 1 : 0;
                $question->musictheory_displaykeysignature = $displayks;
                $question->musictheory_hfprimary = (string) $options->harmonicfunction[0]->hfprimary;
                $question->musictheory_hfinvext = (string) $options->harmonicfunction[0]->hfinvext;
                $question->musictheory_hfsecondary = (string) $options->harmonicfunction[0]->hfsecondary;
                break;
            case 'playback-rhythm':
            case 'playback-melody':
            case 'solfege-rhythm':
            case 'solfege-melody':
            case 'solfege-poly':
                $question->musictheory_timesignature = (string) $options->timesignature;
                $question->musictheory_abctempo = (int) $options->tempo;
                $question->musictheory_tempounit = isset($options->tempounit) ? (string) $options->tempounit : 'q';
                $question->musictheory_measurecount = (int) $options->measurecount;
                $question->musictheory_key = (string) $options->key;
                $question->musictheory_abcbody = (string) $options->abcbody;
                if ($question->musictheory_musicqtype === 'solfege-poly') {
                    $question->musictheory_polyclefs = isset($options->polyclefs) ? (string) $options->polyclefs : 'treble,bass';
                    $question->musictheory_polybrace = (!isset($options->polybrace) || ((string) $options->polybrace) === 'true') ? 1 : 0;
                    $pe = isset($options->polyentry) ? (string) $options->polyentry : 'none';   // oudere vragen (alleen bekijken): none
                    $question->musictheory_polyentry = in_array($pe, array('none', 'top', 'bottom', 'both', 'gaps', 'voices'), true) ? $pe : 'none';
                    $question->musictheory_polyvoices = isset($options->polyvoices) ? (string) $options->polyvoices : '';
                }
                // Bereik van het klavier bij vaste vragen (leeg bij oudere vragen: dan geldt het standaardbereik).
                $question->musictheory_pitchlow = (string) $options->pitchlow;
                $question->musictheory_pitchhigh = (string) $options->pitchhigh;
                $question->musictheory_maxplays_exercise = (int) $options->maxplaysexercise;
                $question->musictheory_maxplays_answer = (int) $options->maxplaysanswer;
                $question->musictheory_countin = (int) $options->countin;
                $question->musictheory_click = (((string) $options->click) == 'true') ? 1 : 0;
                if (strpos($question->musictheory_musicqtype, 'playback-') === 0) {
                    $question->musictheory_pbscoring = (string) $options->pbscoring;
                    $question->musictheory_pbstrict = (string) $options->pbstrict;
                    $question->musictheory_pbsave = (((string) $options->pbsave) == 'true') ? 1 : 0;
                    if (isset($options->pbclickmode) && (string) $options->pbclickmode !== '') {
                        $question->musictheory_pbclickmode = max(0, min(2, (int) $options->pbclickmode));
                    } else {
                        // Oudere vragen: een vinkje; aan wordt "aan, leerling kan het uitzetten".
                        $question->musictheory_pbclickmode = (((string) $options->click) == 'true') ? 2 : 0;
                    }
                    $question->musictheory_pbmaxattempts = isset($options->pbmaxattempts) ? max(0, min(10, (int) $options->pbmaxattempts)) : 0;
                    $question->musictheory_pbsource = isset($options->pbsource) ? max(0, min(2, (int) $options->pbsource)) : 0;
                    $ppr = isset($options->pbpitchprec) ? (string) $options->pbpitchprec : 'normal';
                    $question->musictheory_pbpitchprec = in_array($ppr, array('strict', 'normal', 'loose'), true) ? $ppr : 'normal';
                    $question->musictheory_pboctave = (isset($options->pboctave) && (string) $options->pboctave === '0') ? 0 : 1;
                    if (isset($options->pbexamplemode) && (string) $options->pbexamplemode !== '') {
                        $question->musictheory_pbexamplemode = max(0, min(2, (int) $options->pbexamplemode));
                    } else {
                        // Oudere vragen: een vinkje; aan wordt "aan, leerling kan het uitzetten".
                        $question->musictheory_pbexamplemode = (((string) $options->pbexample) == 'false') ? 0 : 2;
                    }
                }
                $question->musictheory_pianonames = (((string) $options->pianonames) === 'false') ? 0 : 1;
                $question->musictheory_keysound = (((string) $options->keysound) === 'false') ? 0 : 1;
                $question->musictheory_showlabels = (((string) $options->showlabels) === 'true') ? 1 : 0;
                $question->musictheory_notenamepos = in_array((string) $options->notenamepos, array('below', 'above'), true) ? (string) $options->notenamepos : 'none';
                $question->musictheory_notenamestyle = in_array((string) $options->notenamestyle, array('fixed', 'movable'), true) ? (string) $options->notenamestyle : 'letters';
                $question->musictheory_usedonly = (((string) $options->usedonly) === 'true') ? 1 : 0;
                $question->musictheory_swing = isset($options->swing) ? (int) $options->swing : 0;
                $question->musictheory_beatgrouping = isset($options->beatgrouping) ? (string) $options->beatgrouping : '';
                $question->musictheory_measuresperline = isset($options->measuresperline) ? max(1, min(8, (int) $options->measuresperline)) : 4;
                $question->musictheory_tuplets = (isset($options->tuplets) && ((string) $options->tuplets) === 'true') ? 1 : 0;
                $question->musictheory_tupletlist = qtype_music_solfege_helper::normalise_tuplets(isset($options->tupletlist) ? (string) $options->tupletlist : '');
                $question->musictheory_firstbar = isset($options->firstbar) ? (int) $options->firstbar : 1;
                $question->musictheory_pickup = isset($options->pickup) ? max(0, (int) $options->pickup) : 0;
                $question->musictheory_pickupend = (isset($options->pickupend) && ((string) $options->pickupend) === 'true') ? 1 : 0;
                $question->musictheory_meterchanges = isset($options->meterchanges) ? (string) $options->meterchanges : '';
                $question->musictheory_keychanges = isset($options->keychanges) ? (string) $options->keychanges : '';
                $question->musictheory_tempochanges = isset($options->tempochanges) ? (string) $options->tempochanges : '';
                $question->musictheory_showtempomarks = (isset($options->showtempomarks) && ((string) $options->showtempomarks) === 'true') ? 1 : 0;
                $question->musictheory_studenttempo = (isset($options->studenttempo) && ((string) $options->studenttempo) === 'true') ? 1 : 0;
                $question->musictheory_gaps = isset($options->gaps) ? (string) $options->gaps : '';
                $question->musictheory_gapsplay = isset($options->gapsplay) ? (int) $options->gapsplay : 1;
                $question->musictheory_instruments = array();
                if (isset($options->instruments)) {
                    foreach ($options->instruments->children() as $instrument) {
                        array_push($question->musictheory_instruments, (string) $instrument);
                    }
                }
                $question->musictheory_allowaccidentals = (((string) $options->allowaccidentals) == 'true') ? 1 : 0;
                $question->musictheory_accidentalprobability = (((string) $options->accidentalprobability) === '') ? 20 : (int) $options->accidentalprobability;
                // Ontbreekt de instelling (oudere vragen), dan telt enharmonisch gelijk als goed.
                $question->musictheory_enharmonic = (((string) $options->enharmonic) === 'false') ? 0 : 1;
                break;
        }

        return $question;
    }

    /**
     * Parses additional random music subtype options stored in the
     * question's musictheory_randomoptionsxml database field, and sets them
     * as options to the question.
     *
     * @param question_definition $question The question definition whose options
     * are to be set.
     * @return question_definition The question definition passed as argument to the
     * method, after the additional options have been added.
     */
    public function initialise_random_options_from_xml($question) {
        if (!isset($question->musictheory_randomoptionsxml)) {
            return;
        }
        if (empty($question->musictheory_randomoptionsxml)) {
            return;
        }

        $optionsxml = new SimpleXMLElement($question->musictheory_randomoptionsxml);
        $children = $optionsxml->children();
        $options = $children[0];

        if (qtype_music_solfege_helper::uses_entrysound($question->musictheory_musicqtype)) {
            $question->musictheory_entrysound = (((string) $options->entrysound) === 'true') ? 1 : 0;
        }

        switch ($question->musictheory_musicqtype) {
            case 'note-write-random':
            case 'note-identify-random':
                $question->musictheory_clef_random = array();
                $clefrandom = 'clef-random';
                foreach ($options->$clefrandom->children() as $clef) {
                    array_push($question->musictheory_clef_random, (string) $clef);
                }
                $considerreg = (((string) $options->considerregister) == 'true') ? 1 : 0;
                $question->musictheory_considerregister = $considerreg;
                $includealterations = (((string) $options->includealterations) == 'true') ? 1 : 0;
                $question->musictheory_includealterations = $includealterations;
                // Accidentals that may be picked at random. Questions saved before
                // this option existed have none stored: the edit form then shows
                // all four as ticked, and the question keeps its original behaviour.
                $question->musictheory_accidentals_random = array();
                $accrandom = 'accidentals-random';
                if (isset($options->$accrandom)) {
                    foreach ($options->$accrandom->children() as $acc) {
                        array_push($question->musictheory_accidentals_random, (string) $acc);
                    }
                }
                $tickall = empty($question->musictheory_accidentals_random);
                $accfields = array('bb' => 'bb', 'b' => 'b', 'sharp' => '#', 'x' => 'x');
                foreach ($accfields as $fieldkey => $acccode) {
                    $ticked = $tickall || in_array($acccode, $question->musictheory_accidentals_random);
                    $question->{'musictheory_accidental_' . $fieldkey} = $ticked ? 1 : 0;
                }
                break;
            case 'keysignature-write-random':
            case 'keysignature-identify-random':
                $question->musictheory_clef_random = array();
                $clefrandom = 'clef-random';
                foreach ($options->$clefrandom->children() as $clef) {
                    array_push($question->musictheory_clef_random, (string) $clef);
                }
                $question->musictheory_mode_random = array();
                $moderandom = 'mode-random';
                foreach ($options->$moderandom->children() as $mode) {
                    array_push($question->musictheory_mode_random, (string) $mode);
                }
                break;
            case 'interval-write-random':
                $question->musictheory_direction_random = array();
                $directionrandom = 'direction-random';
                foreach ($options->$directionrandom->children() as $direction) {
                    array_push($question->musictheory_direction_random, (string) $direction);
                }
            case 'interval-identify-random':
                $question->musictheory_clef_random = array();
                $clefrandom = 'clef-random';
                foreach ($options->$clefrandom->children() as $clef) {
                    array_push($question->musictheory_clef_random, (string) $clef);
                }
                $question->musictheory_quality_random = array();
                $qualityrandom = 'quality-random';
                foreach ($options->$qualityrandom->children() as $quality) {
                    array_push($question->musictheory_quality_random, (string) $quality);
                }
                $question->musictheory_size_random = array();
                $sizerandom = 'size-random';
                foreach ($options->$sizerandom->children() as $size) {
                    array_push($question->musictheory_size_random, (string) $size);
                }
                break;
            case 'scale-identify-random':
                $question->musictheory_possiblescalesinresponse = array();
                $possiblescales = 'possiblescalesinresponse';
                foreach ($options->$possiblescales->children() as $scaletype) {
                    array_push($question->musictheory_possiblescalesinresponse, (string) $scaletype);
                }
            case 'scale-write-random':
                $displayks = (((string) $options->displaykeysignature) == 'true') ? 1 : 0;
                $question->musictheory_displaykeysignature = $displayks;
                $question->musictheory_clef_random = array();
                $clefrandom = 'clef-random';
                foreach ($options->$clefrandom->children() as $clef) {
                    array_push($question->musictheory_clef_random, (string) $clef);
                }
                $question->musictheory_scaletype_random = array();
                $scaletyperandom = 'scaletype-random';
                foreach ($options->$scaletyperandom->children() as $scaletype) {
                    array_push($question->musictheory_scaletype_random, (string) $scaletype);
                }
                break;
            case 'chordquality-write-random':
            case 'chordquality-identify-random':
                $question->musictheory_clef_random = array();
                $clefrandom = 'clef-random';
                foreach ($options->$clefrandom->children() as $clef) {
                    array_push($question->musictheory_clef_random, (string) $clef);
                }
                $question->musictheory_chordquality_random = array();
                $chordqualityrandom = 'chordquality-random';
                foreach ($options->$chordqualityrandom->children() as $chordquality) {
                    array_push($question->musictheory_chordquality_random, (string) $chordquality);
                }
                break;
            case 'harmonicfunction-write-random':
            case 'harmonicfunction-identify-random':
                $question->musictheory_clef_random = array();
                $clefrandom = 'clef-random';
                foreach ($options->$clefrandom->children() as $clef) {
                    array_push($question->musictheory_clef_random, (string) $clef);
                }
                $question->musictheory_mode_random = array();
                $moderandom = 'mode-random';
                foreach ($options->$moderandom->children() as $mode) {
                    array_push($question->musictheory_mode_random, (string) $mode);
                }
                $displayks = (((string) $options->displaykeysignature) == 'true') ? 1 : 0;
                $question->musictheory_displaykeysignature = $displayks;
                $question->musictheory_harmonicfunctiontype_random = array();
                $harmonicfunctionrandom = 'harmonicfunction-random';
                foreach ($options->$harmonicfunctionrandom->children() as $hf) {
                    array_push($question->musictheory_harmonicfunctiontype_random, (string) $hf);
                }
                break;
            case 'solfege-rhythm-random':
            case 'solfege-melody-random':
                $question->musictheory_timesignature = (string) $options->timesignature;
                $question->musictheory_abctempo = (int) $options->tempo;
                $question->musictheory_measurecount = (int) $options->measurecount;
                $question->musictheory_key = (string) $options->key;
                $question->musictheory_durations_random = array();
                $durationsrandom = 'durations-random';
                if (isset($options->$durationsrandom)) {
                    foreach ($options->$durationsrandom->children() as $duration) {
                        array_push($question->musictheory_durations_random, (string) $duration);
                    }
                }
                $question->musictheory_allowrests = (((string) $options->allowrests) == 'true') ? 1 : 0;
                $question->musictheory_restdurations_random = array();
                $restdurationsrandom = 'restdurations-random';
                if (isset($options->$restdurationsrandom)) {
                    foreach ($options->$restdurationsrandom->children() as $restduration) {
                        array_push($question->musictheory_restdurations_random, (string) $restduration);
                    }
                }
                $question->musictheory_restprobability = (int) $options->restprobability;
                $question->musictheory_tupletprobability = isset($options->tupletprobability) ? max(0, min(100, (int) $options->tupletprobability)) : 20;
                $question->musictheory_pitchlow = (string) $options->pitchlow;
                $question->musictheory_pitchhigh = (string) $options->pitchhigh;
                $question->musictheory_maxstep = (int) $options->maxstep;
                $question->musictheory_accidentals_random = array();
                $accidentalsrandom = 'accidentals-random';
                if (isset($options->$accidentalsrandom)) {
                    foreach ($options->$accidentalsrandom->children() as $accidental) {
                        array_push($question->musictheory_accidentals_random, (string) $accidental);
                    }
                }
                $question->musictheory_maxplays_exercise = (int) $options->maxplaysexercise;
                $question->musictheory_maxplays_answer = (int) $options->maxplaysanswer;
                $question->musictheory_countin = (int) $options->countin;
                $question->musictheory_click = (((string) $options->click) == 'true') ? 1 : 0;
                $question->musictheory_pianonames = (((string) $options->pianonames) === 'false') ? 0 : 1;
                $question->musictheory_keysound = (((string) $options->keysound) === 'false') ? 0 : 1;
                $question->musictheory_showlabels = (((string) $options->showlabels) === 'true') ? 1 : 0;
                $question->musictheory_notenamepos = in_array((string) $options->notenamepos, array('below', 'above'), true) ? (string) $options->notenamepos : 'none';
                $question->musictheory_notenamestyle = in_array((string) $options->notenamestyle, array('fixed', 'movable'), true) ? (string) $options->notenamestyle : 'letters';
                $question->musictheory_usedonly = (((string) $options->usedonly) === 'true') ? 1 : 0;
                $question->musictheory_swing = isset($options->swing) ? (int) $options->swing : 0;
                $question->musictheory_beatgrouping = isset($options->beatgrouping) ? (string) $options->beatgrouping : '';
                $question->musictheory_measuresperline = isset($options->measuresperline) ? max(1, min(8, (int) $options->measuresperline)) : 4;
                $question->musictheory_tuplets = (isset($options->tuplets) && ((string) $options->tuplets) === 'true') ? 1 : 0;
                $question->musictheory_tupletlist = qtype_music_solfege_helper::normalise_tuplets(isset($options->tupletlist) ? (string) $options->tupletlist : '');
                $question->musictheory_firstbar = isset($options->firstbar) ? (int) $options->firstbar : 1;
                $question->musictheory_pickup = isset($options->pickup) ? max(0, (int) $options->pickup) : 0;
                $question->musictheory_pickupend = (isset($options->pickupend) && ((string) $options->pickupend) === 'true') ? 1 : 0;
                $question->musictheory_meterchanges = isset($options->meterchanges) ? (string) $options->meterchanges : '';
                $question->musictheory_keychanges = isset($options->keychanges) ? (string) $options->keychanges : '';
                $question->musictheory_tempochanges = isset($options->tempochanges) ? (string) $options->tempochanges : '';
                $question->musictheory_showtempomarks = (isset($options->showtempomarks) && ((string) $options->showtempomarks) === 'true') ? 1 : 0;
                $question->musictheory_studenttempo = (isset($options->studenttempo) && ((string) $options->studenttempo) === 'true') ? 1 : 0;
                $question->musictheory_gaps = isset($options->gaps) ? (string) $options->gaps : '';
                $question->musictheory_gapsplay = isset($options->gapsplay) ? (int) $options->gapsplay : 1;
                $question->musictheory_instruments = array();
                if (isset($options->instruments)) {
                    foreach ($options->instruments->children() as $instrument) {
                        array_push($question->musictheory_instruments, (string) $instrument);
                    }
                }
                $question->musictheory_allowaccidentals = (((string) $options->allowaccidentals) == 'true') ? 1 : 0;
                $question->musictheory_accidentalprobability = (((string) $options->accidentalprobability) === '') ? 20 : (int) $options->accidentalprobability;
                // Ontbreekt de instelling (oudere vragen), dan telt enharmonisch gelijk als goed.
                $question->musictheory_enharmonic = (((string) $options->enharmonic) === 'false') ? 0 : 1;
                break;
        }

        return $question;
    }

    public function save_question_options($question) {
        global $DB;

        $extraquestionfields = $this->extra_question_fields();

        if (is_array($extraquestionfields)) {
            $questionextensiontable = array_shift($extraquestionfields);

            $function = 'update_record';
            $questionidcolname = $this->questionid_column_name();
            $options = $DB->get_record($questionextensiontable, array($questionidcolname => $question->id));
            if (!$options) {
                $function = 'insert_record';
                $options = new stdClass();
                $options->$questionidcolname = $question->id;
            }

            $options->musictheory_musicqtype = $question->musictheory_musicqtype;
            if (strpos($question->musictheory_musicqtype, 'random')) {
                $options->musictheory_randomoptionsxml = $this->get_randomoptions_xml($question, $question->musictheory_musicqtype);
            } else {
                $options->musictheory_optionsxml = $this->get_options_xml($question, $question->musictheory_musicqtype);
            }
            $options->musictheory_gradingstrategy = $question->musictheory_gradingstrategy;
            $DB->{$function}($questionextensiontable, $options);
        }

        $this->save_hints($question);
    }

    /**
     * Creates the XML string needed to store the question options
     * in the database's musictheory_optionsxml field.
     *
     * @param question_definition $question The question whose options
     * are to be stored.
     * @param string $musicqtype The music theory question subtype.
     * @return string The question options as XML.
     */
    /**
     * XML met de toegestane voortekens van een vaste noot-vraag, uit de vier vinkjes van het formulier (of anders uit
     * de al geladen lijst). Leeg als er geen voortekens gebruikt worden of er niets te kiezen is.
     */
    protected function allowed_accidentals_xml($question) {
        if (empty($question->musictheory_includealterations)) {
            return '';
        }
        $allowed = array();
        $seen = false;
        foreach (array('sharp' => '#', 'b' => 'b', 'x' => 'x', 'bb' => 'bb') as $fieldkey => $acccode) {
            $field = 'musictheory_accidental_' . $fieldkey;
            if (isset($question->$field)) {
                $seen = true;
                if (!empty($question->$field)) {
                    $allowed[] = $acccode;
                }
            }
        }
        if (!$seen && !empty($question->musictheory_accidentals_random) && is_array($question->musictheory_accidentals_random)) {
            $allowed = array_values(array_intersect(array('#', 'b', 'x', 'bb'), $question->musictheory_accidentals_random));
        }
        if (!$allowed) {
            return '';
        }
        $xml = '<allowedaccidentals>';
        foreach ($allowed as $acccode) {
            $xml .= '<acc>' . $acccode . '</acc>';
        }
        return $xml . '</allowedaccidentals>';
    }

    public function get_options_xml($question, $musicqtype) {
        $outxml = '<?xml version="1.0" encoding="UTF-8"?>';

        $outxml .= '<options>';
        $outxml .= '<' . $musicqtype . '>';

        switch ($musicqtype) {
            case 'note-write':
                $considerreg = ($question->musictheory_considerregister == 1) ? 'true' : 'false';
                $outxml .= '<considerregister>' . $considerreg . '</considerregister>';
                $includealterations = ($question->musictheory_includealterations == 1) ? 'true' : 'false';
                $outxml .= '<includealterations>' . $includealterations . '</includealterations>';
                // Voortekens die de leerling in het invoerveld kan kiezen.
                $outxml .= $this->allowed_accidentals_xml($question);
                $outxml .= '<note>';
                $outxml .= '<letter>' . $question->musictheory_givennoteletter . '</letter>';
                $outxml .= '<accidental>' . $question->musictheory_givennoteaccidental . '</accidental>';
                $outxml .= '<register>' . $question->musictheory_givennoteregister . '</register>';
                $outxml .= '</note>';
                $outxml .= '<clef>' . $question->musictheory_clef . '</clef>';
                break;
            case 'note-identify':
                $considerreg = ($question->musictheory_considerregister == 1) ? 'true' : 'false';
                $outxml .= '<considerregister>' . $considerreg . '</considerregister>';
                $includealterations = ($question->musictheory_includealterations == 1) ? 'true' : 'false';
                $outxml .= '<includealterations>' . $includealterations . '</includealterations>';
                $outxml .= '<note>';
                $outxml .= '<letter>' . $question->musictheory_givennoteletter . '</letter>';
                if ($question->musictheory_includealterations == 1) {
                    $outxml .= '<accidental>' . $question->musictheory_givennoteaccidental . '</accidental>';
                } else {
                    $outxml .= '<accidental>n</accidental>';
                }
                $outxml .= '<register>' . $question->musictheory_givennoteregister . '</register>';
                $outxml .= '</note>';
                $outxml .= '<clef>' . $question->musictheory_clef . '</clef>';
                $outxml .= $this->allowed_accidentals_xml($question);
                break;
            case 'keyboard-input':
                $includestaticnote = ($question->musictheory_includestaticnote == 1) ? 'true' : 'false';
                $outxml .= '<includestaticnote>' . $includestaticnote . '</includestaticnote>';
                if ($question->musictheory_includestaticnote == 1) {
                    $outxml .= '<staticnote>';
                    $outxml .= '<letter>' . $question->musictheory_staticnoteletter . '</letter>';
                    $outxml .= '<accidental>' . $question->musictheory_staticnoteaccidental . '</accidental>';
                    $outxml .= '<register>' . $question->musictheory_staticnoteregister . '</register>';
                    $outxml .= '</staticnote>';
                }
                $considerreg = ($question->musictheory_considerregister == 1) ? 'true' : 'false';
                $outxml .= '<considerregister>' . $considerreg . '</considerregister>';
                $outxml .= '<note>';
                $outxml .= '<letter>' . $question->musictheory_givennoteletter . '</letter>';
                $outxml .= '<accidental>' . $question->musictheory_givennoteaccidental . '</accidental>';
                $outxml .= '<register>' . $question->musictheory_givennoteregister . '</register>';
                $outxml .= '</note>';
                break;
            case 'keysignature-write':
            case 'keysignature-identify':
                $outxml .= '<clef>' . $question->musictheory_clef . '</clef>';
                $outxml .= '<key>' . $question->musictheory_keymode . '</key>';
                break;
            case 'interval-write':
            case 'interval-identify':
                $outxml .= '<clef>' . $question->musictheory_clef . '</clef>';
                $outxml .= '<givennote>';
                $outxml .= '<letter>' . $question->musictheory_givennoteletter . '</letter>';
                $outxml .= '<accidental>' . $question->musictheory_givennoteaccidental . '</accidental>';
                $outxml .= '<register>' . $question->musictheory_givennoteregister . '</register>';
                $outxml .= '</givennote>';
                $outxml .= '<direction>' . $question->musictheory_direction . '</direction>';
                $outxml .= '<size>' . $question->musictheory_size . '</size>';
                $outxml .= '<quality>' . $question->musictheory_quality . '</quality>';
                break;
            case 'scale-identify':
                $outxml .= '<possiblescalesinresponse>';
                foreach ($question->musictheory_possiblescalesinresponse as $scaletype) {
                    $outxml .= '<possiblescaletype>' . $scaletype . '</possiblescaletype>';
                }
                $outxml .= '</possiblescalesinresponse>';
            case 'scale-write':
                $outxml .= '<clef>' . $question->musictheory_clef . '</clef>';
                $outxml .= '<tonic>';
                $outxml .= '<letter>' . $question->musictheory_givennoteletter . '</letter>';
                $outxml .= '<accidental>' . $question->musictheory_givennoteaccidental . '</accidental>';
                $outxml .= '<register>' . $question->musictheory_givennoteregister . '</register>';
                $outxml .= '</tonic>';
                $displayks = ($question->musictheory_displaykeysignature == 1) ? 'true' : 'false';
                $outxml .= '<displaykeysignature>' . $displayks . '</displaykeysignature>';
                $outxml .= '<scaletype>' . $question->musictheory_scaletype . '</scaletype>';
                break;
            case 'chordquality-write':
            case 'chordquality-identify':
                $outxml .= '<clef>' . $question->musictheory_clef . '</clef>';
                $outxml .= '<chordroot>';
                $outxml .= '<letter>' . $question->musictheory_givennoteletter . '</letter>';
                $outxml .= '<accidental>' . $question->musictheory_givennoteaccidental . '</accidental>';
                $outxml .= '</chordroot>';
                $outxml .= '<chordquality>' . $question->musictheory_chordquality . '</chordquality>';
                break;
            case 'harmonicfunction-identify':
                $outxml .= '<harmonicfunction-responsetypes>';
                foreach ($question->musictheory_hfidentifyresponsetypes as $hftype) {
                    $outxml .= '<harmonicfunctiontype>' . $hftype . '</harmonicfunctiontype>';
                }
                $outxml .= '</harmonicfunction-responsetypes>';
            case 'harmonicfunction-write':
                $outxml .= '<clef>' . $question->musictheory_clef . '</clef>';
                $outxml .= '<key>' . $question->musictheory_keymode . '</key>';
                $displayks = ($question->musictheory_displaykeysignature == 1) ? 'true' : 'false';
                $outxml .= '<displaykeysignature>' . $displayks . '</displaykeysignature>';
                $outxml .= '<harmonicfunction>';
                $outxml .= '<hfprimary>' . $question->musictheory_hfprimary . '</hfprimary>';
                $outxml .= '<hfinvext>' . $question->musictheory_hfinvext . '</hfinvext>';
                $outxml .= '<hfsecondary>' . $question->musictheory_hfsecondary . '</hfsecondary>';
                $outxml .= '</harmonicfunction>';
                break;
            case 'playback-rhythm':
            case 'playback-melody':
            case 'solfege-rhythm':
            case 'solfege-poly':
            case 'solfege-melody':
                $outxml .= '<timesignature>' . htmlspecialchars($question->musictheory_timesignature, ENT_XML1) . '</timesignature>';
                $outxml .= '<tempo>' . (int) $question->musictheory_abctempo . '</tempo>';
                $outxml .= '<tempounit>' . htmlspecialchars(isset($question->musictheory_tempounit) ? (string) $question->musictheory_tempounit : 'q', ENT_XML1) . '</tempounit>';
                $outxml .= '<measurecount>' . (int) $question->musictheory_measurecount . '</measurecount>';
                $outxml .= '<key>' . htmlspecialchars(isset($question->musictheory_key) ? $question->musictheory_key : 'C', ENT_XML1) . '</key>';
                $outxml .= '<abcbody>' . htmlspecialchars(trim($question->musictheory_abcbody), ENT_XML1) . '</abcbody>';
                if ($musicqtype === 'solfege-poly') {
                    $outxml .= '<polyclefs>' . htmlspecialchars(isset($question->musictheory_polyclefs) ? (string) $question->musictheory_polyclefs : 'treble,bass', ENT_XML1) . '</polyclefs>';
                    $outxml .= '<polybrace>' . ((!isset($question->musictheory_polybrace) || $question->musictheory_polybrace == 1) ? 'true' : 'false') . '</polybrace>';
                    $pe = isset($question->musictheory_polyentry) ? (string) $question->musictheory_polyentry : 'none';
                    $outxml .= '<polyentry>' . (in_array($pe, array('none', 'top', 'bottom', 'both', 'gaps', 'voices'), true) ? $pe : 'none') . '</polyentry>';
                    $pv = isset($question->musictheory_polyvoices) ? preg_replace('/[^0-9,]/', '', (string) $question->musictheory_polyvoices) : '';
                    $outxml .= '<polyvoices>' . $pv . '</polyvoices>';
                }
                $outxml .= '<pitchlow>' . htmlspecialchars(isset($question->musictheory_pitchlow) ? $question->musictheory_pitchlow : 'C', ENT_XML1) . '</pitchlow>';
                $outxml .= '<pitchhigh>' . htmlspecialchars(isset($question->musictheory_pitchhigh) ? $question->musictheory_pitchhigh : 'g', ENT_XML1) . '</pitchhigh>';
                $outxml .= '<maxplaysexercise>' . (isset($question->musictheory_maxplays_exercise) ? (int) $question->musictheory_maxplays_exercise : 0) . '</maxplaysexercise>';
                $outxml .= '<maxplaysanswer>' . (isset($question->musictheory_maxplays_answer) ? (int) $question->musictheory_maxplays_answer : 0) . '</maxplaysanswer>';
                $outxml .= '<countin>' . (isset($question->musictheory_countin) ? (int) $question->musictheory_countin : 0) . '</countin>';
                $outxml .= '<click>' . ((isset($question->musictheory_click) && $question->musictheory_click == 1) ? 'true' : 'false') . '</click>';
                if (strpos($musicqtype, 'playback-') === 0) {
                    $pbm = isset($question->musictheory_pbscoring) ? (string) $question->musictheory_pbscoring : 'last';
                    if (isset($question->musictheory_gradingstrategy) &&
                            preg_match('/_playback_(last|best|average|first)$/', (string) $question->musictheory_gradingstrategy, $pbmm)) {
                        $pbm = $pbmm[1];
                    }
                    $outxml .= '<pbscoring>' . (in_array($pbm, array('last', 'best', 'average', 'first'), true) ? $pbm : 'last') . '</pbscoring>';
                    $pbs = isset($question->musictheory_pbstrict) ? (string) $question->musictheory_pbstrict : 'normal';
                    $outxml .= '<pbstrict>' . (in_array($pbs, array('strict', 'normal', 'loose'), true) ? $pbs : 'normal') . '</pbstrict>';
                    $outxml .= '<pbsave>' . ((!empty($question->musictheory_pbsave)) ? 'true' : 'false') . '</pbsave>';
                    $outxml .= '<pbclickmode>' . (isset($question->musictheory_pbclickmode) ? max(0, min(2, (int) $question->musictheory_pbclickmode)) : 2) . '</pbclickmode>';
                    $outxml .= '<pbmaxattempts>' . (isset($question->musictheory_pbmaxattempts) ? max(0, min(10, (int) $question->musictheory_pbmaxattempts)) : 0) . '</pbmaxattempts>';
                    $outxml .= '<pbsource>' . (isset($question->musictheory_pbsource) ? max(0, min(2, (int) $question->musictheory_pbsource)) : 0) . '</pbsource>';
                    $outxml .= '<pbexamplemode>' . (isset($question->musictheory_pbexamplemode) ? max(0, min(2, (int) $question->musictheory_pbexamplemode)) : 2) . '</pbexamplemode>';
                    $ppr = isset($question->musictheory_pbpitchprec) ? (string) $question->musictheory_pbpitchprec : 'normal';
                    $outxml .= '<pbpitchprec>' . (in_array($ppr, array('strict', 'normal', 'loose'), true) ? $ppr : 'normal') . '</pbpitchprec>';
                    $outxml .= '<pboctave>' . ((isset($question->musictheory_pboctave) && (int) $question->musictheory_pboctave === 0) ? 0 : 1) . '</pboctave>';
                }
                $outxml .= '<pianonames>' . ((!isset($question->musictheory_pianonames) || $question->musictheory_pianonames == 1) ? 'true' : 'false') . '</pianonames>';
                $outxml .= '<keysound>' . ((!isset($question->musictheory_keysound) || $question->musictheory_keysound == 1) ? 'true' : 'false') . '</keysound>';
                $outxml .= '<showlabels>' . ((isset($question->musictheory_showlabels) && $question->musictheory_showlabels == 1) ? 'true' : 'false') . '</showlabels>';
                $nnp = isset($question->musictheory_notenamepos) ? (string) $question->musictheory_notenamepos : 'none';
                $nns = isset($question->musictheory_notenamestyle) ? (string) $question->musictheory_notenamestyle : 'letters';
                $outxml .= '<notenamepos>' . (in_array($nnp, array('below', 'above'), true) ? $nnp : 'none') . '</notenamepos>';
                $outxml .= '<notenamestyle>' . (in_array($nns, array('fixed', 'movable'), true) ? $nns : 'letters') . '</notenamestyle>';
                $outxml .= '<usedonly>' . ((isset($question->musictheory_usedonly) && $question->musictheory_usedonly == 1) ? 'true' : 'false') . '</usedonly>';
                $outxml .= '<swing>' . (isset($question->musictheory_swing) ? (int) $question->musictheory_swing : 0) . '</swing>';
                $outxml .= '<beatgrouping>' . htmlspecialchars(isset($question->musictheory_beatgrouping) ? (string) $question->musictheory_beatgrouping : '', ENT_XML1) . '</beatgrouping>';
                $outxml .= '<measuresperline>' . (isset($question->musictheory_measuresperline) ? max(1, (int) $question->musictheory_measuresperline) : 4) . '</measuresperline>';
                $outxml .= '<firstbar>' . (isset($question->musictheory_firstbar) ? (int) $question->musictheory_firstbar : 1) . '</firstbar>';
                $outxml .= '<pickup>' . (isset($question->musictheory_pickup) ? max(0, (int) $question->musictheory_pickup) : 0) . '</pickup>';
                $outxml .= '<pickupend>' . ((!empty($question->musictheory_pickupend)) ? 'true' : 'false') . '</pickupend>';
                $outxml .= '<meterchanges>' . htmlspecialchars((isset($question->musictheory_meterchanges) && (!isset($question->musictheory_showmeter) || !empty($question->musictheory_showmeter))) ? (string) $question->musictheory_meterchanges : '', ENT_XML1) . '</meterchanges>';
                $outxml .= '<keychanges>' . htmlspecialchars((isset($question->musictheory_keychanges) && (!isset($question->musictheory_showkeychanges) || !empty($question->musictheory_showkeychanges))) ? (string) $question->musictheory_keychanges : '', ENT_XML1) . '</keychanges>';
                $outxml .= '<tempochanges>' . htmlspecialchars((isset($question->musictheory_tempochanges) && (!isset($question->musictheory_showtempochanges) || !empty($question->musictheory_showtempochanges))) ? (string) $question->musictheory_tempochanges : '', ENT_XML1) . '</tempochanges>';
                $outxml .= '<showtempomarks>' . ((!empty($question->musictheory_showtempomarks)) ? 'true' : 'false') . '</showtempomarks>';
                $outxml .= '<studenttempo>' . ((!empty($question->musictheory_studenttempo)) ? 'true' : 'false') . '</studenttempo>';
                $outxml .= '<tuplets>' . ((!empty($question->musictheory_tuplets)) ? 'true' : 'false') . '</tuplets>';
                $outxml .= '<tupletlist>' . htmlspecialchars(implode(',', qtype_music_solfege_helper::normalise_tuplets(isset($question->musictheory_tupletlist) ? $question->musictheory_tupletlist : array())), ENT_XML1) . '</tupletlist>';
                $outxml .= '<gaps>' . htmlspecialchars(isset($question->musictheory_gaps) ? (string) $question->musictheory_gaps : '', ENT_QUOTES | ENT_XML1) . '</gaps>';
                $outxml .= '<gapsplay>' . ((isset($question->musictheory_gapsplay) && (int) $question->musictheory_gapsplay === 0) ? 0 : 1) . '</gapsplay>';
                $outxml .= '<instruments>';
                foreach ((isset($question->musictheory_instruments) && is_array($question->musictheory_instruments)) ? $question->musictheory_instruments : array() as $instrument) {
                    if (preg_match('/^[a-z0-9_]+$/', (string) $instrument)) {
                        $outxml .= '<instrument>' . $instrument . '</instrument>';
                    }
                }
                $outxml .= '</instruments>';
                $outxml .= '<allowaccidentals>' . ((isset($question->musictheory_allowaccidentals) && $question->musictheory_allowaccidentals == 1) ? 'true' : 'false') . '</allowaccidentals>';
                $outxml .= '<accidentalprobability>' . (isset($question->musictheory_accidentalprobability) ? (int) $question->musictheory_accidentalprobability : 20) . '</accidentalprobability>';
                $outxml .= '<enharmonic>' . ((!isset($question->musictheory_enharmonic) || $question->musictheory_enharmonic == 1) ? 'true' : 'false') . '</enharmonic>';
                break;
        }

        if (qtype_music_solfege_helper::uses_entrysound($musicqtype)) {
            $outxml .= '<entrysound>' . ((isset($question->musictheory_entrysound) && $question->musictheory_entrysound == 1) ? 'true' : 'false') . '</entrysound>';
        }

        $outxml .= '</' . $musicqtype . '>';
        $outxml .= '</options>';

        return $outxml;
    }

    /**
     * Creates the XML string needed to store the random question options
     * in the database's musictheory_randomoptionsxml field.
     *
     * @param question_definition $question The question whose options
     * are to be stored.
     * @param string $musicqtype The music theory random question subtype.
     * @return string The question options as XML.
     */
    public function get_randomoptions_xml($question, $musicqtype) {
        $outxml = '<?xml version="1.0" encoding="UTF-8"?>';

        $outxml .= '<options>';
        $outxml .= '<' . $musicqtype . '>';

        switch ($musicqtype) {
            case 'note-write-random':
            case 'note-identify-random':
                $outxml .= '<clef-random>';
                foreach ($question->musictheory_clef_random as $clef) {
                    $outxml .= '<clef>' . $clef . '</clef>';
                }
                $outxml .= '</clef-random>';
                $considerreg = ($question->musictheory_considerregister == 1) ? 'true' : 'false';
                $outxml .= '<considerregister>' . $considerreg . '</considerregister>';
                $includealterations = ($question->musictheory_includealterations == 1) ? 'true' : 'false';
                $outxml .= '<includealterations>' . $includealterations . '</includealterations>';
                $outxml .= '<accidentals-random>';
                $accfields = array('bb' => 'bb', 'b' => 'b', 'sharp' => '#', 'x' => 'x');
                foreach ($accfields as $fieldkey => $acccode) {
                    if (!empty($question->{'musictheory_accidental_' . $fieldkey})) {
                        $outxml .= '<accidental>' . $acccode . '</accidental>';
                    }
                }
                $outxml .= '</accidentals-random>';
                break;
            case 'keysignature-write-random':
            case 'keysignature-identify-random':
                $outxml .= '<clef-random>';
                foreach ($question->musictheory_clef_random as $clef) {
                    $outxml .= '<clef>' . $clef . '</clef>';
                }
                $outxml .= '</clef-random>';
                $outxml .= '<mode-random>';
                foreach ($question->musictheory_mode_random as $mode) {
                    $outxml .= '<mode>' . $mode . '</mode>';
                }
                $outxml .= '</mode-random>';
                break;
            case 'interval-write-random':
                $outxml .= '<clef-random>';
                foreach ($question->musictheory_clef_random as $clef) {
                    $outxml .= '<clef>' . $clef . '</clef>';
                }
                $outxml .= '</clef-random>';
                $outxml .= '<direction-random>';
                foreach ($question->musictheory_direction_random as $direction) {
                    $outxml .= '<direction>' . $direction . '</direction>';
                }
                $outxml .= '</direction-random>';
                $outxml .= '<quality-random>';
                foreach ($question->musictheory_quality_random as $quality) {
                    $outxml .= '<quality>' . $quality . '</quality>';
                }
                $outxml .= '</quality-random>';
                $outxml .= '<size-random>';
                foreach ($question->musictheory_size_random as $size) {
                    $outxml .= '<size>' . $size . '</size>';
                }
                $outxml .= '</size-random>';
                break;
            case 'interval-identify-random':
                $outxml .= '<clef-random>';
                foreach ($question->musictheory_clef_random as $clef) {
                    $outxml .= '<clef>' . $clef . '</clef>';
                }
                $outxml .= '</clef-random>';
                $outxml .= '<quality-random>';
                foreach ($question->musictheory_quality_random as $quality) {
                    $outxml .= '<quality>' . $quality . '</quality>';
                }
                $outxml .= '</quality-random>';
                $outxml .= '<size-random>';
                foreach ($question->musictheory_size_random as $size) {
                    $outxml .= '<size>' . $size . '</size>';
                }
                $outxml .= '</size-random>';
                break;
            case 'scale-identify-random':
                $outxml .= '<possiblescalesinresponse>';
                foreach ($question->musictheory_possiblescalesinresponse as $scaletype) {
                    $outxml .= '<possiblescaletype>' . $scaletype . '</possiblescaletype>';
                }
                $outxml .= '</possiblescalesinresponse>';
            case 'scale-write-random':
                $displayks = ($question->musictheory_displaykeysignature == 1) ? 'true' : 'false';
                $outxml .= '<displaykeysignature>' . $displayks . '</displaykeysignature>';
                $outxml .= '<clef-random>';
                foreach ($question->musictheory_clef_random as $clef) {
                    $outxml .= '<clef>' . $clef . '</clef>';
                }
                $outxml .= '</clef-random>';
                $outxml .= '<scaletype-random>';
                foreach ($question->musictheory_scaletype_random as $scaletype) {
                    $outxml .= '<scaletype>' . $scaletype . '</scaletype>';
                }
                $outxml .= '</scaletype-random>';
                break;
            case 'chordquality-write-random':
            case 'chordquality-identify-random':
                $outxml .= '<clef-random>';
                foreach ($question->musictheory_clef_random as $clef) {
                    $outxml .= '<clef>' . $clef . '</clef>';
                }
                $outxml .= '</clef-random>';
                $outxml .= '<chordquality-random>';
                foreach ($question->musictheory_chordquality_random as $chordquality) {
                    $outxml .= '<chordquality>' . $chordquality . '</chordquality>';
                }
                $outxml .= '</chordquality-random>';
                break;
            case 'harmonicfunction-write-random':
            case 'harmonicfunction-identify-random':
                $outxml .= '<clef-random>';
                foreach ($question->musictheory_clef_random as $clef) {
                    $outxml .= '<clef>' . $clef . '</clef>';
                }
                $outxml .= '</clef-random>';
                $outxml .= '<mode-random>';
                foreach ($question->musictheory_mode_random as $mode) {
                    $outxml .= '<mode>' . $mode . '</mode>';
                }
                $outxml .= '</mode-random>';
                $displayks = ($question->musictheory_displaykeysignature == 1) ? 'true' : 'false';
                $outxml .= '<displaykeysignature>' . $displayks . '</displaykeysignature>';
                $outxml .= '<harmonicfunction-random>';
                foreach ($question->musictheory_harmonicfunctiontype_random as $hftype) {
                    $outxml .= '<harmonicfunctiontype>' . $hftype . '</harmonicfunctiontype>';
                }
                $outxml .= '</harmonicfunction-random>';
                break;
            case 'solfege-rhythm-random':
            case 'solfege-melody-random':
                $outxml .= '<timesignature>' . htmlspecialchars($question->musictheory_timesignature, ENT_XML1) . '</timesignature>';
                $outxml .= '<tempo>' . (int) $question->musictheory_abctempo . '</tempo>';
                $outxml .= '<measurecount>' . (int) $question->musictheory_measurecount . '</measurecount>';
                $outxml .= '<key>' . htmlspecialchars(isset($question->musictheory_key) ? $question->musictheory_key : 'C', ENT_XML1) . '</key>';
                $outxml .= '<durations-random>';
                foreach ($question->musictheory_durations_random as $duration) {
                    $outxml .= '<duration>' . (int) $duration . '</duration>';
                }
                $outxml .= '</durations-random>';
                $allowrests = ($question->musictheory_allowrests == 1) ? 'true' : 'false';
                $outxml .= '<allowrests>' . $allowrests . '</allowrests>';
                $outxml .= '<restdurations-random>';
                $restdurations = (isset($question->musictheory_restdurations_random) && is_array($question->musictheory_restdurations_random))
                        ? $question->musictheory_restdurations_random : array();
                foreach ($restdurations as $restduration) {
                    $outxml .= '<duration>' . (int) $restduration . '</duration>';
                }
                $outxml .= '</restdurations-random>';
                $outxml .= '<restprobability>' . (isset($question->musictheory_restprobability) ? (int) $question->musictheory_restprobability : 20) . '</restprobability>';
                $outxml .= '<tupletprobability>' . (isset($question->musictheory_tupletprobability) ? max(0, min(100, (int) $question->musictheory_tupletprobability)) : 20) . '</tupletprobability>';
                $outxml .= '<pitchlow>' . htmlspecialchars(isset($question->musictheory_pitchlow) ? $question->musictheory_pitchlow : 'C', ENT_XML1) . '</pitchlow>';
                $outxml .= '<pitchhigh>' . htmlspecialchars(isset($question->musictheory_pitchhigh) ? $question->musictheory_pitchhigh : 'g', ENT_XML1) . '</pitchhigh>';
                $outxml .= '<maxstep>' . (isset($question->musictheory_maxstep) ? (int) $question->musictheory_maxstep : 2) . '</maxstep>';
                $outxml .= '<accidentals-random>';
                $accidentals = (isset($question->musictheory_accidentals_random) && is_array($question->musictheory_accidentals_random))
                        ? $question->musictheory_accidentals_random : array();
                foreach ($accidentals as $accidental) {
                    if (preg_match('/^(random|[A-G][#b])$/', (string) $accidental)) {
                        $outxml .= '<accidental>' . $accidental . '</accidental>';
                    }
                }
                $outxml .= '</accidentals-random>';
                $outxml .= '<maxplaysexercise>' . (isset($question->musictheory_maxplays_exercise) ? (int) $question->musictheory_maxplays_exercise : 0) . '</maxplaysexercise>';
                $outxml .= '<maxplaysanswer>' . (isset($question->musictheory_maxplays_answer) ? (int) $question->musictheory_maxplays_answer : 0) . '</maxplaysanswer>';
                $outxml .= '<countin>' . (isset($question->musictheory_countin) ? (int) $question->musictheory_countin : 0) . '</countin>';
                $outxml .= '<click>' . ((isset($question->musictheory_click) && $question->musictheory_click == 1) ? 'true' : 'false') . '</click>';
                $outxml .= '<pianonames>' . ((!isset($question->musictheory_pianonames) || $question->musictheory_pianonames == 1) ? 'true' : 'false') . '</pianonames>';
                $outxml .= '<keysound>' . ((!isset($question->musictheory_keysound) || $question->musictheory_keysound == 1) ? 'true' : 'false') . '</keysound>';
                $outxml .= '<showlabels>' . ((isset($question->musictheory_showlabels) && $question->musictheory_showlabels == 1) ? 'true' : 'false') . '</showlabels>';
                $nnp = isset($question->musictheory_notenamepos) ? (string) $question->musictheory_notenamepos : 'none';
                $nns = isset($question->musictheory_notenamestyle) ? (string) $question->musictheory_notenamestyle : 'letters';
                $outxml .= '<notenamepos>' . (in_array($nnp, array('below', 'above'), true) ? $nnp : 'none') . '</notenamepos>';
                $outxml .= '<notenamestyle>' . (in_array($nns, array('fixed', 'movable'), true) ? $nns : 'letters') . '</notenamestyle>';
                $outxml .= '<usedonly>' . ((isset($question->musictheory_usedonly) && $question->musictheory_usedonly == 1) ? 'true' : 'false') . '</usedonly>';
                $outxml .= '<swing>' . (isset($question->musictheory_swing) ? (int) $question->musictheory_swing : 0) . '</swing>';
                $outxml .= '<beatgrouping>' . htmlspecialchars(isset($question->musictheory_beatgrouping) ? (string) $question->musictheory_beatgrouping : '', ENT_XML1) . '</beatgrouping>';
                $outxml .= '<measuresperline>' . (isset($question->musictheory_measuresperline) ? max(1, (int) $question->musictheory_measuresperline) : 4) . '</measuresperline>';
                $outxml .= '<firstbar>' . (isset($question->musictheory_firstbar) ? (int) $question->musictheory_firstbar : 1) . '</firstbar>';
                $outxml .= '<pickup>' . (isset($question->musictheory_pickup) ? max(0, (int) $question->musictheory_pickup) : 0) . '</pickup>';
                $outxml .= '<pickupend>' . ((!empty($question->musictheory_pickupend)) ? 'true' : 'false') . '</pickupend>';
                $outxml .= '<meterchanges>' . htmlspecialchars((isset($question->musictheory_meterchanges) && (!isset($question->musictheory_showmeter) || !empty($question->musictheory_showmeter))) ? (string) $question->musictheory_meterchanges : '', ENT_XML1) . '</meterchanges>';
                $outxml .= '<keychanges>' . htmlspecialchars((isset($question->musictheory_keychanges) && (!isset($question->musictheory_showkeychanges) || !empty($question->musictheory_showkeychanges))) ? (string) $question->musictheory_keychanges : '', ENT_XML1) . '</keychanges>';
                $outxml .= '<tempochanges>' . htmlspecialchars((isset($question->musictheory_tempochanges) && (!isset($question->musictheory_showtempochanges) || !empty($question->musictheory_showtempochanges))) ? (string) $question->musictheory_tempochanges : '', ENT_XML1) . '</tempochanges>';
                $outxml .= '<showtempomarks>' . ((!empty($question->musictheory_showtempomarks)) ? 'true' : 'false') . '</showtempomarks>';
                $outxml .= '<studenttempo>' . ((!empty($question->musictheory_studenttempo)) ? 'true' : 'false') . '</studenttempo>';
                $outxml .= '<tuplets>' . ((!empty($question->musictheory_tuplets)) ? 'true' : 'false') . '</tuplets>';
                $outxml .= '<tupletlist>' . htmlspecialchars(implode(',', qtype_music_solfege_helper::normalise_tuplets(isset($question->musictheory_tupletlist) ? $question->musictheory_tupletlist : array())), ENT_XML1) . '</tupletlist>';
                $outxml .= '<gaps>' . htmlspecialchars(isset($question->musictheory_gaps) ? (string) $question->musictheory_gaps : '', ENT_QUOTES | ENT_XML1) . '</gaps>';
                $outxml .= '<gapsplay>' . ((isset($question->musictheory_gapsplay) && (int) $question->musictheory_gapsplay === 0) ? 0 : 1) . '</gapsplay>';
                $outxml .= '<instruments>';
                foreach ((isset($question->musictheory_instruments) && is_array($question->musictheory_instruments)) ? $question->musictheory_instruments : array() as $instrument) {
                    if (preg_match('/^[a-z0-9_]+$/', (string) $instrument)) {
                        $outxml .= '<instrument>' . $instrument . '</instrument>';
                    }
                }
                $outxml .= '</instruments>';
                $outxml .= '<allowaccidentals>' . ((isset($question->musictheory_allowaccidentals) && $question->musictheory_allowaccidentals == 1) ? 'true' : 'false') . '</allowaccidentals>';
                $outxml .= '<accidentalprobability>' . (isset($question->musictheory_accidentalprobability) ? (int) $question->musictheory_accidentalprobability : 20) . '</accidentalprobability>';
                $outxml .= '<enharmonic>' . ((!isset($question->musictheory_enharmonic) || $question->musictheory_enharmonic == 1) ? 'true' : 'false') . '</enharmonic>';
                break;
        }

        if (qtype_music_solfege_helper::uses_entrysound($musicqtype)) {
            $outxml .= '<entrysound>' . ((isset($question->musictheory_entrysound) && $question->musictheory_entrysound == 1) ? 'true' : 'false') . '</entrysound>';
        }

        $outxml .= '</' . $musicqtype . '>';
        $outxml .= '</options>';

        return $outxml;
    }

    public function import_from_xml($data, $question, qformat_xml $format, $extra = null) {
        $questiontype = $data['@']['type'];
        if ($questiontype != $this->name()) {
            return false;
        }

        $extraquestionfields = $this->extra_question_fields();
        if (!is_array($extraquestionfields)) {
            return false;
        }

        // Omit table name.
        array_shift($extraquestionfields);
        $qo = $format->import_headers($data);
        $qo->qtype = $questiontype;

        foreach ($extraquestionfields as $field) {
            $qo->$field = $format->getpath($data, array('#', $field, 0, '#'), '');
        }

        $this->initialise_options_from_xml($qo);
        $this->initialise_random_options_from_xml($qo);

        return $qo;
    }

}
