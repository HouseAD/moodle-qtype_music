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
 * Settings of the music theory question type.
 *
 * @package    qtype_music
 * @copyright  2026 Roy Huiskes
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/solfege/solfege_helper.php');
require_once(__DIR__ . '/solfege/playback_helper.php');

if ($ADMIN->fulltree) {
    $settings->add(new admin_setting_configtext('qtype_music/playsretentiondays',
            get_string('playsretentiondays', 'qtype_music'),
            get_string('playsretentiondays_desc', 'qtype_music'),
            365, PARAM_INT));
    // Playback en check: opnames van leerlingen.
    $settings->add(new admin_setting_configtext('qtype_music/audioretentiondays',
            get_string('audioretentiondays', 'qtype_music'),
            get_string('audioretentiondays_desc', 'qtype_music'),
            365, PARAM_INT));
    $settings->add(new admin_setting_configtextarea('qtype_music/audioconsent',
            get_string('audioconsent', 'qtype_music'),
            get_string('audioconsent_desc', 'qtype_music'),
            '', PARAM_TEXT, '60', '3'));
    // Standaardwaarden voor geluid (nieuwe vragen en de pagina van de leerling).
    $settings->add(new admin_setting_configcheckbox('qtype_music/defaultkeysound',
            get_string('defaultkeysound', 'qtype_music'), '', 1));
    $settings->add(new admin_setting_configtext('qtype_music/defaultvolume',
            get_string('defaultvolume', 'qtype_music'), get_string('defaultvolume_desc', 'qtype_music'),
            60, PARAM_INT));
    $firstinst = array('' => get_string('defaultinstrument_first', 'qtype_music'));
    $settings->add(new admin_setting_configselect('qtype_music/defaultinstrument_rhythm',
            get_string('defaultinstrument_rhythm', 'qtype_music'), get_string('defaultinstrument_desc', 'qtype_music'),
            '', $firstinst + qtype_music_solfege_helper::instrument_options(false)));
    $settings->add(new admin_setting_configselect('qtype_music/defaultinstrument',
            get_string('defaultinstrument', 'qtype_music'), get_string('defaultinstrument_desc', 'qtype_music'),
            '', $firstinst + qtype_music_solfege_helper::instrument_options(true)));
    // Playback en check: hoe precies moet de leerling spelen bij Streng, Normaal en Ruim.
    $statsurl = new moodle_url('/question/type/music/solfege/playbackstats.php');
    $settings->add(new admin_setting_heading('qtype_music/pbtol_heading',
            get_string('pbtol_heading', 'qtype_music'),
            get_string('pbtol_heading_desc', 'qtype_music') . ' ' .
            html_writer::link($statsurl, get_string('pbstats_link', 'qtype_music'))));
    $pbdefaults = qtype_music_playback_helper::level_defaults();
    // Groep 1: timing, per niveau.
    $settings->add(new admin_setting_heading('qtype_music/pbtol_timing_heading',
            get_string('pbtol_timing_heading', 'qtype_music'), get_string('pbtol_timing_heading_desc', 'qtype_music')));
    foreach ($pbdefaults as $lvl => $d) {
        $name = get_string('playback_strict_' . $lvl, 'qtype_music');
        $settings->add(new admin_setting_configtext('qtype_music/pbtol_' . $lvl . '_min',
                get_string('pbtol_min', 'qtype_music', $name), get_string('pbtol_min_desc', 'qtype_music'),
                $d['min'], PARAM_INT));
        $settings->add(new admin_setting_configtext('qtype_music/pbtol_' . $lvl . '_max',
                get_string('pbtol_max', 'qtype_music', $name), '', $d['max'], PARAM_INT));
        $settings->add(new admin_setting_configtext('qtype_music/pbtol_' . $lvl . '_frac',
                get_string('pbtol_frac', 'qtype_music', $name), get_string('pbtol_frac_desc', 'qtype_music'),
                $d['frac'], PARAM_INT));
    }
    // Groep 2: toonhoogte, per niveau.
    $settings->add(new admin_setting_heading('qtype_music/pbpitch_heading',
            get_string('pbpitch_heading', 'qtype_music'), get_string('pbpitch_heading_desc', 'qtype_music')));
    foreach ($pbdefaults as $lvl => $d) {
        $name = get_string('playback_strict_' . $lvl, 'qtype_music');
        $settings->add(new admin_setting_configtext('qtype_music/pbpitch_' . $lvl,
                get_string('pbpitch', 'qtype_music', $name), '', $d['cents'], PARAM_INT));
    }
    // Inleidende vraagtekst per vraagtype (leeg = standaardtekst van de plugin).
    $settings->add(new admin_setting_heading('qtype_music/qt_heading',
            get_string('qt_heading', 'qtype_music'), get_string('qt_heading_desc', 'qtype_music')));
    foreach (qtype_music_solfege_helper::question_text_keys() as $qtkey) {
        $settings->add(new admin_setting_configtextarea('qtype_music/qt_' . $qtkey,
                get_string('qt_label_' . $qtkey, 'qtype_music'),
                get_string('qt_setting_desc', 'qtype_music', get_string('questiontext_' . $qtkey, 'qtype_music')),
                '', PARAM_RAW, '60', '4'));
    }
    // Solfège-vraagteksten (onderaan): ritme, ritme willekeurig, melodie, melodie willekeurig.
    $solfegetexts = array(
        'defaulttext_rhythm'        => get_string('questiontext_solfege_rhythm', 'qtype_music'),
        'defaulttext_rhythm_random' => '',
        'defaulttext_melody'        => get_string('questiontext_solfege_melody', 'qtype_music'),
        'defaulttext_melody_random' => '',
    );
    foreach ($solfegetexts as $key => $default) {
        $settings->add(new admin_setting_configtextarea('qtype_music/' . $key,
                get_string($key, 'qtype_music'),
                get_string($default === '' ? 'defaulttext_random_desc' : 'defaulttext_desc', 'qtype_music'),
                $default, PARAM_RAW, '60', '4'));
    }
}
