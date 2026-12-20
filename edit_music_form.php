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

require_once(__DIR__ . '/question.php');

/**
 * Musictheory question editing form definition.
 *
 * @copyright  2013 Eric Brisson
 * @copyright  2026 Roy Huiskes (extensions: solfege, playback)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_music_edit_form extends question_edit_form {

    /** True bij de vraagsoort Playback en check (geen invoerknoppen voor de leerling). */
    private $mtplayback = false;
    private $mtplaybackmelody = false;

    /**
     * Standaardwaarden voor nieuwe solfègevragen (beoordelingsstrategie en aftellen). Dit gebeurt hier, na het
     * toepassen van opgeslagen en ingezonden waarden, omdat die anders elke standaardwaarde van de definitie
     * overschrijven (ook bij het wisselen van vraagsoort, waarbij de waarden van de vorige soort worden meegestuurd).
     */
    public function definition_after_data() {
        parent::definition_after_data();
        $mform = $this->_form;
        $type = optional_param('musictheory_musicqtype', '', PARAM_TEXT);
        if ($type === '' && isset($this->question->options->musictheory_musicqtype)) {
            $type = $this->question->options->musictheory_musicqtype;
        }
        if (strpos($type, 'solfege-') !== 0) {
            return;
        }
        $isnew = empty($this->question->id);

        if ($mform->elementExists('musictheory_gradingstrategy')) {
            $el = $mform->getElement('musictheory_gradingstrategy');
            $current = $el->getValue();
            $current = is_array($current) ? reset($current) : $current;
            $perbeat = 'qtype_music_strategy_solfege_perbeat';
            $valid = (strpos((string) $current, 'qtype_music_strategy_solfege_') === 0);
            $posted = optional_param('musictheory_gradingstrategy', '', PARAM_RAW);
            // Nieuwe vraag zonder bewuste solfègekeuze, of een strategie van een andere vraagsoort: deelpunten per tel.
            if (!$valid || ($isnew && strpos($posted, 'qtype_music_strategy_solfege_') !== 0)) {
                $el->setValue($perbeat);
            }
        }

        if ($isnew && $mform->elementExists('musictheory_countin') &&
                optional_param('musictheory_countin', -1, PARAM_INT) === -1) {
            require_once(__DIR__ . '/solfege/solfege_helper.php');
            $melodic = (strpos($type, 'solfege-melody') === 0 || $type === 'playback-melody');
            $mform->getElement('musictheory_countin')->setValue(2);   // standaard: aan, leerling kan het uitzetten
        }
        // Nieuwe vraag: begeleidende tik aan, en bij Playback opnemen via MIDI-keyboard als er een is, anders microfoon.
        if ($isnew && $mform->elementExists('musictheory_click') && optional_param('musictheory_click', -1, PARAM_INT) === -1) {
            $mform->getElement('musictheory_click')->setValue(1);
        }
        if ($isnew && $mform->elementExists('musictheory_pbsource') && optional_param('musictheory_pbsource', -1, PARAM_INT) === -1) {
            $mform->getElement('musictheory_pbsource')->setValue(2);
        }
        if ($isnew && $mform->elementExists('musictheory_pbclickmode') && optional_param('musictheory_pbclickmode', -1, PARAM_INT) === -1) {
            $mform->getElement('musictheory_pbclickmode')->setValue(2);
        }
    }

    protected function definition_inner($mform) {

        global $PAGE;

        $PAGE->requires->yui_module('moodle-qtype_music-musictheoryqtype',
                'M.qtype_music.musictheoryqtype.initEditForm');

        /*  Removes the required rule for the question text.
            This overrides the private variables _rules and _required in the PEAR
            Quickform library ([moodle]\lib\pear\HTML\QuickForm.php). It isn't ideal,
            but it is likely to require less plugin upgrades than overriding definition()
            in edit_question_form. */
        unset($mform->_rules['questiontext']);
        $mform->_required = array_diff($mform->_required, array('questiontext'));

        $mform->addElement('header', 'hdrquestionoptions', get_string('questionoptions', 'qtype_music'));

        $mform->setExpanded('hdrquestionoptions');

        if (!isset($this->question->options)) {
            $selectoptionsqtype = array(
                'solfege-rhythm' => get_string('qtype_solfege-rhythm', 'qtype_music'),
                'playback-rhythm' => get_string('qtype_playback-rhythm', 'qtype_music'),
                'playback-melody' => get_string('qtype_playback-melody', 'qtype_music'),
                'solfege-rhythm-random' => get_string('qtype_solfege-rhythm-random', 'qtype_music'),
                'solfege-melody' => get_string('qtype_solfege-melody', 'qtype_music'),
                'solfege-melody-random' => get_string('qtype_solfege-melody-random', 'qtype_music'),
                'solfege-poly' => get_string('qtype_solfege-poly', 'qtype_music'),
                'note-write'                       => get_string('qtype_note-write', 'qtype_music'),
                'note-write-random'                => get_string('qtype_note-write-random', 'qtype_music'),
                'note-identify'                    => get_string('qtype_note-identify', 'qtype_music'),
                'note-identify-random'             => get_string('qtype_note-identify-random', 'qtype_music'),
                'keyboard-input'                   => get_string('qtype_keyboard-input', 'qtype_music'),
                'keysignature-write'               => get_string('qtype_keysignature-write', 'qtype_music'),
                'keysignature-write-random'        => get_string('qtype_keysignature-write-random', 'qtype_music'),
                'keysignature-identify'            => get_string('qtype_keysignature-identify', 'qtype_music'),
                'keysignature-identify-random'     => get_string('qtype_keysignature-identify-random', 'qtype_music'),
                'interval-write'                   => get_string('qtype_interval-write', 'qtype_music'),
                'interval-write-random'            => get_string('qtype_interval-write-random', 'qtype_music'),
                'interval-identify'                => get_string('qtype_interval-identify', 'qtype_music'),
                'interval-identify-random'         => get_string('qtype_interval-identify-random', 'qtype_music'),
                'scale-write'                      => get_string('qtype_scale-write', 'qtype_music'),
                'scale-write-random'               => get_string('qtype_scale-write-random', 'qtype_music'),
                'scale-identify'                   => get_string('qtype_scale-identify', 'qtype_music'),
                'scale-identify-random'            => get_string('qtype_scale-identify-random', 'qtype_music'),
                'chordquality-write'               => get_string('qtype_chordquality-write', 'qtype_music'),
                'chordquality-write-random'        => get_string('qtype_chordquality-write-random', 'qtype_music'),
                'chordquality-identify'            => get_string('qtype_chordquality-identify', 'qtype_music'),
                'chordquality-identify-random'     => get_string('qtype_chordquality-identify-random', 'qtype_music'),
                'harmonicfunction-write'           => get_string('qtype_harmonicfunction-write', 'qtype_music'),
                'harmonicfunction-write-random'    => get_string('qtype_harmonicfunction-write-random', 'qtype_music'),
                'harmonicfunction-identify'        => get_string('qtype_harmonicfunction-identify', 'qtype_music'),
                'harmonicfunction-identify-random' => get_string('qtype_harmonicfunction-identify-random', 'qtype_music'),
            );

            $musicqtypeselect = $mform->createElement('select', 'musictheory_musicqtype', '', $selectoptionsqtype);

            $btnmusicqtype = 'musictheory_updatemusicqtype';
            $btnqtypestring = get_string('updatemusicqtype', 'qtype_music');
            $mform->registerNoSubmitButton($btnmusicqtype);
            $btnupdateqtype = $mform->createElement('submit', $btnmusicqtype, $btnqtypestring);

            // Vraagsoort in twee stappen kiezen: eerst het onderwerp, dan de variant. Het oorspronkelijke keuzemenu
            // blijft (verborgen) bestaan en houdt de echte waarde, dus opslaan en valideren veranderen niet.
            $cats = array('solfege' => array('solfege-rhythm' => 'mqvar_solfege_rhythm',
                                'solfege-rhythm-random' => 'mqvar_solfege_rhythm_random',
                                'solfege-melody' => 'mqvar_solfege_melody',
                                'solfege-melody-random' => 'mqvar_solfege_melody_random',
                                'solfege-poly' => 'mqvar_solfege_poly'),
                          'playback' => array('playback-rhythm' => 'mqvar_playback_rhythm',
                                'playback-melody' => 'mqvar_playback_melody'),
                          'note' => array(), 'piano' => array('keyboard-input' => 'mqcat_piano'),
                          'keysignature' => array(), 'interval' => array(), 'scale' => array(),
                          'chordquality' => array(), 'harmonicfunction' => array());
            $varkeys = array('write' => 'mqvar_write', 'write-random' => 'mqvar_write_random',
                             'identify' => 'mqvar_identify', 'identify-random' => 'mqvar_identify_random');
            foreach (array('note', 'keysignature', 'interval', 'scale', 'chordquality', 'harmonicfunction') as $c) {
                foreach ($varkeys as $v => $str) {
                    $cats[$c][$c . '-' . $v] = $str;
                }
            }
            $menu = array();
            foreach ($cats as $c => $vars) {
                $entry = array('label' => get_string('mqcat_' . $c, 'qtype_music'), 'vars' => array());
                foreach ($vars as $value => $str) {
                    $entry['vars'][] = array('value' => $value, 'label' => get_string($str, 'qtype_music'));
                }
                $menu[] = $entry;
            }
            $PAGE->requires->js_init_code("(function(menu) {
                var sel = document.getElementById('id_musictheory_musicqtype');
                var btn = document.getElementById('id_musictheory_updatemusicqtype');
                if (!sel || !sel.parentNode) { return; }
                var cat = document.createElement('select'), vr = document.createElement('select');
                cat.className = vr.className = 'custom-select';
                cat.id = 'id_musictheory_mqcat'; vr.id = 'id_musictheory_mqvar';
                vr.style.marginLeft = '0.5em';
                menu.forEach(function(c, i) {
                    var o = document.createElement('option'); o.value = i; o.textContent = c.label; cat.appendChild(o);
                });
                function fill(i, value) {
                    var vars = menu[i].vars;
                    vr.innerHTML = '';
                    vars.forEach(function(v) {
                        var o = document.createElement('option'); o.value = v.value; o.textContent = v.label; vr.appendChild(o);
                    });
                    vr.style.display = vars.length > 1 ? '' : 'none';
                    vr.value = value || vars[0].value;
                }
                function reload() {
                    sel.value = vr.value;
                    if (btn) { btn.click(); }
                }
                var cur = 0;
                menu.forEach(function(c, i) {
                    c.vars.forEach(function(v) { if (v.value === sel.value) { cur = i; } });
                });
                cat.value = cur;
                fill(cur, sel.value);
                cat.addEventListener('change', function() { fill(parseInt(cat.value, 10)); reload(); });
                vr.addEventListener('change', reload);
                sel.style.display = 'none';
                if (btn) { btn.style.display = 'none'; }
                sel.parentNode.insertBefore(cat, sel);
                sel.parentNode.insertBefore(vr, sel);
            })(" . json_encode($menu) . ");", true);

            $musicqtypearray = array();
            $musicqtypearray[] = & $musicqtypeselect;
            $musicqtypearray[] = & $btnupdateqtype;
            $typelabel = get_string('musicqtype', 'qtype_music');
            $mform->addGroup($musicqtypearray, 'musictheory_musicqtypeelementgroup', $typelabel, array(' '), false);
            $mform->addRule('musictheory_musicqtypeelementgroup', null, 'required', null, 'client');
        } else {
            // Disable the music question type option during an existing question edit, to avoid
            // existing question attempts behaving unexpectedly.
            $text = get_string('qtype_' . $this->question->options->musictheory_musicqtype, 'qtype_music');
            $label = get_string('musicqtype', 'qtype_music');
            $mform->addElement('static', 'staticelement_musicqtype', $label, $text);
            $musicqtype = $this->question->options->musictheory_musicqtype;
            $mform->addElement('hidden', 'musictheory_musicqtype', $musicqtype, 'qtype_music');
            $mform->setType('musictheory_musicqtype', PARAM_TEXT);
        }

        $currentmusicqtype = optional_param('musictheory_musicqtype', '', PARAM_TEXT);
        if ($currentmusicqtype == '') {
            if (isset($this->question->options->musictheory_musicqtype)) {
                $currentmusicqtype = $this->question->options->musictheory_musicqtype;
            } else {
                $currentmusicqtype = 'solfege-rhythm';
            }
        }

        $qu = null;
        if (!isset($this->options->question)) {
            $st = new qtype_music_strategy_all_or_nothing();
            $class = 'qtype_music_' . str_replace('-', '_', $currentmusicqtype);
            $qu = new $class($st);
        } else {
            $qu = $this->options->question;
        }
        $supportedgradingstrategies = $qu->get_supported_grading_strategies();
        $selectoptionsgradingstrategy = array();
        foreach ($supportedgradingstrategies as $strategyid) {
            $selectoptionsgradingstrategy[$strategyid] = get_string($strategyid, 'qtype_music');
        }

        $strlbl = get_string('musictheory_gradingstrategy', 'qtype_music');
        $mform->addElement('select', 'musictheory_gradingstrategy', $strlbl, $selectoptionsgradingstrategy);
        $mform->addRule('musictheory_gradingstrategy', null, 'required', null, 'client');
        // Solfège: standaard "deelpunten per tel" (geldt alleen voor nieuwe vragen).
        if (strpos($currentmusicqtype, 'solfege-') === 0 &&
                isset($selectoptionsgradingstrategy['qtype_music_strategy_solfege_perbeat'])) {
            $mform->setDefault('musictheory_gradingstrategy', 'qtype_music_strategy_solfege_perbeat');
            // Bij het wisselen van vraagsoort (formulier wordt opnieuw getoond) stuurt de browser de strategie van de
            // vorige vraagsoort mee; die staat niet in deze lijst en zou de standaardwaarde overschrijven.
            $posted = optional_param('musictheory_gradingstrategy', '', PARAM_RAW);
            if ($posted !== '' && !isset($selectoptionsgradingstrategy[$posted])) {
                // setConstant (niet setValue): moodleform past de ingezonden waarden daarna opnieuw toe.
                $mform->setConstant('musictheory_gradingstrategy', 'qtype_music_strategy_solfege_perbeat');
            }
        }
        // Playback en check: standaard "Beste poging telt" (geldt alleen voor nieuwe vragen).
        if (strpos($currentmusicqtype, 'playback-') === 0 &&
                isset($selectoptionsgradingstrategy['qtype_music_strategy_playback_best'])) {
            $mform->setDefault('musictheory_gradingstrategy', 'qtype_music_strategy_playback_best');
            $posted = optional_param('musictheory_gradingstrategy', '', PARAM_RAW);
            if ($posted !== '' && !isset($selectoptionsgradingstrategy[$posted])) {
                $mform->setConstant('musictheory_gradingstrategy', 'qtype_music_strategy_playback_best');
            }
        }
        if (count($selectoptionsgradingstrategy) > 1) {
            $helplbl = 'musictheory_gradingstrategy_' . $currentmusicqtype;
            if (strpos($helplbl, '-random')) {
                $helplbl = substr($helplbl, 0, strlen($helplbl) - 7);
            }
            $mform->addHelpButton('musictheory_gradingstrategy', $helplbl, 'qtype_music');
        } else {
            $mform->addHelpButton('musictheory_gradingstrategy', 'musictheory_gradingstrategy', 'qtype_music');
        }

        // Vraagsoort en beoordelingsstrategie bovenaan het formulier tonen (tussen categorie en vraagnaam).
        // Alleen de plek op het scherm verandert; de velden en hun namen blijven gelijk, dus opslaan werkt als voorheen.
        $PAGE->requires->js_init_code("(function() {
            var name = document.getElementById('fitem_id_name');
            if (!name || !name.parentNode) { return; }
            function row(ids) {
                var i, el;
                for (i = 0; i < ids.length; i++) {
                    el = document.getElementById(ids[i]);
                    if (el) { return (el.closest ? el.closest('.fitem') : null) || el; }
                }
                return null;
            }
            var rows = [
                row(['fgroup_id_musictheory_musicqtypeelementgroup', 'fitem_id_staticelement_musicqtype']),
                row(['fitem_id_musictheory_gradingstrategy', 'id_musictheory_gradingstrategy']),
                row(['fitem_id_musictheory_pbstrict', 'id_musictheory_pbstrict'])
            ];
            rows.forEach(function(r) {
                if (r && r !== name) { name.parentNode.insertBefore(r, name); }
            });
            // Playback en check: het notenvoorbeeld staat direct onder het metronoomveld.
            var ex = row(['fitem_id_musictheory_pbexamplemode', 'id_musictheory_pbexamplemode']);
            var tik = row(['fitem_id_musictheory_pbclickmode', 'id_musictheory_pbclickmode', 'fitem_id_musictheory_click', 'id_musictheory_click']);
            if (ex && tik && tik.parentNode) { tik.parentNode.insertBefore(ex, tik.nextSibling); }
        })();", true);

        switch ($currentmusicqtype) {
            case 'note-write':
                $this->add_note_write_options($mform);
                break;
            case 'note-identify':
                $this->add_note_identification_options($mform);
                break;
            case 'note-write-random':
            case 'note-identify-random':
                $this->add_note_write_random_options($mform);
                break;
            case 'keyboard-input':
                $this->add_keyboard_input_options($mform);
                break;
            case 'keysignature-write':
                $this->add_keysignature_write_options($mform);
                break;
            case 'keysignature-write-random':
            case 'keysignature-identify-random':
                $this->add_keysignature_write_identify_random_options($mform);
                break;
            case 'keysignature-identify':
                $this->add_keysignature_identify_options($mform);
                break;
            case 'interval-write':
                $this->add_interval_write_options($mform);
                break;
            case 'interval-write-random':
                $this->add_interval_write_random_options($mform);
                break;
            case 'interval-identify-random':
                $this->add_interval_identify_random_options($mform);
                break;
            case 'interval-identify':
                $this->add_interval_identify_options($mform);
                break;
            case 'scale-write':
                $this->add_scale_write_options($mform);
                break;
            case 'scale-write-random':
                $this->add_scale_write_random_options($mform);
                break;
            case 'scale-identify':
                $this->add_scale_id_options($mform);
                break;
            case 'scale-identify-random':
                $this->add_scale_id_random_options($mform);
                break;

            case 'chordquality-write':
                $this->add_chordquality_write_options($mform);
                break;
            case 'chordquality-identify':
                $this->add_chordquality_identify_options($mform);
                break;
            case 'chordquality-write-random':
            case 'chordquality-identify-random':
                $this->add_chordquality_write_identify_random_options($mform);
                break;
            case 'harmonicfunction-write':
                $this->add_harmonicfunction_write_options($mform);
                break;
            case 'harmonicfunction-write-random':
            case 'harmonicfunction-identify-random':
                $this->add_harmonicfunction_write_identify_random_options($mform);
                break;
            case 'harmonicfunction-identify':
                $this->add_harmonicfunction_identify_options($mform);
                break;
            case 'solfege-rhythm':
                $this->add_solfege_options($mform, false, false);
                break;
            case 'playback-rhythm':
                $this->mtplayback = true;
                $this->add_solfege_options($mform, false, false);
                $this->add_playback_options($mform);
                break;
            case 'playback-melody':
                $this->mtplayback = true;
                $this->mtplaybackmelody = true;
                $this->add_solfege_options($mform, true, false);
                $this->add_playback_options($mform);
                break;
            case 'solfege-rhythm-random':
                $this->add_solfege_options($mform, false, true);
                break;
            case 'solfege-melody':
                $this->add_solfege_options($mform, true, false);
                break;
            case 'solfege-melody-random':
                $this->add_solfege_options($mform, true, true);
                break;
            case 'solfege-poly':
                $this->add_poly_options($mform);
                break;
            default:
                $this->add_keysignature_write_options($mform);
                break;
        }

        if (qtype_music_solfege_helper::uses_entrysound($currentmusicqtype)) {
            $this->add_entrysound_option($mform);
        }

        $this->add_interactive_settings(true, true);
    }

    /**
     * Adds form options for the note writing subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_note_write_options($mform) {
        $this->add_clef_option($mform, 'musictheory_clef', false, 'clef', true);
        $this->add_includealterations_option($mform);
        $this->add_accidentals_random_option($mform, true);
        $this->add_considerregister_option($mform);
        $this->add_note_option($mform, 'givennote', get_string('notelbl', 'qtype_music'), true, true);
        $mform->disabledIf('musictheory_givennoteaccidental', 'musictheory_includealterations', 'notchecked');
        $mform->disabledIf('musictheory_givennoteregister', 'musictheory_considerregister', 'notchecked');
        $this->add_allowed_accidentals_script();
    }

    /**
     * Adds form options for the note identification subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_note_identification_options($mform) {
        $this->add_clef_option($mform, 'musictheory_clef', false, 'clef', true);
        $this->add_includealterations_option($mform);
        $this->add_accidentals_random_option($mform, true);
        $this->add_considerregister_option($mform);
        $this->add_note_option($mform, 'givennote', get_string('notelbl', 'qtype_music'), true, true);
        $mform->disabledIf('musictheory_givennoteaccidental', 'musictheory_includealterations', 'notchecked');
        $this->add_allowed_accidentals_script();
    }

    /**
     * Adds form options for the random note writing subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_note_write_random_options($mform) {
        $this->add_clef_option($mform, 'musictheory_clef_random', true, 'clef-random', true);
        $this->add_includealterations_option($mform);
        $this->add_accidentals_random_option($mform);
        $this->add_considerregister_option($mform);
    }

    /**
     * Bij vaste noot-vragen: in de keuzelijst van de voortekens bij "Noot" blijven alleen de aangevinkte voortekens
     * (en het herstellingsteken) kiesbaar.
     */
    private function add_allowed_accidentals_script() {
        global $PAGE;
        $PAGE->requires->js_init_code("(function() {
            var sel = document.querySelector('[name=\"musictheory_givennoteaccidental\"]');
            var boxes = {'#': 'sharp', 'b': 'b', 'x': 'x', 'bb': 'bb'};
            if (!sel) { return; }
            function box(code) { return document.querySelector('input[type=\"checkbox\"][name=\"musictheory_accidental_' + boxes[code] + '\"]'); }
            function apply() {
                var i, o, b;
                for (i = 0; i < sel.options.length; i++) {
                    o = sel.options[i];
                    if (!boxes[o.value]) { continue; }
                    b = box(o.value);
                    o.disabled = !!b && !b.checked;
                    o.hidden = o.disabled;
                }
                if (sel.options[sel.selectedIndex] && sel.options[sel.selectedIndex].disabled) { sel.value = 'n'; }
            }
            Object.keys(boxes).forEach(function(c) {
                var b = box(c);
                if (b) { b.addEventListener('change', apply); }
            });
            apply();
        })();", true);
    }

    /**
     * Checkbox: show the sound bar (play the tone while entering, instrument, volume) to the student.
     *
     * @param object $mform The form being built.
     */
    private function add_entrysound_option($mform) {
        $mform->addElement('advcheckbox', 'musictheory_entrysound', get_string('entrysound', 'qtype_music'),
                get_string('entrysound_desc', 'qtype_music'));
        $mform->setDefault('musictheory_entrysound', 0);
    }

    /**
     * Adds four separate checkboxes (double flat, flat, sharp, double sharp) to
     * the form, indicating which accidentals may be picked at random in a random
     * note question. Only active when "Include alterations" is ticked.
     *
     * @param object $mform The form being built.
     */
    private function add_accidentals_random_option($mform, $fixed = false) {
        $accidentals = array(
            'bb'    => 'accname_bb',
            'b'     => 'accname_b',
            'sharp' => 'accname_sharp',
            'x'     => 'accname_x'
        );
        $elements = array();
        foreach ($accidentals as $key => $stringkey) {
            $elements[] = $mform->createElement('advcheckbox', 'musictheory_accidental_' . $key, '',
                    get_string($stringkey, 'qtype_music'));
            $mform->setDefault('musictheory_accidental_' . $key, 1);
        }
        $key = $fixed ? 'accidentals-allowed' : 'accidentals-random';
        $lbl = get_string($key, 'qtype_music');
        $mform->addGroup($elements, 'musictheory_accidentals_random_group', $lbl, array(' &nbsp; '), false);
        $mform->addHelpButton('musictheory_accidentals_random_group', $key, 'qtype_music');
        $mform->hideIf('musictheory_accidentals_random_group', 'musictheory_includealterations', 'notchecked');
    }

    /**
     * Adds form options for the keyboard input subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_keyboard_input_options($mform) {
        $lbl = get_string('includestaticnote', 'qtype_music');
        $mform->addElement('advcheckbox', 'musictheory_includestaticnote', $lbl);
        $mform->addRule('musictheory_includestaticnote', null, 'required', null, 'client');
        $this->add_note_option($mform, 'staticnote', get_string('givennoteelementgroup', 'qtype_music'), false, true, true,
                                                                array(0, 8));
        $mform->disabledIf('musictheory_staticnoteelementgroup', 'musictheory_includestaticnote', 'notchecked');

        $this->add_considerregister_option($mform);
        $this->add_note_option($mform, 'givennote', get_string('answerlbl', 'qtype_music'), true, true, true, array(0, 8));
        $mform->disabledIf('musictheory_givennoteregister', 'musictheory_considerregister', 'notchecked');
    }

    /**
     * Adds form options for the key signature writing subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_keysignature_write_options($mform) {
        $this->add_clef_option($mform, 'musictheory_clef', false, 'clef');
        $this->add_key_option($mform, false);
    }

    /**
     * Adds form options for the random key signature writing subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_keysignature_write_identify_random_options($mform) {
        $this->add_clef_option($mform, 'musictheory_clef_random', true, 'clef-random');
        $this->add_mode_option($mform, 'musictheory_mode_random', true, 'mode-random');
    }

    /**
     * Adds form options for the key signature identification subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_keysignature_identify_options($mform) {
        $this->add_clef_option($mform, 'musictheory_clef', false, 'clef');
        $this->add_key_option($mform, true);
    }

    /**
     * Adds form options for the interval writing subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_interval_write_options($mform) {
        $this->add_clef_option($mform, 'musictheory_clef', false, 'clef');
        $this->add_direction_option($mform, 'musictheory_direction', false, 'direction');
        $this->add_note_option($mform, 'givennote', get_string('givennoteelementgroup', 'qtype_music'), true, true);
        $questionfields = array(
            'size'    => 'musictheory_size',
            'quality' => 'musictheory_quality'
        );
        $labelkey = 'musictheory_intervalelementgroup';
        $this->add_quality_size_option($mform, $questionfields, false, $labelkey);
    }

    /**
     * Adds form options for the random interval writing subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_interval_write_random_options($mform) {
        $this->add_clef_option($mform, 'musictheory_clef_random', true, 'clef-random');
        $this->add_direction_option($mform, 'musictheory_direction_random', true, 'direction');
        $questionfields = array(
            'size'    => 'musictheory_size_random',
            'quality' => 'musictheory_quality_random'
        );
        $labelkey = 'musictheory_intervalelementgroup_random';
        $this->add_quality_size_option($mform, $questionfields, true, $labelkey);
    }

    /**
     * Adds form options for the interval identification subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_interval_identify_options($mform) {
        $this->add_clef_option($mform, 'musictheory_clef', false, 'clef');
        $this->add_direction_option($mform, 'musictheory_direction', false, 'direction');
        $this->add_note_option($mform, 'givennote', get_string('givennoteelementgroup', 'qtype_music'), true, true);
        $questionfields = array(
            'size'    => 'musictheory_size',
            'quality' => 'musictheory_quality'
        );
        $labelkey = 'musictheory_intervalelementgroup';
        $this->add_quality_size_option($mform, $questionfields, false, $labelkey);
    }

    /**
     * Adds form options for the random interval identification subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_interval_identify_random_options($mform) {
        $this->add_clef_option($mform, 'musictheory_clef_random', true, 'clef-random');
        $questionfields = array(
            'size'    => 'musictheory_size_random',
            'quality' => 'musictheory_quality_random'
        );
        $labelkey = 'musictheory_intervalelementgroup_random';
        $this->add_quality_size_option($mform, $questionfields, true, $labelkey);
    }

    /**
     * Adds form options for the scale writing subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_scale_write_options($mform) {
        $this->add_clef_option($mform, 'musictheory_clef', false, 'clef');
        $this->add_note_option($mform, 'givennote', get_string('tonic', 'qtype_music'), true, false);
        $this->add_includekeysignature_option($mform);
        $this->add_scaletype_option($mform, 'musictheory_scaletype', false, 'scaletype');
    }

    /**
     * Adds form options for the random scale writing subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_scale_write_random_options($mform) {
        $this->add_includekeysignature_option($mform);
        $this->add_clef_option($mform, 'musictheory_clef_random', true, 'clef-random');
        $this->add_scaletype_option($mform, 'musictheory_scaletype_random', true, 'scaletype-random');
    }

    /**
     * Adds form options for the scale identification subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_scale_id_options($mform) {
        $this->add_scale_write_options($mform);
        $this->add_scaletype_option($mform, 'musictheory_possiblescalesinresponse', true, 'possiblescalesinresponse');
    }

    /**
     * Adds form options for the scale identification subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_scale_id_random_options($mform) {
        $this->add_scale_write_random_options($mform);
        $this->add_scaletype_option($mform, 'musictheory_possiblescalesinresponse', true, 'possiblescalesinresponse');
    }

    /**
     * Adds form options for the chord quality writing subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_chordquality_write_options($mform) {
        $this->add_clef_option($mform, 'musictheory_clef', false, 'clef');
        $this->add_note_option($mform, 'givennote', get_string('chordroot', 'qtype_music'), true, false, false);
        $this->add_chordquality_option($mform, 'musictheory_chordquality', false, 'chordquality');
    }

    /**
     * Adds form options for the chord quality identification subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_chordquality_identify_options($mform) {
        $this->add_clef_option($mform, 'musictheory_clef', false, 'clef');
        $this->add_note_option($mform, 'givennote', get_string('chordroot', 'qtype_music'), true, false, true);
        $this->add_chordquality_option($mform, 'musictheory_chordquality', false, 'chordquality');
    }

    /**
     * Adds form options for the random chord quality writing subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_chordquality_write_identify_random_options($mform) {
        $this->add_clef_option($mform, 'musictheory_clef_random', true, 'clef-random');
        $this->add_chordquality_option($mform, 'musictheory_chordquality_random', true, 'chordquality-random');
    }

    /**
     * Adds form options for the harmonic function writing subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_harmonicfunction_write_options($mform) {
        $this->add_clef_option($mform, 'musictheory_clef', false, 'clef');
        $this->add_key_option($mform, true);
        $this->add_includekeysignature_option($mform);
        $this->add_harmonicfunction_option($mform, get_string('lbl_harmonicfunction', 'qtype_music'));
    }

    /**
     * Adds form options for the random harmonic function writing/ID subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_harmonicfunction_write_identify_random_options($mform) {
        $this->add_clef_option($mform, 'musictheory_clef_random', true, 'clef-random');
        $this->add_mode_option($mform, 'musictheory_mode_random', true, 'mode-random');
        $this->add_includekeysignature_option($mform);
        $this->add_harmonicfunctiontype_option($mform, 'musictheory_harmonicfunctiontype_random', true,
                                               'harmonicfunctiontype-random');
    }

    /**
     * Adds form options for the harmonic function identification subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_harmonicfunction_identify_options($mform) {
        $this->add_harmonicfunction_write_options($mform);
        $this->add_harmonicfunctiontype_option($mform, 'musictheory_hfidentifyresponsetypes', true, 'hfidentifyresponsetypes');
    }

    /**
     * Adds a checkbox to the form indicating whether the register should
     * be taken into account in a note question.
     *
     * @param object $mform The form being built.
     */
    private function add_considerregister_option($mform) {
        $lbl = get_string('considerregister', 'qtype_music');
        $mform->addElement('advcheckbox', 'musictheory_considerregister', $lbl);
        $mform->addHelpButton('musictheory_considerregister', 'considerregister', 'qtype_music');
        $mform->addRule('musictheory_considerregister', null, 'required', null, 'client');
    }

    /**
     * Adds a checkbox to the form indicating whether the note alterations should
     * be taken into account in a note question.
     *
     * @param object $mform The form being built.
     */
    private function add_includealterations_option($mform) {
        $lbl = get_string('includealterations', 'qtype_music');
        $mform->addElement('advcheckbox', 'musictheory_includealterations', $lbl);
        $mform->addHelpButton('musictheory_includealterations', 'includealterations', 'qtype_music');
        $mform->addRule('musictheory_includealterations', null, 'required', null, 'client');
    }

    /**
     * Adds a clef option to the form.
     *
     * @param object $mform The form being built.
     * @param string $questionfield The field name for clef in the question
     * object.
     * @param boolean $multiselect Indicates whether a multiselect element should
     * be added.
     * @param string $labelkey The key to use for the option label.
     * @param boolean $includegrandstaff Indicates whether a grand staff option
     * should be included in the list of clef options.
     */
    private function add_clef_option($mform, $questionfield, $multiselect, $labelkey, $includegrandstaff = false) {

        $selectoptionsclef = array(
            'treble' => get_string('treble', 'qtype_music'),
            'bass'   => get_string('bass', 'qtype_music'),
            'alto'   => get_string('alto', 'qtype_music'),
            'tenor'  => get_string('tenor', 'qtype_music'),
        );
        if ($includegrandstaff) {
            $selectoptionsclef['grandstaff'] = get_string('grandstaff', 'qtype_music');
            $optionsize = 5;
        } else {
            $optionsize = 4;
        }

        if ($multiselect) {
            $selectattr = array('multiple' => 'multiple', 'size' => $optionsize);
        } else {
            $selectattr = array();
        }
        $lbl = get_string($labelkey, 'qtype_music');
        $mform->addElement('select', $questionfield, $lbl, $selectoptionsclef, $selectattr);
        $mform->addRule($questionfield, null, 'required', null, 'client');
    }

    /**
     * Adds a key option the form.
     *
     * @param object $mform The form being built.
     * @param boolean $includeemptykeysignatures Indicates whether the options
     * should include keys that have empty key signatures.
     */
    private function add_key_option($mform, $includeemptykeysignatures) {

        if ($includeemptykeysignatures) {
            $selectoptionskey = array(
                'CnM' => get_string('cnmajor', 'qtype_music'),
            );
        } else {
            $selectoptionskey = array();
        }

        $selectoptionskey += array(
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

        if ($includeemptykeysignatures) {
            $selectoptionskey += array(
                'Anm' => get_string('anminor', 'qtype_music'),
            );
        }

        $selectoptionskey += array(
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
            'Abm' => get_string('abminor', 'qtype_music'),
        );

        $lbl = get_string('keymode', 'qtype_music');
        $mform->addElement('select', 'musictheory_keymode', $lbl, $selectoptionskey);
        $mform->addRule('musictheory_keymode', null, 'required', null, 'client');
    }

    /**
     * Adds a mode option to the form.
     *
     * @param object $mform The form being built.
     * @param string $questionfield The field name for mode in the question
     * object.
     * @param boolean $multiselect Indicates whether a multiselect element should
     * be added.
     * @param string $labelkey The key to use for the option label.
     */
    private function add_mode_option($mform, $questionfield, $multiselect, $labelkey) {

        $selectoptionsclef = array(
            'M' => get_string('major', 'qtype_music'),
            'm' => get_string('minor', 'qtype_music'),
        );

        if ($multiselect) {
            $selectattr = array('multiple' => 'multiple', 'size' => 2);
        } else {
            $selectattr = array();
        }

        $lbl = get_string($labelkey, 'qtype_music');
        $mform->addElement('select', $questionfield, $lbl, $selectoptionsclef, $selectattr);
        $mform->addRule($questionfield, null, 'required', null, 'client');
    }

    /**
     * Adds a checkbox to the form indicating whether the key signature
     * should be displayed.
     *
     * @param object $mform The form being built.
     */
    private function add_includekeysignature_option($mform) {
        $lbl = get_string('displaykeysignature', 'qtype_music');
        $mform->addElement('advcheckbox', 'musictheory_displaykeysignature', $lbl);
        $mform->addRule('musictheory_displaykeysignature', null, 'required', null, 'client');
    }

    /**
     * Adds a direction option (i.e. above or below a given note).
     *
     * @param object $mform The form being built.
     * @param string $questionfield The field name for direction in the question
     * object.
     * @param boolean $multiselect Indicates whether a multiselect element should
     * be added.
     * @param string $labelkey The key to use for the option label.
     */
    private function add_direction_option($mform, $questionfield, $multiselect, $labelkey) {
        $selectoptionsdirection = array(
            'above' => get_string('dirasc', 'qtype_music'),
            'below' => get_string('dirdesc', 'qtype_music')
        );

        if ($multiselect) {
            $selectattr = array('multiple' => 'multiple', 'size' => 2);
        } else {
            $selectattr = array();
        }

        $lbl = get_string($labelkey, 'qtype_music');
        $mform->addElement('select', $questionfield, $lbl, $selectoptionsdirection, $selectattr);
        $mform->addRule($questionfield, null, 'required', null, 'client');
    }

    /**
     * Adds a give note option to the form.
     *
     * @param object $mform The form being built.
     * @param string $label The string ti display as option label.
     * @param boolean $includedoubleaccidentals Indicates whether the accidental
     * portion should include double-sharps and double-flats.
     * @param boolean $includeregister Indicates whether the note option
     * should include the register.
     * @param array $reglimits Provides the register boundaries (lowest, highest)
     * that should be displayed in the register portion.
     */
    private function add_note_option($mform, $elemname, $label, $required, $includedoubleaccidentals, $includeregister = true,
                                     $reglimits = array(2, 6)) {
        $selectoptionsletter = array(
            'B' => get_string('noteb', 'qtype_music'),
            'A' => get_string('notea', 'qtype_music'),
            'G' => get_string('noteg', 'qtype_music'),
            'F' => get_string('notef', 'qtype_music'),
            'E' => get_string('notee', 'qtype_music'),
            'D' => get_string('noted', 'qtype_music'),
            'C' => get_string('notec', 'qtype_music'),
        );

        $givennoteletter = $mform->createElement('select', 'musictheory_' . $elemname . 'letter', '', $selectoptionsletter);
        $mform->setDefault('musictheory_' . $elemname . 'letter', 'C');

        $selectoptionsaccidental = array(
            'n' => '&#9838;',
            '#' => '&#9839;',
            'b' => '&#9837;',
        );

        if ($includedoubleaccidentals) {
            $selectoptionsaccidental += array('x'  => 'x',
                'bb' => '&#9837;&#9837;',
            );
        }

        $givennoteaccidental = $mform->createElement('select', 'musictheory_' . $elemname . 'accidental', '',
                                                     $selectoptionsaccidental);

        $givennotearray = array();
        $givennotearray [] = & $givennoteletter;
        $givennotearray[] = & $givennoteaccidental;
        if ($includeregister) {
            for ($i = $reglimits[0]; $i <= $reglimits[1]; $i++) {
                $selectoptionsregister[$i] = $i;
            }
            $givennoteregister = $mform->createElement('select', 'musictheory_' . $elemname . 'register', '',
                    $selectoptionsregister);
            $givennotearray[] = & $givennoteregister;
        }

        $mform->addGroup($givennotearray, 'musictheory_' . $elemname . 'elementgroup', $label, array(' '), false);
        if ($required) {
            $mform->addRule('musictheory_' . $elemname . 'elementgroup', null, 'required', null, 'client');
        }
    }

    /**
     * Adds an interval quality and size option to the form.
     *
     * @param object $mform The form being built.
     * @param array $questionfields The field names for quality and size in the
     * question object.
     * @param boolean $multiselect Indicates whether a multiselect element should
     * be added.
     * @param string $labelkey The key to use for the option label.
     */
    private function add_quality_size_option($mform, $questionfields, $multiselect, $labelkey) {
        $selectoptionsquality = array(
            'D' => get_string('intervalq_dim', 'qtype_music'),
            'm' => get_string('intervalq_min', 'qtype_music'),
            'M' => get_string('intervalq_maj', 'qtype_music'),
            'P' => get_string('intervalq_per', 'qtype_music'),
            'A' => get_string('intervalq_aug', 'qtype_music')
        );

        if ($multiselect) {
            $qualselectattr = array('multiple' => 'multiple', 'size' => 5);
        } else {
            $qualselectattr = array();
        }

        $selectoptionssize = array(
            '2'  => get_string('size2', 'qtype_music'),
            '3'  => get_string('size3', 'qtype_music'),
            '4'  => get_string('size4', 'qtype_music'),
            '5'  => get_string('size5', 'qtype_music'),
            '6'  => get_string('size6', 'qtype_music'),
            '7'  => get_string('size7', 'qtype_music'),
            '8'  => get_string('size8', 'qtype_music'),
            '9'  => get_string('size9', 'qtype_music'),
            '10' => get_string('size10', 'qtype_music'),
            '11' => get_string('size11', 'qtype_music'),
            '12' => get_string('size12', 'qtype_music'),
            '13' => get_string('size13', 'qtype_music'),
        );

        if ($multiselect) {
            $sizeselectattr = array('multiple' => 'multiple', 'size' => 12);
        } else {
            $sizeselectattr = array();
        }

        if (strpos($questionfields['size'], 'random') === false) {
            $elemquality = $mform->createElement('select', $questionfields['quality'], '', $selectoptionsquality, $qualselectattr);
            $elemsize = $mform->createElement('select', $questionfields['size'], '', $selectoptionssize, $sizeselectattr);
            $intervalarray = array();
            $intervalarray[] = & $elemquality;
            $intervalarray[] = & $elemsize;
            $mform->addGroup($intervalarray, $labelkey, get_string($labelkey, 'qtype_music'), array(' '), false);
            $mform->addRule($labelkey, null, 'required', null, 'client');
        } else {
            $lblq = get_string('quality-random', 'qtype_music');
            $elemquality = $mform->createElement('select', $questionfields['quality'], $lblq, $selectoptionsquality,
                    $qualselectattr);
            $lbls = get_string('size-random', 'qtype_music');
            $elemsize = $mform->createElement('select', $questionfields['size'], $lbls, $selectoptionssize, $sizeselectattr);
            $mform->addElement($elemquality);
            $mform->addRule($questionfields['quality'], null, 'required', null, 'client');
            $mform->addElement($elemsize);
            $mform->addRule($questionfields['size'], null, 'required', null, 'client');
        }
    }

    /**
     * Adds a scale type option to the form
     *
     * @param object $mform The form being built.
     * @param string $questionfield The field name for scale type in the question
     * object.
     * @param boolean $multiselect Indicates whether a multiselect element should
     * be added.
     * @param string $labelkey The key to use for the option label.
     */
    private function add_scaletype_option($mform, $questionfield, $multiselect, $labelkey) {
        $selectoptionsscaletype = array(
            'major'    => get_string('scaletype_major', 'qtype_music'),
            'natural'  => get_string('scaletype_natural', 'qtype_music'),
            'harmonic' => get_string('scaletype_harmonic', 'qtype_music'),
            'melodic'  => get_string('scaletype_melodic', 'qtype_music'),
        );

        if ($multiselect) {
            $selectattr = array('multiple'
                => 'multiple', 'size'     => 4);
        } else {
            $selectattr = array();
        }

        $lbl = get_string($labelkey, 'qtype_music');
        $mform->addElement('select', $questionfield, $lbl, $selectoptionsscaletype, $selectattr);
        $mform->addRule($questionfield, null, 'required', null, 'client');
    }

    /**
     * Adds a chord quality option to the form
     *
     * @param object $mform The form being built.
     * @param string $questionfield The field name for chord quality type in the question
     * object.
     * @param boolean $multiselect Indicates whether a multiselect element should
     * be added.
     * @param string $labelkey The key to use for the option label.
     */
    private function add_chordquality_option($mform, $questionfield, $multiselect, $labelkey) {
        $selectoptionsquality = array(
            'major'      => get_string('major', 'qtype_music'),
            'minor'      => get_string('minor', 'qtype_music'),
            'augmented'  => get_string('augmented', 'qtype_music'),
            'diminished' => get_string('diminished', 'qtype_music'),
        );

        if ($multiselect) {
            $selectattr = array('multiple'
                => 'multiple', 'size'     => 4);
        } else {
            $selectattr = array();
        }

        $lbl = get_string($labelkey, 'qtype_music');
        $mform->addElement('select', $questionfield, $lbl, $selectoptionsquality, $selectattr);
        $mform->addRule($questionfield, null, 'required', null, 'client');
    }

    /**
     * Adds a harmonicfunction option to the form.
     *
     * @param object $mform The form being built.
     * @param string $label The string to display as option label.
     */
    private function add_harmonicfunction_option($mform, $label) {
        $selectoptionshfprimary = array(
            'I'     => 'I',
            'i'     => 'i',
            'ii'    => 'ii',
            'iio'   => 'iio',
            'ii-o'  => 'ii&#248;',
            'N'     => 'N',
            'iii'   => 'iii',
            'III'   => 'III',
            'III+'  => 'III+',
            'IV'    => 'IV',
            'iv'    => 'iv',
            'V'     => 'V',
            'v'     => 'v',
            'vi'    => 'vi',
            'VI'    => 'VI',
            'vio'   => 'vio',
            'vi-o'  => 'vi&#248;',
            'viio'  => 'viio',
            'vii-o' => 'vii&#248;',
            'VII'   => 'VII',
            'Gr'    => get_string('aug6thgr', 'qtype_music'),
            'Fr'    => get_string('aug6thfr', 'qtype_music'),
            'It'    => get_string('aug6thit', 'qtype_music'),
        );

        $hfprimary = $mform->createElement('select', 'musictheory_hfprimary', '', $selectoptionshfprimary);

        $selectoptionshfinvext = array(
            'r'  => get_string('rootposition', 'qtype_music'),
            '6'  => '6',
            '64' => '6/4',
            '7'  => '7',
            '65' => '6/5',
            '43' => '4/3',
            '42' => '4/2',
            '9'  => '9',
            '11' => '11',
            '13' => '13',
        );

        $hfinvext = $mform->createElement('select', 'musictheory_hfinvext', '', $selectoptionshfinvext);

        $selectoptionshfsecondary = array(
            'none' => get_string('nosectonic', 'qtype_music'),
            '/ii'  => '/ii',
            '/iii' => '/iii',
            '/III' => '/III',
            '/IV'  => '/IV',
            '/iv'  => '/iv',
            '/V'   => '/V',
            '/VI'  => '/VI',
            '/vi'  => '/vi',
            '/VII' => '/VII'
        );
        $hfsecondary = $mform->createElement('select', 'musictheory_hfsecondary', '', $selectoptionshfsecondary);
        $hfarray = array();
        $hfarray [] = & $hfprimary;
        $hfarray[] = & $hfinvext;
        $hfarray[] = & $hfsecondary;
        $mform->addGroup($hfarray, 'musictheory_hfelementgroup', $label, array(' '), false);
        $mform->addRule('musictheory_hfelementgroup', null, 'required', null, 'client');
    }

    /**
     * Adds a harmonic function type option to the form
     *
     * @param object $mform The form being built.
     * @param string $questionfield The field name for harmonic function type in the
     * question object.
     * @param boolean $multiselect Indicates whether a multiselect element should
     * be added.
     * @param string $labelkey The key to use for the option label.
     */
    private function add_harmonicfunctiontype_option($mform, $questionfield, $multiselect, $labelkey) {
        $selectoptionsscaletype = array(
            'diatonictriad'          => get_string('hftype_diatonictriad', 'qtype_music'),
            'dom7th'                 => get_string('hftype_dom7th', 'qtype_music'),
            'nondom7th'              => get_string('hftype_nondom7th', 'qtype_music'),
            'leadingtone7thhalfdim'  => get_string('hftype_leadingtone7thhalfdim', 'qtype_music'),
            'leadingtone7thfullydim' => get_string('hftype_leadingtone7thfullydim', 'qtype_music'),
            'secdomtriad'            => get_string('hftype_secdomtriad', 'qtype_music'),
            'secdom7th'              => get_string('hftype_secdom7th', 'qtype_music'),
            'secnondomtriad'         => get_string('hftype_secnondomtriad', 'qtype_music'),
            'secnondom7th'           => get_string('hftype_secnondom7th', 'qtype_music'),
            'seclttriad'             => get_string('hftype_seclttriad', 'qtype_music'),
            'seclthalfdim'           => get_string('hftype_seclthalfdim', 'qtype_music'),
            'secltfullydim'          => get_string('hftype_secltfullydim', 'qtype_music'),
            'neapolitan'             => get_string('hftype_neapolitan', 'qtype_music'),
            'aug6th'                 => get_string('hftype_aug6th', 'qtype_music'),
            'extendeddom'            => get_string('hftype_extendeddom', 'qtype_music')
        );

        if ($multiselect) {
            $selectattr = array('multiple'
                => 'multiple', 'size'     => 15);
        } else {
            $selectattr = array();
        }

        $lbl = get_string($labelkey, 'qtype_music');
        $mform->addElement('select', $questionfield, $lbl, $selectoptionsscaletype, $selectattr);
        $mform->addRule($questionfield, null, 'required', null, 'client');
    }

    /**
     * Adds the options for the solfege subtypes (rhythm/melody, fixed/random).
     *
     * @param object $mform the form being built.
     * @param bool $melodic true for melody questions, false for rhythm questions.
     * @param bool $random true for random questions, false for fixed questions.
     */
    /** Extra opties van "Playback en check". */
    private function add_playback_options($mform) {
        require_once(dirname(__FILE__) . '/solfege/solfege_helper.php');
        require_once(dirname(__FILE__) . '/solfege/playback_helper.php');
        $lv = array();
        $lvvals = qtype_music_playback_helper::level_values();
        foreach (array('strict', 'normal', 'loose') as $m) {
            $lv[$m] = get_string('playback_strict_' . $m, 'qtype_music') . ' (' . $lvvals[$m]['min'] . '-' . $lvvals[$m]['max'] . ' ms)';
        }
        $mform->addElement('select', 'musictheory_pbstrict', get_string('playback_strict', 'qtype_music'), $lv);
        $mform->setDefault('musictheory_pbstrict', 'normal');
        $mform->addHelpButton('musictheory_pbstrict', 'playback_strict', 'qtype_music');
        if ($this->mtplaybackmelody) {
            // Melodie: hoe nauwkeurig de toonhoogte moet zijn en of het octaaf meetelt.
            $pl = array();
            foreach (array('strict', 'normal', 'loose') as $m) {
                $pl[$m] = get_string('playback_pitchprec_' . $m, 'qtype_music', $lvvals[$m]['cents']);
            }
            $mform->addElement('select', 'musictheory_pbpitchprec', get_string('playback_pitchprec', 'qtype_music'), $pl);
            $mform->setDefault('musictheory_pbpitchprec', 'normal');
            $mform->addHelpButton('musictheory_pbpitchprec', 'playback_pitchprec', 'qtype_music');
            $mform->addElement('select', 'musictheory_pboctave', get_string('playback_octave', 'qtype_music'),
                    array(1 => get_string('playback_octave_free', 'qtype_music'), 0 => get_string('playback_octave_counts', 'qtype_music')));
            $mform->setDefault('musictheory_pboctave', 1);
            $mform->addHelpButton('musictheory_pboctave', 'playback_octave', 'qtype_music');
        }
        $mform->addElement('select', 'musictheory_pbsource', get_string('playback_src', 'qtype_music'),
                array(0 => get_string('playback_src_mic', 'qtype_music'), 1 => get_string('playback_src_midi', 'qtype_music'),
                      2 => get_string('playback_src_choose', 'qtype_music')));
        $mform->setDefault('musictheory_pbsource', 2);   // standaard: MIDI-keyboard als er een is aangesloten, anders microfoon
        $mform->addHelpButton('musictheory_pbsource', 'playback_src', 'qtype_music');
        $mform->addElement('select', 'musictheory_pbexamplemode', get_string('playback_example', 'qtype_music'),
                qtype_music_solfege_helper::countin_options());
        $mform->setDefault('musictheory_pbexamplemode', 2);
        $mform->addHelpButton('musictheory_pbexamplemode', 'playback_example', 'qtype_music');
        $mform->addElement('advcheckbox', 'musictheory_pbsave', get_string('playback_save', 'qtype_music'));
        $mform->setDefault('musictheory_pbsave', 0);
        $mform->addHelpButton('musictheory_pbsave', 'playback_save', 'qtype_music');
        $att = array(0 => get_string('playback_maxattempts_unlimited', 'qtype_music'));
        for ($i = 1; $i <= 10; $i++) {
            $att[$i] = $i;
        }
        $mform->addElement('select', 'musictheory_pbmaxattempts', get_string('playback_maxattempts', 'qtype_music'), $att);
        $mform->setDefault('musictheory_pbmaxattempts', 0);
        $mform->addHelpButton('musictheory_pbmaxattempts', 'playback_maxattempts', 'qtype_music');
        // Zet je het bewaren van opnames aan, dan wordt het maximum aantal pogingen vanzelf 4 (als het nog onbeperkt stond).
        global $PAGE;
        $PAGE->requires->js_init_code("(function() {
            var save = document.getElementById('id_musictheory_pbsave'), max = document.getElementById('id_musictheory_pbmaxattempts');
            if (!save || !max) { return; }
            var auto = false;
            save.addEventListener('change', function() {
                if (save.checked && max.value === '0') { max.value = '4'; auto = true; }
                else if (!save.checked && auto && max.value === '4') { max.value = '0'; auto = false; }
            });
            max.addEventListener('change', function() { auto = false; });
        })();", true);
    }

    /**
     * Meerstemmig (vast): maat, tempo, afspelen, sleutel per stem en de ABC-tekst met alle stemmen.
     * De stemmen worden als "V:1", "V:2", ... achter elkaar in het ABC-veld gezet; een muziekbestand met meerdere
     * notenbalken kan worden geïmporteerd (solfege_import.js, cfg.poly).
     */
    /**
     * Opmaat (alle Solfège-vragen met een maatsoort): de lengte wordt met een klein ritmebalkje ingevoerd (solfege.js);
     * opgeslagen wordt alleen de totale lengte in 1/32.
     */
    private function add_firstbar_field($mform) {
        $mform->addElement('text', 'musictheory_firstbar', get_string('solfege_firstbar', 'qtype_music'), array('size' => 4));
        $mform->setType('musictheory_firstbar', PARAM_INT);
        $mform->setDefault('musictheory_firstbar', 1);
        $mform->addHelpButton('musictheory_firstbar', 'solfege_firstbar', 'qtype_music');
    }

    private function add_pickup_fields($mform) {
        $mform->addElement('advcheckbox', 'musictheory_showpickup', get_string('solfege_pickup', 'qtype_music'),
                get_string('solfege_showpickup', 'qtype_music'));
        $mform->setDefault('musictheory_showpickup', 0);
        $mform->addHelpButton('musictheory_showpickup', 'solfege_pickup', 'qtype_music');
        $mform->addElement('static', 'musictheory_pickup_row', '', '<div id="musictheory_pickup_editor"></div>');
        $mform->addElement('hidden', 'musictheory_pickup', 0);
        $mform->setType('musictheory_pickup', PARAM_INT);
        $mform->setDefault('musictheory_pickup', 0);
        $mform->addElement('advcheckbox', 'musictheory_pickupend', '', get_string('solfege_pickupend', 'qtype_music'));
        $mform->setDefault('musictheory_pickupend', 0);
    }

    private function add_poly_options($mform) {
        global $PAGE;
        require_once(dirname(__FILE__) . '/solfege/solfege_helper.php');
        $helper = 'qtype_music_solfege_helper';

        $mform->addElement('select', 'musictheory_timesignature',
                get_string('solfege_timesignature', 'qtype_music'), $helper::timesignatures());
        $mform->setDefault('musictheory_timesignature', '4/4');
        $measures = array();
        for ($i = 1; $i <= 16; $i++) {
            $measures[$i] = $i;
        }
        $perline = array();
        for ($i = 1; $i <= 8; $i++) {
            $perline[$i] = $i;
        }
        // Aantal maten en (rechts ernaast) maten per regel op dezelfde rij, net als bij de andere solfègevragen.
        $countgroup = array();
        $countgroup[] = $mform->createElement('select', 'musictheory_measurecount', '', $measures);
        $countgroup[] = $mform->createElement('select', 'musictheory_measuresperline', '', $perline);
        $countgroup[] = $mform->createElement('static', 'musictheory_measuresperline_label', '',
                get_string('solfege_measuresperline', 'qtype_music'));
        $mform->addGroup($countgroup, 'musictheory_countgroup',
                get_string('solfege_measurecount', 'qtype_music'), ' ', false);
        $mform->setDefault('musictheory_measurecount', 2);
        $mform->setDefault('musictheory_measuresperline', 2);
        $mform->addElement('text', 'musictheory_abctempo', get_string('solfege_tempo', 'qtype_music'), array('size' => 4));
        $mform->setType('musictheory_abctempo', PARAM_INT);
        $mform->setDefault('musictheory_abctempo', 80);
        $this->add_tempo_fields($mform);   // tempowisselingen (meerstemmig)
        $this->add_pickup_fields($mform);
        $this->add_meter_fields($mform);
        $mform->addElement('select', 'musictheory_maxplays_exercise',
                get_string('solfege_maxplays_exercise', 'qtype_music'), $helper::maxplays_options(true));
        $mform->setDefault('musictheory_maxplays_exercise', 0);
        $mform->addElement('select', 'musictheory_maxplays_answer',
                get_string('solfege_maxplays_answer', 'qtype_music'), $helper::maxplays_options(true));
        $mform->setDefault('musictheory_maxplays_answer', 0);
        $mform->addElement('selectgroups', 'musictheory_key', get_string('solfege_key', 'qtype_music'), $helper::key_groups());
        $mform->setDefault('musictheory_key', 'C');
        $this->add_key_fields($mform);

        // Leerling invoer: dezelfde opties als bij de melodievragen.
        $mform->addElement('select', 'musictheory_notenamepos', get_string('solfege_piano', 'qtype_music'), array(
                'none' => get_string('solfege_notenames_none', 'qtype_music'),
                'below' => get_string('solfege_notenames_below', 'qtype_music'),
                'above' => get_string('solfege_notenames_above', 'qtype_music')));
        $mform->setDefault('musictheory_notenamepos', 'none');
        $mform->addHelpButton('musictheory_notenamepos', 'solfege_notenames', 'qtype_music');
        $mform->addElement('select', 'musictheory_notenamestyle', '', array(
                'letters' => get_string('solfege_notenames_letters', 'qtype_music'),
                'fixed' => get_string('solfege_notenames_fixed', 'qtype_music'),
                'movable' => get_string('solfege_notenames_movable', 'qtype_music')));
        $mform->setDefault('musictheory_notenamestyle', 'letters');
        $mform->hideIf('musictheory_notenamestyle', 'musictheory_notenamepos', 'eq', 'none');
        $mform->addElement('advcheckbox', 'musictheory_pianonames', '', get_string('solfege_pianonames', 'qtype_music'));
        $mform->setDefault('musictheory_pianonames', 1);
        $mform->addElement('advcheckbox', 'musictheory_keysound', '', get_string('solfege_keysound', 'qtype_music'));
        $mform->setDefault('musictheory_keysound', (int) $helper::setting('defaultkeysound', 1));
        $mform->addElement('advcheckbox', 'musictheory_showlabels', '', get_string('solfege_showlabels', 'qtype_music'));
        $mform->setDefault('musictheory_showlabels', 0);
        $mform->addElement('advcheckbox', 'musictheory_usedonly', '', get_string('solfege_usedonly', 'qtype_music'));
        $mform->setDefault('musictheory_usedonly', 0);
        $mform->addHelpButton('musictheory_usedonly', 'solfege_usedonly', 'qtype_music');
        $this->add_studenttempo_field($mform);   // onder "Leerling invoer"

        // De sleutel per stem kies je boven de invoer (poly.js); dit verborgen veld bewaart de keuze ("treble,bass,C3").
        $mform->addElement('hidden', 'musictheory_polyclefs');
        $mform->setType('musictheory_polyclefs', PARAM_RAW_TRIMMED);
        $mform->setDefault('musictheory_polyclefs', 'treble,bass');
        $mform->addElement('advcheckbox', 'musictheory_polybrace', get_string('poly_brace', 'qtype_music'));
        $mform->setDefault('musictheory_polybrace', 1);

        $mform->addElement('select', 'musictheory_polyentry', get_string('poly_entry', 'qtype_music'), array(
            'top' => get_string('poly_entry_top', 'qtype_music'),
            'bottom' => get_string('poly_entry_bottom', 'qtype_music'),
            'both' => get_string('poly_entry_both', 'qtype_music'),
            'gaps' => get_string('poly_entry_gaps', 'qtype_music'),
            'voices' => get_string('poly_entry_voices', 'qtype_music'),
            'none' => get_string('poly_entry_none', 'qtype_music')));
        $mform->setDefault('musictheory_polyentry', 'top');
        // Dit veld wordt door poly.js verborgen en gevuld vanuit de vinkjes "Leerling voert in" bij elke stem en het vinkje
        // "Maak een invuloefening van de opgave"; polyvoices bewaart bij 'voices' welke stemmen (1,3).
        $mform->addElement('hidden', 'musictheory_polyvoices', '');
        $mform->setType('musictheory_polyvoices', PARAM_RAW_TRIMMED);
        $mform->setDefault('musictheory_polyvoices', '');
        // Maten invoeren, net als bij de vaste melodie: uploadveld (verborgen tot het vinkje), de invoer van alle stemmen
        // (muis, pianotoetsen, MIDI-keyboard; poly.js), en de ABC-notatie achter een vinkje.
        $mform->addElement('advcheckbox', 'musictheory_showupload', get_string('solfege_editor', 'qtype_music'),
                get_string('solfege_showupload', 'qtype_music'));
        $mform->setDefault('musictheory_showupload', 0);
        $mform->addElement('static', 'musictheory_import_row', '', '<div id="musictheory_import_box"></div>');
        $mform->addElement('static', 'musictheory_solfege_editorrow', '', '<div id="musictheory_poly_toolbar"></div><div id="musictheory_solfege_editor"></div>');
        $mform->addElement('advcheckbox', 'musictheory_showabc', get_string('solfege_showabc', 'qtype_music'));
        $mform->setDefault('musictheory_showabc', 0);
        $mform->addElement('textarea', 'musictheory_abcbody', get_string('poly_abcbody', 'qtype_music'),
                array('rows' => 10, 'cols' => 70));   // met V:1, V:2 enzovoort; verborgen tot het vinkje aan staat (poly.js), maar altijd meegestuurd
        $mform->setType('musictheory_abcbody', PARAM_RAW);
        $mform->addHelpButton('musictheory_abcbody', 'poly_abcbody', 'qtype_music');

        // Lege plekken per stem ("1:32-64,96-104;2:0-32"): de docent kiest ze in een notenbalk per stem (poly.js en solfege_gaps.js).
        $mform->addElement('hidden', 'musictheory_gaps');
        $mform->setType('musictheory_gaps', PARAM_RAW);
        $mform->setDefault('musictheory_gaps', '');
        $mform->addElement('static', 'musictheory_poly_gaps_row', get_string('poly_gaps_title', 'qtype_music'),
                '<div id="musictheory_poly_gaps_editor"></div>');

        $cfg = array(
            'soundFontUrl' => $helper::soundfont_url(),
            'strings' => $helper::js_strings(),
            'importstrings' => $helper::import_strings(),
            'melodic' => false,
            'poly' => true,
            'gapstrings' => $helper::gaps_strings() + array('voice' => get_string('poly_gaps_voice', 'qtype_music')),
            'tuplets' => $helper::tuplet_codes(),
            'imgbase' => (new moodle_url($helper::BASEURL . 'images/'))->out(false),
            'polystrings' => array(
                'active' => get_string('poly_active', 'qtype_music'),
                'top'    => get_string('poly_staff_top', 'qtype_music'),
                'bottom' => get_string('poly_staff_bottom', 'qtype_music'),
                'staffn' => get_string('poly_staff_n', 'qtype_music'),
                'hint'   => get_string('poly_switchhint', 'qtype_music'),
                'addvoice' => get_string('poly_voice_add', 'qtype_music'),
                'removevoice' => get_string('poly_voice_remove', 'qtype_music'),
                'voice'  => get_string('poly_voice_n', 'qtype_music'),
                'enter'  => get_string('poly_enter', 'qtype_music'),
                'makegaps' => get_string('solfege_gaps', 'qtype_music'),
                'treble' => get_string('poly_clef_treble', 'qtype_music'),
                'bass'   => get_string('poly_clef_bass', 'qtype_music'),
                'c1'     => get_string('poly_clef_c1', 'qtype_music'),
                'c2'     => get_string('poly_clef_c2', 'qtype_music'),
                'c3'     => get_string('poly_clef_c3', 'qtype_music'),
                'c4'     => get_string('poly_clef_c4', 'qtype_music'),
            ),
        );
        $PAGE->requires->js($helper::abcjs_url());
        $PAGE->requires->js(new moodle_url($helper::BASEURL . 'js/solfege.js'));
        $PAGE->requires->js(new moodle_url($helper::BASEURL . 'js/poly.js'));
        $PAGE->requires->js(new moodle_url($helper::BASEURL . 'js/solfege_import.js'));
        $PAGE->requires->js(new moodle_url($helper::BASEURL . 'js/solfege_gaps.js'));
        $PAGE->requires->js(new moodle_url($helper::BASEURL . 'js/solfege_meter.js'));
        $PAGE->requires->js_init_code('window.qtypeSolfegeMeter.init(' . json_encode($helper::meter_editor_cfg()) . ');', true);
        $PAGE->requires->js_init_code('window.qtypeSolfege.initEditor(' . json_encode(array(
            'pickupOnly' => true, 'pickupid' => 'musictheory_pickup_editor', 'melodic' => false,
            'imgbase' => (new moodle_url($helper::BASEURL . 'images/'))->out(false),
            'soundFontUrl' => $helper::soundfont_url(), 'strings' => $helper::js_strings())) . ');', true);
        $PAGE->requires->js_init_code('window.qtypePoly.initEditor(' . json_encode($cfg) . ');' .
                'window.qtypeSolfegeImport.init(' . json_encode($cfg) . ', document.getElementById("id_musictheory_abcbody"));', true);
    }

    /** Modulatie (vaste melodie, playback melodie en meerstemmig): het vinkje onder Toonsoort, de verborgen tekstvorm en de lijst (solfege_keys.js). */
    /** Tempowisselingen: het vinkje onder "Tempo", de verborgen tekstvorm en de plaats van de lijst (solfege_tempo.js); plus het vinkje voor de tempo-aanduiding. */
    /** Vinkje: de leerling mag het tempo van de opgave aanpassen (regelaar met getal; geldt voor opgave en eigen antwoord). */
    private function add_studenttempo_field($mform) {
        $mform->addElement('advcheckbox', 'musictheory_studenttempo', '', get_string('solfege_studenttempo', 'qtype_music'));
        $mform->setDefault('musictheory_studenttempo', 0);
        $mform->addHelpButton('musictheory_studenttempo', 'solfege_studenttempo', 'qtype_music');
    }

    private function add_tempo_fields($mform) {
        global $PAGE;
        require_once(dirname(__FILE__) . '/solfege/solfege_helper.php');
        $helper = 'qtype_music_solfege_helper';
        // Expert-instellingen: onder het tempo; de laatste keuze wordt per account onthouden (solfege/expertpref.php).
        $mform->addElement('advcheckbox', 'musictheory_expert', '', get_string('solfege_expert', 'qtype_music'));
        $mform->setDefault('musictheory_expert', (int) get_user_preferences('qtype_music_expert', 0));
        $names = array();
        foreach (array('firstbar' => 'solfege_firstbar', 'tempounit' => 'solfege_tempo_group', 'showpickup' => 'solfege_pickup',
                'showmeter' => 'solfege_meterchanges', 'showkeychanges' => 'solfege_showkeys', 'showtempochanges' => 'solfege_showtempo',
                'swing' => 'solfege_swing', 'tuplets' => 'solfege_tuplets') as $k => $sid) {
            $names[$k] = get_string($sid, 'qtype_music');
        }
        $PAGE->requires->js(new moodle_url($helper::BASEURL . 'js/solfege_expert.js'));
        $PAGE->requires->js_init_code('window.qtypeSolfegeExpert.init(' . json_encode(array(
                'url' => (new moodle_url($helper::BASEURL . 'expertpref.php'))->out(false), 'sesskey' => sesskey(),
                'names' => $names, 'inuse' => get_string('solfege_expert_inuse', 'qtype_music'))) . ');', true);
        $mform->addElement('advcheckbox', 'musictheory_showtempochanges', '', get_string('solfege_showtempo', 'qtype_music'));
        $mform->setDefault('musictheory_showtempochanges', 0);
        $mform->addElement('static', 'musictheory_tempo_row', '', '<div id="musictheory_tempo_editor"></div>');
        $mform->addElement('hidden', 'musictheory_tempochanges', '');
        $mform->setType('musictheory_tempochanges', PARAM_RAW_TRIMMED);
        $mform->setDefault('musictheory_tempochanges', '');
        $mform->addElement('advcheckbox', 'musictheory_showtempomarks', '', get_string('solfege_showtempomarks', 'qtype_music'));
        $mform->setDefault('musictheory_showtempomarks', 0);
        $mform->hideIf('musictheory_showtempomarks', 'musictheory_showtempochanges', 'notchecked');
        if ($this->mtplayback) {
            $this->add_studenttempo_field($mform);   // Playback en check heeft geen "Leerling invoer": hier onder Tempo
        }
        $strings = array();
        foreach (array('from', 'add', 'delete', 'up', 'down', 'hint', 'bad_order', 'bad_range', 'bad_value') as $k) {
            $strings['tempo_' . $k] = get_string('solfege_tempo_' . $k, 'qtype_music');
        }
        $PAGE->requires->js(new moodle_url($helper::BASEURL . 'js/solfege_tempo.js'));
        $PAGE->requires->js_init_code('window.qtypeSolfegeTempo.init(' . json_encode(array('strings' => $strings)) . ');', true);
    }

    private function add_key_fields($mform) {
        global $PAGE;
        require_once(dirname(__FILE__) . '/solfege/solfege_helper.php');
        $helper = 'qtype_music_solfege_helper';
        $mform->addElement('advcheckbox', 'musictheory_showkeychanges', '', get_string('solfege_showkeys', 'qtype_music'));
        $mform->setDefault('musictheory_showkeychanges', 0);
        $mform->addElement('static', 'musictheory_key_row', '', '<div id="musictheory_key_editor"></div>');
        $mform->addElement('hidden', 'musictheory_keychanges', '');
        $mform->setType('musictheory_keychanges', PARAM_RAW_TRIMMED);
        $mform->setDefault('musictheory_keychanges', '');
        $strings = array();
        foreach (array('major', 'minor', 'from', 'none', 'add', 'delete', 'up', 'down', 'hint', 'warn_none', 'bad_order', 'bad_range') as $k) {
            $strings['key_' . $k] = get_string('solfege_key_' . $k, 'qtype_music');
        }
        $PAGE->requires->js(new moodle_url($helper::BASEURL . 'js/solfege_keys.js'));
        $PAGE->requires->js_init_code('window.qtypeSolfegeKeys.init(' . json_encode(array('strings' => $strings)) . ');', true);
    }

    /** Maatwisselingen (vaste ritme- en melodievragen): het vinkje, de verborgen tekstvorm en de plaats van de lijst (solfege_meter.js). */
    private function add_meter_fields($mform) {
        $mform->addElement('advcheckbox', 'musictheory_showmeter', get_string('solfege_meterchanges', 'qtype_music'),
                get_string('solfege_showmeter', 'qtype_music'));
        $mform->setDefault('musictheory_showmeter', 0);
        $mform->addHelpButton('musictheory_showmeter', 'solfege_meterchanges', 'qtype_music');
        $mform->addElement('static', 'musictheory_meter_row', '', '<div id="musictheory_meter_editor"></div>');
        $mform->addElement('hidden', 'musictheory_meterchanges', '');
        $mform->setType('musictheory_meterchanges', PARAM_RAW_TRIMMED);
        $mform->setDefault('musictheory_meterchanges', '');
    }

    private function add_solfege_options($mform, $melodic, $random) {
        global $PAGE;
        require_once(dirname(__FILE__) . '/solfege/solfege_helper.php');
        $helper = 'qtype_music_solfege_helper';

        // ---- Maat, tempo, afspelen ---------------------------------------------------
        $mform->addElement('select', 'musictheory_timesignature',
                get_string('solfege_timesignature', 'qtype_music'), $helper::timesignatures());
        $mform->setDefault('musictheory_timesignature', '4/4');

        // Telverdeling voor maatsoorten zonder vaste indeling (5/4, 7/4, 5/8, 7/8, 9/8); de keuzelijst past zich aan de maatsoort aan.
        $groupings = array('' => get_string('solfege_beatgrouping_default', 'qtype_music'));
        foreach ($helper::all_groupings() as $g) {
            $groupings[$g] = str_replace('-', ' + ', $g);
        }
        $mform->addElement('select', 'musictheory_beatgrouping', get_string('solfege_beatgrouping', 'qtype_music'), $groupings);
        $mform->setType('musictheory_beatgrouping', PARAM_RAW_TRIMMED);
        $mform->setDefault('musictheory_beatgrouping', '');
        $mform->addHelpButton('musictheory_beatgrouping', 'solfege_beatgrouping', 'qtype_music');
        $PAGE->requires->js_init_code("(function() {
            var opts = " . json_encode(array_map(function($ts) use ($helper) {
                return $helper::grouping_options($ts);
            }, array_combine(array_keys($helper::timesignatures()), array_keys($helper::timesignatures())))) . ";
            var defs = " . json_encode(array_filter(array_combine(array_keys($helper::timesignatures()), array_map(function($ts) use ($helper) {
                return $helper::default_grouping($ts);
            }, array_keys($helper::timesignatures()))))) . ";
            var ts = document.getElementById('id_musictheory_timesignature');
            var sel = document.getElementById('id_musictheory_beatgrouping');
            if (!ts || !sel) { return; }
            var row = document.getElementById('fitem_id_musictheory_beatgrouping') || sel.closest('.form-group') || sel.parentNode;
            function apply() {
                var allowed = opts[ts.value] || [], i, o, ok;
                for (i = 0; i < sel.options.length; i++) {
                    o = sel.options[i];
                                        ok = (o.value === '' && !defs[ts.value]) || allowed.indexOf(o.value) >= 0;
                    o.disabled = !ok;
                    o.hidden = !ok;
                }
                if (allowed.indexOf(sel.value) < 0) { sel.value = defs[ts.value] || ''; }
                if (row) { row.style.display = allowed.length ? '' : 'none'; }
            }
            ts.addEventListener('change', function() {
                apply();
                sel.dispatchEvent(new Event('change'));
            });
            apply();
        })();", true);

        $measures = array();
        for ($i = 1; $i <= 16; $i++) {
            $measures[$i] = $i;
        }
        $perline = array();
        for ($i = 1; $i <= 8; $i++) {
            $perline[$i] = $i;
        }
        // Aantal maten en (rechts ernaast) maten per regel op dezelfde rij.
        $countgroup = array();
        $countgroup[] = $mform->createElement('select', 'musictheory_measurecount', '', $measures);
        $countgroup[] = $mform->createElement('select', 'musictheory_measuresperline', '', $perline);
        $countgroup[] = $mform->createElement('static', 'musictheory_measuresperline_label', '',
                get_string('solfege_measuresperline', 'qtype_music'));
        $mform->addGroup($countgroup, 'musictheory_countgroup',
                get_string('solfege_measurecount', 'qtype_music'), ' ', false);
        $mform->setDefault('musictheory_measurecount', 2);
        $mform->setDefault('musictheory_measuresperline', 4);
        if ($random) {
            $this->add_firstbar_field($mform);   // bij vaste vragen staat het onder "Maten invoeren"
        }

        // Tempo staat boven de opmaat.
        if (!$random) {
            // Tempo met de eenheid ernaast (kwart, achtste, gepunteerde kwart, halve noot); de eerste optie is de standaard van de maatsoort.
            $tempogroup = array();
            $tempogroup[] = $mform->createElement('text', 'musictheory_abctempo', '', array('size' => 4));
            $tempogroup[] = $mform->createElement('select', 'musictheory_tempounit', '', $helper::tempo_unit_options());
            $mform->addGroup($tempogroup, 'musictheory_tempogroup', get_string('solfege_tempo_label', 'qtype_music'), ' ', false);
            $mform->setType('musictheory_abctempo', PARAM_INT);
            $mform->setDefault('musictheory_abctempo', 80);
            $mform->setType('musictheory_tempounit', PARAM_ALPHANUMEXT);
            $mform->setDefault('musictheory_tempounit', 'q');
            $mform->addHelpButton('musictheory_tempogroup', 'solfege_tempo_group', 'qtype_music');
            $this->add_tempo_fields($mform);   // tempowisselingen (vaste vragen)
        } else {
            $mform->addElement('text', 'musictheory_abctempo', get_string('solfege_tempo', 'qtype_music'),
                    array('size' => 4));
            $mform->setType('musictheory_abctempo', PARAM_INT);
            $mform->setDefault('musictheory_abctempo', 80);
            $mform->addHelpButton('musictheory_abctempo', 'solfege_tempo', 'qtype_music');
            $this->add_tempo_fields($mform);   // tempowisselingen (willekeurige vragen; tempo in kwartnoten)
        }

        $this->add_pickup_fields($mform);
        $this->add_meter_fields($mform);   // direct na de opmaatvelden: maatwisselingen (vaste en willekeurige ritme- en melodievragen)

        $mform->addElement('select', 'musictheory_swing', get_string('solfege_swing', 'qtype_music'),
                $helper::swing_options());
        $mform->setType('musictheory_swing', PARAM_INT);
        $mform->setDefault('musictheory_swing', 0);
        $mform->addHelpButton('musictheory_swing', 'solfege_swing', 'qtype_music');

        $mform->addElement('select', 'musictheory_countin', get_string('solfege_countin', 'qtype_music'),
                $helper::countin_options());
        $mform->setDefault('musictheory_countin', 2);   // standaard: aan, leerling kan het uitzetten
        $mform->addHelpButton('musictheory_countin', 'solfege_countin', 'qtype_music');

        if ($this->mtplayback) {
            // Playback en check: net als aftellen en het notenvoorbeeld een keuze uit uit, aan, aan (leerling kan het uitzetten).
            $mform->addElement('select', 'musictheory_pbclickmode', get_string('playback_click', 'qtype_music'),
                    $helper::countin_options());
            $mform->setDefault('musictheory_pbclickmode', 2);
            $mform->addHelpButton('musictheory_pbclickmode', 'playback_click', 'qtype_music');
        } else {
            $mform->addElement('advcheckbox', 'musictheory_click', get_string('solfege_click', 'qtype_music'));
            $mform->setDefault('musictheory_click', 1);   // standaard aan
            $mform->addHelpButton('musictheory_click', 'solfege_click', 'qtype_music');
        }

        // Instrumenten die de leerling bij het afspelen kan kiezen (leeg = alle beschikbare).
        $mform->addElement('select', 'musictheory_instruments', get_string('solfege_instruments', 'qtype_music'),
                $helper::instrument_options($melodic), array('multiple' => 'multiple', 'size' => 8));
        $mform->addHelpButton('musictheory_instruments', 'solfege_instruments', 'qtype_music');
        $mform->addElement('select', 'musictheory_maxplays_exercise',
                get_string('solfege_maxplays_exercise', 'qtype_music'), $helper::maxplays_options(!$random));
        if (!$random) {
            $mform->addHelpButton('musictheory_maxplays_exercise', 'solfege_maxplays_exercise', 'qtype_music');
        }
        $mform->setDefault('musictheory_maxplays_exercise', 0);
        $mform->addElement('select', 'musictheory_maxplays_answer',
                get_string('solfege_maxplays_answer', 'qtype_music'), $helper::maxplays_options(true));
        $mform->setDefault('musictheory_maxplays_answer', 0);

        // ---- Ritme: menu "Leerling invoer" direct na het afspelen (bij melodie staat het bij de pianokeuzes) ----
        if (!$melodic && !$this->mtplayback) {
            $mform->addElement('advcheckbox', 'musictheory_showlabels', get_string('solfege_piano', 'qtype_music'),
                    get_string('solfege_showlabels', 'qtype_music'));
            $mform->setDefault('musictheory_showlabels', 0);
            $mform->addElement('advcheckbox', 'musictheory_usedonly', '', get_string('solfege_usedonly', 'qtype_music'));
            $mform->setDefault('musictheory_usedonly', 0);
            $mform->addHelpButton('musictheory_usedonly', 'solfege_usedonly', 'qtype_music');
            $this->add_studenttempo_field($mform);   // onder "Leerling invoer"
        }

        // ---- Willekeurige melodie: bereik en maximale stap, direct na het afspelen ------
        if ($melodic && $random) {
            $mform->addElement('select', 'musictheory_pitchlow', get_string('solfege_pitchlow', 'qtype_music'),
                    $helper::pitch_options());
            $mform->setDefault('musictheory_pitchlow', 'C');
            $mform->addElement('select', 'musictheory_pitchhigh', get_string('solfege_pitchhigh', 'qtype_music'),
                    $helper::pitch_options());
            $mform->setDefault('musictheory_pitchhigh', 'c');
            $steps = array();
            for ($i = 1; $i <= 7; $i++) {
                $steps[$i] = $i;
            }
            $mform->addElement('select', 'musictheory_maxstep', get_string('solfege_maxstep', 'qtype_music'), $steps);
            $mform->setDefault('musictheory_maxstep', 2);
        }

        // ---- Toonsoort en voortekens (melodie) ---------------------------------------
        if ($melodic) {
            $mform->addElement('selectgroups', 'musictheory_key', get_string('solfege_key', 'qtype_music'),
                    $helper::key_groups());
            $mform->setDefault('musictheory_key', 'C');
            $this->add_key_fields($mform);   // modulatie: vinkje en lijst onder Toonsoort

            // Categorie "Voortekens" aan de zijkant, in dezelfde lijn als Tempo en Toonsoort.
            $mform->addElement('advcheckbox', 'musictheory_allowaccidentals',
                    get_string('solfege_accidentals_group', 'qtype_music'),
                    get_string('solfege_allowaccidentals', 'qtype_music'));
            $mform->addElement('advcheckbox', 'musictheory_enharmonic', '',
                    get_string('solfege_enharmonic', 'qtype_music'));
            $mform->setDefault('musictheory_enharmonic', 1);
            $mform->hideIf('musictheory_enharmonic', 'musictheory_allowaccidentals', 'notchecked');

            // Rusten en antimetrische figuren (willekeurige melodie) staan verderop, onder de notenwaarden, zoals bij ritme.
            // Bij vaste vragen is dit niet nodig: staat er een figuur in de opgave, dan toont de invoer de knoppen vanzelf.

            // Piano-invoer: notennamen tonen, en bij vaste vragen het bereik van het klavier (niet bij playback: daar speelt de leerling).
            if (!$this->mtplayback) {
            // Notennamen bij de noten in de notenbalk: bovenaan in "Leerling invoer".
            $mform->addElement('select', 'musictheory_notenamepos', get_string('solfege_piano', 'qtype_music'), array(
                    'none' => get_string('solfege_notenames_none', 'qtype_music'),
                    'below' => get_string('solfege_notenames_below', 'qtype_music'),
                    'above' => get_string('solfege_notenames_above', 'qtype_music')));
            $mform->setDefault('musictheory_notenamepos', 'none');
            $mform->addHelpButton('musictheory_notenamepos', 'solfege_notenames', 'qtype_music');
            $mform->addElement('select', 'musictheory_notenamestyle', '', array(
                    'letters' => get_string('solfege_notenames_letters', 'qtype_music'),
                    'fixed' => get_string('solfege_notenames_fixed', 'qtype_music'),
                    'movable' => get_string('solfege_notenames_movable', 'qtype_music')));
            $mform->setDefault('musictheory_notenamestyle', 'letters');
            $mform->hideIf('musictheory_notenamestyle', 'musictheory_notenamepos', 'eq', 'none');
            $mform->addElement('advcheckbox', 'musictheory_pianonames', '',
                    get_string('solfege_pianonames', 'qtype_music'));
            $mform->setDefault('musictheory_pianonames', 1);
            $mform->addElement('advcheckbox', 'musictheory_keysound', '', get_string('solfege_keysound', 'qtype_music'));
            $mform->setDefault('musictheory_keysound', (int) $helper::setting('defaultkeysound', 1));
            $mform->addElement('advcheckbox', 'musictheory_showlabels', '', get_string('solfege_showlabels', 'qtype_music'));
            $mform->setDefault('musictheory_showlabels', 0);
            $mform->addElement('advcheckbox', 'musictheory_usedonly', '', get_string('solfege_usedonly', 'qtype_music'));
            $mform->setDefault('musictheory_usedonly', 0);
            $mform->addHelpButton('musictheory_usedonly', 'solfege_usedonly', 'qtype_music');
            $this->add_studenttempo_field($mform);   // onder "Leerling invoer"
            }
            if (!$random) {
                $mform->addElement('select', 'musictheory_pitchlow', get_string('solfege_pitchlow', 'qtype_music'),
                        $helper::pitch_options());
                $mform->setDefault('musictheory_pitchlow', 'C');
                $mform->addElement('select', 'musictheory_pitchhigh', get_string('solfege_pitchhigh', 'qtype_music'),
                        $helper::pitch_options());
                $mform->setDefault('musictheory_pitchhigh', 'c');
            }

            if ($random) {
                $mform->addElement('text', 'musictheory_accidentalprobability',
                        get_string('solfege_accidentalprobability', 'qtype_music'), array('size' => 4));
                $mform->setType('musictheory_accidentalprobability', PARAM_INT);
                $mform->setDefault('musictheory_accidentalprobability', 20);
                $mform->hideIf('musictheory_accidentalprobability', 'musictheory_allowaccidentals', 'notchecked');
                $mform->addElement('select', 'musictheory_accidentals_random',
                        get_string('solfege_accidentals', 'qtype_music'), $helper::accidental_options(),
                        array('multiple' => 'multiple', 'size' => 15));
                $mform->addHelpButton('musictheory_accidentals_random', 'solfege_accidentals', 'qtype_music');
                $mform->hideIf('musictheory_accidentals_random', 'musictheory_allowaccidentals', 'notchecked');
            }
        }

        // ---- Vaste vragen: de docent voert de maten in --------------------------------
        if (!$random) {
            // Eerst het uploadveld (muziekbestand), dan de ABC-notatie; beide staan verborgen tot het vinkje aan staat.
            // "Maten invoeren" staat links, naast het vinkje om het uploadveld te tonen.
            $mform->addElement('advcheckbox', 'musictheory_showupload', get_string('solfege_editor', 'qtype_music'),
                    get_string('solfege_showupload', 'qtype_music'));
            $mform->setDefault('musictheory_showupload', 0);
            $mform->addElement('static', 'musictheory_import_row', '', '<div id="musictheory_import_box"></div>');
            // De invoer van de maten staat direct onder het uploadveld; de ABC-notatie daarna.
            $mform->addElement('static', 'musictheory_solfege_editorrow', '',
                    '<div id="musictheory_solfege_editor"></div>');
            $this->add_firstbar_field($mform);   // onder "Maten invoeren"
            $mform->addElement('advcheckbox', 'musictheory_showabc', get_string('solfege_showabc', 'qtype_music'));
            $mform->setDefault('musictheory_showabc', 0);
            $mform->addElement('textarea', 'musictheory_abcbody', get_string('solfege_abcbody', 'qtype_music'),
                    array('rows' => 3, 'cols' => 60));
            $mform->setType('musictheory_abcbody', PARAM_RAW);
            $mform->addHelpButton('musictheory_abcbody', 'solfege_abcbody', 'qtype_music');
            // Verbergen van het ABC-veld gebeurt in solfege.js (niet met hideIf: het veld moet altijd worden meegestuurd).
            if ($melodic) {
                $mform->addElement('static', 'musictheory_octave_row', '', '<div id="musictheory_octave_box"></div>');
            }

            // Lege plekken voor de leerling: de docent selecteert noten of maten in een notenbalk (solfege_gaps.js).
            $mform->addElement('hidden', 'musictheory_gaps');
            $mform->setType('musictheory_gaps', PARAM_RAW);
            $mform->setDefault('musictheory_gaps', '');
            // Invuloefening: het vinkje toont de selectie van de lege plekken en de keuze wat de leerling hoort (solfege.js).
            $mform->addElement('advcheckbox', 'musictheory_showgaps', get_string('solfege_gaps', 'qtype_music'));
            $mform->setDefault('musictheory_showgaps', 0);
            $mform->addHelpButton('musictheory_showgaps', 'solfege_gaps', 'qtype_music');
            $mform->addElement('static', 'musictheory_gaps_row', '', '<div id="musictheory_gaps_editor"></div>');
            // De leerling hoort bij een invuloefening altijd het volledige voorbeeld (een keuzemenu is niet nodig).
            $mform->addElement('hidden', 'musictheory_gapsplay', 1);
            $mform->setType('musictheory_gapsplay', PARAM_INT);

            $cfg = array(
                'id'        => 'musictheory_solfege_editor',
                'pickupid'  => !$random ? 'musictheory_pickup_editor' : '',
                'gapsid'    => 'musictheory_gaps_editor',
                'gapsfield' => 'musictheory_gaps',
                'gapstrings' => $helper::gaps_strings(),
                'bodyfield' => 'id_musictheory_abcbody',
                'melodic'   => $melodic,
                'imgbase'   => (new moodle_url($helper::BASEURL . 'images/'))->out(false),
                'soundFontUrl' => $helper::soundfont_url(),
                'strings'   => $helper::js_strings(),
                'importstrings' => $helper::import_strings(),
                'tuplets'   => $helper::tuplet_codes(),
            );
            $PAGE->requires->js($helper::abcjs_url());
            $PAGE->requires->js(new moodle_url($helper::BASEURL . 'js/solfege.js'));
            $PAGE->requires->js(new moodle_url($helper::BASEURL . 'js/solfege_import.js'));
            $PAGE->requires->js(new moodle_url($helper::BASEURL . 'js/solfege_gaps.js'));
            $PAGE->requires->js(new moodle_url($helper::BASEURL . 'js/solfege_meter.js'));
            $PAGE->requires->js_init_code('window.qtypeSolfegeMeter.init(' . json_encode($helper::meter_editor_cfg()) . ');', true);
            $PAGE->requires->js_init_code('window.qtypeSolfege.initEditor(' . json_encode($cfg) . ');', true);
            return;
        }

        // ---- Willekeurige vragen: notenwaarden, rusten, bereik ------------------------
        // Alleen het balkje voor de opmaat (geen invoer van maten): solfege.js met pickupOnly.
        $PAGE->requires->js($helper::abcjs_url());
        $PAGE->requires->js(new moodle_url($helper::BASEURL . 'js/solfege.js'));
        $PAGE->requires->js(new moodle_url($helper::BASEURL . 'js/solfege_meter.js'));
        $PAGE->requires->js_init_code('window.qtypeSolfegeMeter.init(' . json_encode($helper::meter_editor_cfg()) . ');', true);
        $PAGE->requires->js_init_code('window.qtypeSolfege.initEditor(' . json_encode(array(
            'pickupOnly' => true, 'pickupid' => 'musictheory_pickup_editor', 'melodic' => $melodic,
            'imgbase' => (new moodle_url($helper::BASEURL . 'images/'))->out(false),
            'soundFontUrl' => $helper::soundfont_url(), 'strings' => $helper::js_strings())) . ');', true);
        $mform->addElement('select', 'musictheory_durations_random', get_string('solfege_durations', 'qtype_music'),
                $helper::durations(), array('multiple' => 'multiple', 'size' => 10));
        $mform->addRule('musictheory_durations_random', null, 'required', null, 'client');

        $this->add_rest_fields($mform, $helper);

        // Direct onder de rusten: antimetrische figuren (ritme en melodie).
        $this->add_tuplet_fields($mform, $helper, $random);
    }

    /** Rusten toestaan (willekeurige vragen): vinkje, welke rusten en hoe vaak. */
    private function add_rest_fields($mform, $helper) {
        $mform->addElement('advcheckbox', 'musictheory_allowrests', get_string('solfege_allowrests', 'qtype_music'));
        $mform->addElement('select', 'musictheory_restdurations_random', get_string('solfege_restdurations', 'qtype_music'),
                $helper::rest_durations(), array('multiple' => 'multiple', 'size' => 10));
        $mform->hideIf('musictheory_restdurations_random', 'musictheory_allowrests', 'notchecked');
        $mform->addElement('text', 'musictheory_restprobability', get_string('solfege_restprobability', 'qtype_music'),
                array('size' => 4));
        $mform->setType('musictheory_restprobability', PARAM_INT);
        $mform->setDefault('musictheory_restprobability', 20);
        $mform->hideIf('musictheory_restprobability', 'musictheory_allowrests', 'notchecked');
    }

    /** Antimetrische figuren (triolen enz.) die de leerling zelf mag invoeren: vinkje en keuzelijst. */
    private function add_tuplet_fields($mform, $helper, $random = false) {
        // Geen aparte kopnaam "Ritme": het vinkje staat direct onder "Rusten toestaan".
        $mform->addElement('advcheckbox', 'musictheory_tuplets', '',
                get_string('solfege_tuplets', 'qtype_music'));
        $mform->setDefault('musictheory_tuplets', 0);
        $mform->addHelpButton('musictheory_tuplets', 'solfege_tuplets', 'qtype_music');
        $mform->addElement('select', 'musictheory_tupletlist', get_string('solfege_tupletlist', 'qtype_music'),
                $helper::tuplet_options(), array('multiple' => 'multiple', 'size' => 9));
        $mform->hideIf('musictheory_tupletlist', 'musictheory_tuplets', 'notchecked');
        $mform->addHelpButton('musictheory_tupletlist', 'solfege_tupletlist', 'qtype_music');
        if ($random) {
            // Willekeurige vragen: de computer zet zelf figuren in de opgave.
            $mform->addElement('text', 'musictheory_tupletprobability', get_string('solfege_tupletprobability', 'qtype_music'),
                    array('size' => 4));
            $mform->setType('musictheory_tupletprobability', PARAM_INT);
            $mform->setDefault('musictheory_tupletprobability', 20);
            $mform->hideIf('musictheory_tupletprobability', 'musictheory_tuplets', 'notchecked');
            $mform->addHelpButton('musictheory_tupletprobability', 'solfege_tupletprobability', 'qtype_music');
        }
    }

    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (count($errors) > 0) {
            return $errors;
        }
        $errors += qtype_music_validation::validate_form_options($data);
        return $errors;
    }

    protected function data_preprocessing($question) {
        $question = parent::data_preprocessing
                        ($question);
        question_bank::get_qtype($question->qtype
        )->initialise_options_from_xml($question);
        question_bank::get_qtype($question->qtype)->initialise_random_options_from_xml($question);
        // Playback en check: de oude strategie "score uit de pogingen" wordt de keuze die in het oude veld stond.
        if (isset($question->musictheory_gradingstrategy) &&
                $question->musictheory_gradingstrategy === 'qtype_music_strategy_playback_score') {
            $oldmode = isset($question->musictheory_pbscoring) ? (string) $question->musictheory_pbscoring : 'last';
            $question->musictheory_gradingstrategy = 'qtype_music_strategy_playback_' .
                    (in_array($oldmode, array('last', 'best', 'average', 'first'), true) ? $oldmode : 'last');
        }
        // Standaardselectie voor de solfege-multiselects, alleen als er niets is opgeslagen.
        // (Niet via setDefault: HTML_QuickForm voegt een standaardlijst index-voor-index samen
        // met de opgeslagen lijst, waardoor oude standaardwaarden terugkomen.)
        if (empty($question->musictheory_durations_random)) {
            $question->musictheory_durations_random = array(16, 8);
        }
        if (empty($question->musictheory_restdurations_random)) {
            $question->musictheory_restdurations_random = array(8, 4);
        }
        if (empty($question->musictheory_accidentals_random)) {
            $question->musictheory_accidentals_random = array('random');
        }
        if (!empty($question->musictheory_meterchanges)) {
            $question->musictheory_showmeter = 1;
        }
        if (!empty($question->musictheory_keychanges)) {
            $question->musictheory_showkeychanges = 1;
        }
        if (!empty($question->musictheory_tempochanges)) {
            $question->musictheory_showtempochanges = 1;
        }
        $question = $this->data_preprocessing_answers($question);
        $question = $this->data_preprocessing_hints($question);

        return $question;
    }

    public function qtype() {

        return 'music';
    }

}

/**
 * Static helper class for music theory subtype form validation.
 *
 * @copyright  2013 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_music_validation {

    /**
     * Validates music theory edit form options.
     *
     * Router the data to a subtype-specific validation function.
     *
     * @param array $data The form data.
     * @return array The validation errors.
     */
    public static function validate_form_options($data) {
        switch ($data['musictheory_musicqtype']) {
            case 'note-write':
            case 'note-identify':
                return self::validate_note_options($data);
            case 'note-write-random':
            case 'note-identify-random':
                return self::validate_note_random_options($data);
            case 'keyboard-input':
                return self::validate_keyboard_input_options($data);
            case 'interval-write':
            case 'interval-identify':
                return self::validate_interval_write_options($data);
            case 'interval-write-random':
            case 'interval-identify-random':
                return self::validate_interval_write_random_options($data);
            case 'scale-write':
            case 'scale-identify':
                return self::validate_scale_options($data);
            case 'scale-identify-random':
                return self::validate_scale_id_random_options($data);
            case 'chordquality-write':
            case 'chordquality-identify':
                return self::validate_chordquality_options($data);
            case 'harmonicfunction-write':
            case 'harmonicfunction-identify':
                return self::validate_harmonicfunction_options($data);
            case 'playback-rhythm':
            case 'playback-melody':
            case 'solfege-rhythm':
            case 'solfege-melody':
                return self::validate_solfege_options($data);
            case 'solfege-poly':
                return self::validate_poly_options($data);
            case 'solfege-rhythm-random':
            case 'solfege-melody-random':
                return self::validate_solfege_random_options($data);
        }
        return array();
    }

    /** Controle van het meerstemmige formulier: elke stem moet precies het aantal maten bevatten. */
    public static function validate_poly_options($data) {
        require_once(dirname(__FILE__) . '/solfege/solfege_helper.php');
        $helper = 'qtype_music_solfege_helper';
        $errors = self::validate_solfege_common($data);
        $voices = $helper::poly_split(isset($data['musictheory_abcbody']) ? $data['musictheory_abcbody'] : '');
        if (count($voices) < 2 || count($voices) > 4) {
            $errors['musictheory_abcbody'] = get_string('validation_poly_voices', 'qtype_music');
            return $errors;
        }
        if (!empty($data['musictheory_pickupend']) && !empty($data['musictheory_pickup']) && isset($data['musictheory_firstbar'])
                && (int) $data['musictheory_firstbar'] != 1) {
            $errors['musictheory_firstbar'] = get_string('validation_firstbar_full', 'qtype_music');
        }
        $metererr = $helper::validate_meter_data($data);
        if ($metererr !== '') {
            $errors['musictheory_showmeter'] = get_string($metererr, 'qtype_music');
        }
        $keyerr = $helper::validate_key_data($data);
        if ($keyerr !== '') {
            $errors['musictheory_showkeychanges'] = get_string($keyerr, 'qtype_music');
        }
        $temposerr = $helper::validate_tempo_data($data);
        if ($temposerr !== '') {
            $errors['musictheory_showtempochanges'] = get_string($temposerr, 'qtype_music');
        }
        // Opmaat en maten (met maatwisselingen de lengte per maat); bij het einde van het stuk is de laatste maat korter.
        $expected = $helper::expected_units_from_data($data);
        if (isset($data['musictheory_polyentry']) && $data['musictheory_polyentry'] === 'gaps'
                && !$helper::parse_poly_gaps(isset($data['musictheory_gaps']) ? $data['musictheory_gaps'] : '', $expected, count($voices))) {
            $errors['musictheory_polyentry'] = get_string('validation_poly_nogaps', 'qtype_music');
        }
        foreach ($voices as $i => $body) {
            if ($helper::total_units($body) != $expected) {
                $a = new stdClass();
                $a->voice = $i + 1;
                $a->got = $helper::durstr($helper::total_units($body));
                $a->expected = $expected;
                $errors['musictheory_abcbody'] = get_string('validation_poly_wronglength', 'qtype_music', $a);
                break;
            }
        }
        return $errors;
    }

    /**
     * Validates the fixed solfege form options: the entered measures must be
     * complete (exactly measurecount * bar length).
     *
     * @param array $data The form data.
     * @return array The validation errors.
     */
    public static function validate_solfege_options($data) {
        require_once(dirname(__FILE__) . '/solfege/solfege_helper.php');
        $helper = 'qtype_music_solfege_helper';
        $errors = self::validate_solfege_common($data);
        $body = isset($data['musictheory_abcbody']) ? trim($data['musictheory_abcbody']) : '';
        if (!empty($data['musictheory_pickupend']) && !empty($data['musictheory_pickup']) && (int) $data['musictheory_firstbar'] != 1) {
            $errors['musictheory_firstbar'] = get_string('validation_firstbar_full', 'qtype_music');
        }
        $metererr = $helper::validate_meter_data($data);
        if ($metererr !== '') {
            $errors['musictheory_showmeter'] = get_string($metererr, 'qtype_music');
        }
        $keyerr = $helper::validate_key_data($data);
        if ($keyerr !== '') {
            $errors['musictheory_showkeychanges'] = get_string($keyerr, 'qtype_music');
        }
        $temposerr = $helper::validate_tempo_data($data);
        if ($temposerr !== '') {
            $errors['musictheory_showtempochanges'] = get_string($temposerr, 'qtype_music');
        }
        if (isset($data['musictheory_musicqtype']) && strpos($data['musictheory_musicqtype'], 'melody') !== false
                && empty($data['musictheory_allowaccidentals']) && preg_match('/[\^_=]/', $body)) {
            $errors['musictheory_abcbody'] = get_string('validation_solfege_accidentals', 'qtype_music');
        }
        // Melodie: het klavier moet alle noten van het juiste antwoord bevatten.
        if (isset($data['musictheory_musicqtype']) && strpos($data['musictheory_musicqtype'], 'melody') !== false
                && isset($data['musictheory_pitchlow']) && isset($data['musictheory_pitchhigh'])) {
            $pitches = qtype_music_solfege_helper::PITCHES;
            $lowidx = array_search($data['musictheory_pitchlow'], $pitches, true);
            $highidx = array_search($data['musictheory_pitchhigh'], $pitches, true);
            if ($lowidx === false || $highidx === false || $lowidx > $highidx) {
                $errors['musictheory_pitchhigh'] = get_string('validation_solfege_range_order', 'qtype_music');
            } else if ($body !== '') {
                $ext = 0;   // klavier heeft precies het gekozen bereik
                $rbar = qtype_music_solfege_helper::bar_from_data($data);
                $rkey = qtype_music_solfege_helper::key_arg_from_data($data);
                $rpk = isset($data['musictheory_pickup']) ? (int) $data['musictheory_pickup'] : 0;
                $rfirst = qtype_music_solfege_helper::bar_first($rbar);
                $range = qtype_music_solfege_helper::body_midi_range(
                        (is_array($rkey) && $rpk > 0 && $rpk < $rfirst) ? qtype_music_solfege_helper::with_lead($body, $rfirst - $rpk) : $body,
                        $rkey, $rbar);
                if ($range && ($range[0] < qtype_music_solfege_helper::pitch_midi($pitches[$lowidx]) - $ext
                        || $range[1] > qtype_music_solfege_helper::pitch_midi($pitches[$highidx]) + $ext)) {
                    $errors['musictheory_abcbody'] = get_string('validation_solfege_outofrange', 'qtype_music');
                }
            }
        }
        if ($body === '' || $helper::total_units($body) == 0) {
            $errors['musictheory_abcbody'] = get_string('validation_solfege_emptybody', 'qtype_music');
        } else {
            $expected = $helper::expected_units_from_data($data);   // opmaat en maten; bij het einde van het stuk is de laatste maat korter
            if ($helper::total_units($body) != $expected) {
                $a = new stdClass();
                $a->got = $helper::durstr($helper::total_units($body));
                $a->expected = $expected;
                $errors['musictheory_abcbody'] = get_string('validation_solfege_wronglength', 'qtype_music', $a);
                // Ook bij het invoerveld voor de maten, want de ABC-notatie kan dichtgeklapt zijn.
                $errors['musictheory_solfege_editorrow'] = $errors['musictheory_abcbody'];
            }
        }
        return $errors;
    }

    /**
     * Validates the random solfege form options.
     *
     * @param array $data The form data.
     * @return array The validation errors.
     */
    public static function validate_solfege_random_options($data) {
        $errors = self::validate_solfege_common($data);
        require_once(dirname(__FILE__) . '/solfege/solfege_helper.php');
        if (!empty($data['musictheory_pickupend']) && !empty($data['musictheory_pickup']) && (int) $data['musictheory_firstbar'] != 1) {
            $errors['musictheory_firstbar'] = get_string('validation_firstbar_full', 'qtype_music');
        }
        $metererr = qtype_music_solfege_helper::validate_meter_data($data);
        if ($metererr !== '') {
            $errors['musictheory_showmeter'] = get_string($metererr, 'qtype_music');
        }
        $keyerr = qtype_music_solfege_helper::validate_key_data($data);
        if ($keyerr !== '') {
            $errors['musictheory_showkeychanges'] = get_string($keyerr, 'qtype_music');
        }
        $temposerr = qtype_music_solfege_helper::validate_tempo_data($data);
        if ($temposerr !== '') {
            $errors['musictheory_showtempochanges'] = get_string($temposerr, 'qtype_music');
        }
        if (isset($data['musictheory_pitchlow']) && isset($data['musictheory_pitchhigh'])) {
            $pitches = qtype_music_solfege_helper::PITCHES;
            $lowidx = array_search($data['musictheory_pitchlow'], $pitches, true);
            $highidx = array_search($data['musictheory_pitchhigh'], $pitches, true);
            if ($lowidx === false || $highidx === false || $lowidx > $highidx) {
                $errors['musictheory_pitchhigh'] = get_string('validation_solfege_range_order', 'qtype_music');
            }
        }
        if (!empty($data['musictheory_allowaccidentals']) && isset($data['musictheory_accidentalprobability'])
                && (int) $data['musictheory_accidentalprobability'] > 0 && empty($data['musictheory_accidentals_random'])) {
            $errors['musictheory_accidentals_random'] = get_string('validation_solfege_noaccidentals', 'qtype_music');
        }
        if (isset($data['musictheory_accidentalprobability']) &&
                ((int) $data['musictheory_accidentalprobability'] < 0 || (int) $data['musictheory_accidentalprobability'] > 100)) {
            $errors['musictheory_accidentalprobability'] = get_string('validation_solfege_restprobability', 'qtype_music');
        }
        if (empty($data['musictheory_durations_random'])) {
            $errors['musictheory_durations_random'] = get_string('validation_solfege_nodurations', 'qtype_music');
        } else {
            require_once(dirname(__FILE__) . '/solfege/solfege_helper.php');
            $bar = qtype_music_solfege_helper::bar_units($data['musictheory_timesignature']);
            if (min(array_map('intval', $data['musictheory_durations_random'])) > $bar) {
                $errors['musictheory_durations_random'] = get_string('validation_solfege_nodurationfits', 'qtype_music');
            }
        }
        if (!empty($data['musictheory_allowrests'])) {
            require_once(dirname(__FILE__) . '/solfege/solfege_helper.php');
            if (empty($data['musictheory_restdurations_random'])) {
                $errors['musictheory_restdurations_random'] = get_string('validation_solfege_norestdurations', 'qtype_music');
            } else if (min(array_map('intval', $data['musictheory_restdurations_random'])) >
                    qtype_music_solfege_helper::bar_units($data['musictheory_timesignature'])) {
                $errors['musictheory_restdurations_random'] = get_string('validation_solfege_nodurationfits', 'qtype_music');
            }
        }
        if (isset($data['musictheory_tupletprobability']) && !empty($data['musictheory_tuplets']) &&
                ((int) $data['musictheory_tupletprobability'] < 0 || (int) $data['musictheory_tupletprobability'] > 100)) {
            $errors['musictheory_tupletprobability'] = get_string('validation_solfege_restprobability', 'qtype_music');
        }
        if (isset($data['musictheory_restprobability']) &&
                ((int) $data['musictheory_restprobability'] < 0 || (int) $data['musictheory_restprobability'] > 100)) {
            $errors['musictheory_restprobability'] = get_string('validation_solfege_restprobability', 'qtype_music');
        }
        return $errors;
    }

    /**
     * Validation shared by all solfege subtypes (tempo range).
     *
     * @param array $data The form data.
     * @return array The validation errors.
     */
    private static function validate_solfege_common($data) {
        $errors = array();
        $tempo = isset($data['musictheory_abctempo']) ? (int) $data['musictheory_abctempo'] : 0;
        $unit = isset($data['musictheory_tempounit']) ? (string) $data['musictheory_tempounit'] : 'q';
        $units = qtype_music_solfege_helper::tempo_units();
        if (!isset($units[$unit])) {
            $unit = 'q';
        }
        $quarter = $tempo * $units[$unit] / 8;
        if ($tempo < 1 || $quarter < 30 || $quarter > 240) {
            $errors['musictheory_abctempo'] = get_string('validation_solfege_tempo', 'qtype_music');
        }
        return $errors;
    }

    /**
     * Validates interval writing form options.
     *
     * It makes sure that a given interval exists and that it can be built
     * on the requested given note. It also checks that the interval would
     * fit in the staff in the requested clef.
     *
     * @param array $data The form data.
     * @return array The validation errors.
     */
    public static function validate_note_options($data) {
        $errors = array();

        $ltr = $data['musictheory_givennoteletter'];
        $acc = $data['musictheory_givennoteaccidental'];
        $reg = $data['musictheory_givennoteregister'];
        $note = new Note($ltr, $acc, $reg);

        // Voortekens: minstens één aangevinkt, en het voorteken van de noot moet daarbij horen.
        if (!empty($data['musictheory_includealterations'])) {
            $codes = array('sharp' => '#', 'b' => 'b', 'x' => 'x', 'bb' => 'bb');
            $ticked = array();
            foreach ($codes as $key => $code) {
                if (!empty($data['musictheory_accidental_' . $key])) {
                    $ticked[] = $code;
                }
            }
            if (!$ticked) {
                $errors['musictheory_accidentals_random_group'] = get_string('validation_noaccidentalsselected', 'qtype_music');
            } else if ($acc !== 'n' && !in_array($acc, $ticked)) {
                $errors['musictheory_givennoteelementgroup'] = get_string('validation_accidentalnotallowed', 'qtype_music');
            }
        }

        if ($data['musictheory_clef'] === 'grandstaff') {
            $staff1 = new Staff('treble');
            $staff2 = new Staff('bass');
            if (!$staff1->noteFitsInStaff($note, 4) && !$staff2->noteFitsInStaff($note, 4)) {
                $errors['musictheory_givennoteelementgroup'] = get_string('validation_noteoutsidestaff', 'qtype_music');
            }
        } else {
            $staff = new Staff($data['musictheory_clef']);
            if (!$staff->noteFitsInStaff($note, 4)) {
                $errors['musictheory_givennoteelementgroup'] = get_string('validation_noteoutsidestaff', 'qtype_music');
            }
        }

        return $errors;
    }

    /**
     * Validates the random note form options: when alterations are included,
     * at least one accidental must be selected.
     *
     * @param array $data The form data.
     * @return array The validation errors.
     */
    public static function validate_note_random_options($data) {
        $errors = array();
        if (!empty($data['musictheory_includealterations'])) {
            $any = false;
            foreach (array('bb', 'b', 'sharp', 'x') as $key) {
                if (!empty($data['musictheory_accidental_' . $key])) {
                    $any = true;
                }
            }
            if (!$any) {
                $errors['musictheory_accidentals_random_group'] = get_string('validation_noaccidentalsselected', 'qtype_music');
            }
        }
        return $errors;
    }

    /**
     * Validates keyboard input form options.
     *
     * It makes sure that the provided keys are within the keyboard boundaries.
     *
     * @param array $data The form data.
     * @return array The validation errors.
     */
    public static function validate_keyboard_input_options($data) {
        $errors = array();

        $ansltr = $data['musictheory_givennoteletter'];
        $ansacc = $data['musictheory_givennoteaccidental'];
        if ($data['musictheory_considerregister'] === "1") {
            $ansreg = $data['musictheory_givennoteregister'];
        } else {
            $ansreg = 4;
        }
        $answernote = new Note($ansltr, $ansacc, $ansreg);
        $answernotepckr = $answernote->getPitchClassKeyboardRegister();
        $answernotepc = $answernotepckr['pitchclass'];
        $answernotereg = $answernotepckr['register'];
        if ($answernotereg === 8 && $answernotepc > 0 ||
                $answernotereg === 0 && $answernotepc < 9) {
            $errors['musictheory_givennoteelementgroup'] = get_string('validation_noteoutsidekeyboard', 'qtype_music');
        }

        if ($data['musictheory_includestaticnote'] === "1") {
            $staticltr = $data['musictheory_staticnoteletter'];
            $staticacc = $data['musictheory_staticnoteaccidental'];
            $staticreg = $data['musictheory_staticnoteregister'];
            $staticnote = new Note($staticltr, $staticacc, $staticreg);
            $staticnotepckr = $staticnote->getPitchClassKeyboardRegister();
            $staticnotepc = $staticnotepckr['pitchclass'];
            $staticnotereg = $staticnotepckr['register'];
            if ($staticnotereg === 8 && $staticnotepc > 0 ||
                    $staticnotereg === 0 && $staticnotepc < 9) {
                $errors['musictheory_staticnoteelementgroup'] = get_string('validation_noteoutsidekeyboard', 'qtype_music');
            }

            if ($data['musictheory_considerregister'] === "1" &&
                    $answernotepc === $staticnotepc &&
                    $answernotereg === $staticnotereg) {
                $errors['musictheory_staticnoteelementgroup'] = get_string('validation_samestaticandgivennote',
                        'qtype_music');
            }
        }

        return $errors;
    }

    /**
     * Validates interval writing form options.
     *
     * It makes sure that a given interval exists and that it can be built
     * on the requested given note. It also checks that the interval would
     * fit in the staff in the requested clef.
     *
     * @param array $data The form data.
     * @return array The validation errors.
     */
    public static function validate_interval_write_options($data) {
        $errors = array();

        if (!Interval::valid_interval($data['musictheory_quality'], $data['musictheory_size'])) {
            $errors['musictheory_intervalelementgroup'] = get_string('validation_qualitymismatch', 'qtype_music');
            return $errors;
        }

        $direction = ($data['musictheory_direction'] == 'above') ? '+' : '-';
        $interval = new Interval($direction, $data['musictheory_quality'], $data['musictheory_size']);
        $ltr = $data['musictheory_givennoteletter'];
        $acc = $data['musictheory_givennoteaccidental'];
        $reg = $data['musictheory_givennoteregister'];
        $givennote = new Note($ltr, $acc, $reg);

        $response = $givennote->getNoteFromInterval($interval);
        if ($response == null) {
            if ($data['musictheory_direction'] == 'above') {
                $errors['musictheory_intervalelementgroup'] = get_string('validation_invalidinterval_above', 'qtype_music');
            } else {
                $errors['musictheory_intervalelementgroup'] = get_string('validation_invalidinterval_below', 'qtype_music');
            }
        }

        if (count($errors) > 0) {
            return $errors;
        }

        $staff = new Staff($data['musictheory_clef']);
        if (!$staff->noteFitsInStaff($response, 4)) {
            $errors['musictheory_givennoteelementgroup'] = get_string('validation_intervaloutsidestaff', 'qtype_music');
        }

        return $errors;
    }

    /**
     * Validates random interval writing form options.
     *
     * It makes sure that at least one combination of possible interval
     * qualities and sizes yields a valid (existing) type of interval.
     *
     * @param array $data The form data.
     * @return array The validation errors.
     */
    public static function validate_interval_write_random_options($data) {
        $errors = array();

        $atleastonevalidcombo = false;
        foreach ($data['musictheory_quality_random'] as $quality) {
            foreach ($data['musictheory_size_random'] as $size) {
                if (Interval::valid_interval($quality, $size)) {
                    $atleastonevalidcombo = true;
                }
            }
        }

        if (!$atleastonevalidcombo) {
            $errors['musictheory_quality_random'] = get_string('validation_interval_novalidcombo', 'qtype_music');
        }

        return $errors;
    }

    /**
     * Validates scale form options.
     *
     * It makes sure that the requested scale can be written in the requested
     * key and mode. It also makes sure that the scale fits in the staff in the
     * requested clef. Finally, for scale identification, it makes sure that the
     * scale type selected for identification is included in the list of possible
     * responses.
     *
     * @param array $data The form data.
     * @return array The validation errors.
     */
    public static function validate_scale_options($data) {
        $errors = array();

        $comptonic = new Note($data['musictheory_givennoteletter'], $data['musictheory_givennoteaccidental'], 4);
        $mode = ($data['musictheory_scaletype'] == 'major') ? 'M' : 'm';
        $validkeys = Tonality::getValidKeys($mode);
        $isvalidtonic = false;
        foreach ($validkeys as $key) {
            if ($comptonic->equals($key->getTonic(), false)) {
                $isvalidtonic = true;
                break;
            }
        }
        if (!$isvalidtonic) {
            $errors['musictheory_givennoteelementgroup'] = get_string('validation_scale_invalidtonic', 'qtype_music');
        }
        $ltr = $data['musictheory_givennoteletter'];
        $acc = $data['musictheory_givennoteaccidental'];
        $reg = $data['musictheory_givennoteregister'];
        $tonic = new Note($ltr, $acc, $reg);
        $staff = new Staff($data['musictheory_clef']);
        $scaletopnote = $tonic->getNoteFromInterval(new Interval('+', 'P', 8));
        if (!$staff->noteFitsInStaff($tonic, 4) || !$staff->noteFitsInStaff($scaletopnote, 4)) {
            $errors['musictheory_givennoteelementgroup'] = get_string('validation_scaleoutsidestaff', 'qtype_music');
        }

        $scaletypeselected = false;
        if ($data['musictheory_musicqtype'] === 'scale-identify') {
            foreach ($data['musictheory_possiblescalesinresponse'] as $scaletype) {
                if ($scaletype === $data['musictheory_scaletype']) {
                    $scaletypeselected = true;
                }
            }
            if (!$scaletypeselected) {
                $errors['musictheory_possiblescalesinresponse'] = get_string('validation_possiblescaletypenotselected',
                                                                             'qtype_music');
            }
        }

        return $errors;
    }

    /**
     * Validates random scale identification form options.
     *
     * It makes sure that all possible scale types selected in the question
     * are included in the list of possible responses.
     *
     * @param array $data The form data.
     * @return array The validation errors.
     */
    public static function validate_scale_id_random_options($data) {

        $errors = array();

        $allscaletypesinresponselist = true;
        foreach ($data['musictheory_scaletype_random'] as $scaletype) {
            $scaletypeselected = false;
            foreach ($data['musictheory_possiblescalesinresponse'] as $scaletypeinresponse) {
                if ($scaletype === $scaletypeinresponse) {
                    $scaletypeselected = true;
                }
            }
            if (!$scaletypeselected) {
                $allscaletypesinresponselist = false;
                break;
            }
        }
        if (!$allscaletypesinresponselist) {
            $errors['musictheory_possiblescalesinresponse'] = get_string('validation_possiblescaletypesnotselected_random',
                                                                         'qtype_music');
        }

        return $errors;
    }

    /**
     * Validates chord quality form options.
     *
     * It makes sure that a given chord quality exists on the given root and is supported.
     *
     * @param array $data The form data.
     * @return array The validation errors.
     */
    public static function validate_chordquality_options($data) {
        $errors = array();

        switch ($data['musictheory_chordquality']) {
            case 'major':
                $quality = 'M';
                break;
            case 'minor':
                $quality = 'm';
                break;
            case 'diminished':
                $quality = 'D';
                break;
            case 'augmented':
                $quality = 'A';
                break;
            default:
                $quality = 'M';
        }
        $root = new Note($data['musictheory_givennoteletter'], $data['musictheory_givennoteaccidental']);
        $chord = new Chord($root, $quality, 0);

        $chordinvalid = false;
        for ($i = 1; $i < $chord->getNumNotes(); $i++) {
            if ($chord->getChordFactor(1 + ($i * 2)) === null) {
                $chordinvalid = true;
                break;
            }
        }

        if ($chordinvalid) {
            $errors['musictheory_givennoteelementgroup'] = get_string('validation_invalidchordquality', 'qtype_music');
        }

        return $errors;
    }

    /**
     * Validates harmonic function form options.
     *
     * It makes sure that a given harmonic function exists and is supported.
     *
     * @param array $data The form data.
     * @return array The validation errors.
     */
    public static function validate_harmonicfunction_options($data) {
        $errors = array();

        $hfprimary = $data['musictheory_hfprimary'];
        $hfinvext = ($data['musictheory_hfinvext'] === 'r') ? '' : $data['musictheory_hfinvext'];
        $hfsecondary = ($data['musictheory_hfsecondary'] === 'none') ? '' : $data['musictheory_hfsecondary'];
        $tonicltr = substr($data['musictheory_keymode'], 0, 1);
        $tonicacc = substr($data['musictheory_keymode'], 1, 1);
        $tonic = new Note($tonicltr, $tonicacc, 4);
        $ismajor = (substr($data['musictheory_keymode'], 2, 1) === 'M');
        $tonality = new Tonality($tonic, $ismajor);

        $hf = new HarmonicFunction($tonality, $hfprimary . $hfinvext . $hfsecondary);
        $validfunction = $hf->isSupported();
        if (!$validfunction) {
            $errors['musictheory_hfelementgroup'] = get_string('validation_harmonicfunctionnotsupported', 'qtype_music');
        }

        if ($validfunction && $data['musictheory_musicqtype'] === 'harmonicfunction-identify') {
            $hftype = $hf->getFunctionType();
            $functionselected = false;
            foreach ($data['musictheory_hfidentifyresponsetypes'] as $responsetype) {
                if ($hftype === $responsetype) {
                    $functionselected = true;
                }
            }
            if (!$functionselected) {
                $errors['musictheory_hfidentifyresponsetypes'] = get_string('validation_harmonicfunctiontypenotselected',
                                                                            'qtype_music');
            }
        }

        return $errors;
    }

}
