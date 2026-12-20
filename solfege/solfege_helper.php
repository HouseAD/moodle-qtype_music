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
// Solfege-uitbreiding voor qtype_music.
defined('MOODLE_INTERNAL') || die();

/**
 * Hulpfuncties voor ritme- en melodievragen.
 * Alle lengtes zijn in 1/32 (L:1/32): hele noot = 32, kwart = 8, gepunteerde kwart = 12.
 */
class qtype_music_solfege_helper {

    const PITCHES = array('C,', 'D,', 'E,', 'F,', 'G,', 'A,', 'B,', 'C', 'D', 'E', 'F', 'G', 'A', 'B',
                          'c', 'd', 'e', 'f', 'g', 'a', 'b', "c'");

    const BASEURL = '/question/type/music/solfege/';

    public static function timesignatures() {
        return array('2/4' => '2/4', '3/4' => '3/4', '4/4' => '4/4', '5/4' => '5/4', '6/4' => '6/4', '7/4' => '7/4', '2/2' => '2/2', '3/2' => '3/2',
                     '3/8' => '3/8', '4/8' => '4/8', '5/8' => '5/8', '6/8' => '6/8', '7/8' => '7/8', '8/8' => '8/8', '9/8' => '9/8',
                     '10/8' => '10/8', '11/8' => '11/8', '12/8' => '12/8');
    }

    /** Mogelijke telverdelingen per maatsoort (alleen maatsoorten zonder vaste indeling). */
    public static function grouping_options($ts) {
        $all = array(
            '5/4' => array('2-3', '3-2'),
            '7/4' => array('2-2-3', '2-3-2', '3-2-2'),
            '4/8' => array('2-2'),
            '5/8' => array('2-3', '3-2'),
            '7/8' => array('2-2-3', '2-3-2', '3-2-2'),
            '8/8' => array('3-3-2', '3-2-3', '2-3-3'),
            '9/8' => array('3-3-3', '2-2-2-3'),
            '10/8' => array('3-3-2-2', '2-3-3-2', '2-2-3-3', '3-2-3-2'),
            '11/8' => array('3-3-3-2', '2-3-3-3', '3-2-3-3', '3-3-2-3'),
        );
        return isset($all[$ts]) ? $all[$ts] : array();
    }

    /** Alle waarden die het keuzemenu kan hebben ('' = standaard). */
    public static function all_groupings() {
        return array('2-3', '3-2', '2-2-3', '2-3-2', '3-2-2', '3-3-3', '2-2-2-3', '3-3-2', '3-2-3', '2-3-3',
                     '3-3-2-2', '2-3-3-2', '2-2-3-3', '3-2-3-2', '3-3-3-2', '2-3-3-3', '3-2-3-3', '3-3-2-3', '2-2');
    }

    /** Standaardverdeling: 5/8 en 7/8 hebben altijd een verdeling; de andere maatsoorten de gewone tellen. */
    public static function default_grouping($ts) {
        $d = array('4/8' => '2-2', '5/8' => '2-3', '7/8' => '2-2-3', '8/8' => '3-3-2', '10/8' => '3-3-2-2', '11/8' => '3-3-3-2');
        return isset($d[$ts]) ? $d[$ts] : '';
    }

    /** Geldige verdeling voor deze maatsoort: de gekozen, anders de standaard. */
    public static function normalise_grouping($ts, $grouping) {
        $grouping = (string) $grouping;
        if ($grouping !== '' && in_array($grouping, self::grouping_options($ts), true)) {
            return $grouping;
        }
        return self::default_grouping($ts);
    }

    /** Lengtes (1/32) van de tellen in één maat: de gekozen telverdeling of anders gelijke tellen. */
    public static function beat_pattern($ts, $grouping = '') {
        $g = self::normalise_grouping($ts, $grouping);
        $parts = explode('/', $ts);
        $den = count($parts) == 2 ? (int) $parts[1] : 4;
        if ($g !== '' && ($den == 4 || $den == 8)) {
            $unit = ($den == 4) ? 8 : 4;
            return array_map(function($n) use ($unit) {
                return (int) $n * $unit;
            }, explode('-', $g));
        }
        $beat = self::beat_units($ts);
        return array_fill(0, max(1, (int) round(self::bar_units($ts) / $beat)), $beat);
    }

    /** Swing: percentage van de tel dat de eerste van twee achtsten duurt (50 = recht, 67 = triool). */
    /** Teksten voor het importeren van MusicXML/MIDI in het bewerkformulier. */
    public static function import_strings() {
        $out = array();
        foreach (array('title', 'hint', 'first', 'count', 'done', 'e_read', 'e_xml', 'e_midi', 'e_nonotes', 'e_zip', 'e_nomeasures', 'e_generic', 'w_parts', 'w_voices', 'w_chords', 'w_tuplet', 'w_rounded', 'w_tracks', 'w_overlap', 'w_measurelen', 'w_pickup', 'w_pickupend', 'w_accidentals', 'w_meter', 'w_meterchange', 'w_keychange', 'w_tempochange', 'w_key', 'w_toomany', 'w_cut', 'w_doubleacc', 'w_range', 'w_nonotes', 'w_tempo', 'oct_label', 'oct_up', 'oct_down', 'oct_range', 'poly_hint', 'poly_title', 'poly_done', 'poly_more') as $k) {
            $out[$k] = get_string('solfege_imp_' . $k, 'qtype_music');
        }
        return $out;
    }

    /** Teksten voor het kiezen van lege plekken in het bewerkformulier. */
    public static function gaps_strings() {
        $out = array();
        foreach (array('title', 'hint', 'measure', 'pickup', 'clear', 'count', 'none', 'nobody') as $k) {
            $out[$k] = get_string('solfege_gapsui_' . $k, 'qtype_music');
        }
        return $out;
    }

    public static function swing_options() {
        $out = array(0 => get_string('solfege_swing_none', 'qtype_music'));
        foreach (array(55, 60, 67, 75) as $p) {
            $out[$p] = get_string('solfege_swing_' . $p, 'qtype_music');
        }
        return $out;
    }

    public static function keys() {
        $k = array_merge(self::MAJOR_KEYS, self::MINOR_KEYS);
        return array_combine($k, $k);
    }

    /** Toonsoorten op volgorde van de voortekens (van veel mollen naar veel kruisen). */
    const MAJOR_KEYS = array('Cb', 'Gb', 'Db', 'Ab', 'Eb', 'Bb', 'F', 'C', 'G', 'D', 'A', 'E', 'B', 'F#', 'C#');
    const MINOR_KEYS = array('Abm', 'Ebm', 'Bbm', 'Fm', 'Cm', 'Gm', 'Dm', 'Am', 'Em', 'Bm', 'F#m', 'C#m', 'G#m', 'D#m', 'A#m');

    /** Voor het keuzemenu: de toonsoorten verdeeld in groepen majeur en mineur. */
    public static function key_groups() {
        return array(
            get_string('solfege_key_major', 'qtype_music') => array_combine(self::MAJOR_KEYS, self::MAJOR_KEYS),
            get_string('solfege_key_minor', 'qtype_music') => array_combine(self::MINOR_KEYS, self::MINOR_KEYS));
    }

    /** Namen van de 128 General MIDI-instrumenten zoals abcjs/midi-js-soundfonts ze noemt (index = programmanummer). */
    const GM_NAMES = 'acoustic_grand_piano,bright_acoustic_piano,electric_grand_piano,honkytonk_piano,electric_piano_1,electric_piano_2,harpsichord,clavinet,celesta,glockenspiel,music_box,vibraphone,marimba,xylophone,tubular_bells,dulcimer,drawbar_organ,percussive_organ,rock_organ,church_organ,reed_organ,accordion,harmonica,tango_accordion,acoustic_guitar_nylon,acoustic_guitar_steel,electric_guitar_jazz,electric_guitar_clean,electric_guitar_muted,overdriven_guitar,distortion_guitar,guitar_harmonics,acoustic_bass,electric_bass_finger,electric_bass_pick,fretless_bass,slap_bass_1,slap_bass_2,synth_bass_1,synth_bass_2,violin,viola,cello,contrabass,tremolo_strings,pizzicato_strings,orchestral_harp,timpani,string_ensemble_1,string_ensemble_2,synth_strings_1,synth_strings_2,choir_aahs,voice_oohs,synth_choir,orchestra_hit,trumpet,trombone,tuba,muted_trumpet,french_horn,brass_section,synth_brass_1,synth_brass_2,soprano_sax,alto_sax,tenor_sax,baritone_sax,oboe,english_horn,bassoon,clarinet,piccolo,flute,recorder,pan_flute,blown_bottle,shakuhachi,whistle,ocarina,lead_1_square,lead_2_sawtooth,lead_3_calliope,lead_4_chiff,lead_5_charang,lead_6_voice,lead_7_fifths,lead_8_bass__lead,pad_1_new_age,pad_2_warm,pad_3_polysynth,pad_4_choir,pad_5_bowed,pad_6_metallic,pad_7_halo,pad_8_sweep,fx_1_rain,fx_2_soundtrack,fx_3_crystal,fx_4_atmosphere,fx_5_brightness,fx_6_goblins,fx_7_echoes,fx_8_scifi,sitar,banjo,shamisen,koto,kalimba,bagpipe,fiddle,shanai,tinkle_bell,agogo,steel_drums,woodblock,taiko_drum,melodic_tom,synth_drum,reverse_cymbal,guitar_fret_noise,breath_noise,seashore,bird_tweet,telephone_ring,helicopter,applause,gunshot';

    /** Percussiegeluiden (General MIDI-slagwerknoot => taalsleutel) voor ritmevragen. */
    public static function percussion_notes() {
        return array(75 => 'claves', 76 => 'woodblock_high', 77 => 'woodblock_low', 37 => 'sidestick',
                     56 => 'cowbell', 39 => 'handclap', 81 => 'triangle');
    }

    /**
     * Beschikbare instrumenten voor de keuzelijsten: waarde => label.
     * Bron: de mappen <naam>-mp3 (met de losse noten) in solfege/soundfonts/; nieuwe mappen verschijnen vanzelf.
     * Een oud bestand <naam>-mp3.js telt ook nog mee, maar is niet meer nodig.
     * Zonder lokale bestanden: een korte lijst uit de online soundfont van abcjs.
     * Percussie ("perc_<noot>") alleen voor ritmevragen ($melodic = false).
     */
    public static function instrument_options($melodic) {
        global $CFG;
        $gm = explode(',', self::GM_NAMES);
        $names = array();
        $found = self::local_soundfonts();
        $haveperc = false;
        if ($found) {
            foreach ($found as $n) {
                if ($n === 'percussion') {
                    $haveperc = true;
                } else if (in_array($n, $gm, true)) {
                    $names[] = $n;
                }
            }
            sort($names);
        } else {
            $names = array('acoustic_grand_piano', 'acoustic_guitar_nylon', 'violin', 'flute', 'clarinet', 'trumpet',
                           'marimba', 'xylophone');
        }
        $out = array();
        foreach ($names as $n) {
            $out[$n] = ucfirst(str_replace('_', ' ', $n));
        }
        if ($haveperc && !$melodic) {
            foreach (self::percussion_notes() as $note => $key) {
                $out['perc_' . $note] = get_string('solfege_perc_' . $key, 'qtype_music');
            }
        }
        return $out;
    }

    /**
     * Instrumentenlijst voor de leerling (voor JS): de selectie van de docent, beperkt tot wat er is;
     * een lege selectie betekent alles wat beschikbaar is.
     */
    public static function instruments_for(array $selected, $melodic) {
        $avail = self::instrument_options($melodic);
        $gm = explode(',', self::GM_NAMES);
        $out = array();
        foreach ($avail as $value => $label) {
            if ($selected && !in_array($value, $selected, true)) {
                continue;
            }
            $item = array('value' => $value, 'label' => $label);
            if (strpos($value, 'perc_') === 0) {
                $item['note'] = (int) substr($value, 5);
            } else {
                $item['program'] = (int) array_search($value, $gm, true);
            }
            $out[] = $item;
        }
        return $out;
    }

    /** Standaardinstrument: ritmevragen hebben een eigen instelling. */
    public static function default_instrument($melodic) {
        return (string) self::setting($melodic ? 'defaultinstrument' : 'defaultinstrument_rhythm', '');
    }

    /** Site-instelling (Site-beheer > Plugins > Vraagtypen > Music theory), met terugval. */
    public static function setting($name, $default) {
        $v = get_config('qtype_music', $name);
        return ($v === false || $v === null || $v === '') ? $default : $v;
    }

    /**
     * Toon bij invoer voor de andere vraagtypes (noot, interval, toonladder, akkoord schrijven): laadt abcjs en
     * solfege.js en koppelt de geluidsbalk aan het verborgen antwoordveld.
     */
    public static function add_entry_sound($inputname, $question = null) {
        global $PAGE;
        if ($question !== null && empty($question->musictheory_entrysound)) {
            return;   // de docent heeft de geluidsbalk uitgezet (standaard uit)
        }
        $PAGE->requires->js(self::abcjs_url());
        $PAGE->requires->js(new moodle_url(self::BASEURL . 'js/solfege.js'));
        $cfg = array(
            'inputname' => $inputname,
            'readonly' => false,
            'instruments' => self::instruments_for(array(), true),
            'defaultInstrument' => (string) self::setting('defaultinstrument', ''),
            'defaultVolume' => (int) self::setting('defaultvolume', 60),
            'defaultOn' => (bool) self::setting('defaultkeysound', 1),
            'soundFontUrl' => self::soundfont_url(),
            'strings' => self::js_strings(),
        );
        $PAGE->requires->js_init_code('window.qtypeSolfege.entrySound(' . json_encode($cfg) . ');', true);
    }

    /** Inleidende vraagtekst voor een vraagtype: site-instelling (qt_<sleutel>), anders de taalstring questiontext_<sleutel>. */
    public static function question_text_string($key) {
        $cfg = get_config('qtype_music', 'qt_' . $key);
        if ($cfg !== false && trim((string) $cfg) !== '') {
            return trim($cfg);
        }
        return get_string('questiontext_' . $key, 'qtype_music');
    }

    /** Sleutels van de vraagtypes waarvan de standaardtekst in de site-instellingen kan worden aangepast. */
    public static function question_text_keys() {
        return array('note_write', 'note_identify', 'keyboard_input', 'keysignature_write', 'keysignature_identify_major', 'keysignature_identify_minor', 'interval_write_above', 'interval_write_below', 'interval_identify', 'scale_write', 'scale_write_melodic', 'scale_identify', 'chordquality_write', 'chordquality_identify', 'harmonicfunction_write', 'harmonicfunction_identify');
    }

    /** Vraagtypes waarbij de docent kan kiezen of de leerling zijn invoer hoort (geluidsbalk). */
    public static function entrysound_types() {
        return array('note-write', 'note-write-random', 'keyboard-input', 'interval-write', 'interval-write-random', 'scale-write', 'scale-write-random', 'chordquality-write', 'chordquality-write-random', 'harmonicfunction-write', 'harmonicfunction-write-random');
    }

    public static function uses_entrysound($type) {
        return in_array($type, self::entrysound_types(), true);
    }

    /** True als de vraagtekst van de docent echt inhoud heeft (tekst of media). */
    public static function has_text($html) {
        $plain = strip_tags((string) $html, '<img><iframe><video><audio><object><embed><svg>');
        $plain = trim(str_replace("\xC2\xA0", ' ', html_entity_decode($plain)));
        return $plain !== '';
    }

    /** Standaardvraagtekst: site-instelling, anders de taalstring. */
    public static function default_text($melodic, $random = false) {
        $base = $melodic ? 'defaulttext_melody' : 'defaulttext_rhythm';
        // Willekeurige variant: eigen tekst, anders die van de gewone variant.
        $names = $random ? array($base . '_random', $base) : array($base);
        foreach ($names as $name) {
            $cfg = get_config('qtype_music', $name);
            if ($cfg !== false && trim((string) $cfg) !== '') {
                return trim($cfg);
            }
        }
        return get_string($melodic ? 'questiontext_solfege_melody' : 'questiontext_solfege_rhythm', 'qtype_music');
    }

    public static function durations() {
        $out = array();
        foreach (array(32, 16, 8, 4, 2, 1, 24, 12, 6, 3) as $d) {
            $out[$d] = get_string('solfege_dur_' . $d, 'qtype_music');
        }
        return $out;
    }

    public static function rest_durations() {
        $out = array();
        foreach (array(32, 16, 8, 4, 2, 1, 24, 12, 6, 3) as $d) {
            $out[$d] = get_string('solfege_rest_' . $d, 'qtype_music');
        }
        return $out;
    }

    const PLAYS_TABLE = 'qtype_music_plays';

    /** Aantal keer dat deze gebruiker de opgave/het antwoord heeft afgespeeld (0 als er niets is). */
    public static function get_plays($userid, $usageid, $slot, $kind) {
        global $DB;
        if (!$DB->get_manager()->table_exists(self::PLAYS_TABLE)) {
            return 0;
        }
        $rec = $DB->get_record(self::PLAYS_TABLE, array('userid' => $userid, 'usageid' => $usageid,
                'slot' => $slot, 'kind' => $kind), 'id, plays');
        return $rec ? (int) $rec->plays : 0;
    }

    /** Verhoogt de teller met 1 en geeft de nieuwe stand terug. Roep aan binnen een lock. */
    public static function add_play($userid, $usageid, $slot, $kind) {
        global $DB;
        $rec = $DB->get_record(self::PLAYS_TABLE, array('userid' => $userid, 'usageid' => $usageid,
                'slot' => $slot, 'kind' => $kind));
        if ($rec) {
            $rec->plays = (int) $rec->plays + 1;
            $rec->timemodified = time();
            $DB->update_record(self::PLAYS_TABLE, $rec);
            return (int) $rec->plays;
        }
        $DB->insert_record(self::PLAYS_TABLE, (object) array('userid' => $userid, 'usageid' => $usageid,
                'slot' => $slot, 'kind' => $kind, 'plays' => 1, 'timemodified' => time()));
        return 1;
    }

    /** Keuzelijst voor het aftellen vóór het afspelen. */
    public static function countin_options() {
        return array(
            0 => get_string('solfege_countin_off', 'qtype_music'),
            1 => get_string('solfege_countin_on', 'qtype_music'),
            2 => get_string('solfege_countin_optional', 'qtype_music'),
        );
    }

    /** Keuzelijst voor het maximum aantal keer afspelen (0 = onbeperkt, -1 = niet toegestaan). */
    public static function maxplays_options($allownotallowed) {
        $out = array(0 => get_string('solfege_unlimited', 'qtype_music'));
        if ($allownotallowed) {
            $out[-1] = get_string('solfege_notallowed', 'qtype_music');
        }
        foreach (array(1, 2, 3, 4, 5, 6, 8, 10) as $n) {
            $out[$n] = (string) $n;
        }
        return $out;
    }

    /** Keuzelijst met toonhoogtes; de waarde is de ABC-naam, de tekst de gewone naam (C4 = middelste C). */
    public static function pitch_options() {
        $out = array();
        foreach (self::PITCHES as $p) {
            $out[$p] = self::pitch_label($p);
        }
        return $out;
    }

    public static function pitch_label($base) {
        $octave = (ctype_lower($base[0]) ? 5 : 4) + substr_count($base, "'") - substr_count($base, ',');
        return strtoupper($base[0]) . $octave;
    }

    /** MIDI-nummer van een natuurlijke ABC-toon zoals in PITCHES ("C," = 48, "C" = 60, "c" = 72). */
    public static function pitch_midi($base) {
        return self::midi_number($base, 0);
    }

    /** Laagste en hoogste klinkende toon (MIDI) in een body, of null bij alleen rusten. */
    public static function body_midi_range($body, $key, $bar) {
        $min = null;
        $max = null;
        foreach (self::resolve_events(self::parse($body), $key, $bar, true) as $e) {
            if ($e['rest'] || !preg_match('/^m(\d+)$/', (string) $e['pitch'], $m)) {
                continue;
            }
            $n = (int) $m[1];
            $min = ($min === null) ? $n : min($min, $n);
            $max = ($max === null) ? $n : max($max, $n);
        }
        return ($min === null) ? null : array($min, $max);
    }

    /** Lokale abcjs 6.7.3 als die bestaat, anders dezelfde vastgepinde versie op internet. */
    public static function abcjs_url() {
        global $CFG;
        $local = self::BASEURL . 'js/abcjs_basic_6.7.3-min.js';
        if (file_exists($CFG->dirroot . $local)) {
            // Met de wijzigingstijd erachter haalt de browser na een wissel altijd het goede bestand op.
            return new moodle_url($local, array('v' => filemtime($CFG->dirroot . $local)));
        }
        return new moodle_url('https://cdn.jsdelivr.net/npm/abcjs@6.7.3/dist/abcjs-basic-min.js');
    }

    /** Namen van de lokaal aanwezige instrumenten: mappen <naam>-mp3 (of oude bestanden <naam>-mp3.js). */
    public static function local_soundfonts() {
        global $CFG;
        $base = $CFG->dirroot . self::BASEURL . 'soundfonts/';
        $names = array();
        foreach ((array) glob($base . '*-mp3', GLOB_ONLYDIR) as $d) {
            $names[basename($d, '-mp3')] = true;
        }
        foreach ((array) glob($base . '*-mp3.js') as $f) {
            $names[basename($f, '-mp3.js')] = true;
        }
        return array_keys($names);
    }

    /**
     * Lokale map met geluidsbestanden (solfege/soundfonts/). Staan daar geen instrumentmappen in,
     * dan geeft dit '' terug en gebruikt abcjs zijn standaardlocatie op internet.
     */
    public static function soundfont_url() {
        global $CFG;
        $dir = self::BASEURL . 'soundfonts/';
        if (self::local_soundfonts()) {
            return (new moodle_url($dir))->out(false);
        }
        return '';
    }

    /** Teksten voor de JS-kant. */
    public static function js_strings() {
        $keys = array('exercise', 'youranswer', 'correctanswer', 'play', 'stop', 'playanswer', 'noaudio',
                      'btn_note', 'btn_rest', 'btn_dot', 'btn_tie', 'btn_delete', 'btn_clear',
                      'loading', 'error', 'nosynth', 'accidental', 'noaccidental', 'countin_short', 'spelling_auto', 'volume', 'instrument', 'keysound_short', 'wrong_legend', 'rewind', 'seek_hint', 'draw_on', 'draw_off', 'draw_on_short', 'draw_off_short', 'gaps_legend', 'btn_overwrite', 'btn_insert', 'btn_overwrite_short', 'btn_insert_short', 'dur_32', 'dur_16', 'dur_8', 'dur_4', 'dur_2', 'dur_1', 'cap_dur_32', 'cap_dur_16', 'cap_dur_8', 'cap_dur_4', 'cap_dur_2', 'cap_dur_1', 'cap_rest_32', 'cap_rest_16', 'cap_rest_8', 'cap_rest_4', 'cap_rest_2', 'cap_rest_1',
                      'tup_label', 'tup_3_2', 'tup_2_3', 'tup_4_3', 'tup_5_4', 'tup_6_4', 'tup_7_4',
                      'tup_span_4', 'tup_span_8', 'tup_span_12', 'tup_span_16', 'tup_span_32', 'tup_nofit',
                      'midi_range', 'midi_nokey', 'midi_full', 'midi_full1', 'midi_nofit');
        $out = array();
        foreach ($keys as $k) {
            $out[$k] = get_string('solfege_' . $k, 'qtype_music');
        }
        // Teksten met plaatshouders die de JS zelf invult.
        $out['playsleft'] = get_string('solfege_playsleft', 'qtype_music', array('left' => '{left}', 'max' => '{max}'));
        $out['playsnone'] = get_string('solfege_playsnone', 'qtype_music', array('max' => '{max}'));
        return $out;
    }

    /** Lengte van een maat in 1/32, bv. 4/4 => 32, 6/8 => 24. */
    public static function bar_units($ts) {
        $parts = explode('/', $ts);
        if (count($parts) != 2 || (int)$parts[1] == 0) {
            return 32;
        }
        return (int)((int)$parts[0] * 32 / (int)$parts[1]);
    }

    /** Splitst een lengte in toegestane notenwaarden (incl. gepunteerd). */
    public static function decompose($n) {
        $out = array();
        foreach (array(32, 24, 16, 12, 8, 6, 4, 3, 2, 1) as $u) {
            while ($n >= $u) {
                $out[] = $u;
                $n -= $u;
            }
        }
        return $out;
    }

    /** Antimetrische figuren die de leerling kan kiezen: code "p:q:duur" (p noten in de tijd van q, over een tijd van `duur` in 1/32). */
    public static function tuplet_codes() {
        return array('3:2:8', '3:2:16', '3:2:4', '2:3:12', '4:3:12', '5:4:8', '6:4:8', '7:4:8', '7:4:16', '5:4:16', '6:4:16', '3:2:32');
    }

    /** Keuzelijst voor het docentformulier: code => tekst. */
    public static function tuplet_options() {
        $out = array();
        foreach (self::tuplet_codes() as $c) {
            $out[$c] = get_string('solfege_tupopt_' . str_replace(':', '_', $c), 'qtype_music');
        }
        return $out;
    }

    /** Welke antimetrische figuren ("p:q:duur") komen in een body voor? Lege lijst als er geen zijn. */
    public static function tuplet_codes_used($body) {
        $sum = array();
        $info = array();
        foreach (self::parse($body) as $e) {
            if (!empty($e['tup'])) {
                $g = $e['tup']['gid'];
                $sum[$g] = (isset($sum[$g]) ? $sum[$g] : 0) + $e['dur'];
                $info[$g] = $e['tup']['p'] . ':' . $e['tup']['q'];
            }
        }
        $codes = array();
        foreach ($sum as $g => $span) {
            $codes[$info[$g] . ':' . (int) round($span)] = true;
        }
        return array_keys($codes);
    }

    /** Alleen bekende codes, zonder dubbelen. */
    public static function normalise_tuplets($list) {
        if (!is_array($list)) {
            $list = ($list === '' || $list === null) ? array() : explode(',', (string) $list);
        }
        return array_values(array_intersect(self::tuplet_codes(), array_map('trim', $list)));
    }

    /** Rekeneenheid voor antimetrische figuren: 1/32 verdeeld in 2520 stappen (deelbaar door 2 t/m 10). */
    const TICKS = 2520;

    /** Rondt een tijd (in 1/32) af op de rekeneenheid, zodat gelijke tijden ook gelijke getallen zijn. */
    public static function snap($x) {
        return round($x * self::TICKS) / self::TICKS;
    }

    /** Tijd (in 1/32) als geheel aantal stappen van de rekeneenheid. */
    public static function ticks($x) {
        return (int) round($x * self::TICKS);
    }

    /** Duur voor in een vergelijkingstekst: een geheel getal, of (bij antimetrische figuren) het aantal stappen met een t. */
    public static function durstr($d) {
        return (abs($d - round($d)) < 1e-9) ? (string) (int) round($d) : (self::ticks($d) . 't');
    }

    /** Hoeveel noten een tuplet standaard vervangt: (3 = 3 in de tijd van 2 enz. (ABC-standaard, eenvoudige maat). */
    protected static function tuplet_default_q($p) {
        $map = array(2 => 3, 3 => 2, 4 => 3, 5 => 2, 6 => 2, 7 => 2, 8 => 3, 9 => 2);
        return isset($map[$p]) ? $map[$p] : 2;
    }

    /**
     * Body => lijst van events. Maatstrepen worden genegeerd. Een antimetrische figuur "(p:q:r" (p noten in de tijd van q,
     * r noten lang) geeft de noten hun werkelijke duur; die events hebben ook 'tup' (p, q, r, eerste, gewone duur).
     */
    public static function parse($body) {
        $events = array();
        // 'x' = nog lege plek van de leerling (alleen bij vragen met lege plekken); telt overal als rust.
        preg_match_all('/\((\d+)(?::(\d*))?(?::(\d*))?|([\^_=]*[A-Ga-g][,\']*|[zx])(\d*)(-?)/', (string)$body, $m, PREG_SET_ORDER);
        $p = $q = $left = 0;
        $gid = 0;
        $first = false;
        foreach ($m as $t) {
            if ($t[0][0] === '(') {
                $p = max(1, (int) $t[1]);
                $q = (isset($t[2]) && $t[2] !== '') ? max(1, (int) $t[2]) : self::tuplet_default_q($p);
                $left = (isset($t[3]) && $t[3] !== '') ? max(1, (int) $t[3]) : $p;
                $gid++;
                $first = true;
                continue;
            }
            $isrest = ($t[4] === 'z' || $t[4] === 'x');
            $nominal = ($t[5] === '') ? 1 : (int) $t[5];
            $dur = $nominal;
            $tup = null;
            if ($left > 0) {
                $d = $nominal * $q / $p;
                $dur = (abs($d - round($d)) < 1e-9) ? (int) round($d) : self::snap($d);
                $tup = array('p' => $p, 'q' => $q, 'r' => $left === 0 ? 0 : $left, 'first' => $first, 'nom' => $nominal, 'gid' => $gid);
                $first = false;
                $left--;
            }
            $events[] = array(
                'rest'  => $isrest,
                'pitch' => $isrest ? null : $t[4],
                'dur'   => $dur,
                'tie'   => (isset($t[6]) && $t[6] === '-'),
                'tup'   => $tup,
            );
        }
        // 'r' = hoeveel noten de figuur telt (voor het terugschrijven); eerst tellen per figuur.
        $count = array();
        foreach ($events as $e) {
            if ($e['tup']) {
                $g = $e['tup']['gid'];
                $count[$g] = isset($count[$g]) ? $count[$g] + 1 : 1;
            }
        }
        foreach ($events as $i => $e) {
            if ($e['tup']) {
                $events[$i]['tup']['r'] = $count[$e['tup']['gid']];
            }
        }
        return $events;
    }

    /** Eén event als ABC-tekst; voor het eerste event van een antimetrische figuur komt de aanduiding "(p:q:r" ervoor. */
    public static function event_token($e, $blank = null) {
        $nom = $e['tup'] ? $e['tup']['nom'] : $e['dur'];
        $tok = ($blank !== null) ? $blank : ($e['rest'] ? 'z' : $e['pitch']);
        $tok .= $nom . (($e['tie'] && !$e['rest'] && $blank === null) ? '-' : '');
        if ($e['tup'] && $e['tup']['first']) {
            $tok = '(' . $e['tup']['p'] . ':' . $e['tup']['q'] . ':' . $e['tup']['r'] . ' ' . $tok;
        }
        return $tok;
    }

    /**
     * Lege plekken voor de leerling: "32-64,96-104" (begin-eind in 1/32 vanaf het begin van de body) wordt een gesorteerde
     * lijst array(array(begin, eind), ...), samengevoegd waar ze aansluiten en afgekapt op de totale lengte.
     */
    public static function parse_gaps($str, $total) {
        $list = array();
        if (preg_match_all('/(\d+)-(\d+)/', (string) $str, $m, PREG_SET_ORDER)) {
            foreach ($m as $t) {
                $s = (int) $t[1];
                $e = min((int) $t[2], (int) $total);
                if ($e > $s) {
                    $list[] = array($s, $e);
                }
            }
        }
        usort($list, function($a, $b) {
            return $a[0] - $b[0];
        });
        $merged = array();
        foreach ($list as $g) {
            $n = count($merged);
            if ($n && $g[0] <= $merged[$n - 1][1]) {
                $merged[$n - 1][1] = max($merged[$n - 1][1], $g[1]);
            } else {
                $merged[] = $g;
            }
        }
        return $merged;
    }

    /** Overlapt het stuk [s, e) met een lege plek? */
    public static function overlaps_gap(array $gaps, $s, $e) {
        foreach ($gaps as $g) {
            if ($g[0] < $e && $g[1] > $s) {
                return true;
            }
        }
        return false;
    }

    /**
     * Vervangt elke lege plek in de body door één rust of lege plek met de lengte van de plek (zo lekt het juiste
     * antwoord niet): $blank = 'z' (hoorbare stilte) of 'x' (nog in te vullen). Geeft de body zonder maatstrepen terug.
     */
    public static function mask_body($body, array $gaps, $blank) {
        $tokens = array();
        $pos = 0;
        $done = array();
        $events = self::parse($body);
        // Een antimetrische figuur gaat altijd helemaal of helemaal niet in een lege plek.
        $ingap = array();
        $gapof = array();
        $groupgap = array();
        foreach ($events as $i => $e) {
            $gi = -1;
            foreach ($gaps as $k => $g) {
                if ($pos >= $g[0] && $pos < $g[1]) {
                    $gi = $k;
                }
            }
            $gapof[$i] = $gi;
            if ($e['tup'] && $gi >= 0 && !isset($groupgap[$e['tup']['gid']])) {
                $groupgap[$e['tup']['gid']] = $gi;
            }
            $pos = self::snap($pos + $e['dur']);
        }
        foreach ($events as $i => $e) {
            $gi = $gapof[$i];
            if ($e['tup'] && isset($groupgap[$e['tup']['gid']])) {
                $gi = $groupgap[$e['tup']['gid']];
            }
            if ($gi >= 0) {
                if (empty($done[$gi])) {
                    $tokens[] = $blank . ($gaps[$gi][1] - $gaps[$gi][0]);
                    $done[$gi] = true;
                }
            } else {
                $tokens[] = self::event_token($e);
            }
        }
        return implode(' ', $tokens);
    }

    /**
     * Opmaat: $pickup = lengte van de opmaat in 1/32 (0 = geen). Geeft de verschuiving o = maatlengte - opmaat
     * (0 zonder geldige opmaat): de plaats van de muziek in het maatraster.
     */
    public static function pickup_lead($bar, $pickup) {
        $pickup = (int) $pickup;
        return ($pickup > 0 && $pickup < (int) $bar) ? ((int) $bar - $pickup) : 0;
    }

    /** Zet een virtuele rust van $lead (1/32) voor de body, zodat de maatindeling klopt (alleen voor het nakijken). */
    public static function with_lead($body, $lead) {
        $lead = (int) $lead;
        return $lead > 0 ? 'z' . $lead . ' ' . $body : (string) $body;
    }

    /** Lege plekken (in muziektijd) verschuiven naar het maatraster. */
    public static function shift_gaps(array $gaps, $lead) {
        $out = array();
        foreach ($gaps as $g) {
            $out[] = array($g[0] + $lead, $g[1] + $lead);
        }
        return $out;
    }

    public static function total_units($body) {
        $sum = 0;
        foreach (self::parse($body) as $e) {
            $sum = self::snap($sum + $e['dur']);
        }
        return (abs($sum - round($sum)) < 1e-9) ? (int) round($sum) : $sum;
    }

    /** Lengte van één tel in 1/32: 6/8, 9/8 en 12/8 tellen in gepunteerde kwarten, 2/2 in halven, 3/8 in achtsten. */
    public static function beat_units($ts) {
        $parts = explode('/', $ts);
        if (count($parts) != 2 || (int) $parts[1] <= 0) {
            return 8;
        }
        $num = (int) $parts[0];
        $den = (int) $parts[1];
        if ($den == 8 && $num > 3 && $num % 3 == 0) {
            return 12;
        }
        return max(1, (int) (32 / $den));
    }


    // ---- Maatrooster (maatwisselingen) -------------------------------------------------------
    // $bar is overal een geheel getal (één maatsoort, zoals altijd) of een lijst met de lengte (1/32) van elke maat in het
    // maatraster (index 0 = de eerste maat, bij een opmaat de maat waarin de opmaat staat); de laatste lengte geldt verder.

    /** De lengtes van de maten als lijst (minstens één). */
    public static function bar_lens($bar) {
        if (is_array($bar)) {
            $out = array_values(array_map('intval', $bar));
            return $out ? $out : array(32);
        }
        return array(max(1, (int) $bar));
    }

    /** Lengte van de eerste maat. */
    public static function bar_first($bar) {
        $l = self::bar_lens($bar);
        return $l[0];
    }

    /** Lengte van maat $i (de laatste lengte geldt voor alle latere maten). */
    public static function bar_len_at($bar, $i) {
        $l = self::bar_lens($bar);
        $i = max(0, (int) $i);
        return $i < count($l) ? $l[$i] : $l[count($l) - 1];
    }

    /** Begin van maat $i in 1/32. */
    public static function bar_start($bar, $i) {
        if (!is_array($bar)) {
            return (int) $i * max(1, (int) $bar);
        }
        $l = self::bar_lens($bar);
        $s = 0;
        for ($k = 0; $k < $i; $k++) {
            $s += $k < count($l) ? $l[$k] : $l[count($l) - 1];
        }
        return $s;
    }

    /** Nummer (vanaf 0) van de maat waarin plaats $pos valt. */
    public static function bar_index_at($bar, $pos) {
        if (!is_array($bar)) {
            return (int) floor($pos / max(1, (int) $bar));
        }
        $l = self::bar_lens($bar);
        $s = 0;
        foreach ($l as $i => $len) {
            if ($pos < $s + $len - 1e-9) {
                return $i;
            }
            $s += $len;
        }
        $last = $l[count($l) - 1];
        return count($l) + (int) floor(($pos - $s) / $last + 1e-9);
    }

    /** Telverdelingen per maat: $beat is een lijst (één maatsoort) of een lijst van lijsten (per maat); geeft de lijst voor maat $i. */
    public static function beat_for_bar($beat, $i) {
        if (is_array($beat) && $beat && is_array(reset($beat))) {
            $i = max(0, (int) $i);
            return $i < count($beat) ? array_values($beat[$i]) : array_values($beat[count($beat) - 1]);
        }
        return $beat;
    }

    // ---- Maatwisselingen: tekstvorm "5:3/4;9:*7/8,8/8" ----------------------------------------
    // Elke regel: N:ts[@indeling] (vanaf maat N geldt ts) of N:*ts[@indeling],ts[@indeling] (herhalend patroon vanaf maat N).
    // N is het maatnummer dat de leerling ziet.

    /** Ontleedt de tekstvorm. Geeft array('rows' => [...], 'error' => string|null). */
    public static function parse_meter_spec($spec) {
        $rows = array();
        $spec = trim((string) $spec);
        if ($spec === '') {
            return array('rows' => array(), 'error' => null);
        }
        $known = self::timesignatures();
        foreach (explode(';', $spec) as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }
            if (!preg_match('/^(\d+):(\*?)(.+)$/', $part, $m)) {
                return array('rows' => array(), 'error' => 'format');
            }
            $items = array();
            foreach (explode(',', $m[3]) as $it) {
                $it = trim($it);
                $g = '';
                if (strpos($it, '@') !== false) {
                    list($it, $g) = explode('@', $it, 2);
                }
                if (!isset($known[$it])) {
                    return array('rows' => array(), 'error' => 'meter');
                }
                if ($g !== '' && !in_array($g, self::grouping_options($it), true)) {
                    return array('rows' => array(), 'error' => 'grouping');
                }
                $items[] = array('ts' => $it, 'g' => self::normalise_grouping($it, $g));
            }
            if (!$items || ($m[2] === '' && count($items) != 1)) {
                return array('rows' => array(), 'error' => 'format');
            }
            $rows[] = array('from' => (int) $m[1], 'repeat' => $m[2] === '*', 'items' => $items);
        }
        return array('rows' => $rows, 'error' => null);
    }

    /**
     * Maatrooster: per maat in het maatraster de maatsoort en telverdeling.
     * $first/$firstg: maatsoort en telverdeling van maat 1 (het gewone veld). $firstbar: nummer van de eerste maat.
     * $pickup: is er een opmaat? $nbars: aantal volle maten (zonder opmaat). Geeft een lijst van array('ts' =>, 'g' =>),
     * index 0 = de eerste maat in het raster (de opmaatmaat, of de eerste volle maat).
     */
    public static function build_roster($first, $firstg, $spec, $firstbar, $pickup, $nbars) {
        $parsed = self::parse_meter_spec($spec);
        $count = (int) $nbars + ($pickup ? 1 : 0);
        $rows = $parsed['rows'];
        $out = array();
        for ($i = 0; $i < max(1, $count); $i++) {
            $n = (int) $firstbar + $i - ($pickup ? 1 : 0);   // maatnummer van deze maat in het raster (de opmaatmaat telt als de eerste)
            if ($pickup && $i == 0) {
                $n = (int) $firstbar;
            }
            $cur = array('ts' => $first, 'g' => $firstg);
            foreach ($rows as $r) {
                if ($n < $r['from']) {
                    continue;
                }
                if ($r['repeat']) {
                    $k = ($n - $r['from']) % count($r['items']);
                    $cur = $r['items'][$k];
                } else {
                    $cur = $r['items'][0];
                }
            }
            if ($pickup && $i == 0) {
                $cur = array('ts' => $first, 'g' => $firstg);   // de opmaat hoort bij de eerste maatsoort
            }
            // Voorbereid voor tempowisselingen en modulaties (nog niet in gebruik): tempo en toonsoort per maat, null = geen wisseling.
            $cur['tempo'] = isset($cur['tempo']) ? $cur['tempo'] : null;
            $cur['key'] = isset($cur['key']) ? $cur['key'] : null;
            $out[] = $cur;
        }
        return $out;
    }

    /** Is dit rooster één maatsoort met één telverdeling? */
    public static function roster_is_uniform(array $roster) {
        foreach ($roster as $r) {
            if ($r['ts'] !== $roster[0]['ts'] || $r['g'] !== $roster[0]['g']) {
                return false;
            }
        }
        return true;
    }

    /** Lengtes (1/32) van de maten in het rooster. */
    public static function roster_lens(array $roster) {
        return array_map(function($r) {
            return self::bar_units($r['ts']);
        }, $roster);
    }

    /** Telverdeling per maat in het rooster (lijst van lijsten). */
    public static function roster_beats(array $roster) {
        return array_map(function($r) {
            return self::beat_pattern($r['ts'], $r['g']);
        }, $roster);
    }

    /** De tekstvorm van de maatwisselingen uit de formuliergegevens ('' als het vinkje uit staat of er niets is). */
    public static function meter_spec_from_data($data) {
        if (empty($data['musictheory_showmeter']) || empty($data['musictheory_meterchanges'])) {
            return '';
        }
        return trim((string) $data['musictheory_meterchanges']);
    }

    /** Maatrooster uit de formuliergegevens (voor de controle): een getal bij één maatsoort, anders de lijst met lengtes. */
    public static function bar_from_data($data) {
        $ts = !empty($data['musictheory_timesignature']) ? $data['musictheory_timesignature'] : '4/4';
        $spec = self::meter_spec_from_data($data);
        if ($spec === '' || self::parse_meter_spec($spec)['error'] !== null) {
            return self::bar_units($ts);
        }
        $g = isset($data['musictheory_beatgrouping']) ? self::normalise_grouping($ts, $data['musictheory_beatgrouping']) : self::default_grouping($ts);
        $pickup = isset($data['musictheory_pickup']) ? (int) $data['musictheory_pickup'] : 0;
        $roster = self::build_roster($ts, $g, $spec, isset($data['musictheory_firstbar']) ? (int) $data['musictheory_firstbar'] : 1,
                $pickup > 0 && $pickup < self::bar_units($ts), max(1, (int) $data['musictheory_measurecount']));
        return self::roster_is_uniform($roster) ? self::bar_units($ts) : self::roster_lens($roster);
    }

    /** Totale lengte (1/32) die het juiste antwoord moet hebben, uit de formuliergegevens. */
    public static function expected_units_from_data($data) {
        $bar = self::bar_from_data($data);
        $first = self::bar_first($bar);
        $pickup = isset($data['musictheory_pickup']) ? (int) $data['musictheory_pickup'] : 0;
        if ($pickup < 0 || $pickup >= $first) {
            $pickup = 0;
        }
        $n = (int) $data['musictheory_measurecount'];
        if ($pickup <= 0) {
            return self::bar_start($bar, $n);
        }
        $total = self::bar_start($bar, $n + 1) - ($first - $pickup);
        return empty($data['musictheory_pickupend']) ? $total : $total - $pickup;
    }

    /** Controle van de maatwisselingen in het formulier; geeft een foutsleutel (taalbestand) of ''. */
    public static function validate_meter_data($data) {
        $spec = self::meter_spec_from_data($data);
        if ($spec === '') {
            return '';
        }
        $parsed = self::parse_meter_spec($spec);
        if ($parsed['error'] !== null) {
            return 'validation_meter_format';
        }
        $ts = !empty($data['musictheory_timesignature']) ? $data['musictheory_timesignature'] : '4/4';
        $firstbar = isset($data['musictheory_firstbar']) ? (int) $data['musictheory_firstbar'] : 1;
        $n = max(1, (int) $data['musictheory_measurecount']);
        $prev = null;
        foreach ($parsed['rows'] as $r) {
            if ($r['from'] < $firstbar || $r['from'] > $firstbar + $n - 1 || ($prev !== null && $r['from'] <= $prev)) {
                return 'validation_meter_rows';
            }
            if ($r['from'] == $firstbar && $r['items'][0]['ts'] !== $ts) {
                return 'validation_meter_first';
            }
            $prev = $r['from'];
        }
        $pickup = isset($data['musictheory_pickup']) ? (int) $data['musictheory_pickup'] : 0;
        if ($pickup > 0 && !empty($data['musictheory_pickupend'])) {
            $g = isset($data['musictheory_beatgrouping']) ? $data['musictheory_beatgrouping'] : '';
            $roster = self::build_roster($ts, self::normalise_grouping($ts, $g), $spec, $firstbar, true, $n);
            if ($roster[count($roster) - 1]['ts'] !== $ts) {
                return 'validation_meter_end';
            }
        }
        return '';
    }

    /** Eenheden van het tempo met hun lengte in 1/32: kwart, achtste, gepunteerde kwart en halve noot. */
    public static function tempo_units() {
        return array('q' => 8, 'e' => 4, 'dq' => 12, 'h' => 16);
    }

    /** Tempo omrekenen naar kwartnoten per minuut. */
    public static function tempo_to_quarter($value, $unit) {
        $u = self::tempo_units();
        $len = isset($u[$unit]) ? $u[$unit] : 8;
        return (float) $value * $len / 8;
    }

    /** Keuzelijst voor de tempo-eenheid (sleutel => label). */
    public static function tempo_unit_options() {
        $out = array();
        foreach (array_keys(self::tempo_units()) as $u) {
            $out[$u] = get_string('solfege_tempounit_' . $u, 'qtype_music');
        }
        return $out;
    }

    /** Instellingen voor solfege_meter.js (de lijst met maatwisselingen in het docentformulier). */
    public static function meter_editor_cfg() {
        $ts = array();
        $groupings = array();
        $defs = array();
        foreach (array_keys(self::timesignatures()) as $t) {
            $ts[] = $t;
            $groupings[$t] = self::grouping_options($t);
            $defs[$t] = self::default_grouping($t);
        }
        $units = array();
        foreach (self::tempo_units() as $k => $len) {
            $units[$k] = array('len' => $len, 'default' => 0);
        }
        $defunits = array();
        foreach ($ts as $t) {
            $defunits[$t] = self::default_tempo_unit($t);
        }
        $keys = array('meter_from', 'meter_mode', 'meter_mode_free', 'meter_mode_repeat', 'meter_add', 'meter_delete', 'meter_up',
                'meter_down', 'meter_text', 'meter_pattern_add', 'meter_pattern_remove', 'meter_bad_order', 'meter_bad_range',
                'meter_first_label', 'meter_pattern_hint');
        $strings = array();
        foreach ($keys as $k) {
            $strings[$k] = get_string('solfege_' . $k, 'qtype_music');
        }
        return array('timesignatures' => $ts, 'groupings' => $groupings, 'defaultgroupings' => $defs, 'tempounits' => $units,
                'defaulttempounits' => $defunits, 'strings' => $strings);
    }

    /** Standaardeenheid voor het tempo bij een maatsoort. */
    public static function default_tempo_unit($ts) {
        $parts = explode('/', (string) $ts);
        $num = (int) $parts[0];
        $den = isset($parts[1]) ? (int) $parts[1] : 4;
        if ($den == 2) {
            return 'h';
        }
        if ($den == 8) {
            return ($num > 3 && $num % 3 == 0) ? 'dq' : 'e';
        }
        return 'q';
    }

    /** Verdeelt events over maten. Een noot over de maatstreep wordt gesplitst en gebonden. */
    public static function split_measures(array $events, $bar) {
        $measures = array();
        $cur = array();
        $filled = 0;
        $barlen = self::bar_len_at($bar, 0);
        foreach ($events as $e) {
            $dur = $e['dur'];
            while ($dur > 0) {
                $part = min($dur, $barlen - $filled);
                $piece = $e;
                $piece['dur'] = $part;
                $piece['tie'] = ($part < $dur) ? !$e['rest'] : $e['tie'];
                $cur[] = $piece;
                $filled = self::snap($filled + $part);
                $dur = self::snap($dur - $part);
                if ($filled == $barlen) {
                    $measures[] = $cur;
                    $cur = array();
                    $filled = 0;
                    $barlen = self::bar_len_at($bar, count($measures));
                }
            }
        }
        if ($cur) {
            $measures[] = $cur;
        }
        return $measures;
    }

    /** Exacte notatie van een rij events (zoals normalise(), maar vanuit events). */
    public static function events_signature(array $events, $melodic) {
        $tokens = array();
        foreach ($events as $e) {
            if ($e['rest']) {
                $tokens[] = 'z' . self::durstr($e['dur']);
            } else {
                $tokens[] = ($melodic ? $e['pitch'] : 'x') . self::durstr($e['dur']) . ($e['tie'] ? '-' : '');
            }
        }
        return implode(' ', $tokens);
    }

    /** Deelpunten per maat: aandeel maten waarvan de notatie exact klopt (0..1), naar verhouding van de lengte van de maat. */
    public static function score_by_measure($given, $correct, $melodic, $bar, $key = 'C', $enharmonic = false, array $gaps = array(), $lead = 0) {
        $rows = array_filter(self::measure_rows($given, $correct, $melodic, $bar, $key, $enharmonic, $gaps, $lead), function($r) {
            return $r[0] !== null;
        });
        if (!$rows) {
            return 0.0;
        }
        $total = 0;
        $good = 0;
        foreach ($rows as $r) {
            $total += $r[1];
            if ($r[0]) {
                $good += $r[1];
            }
        }
        return ($total > 0) ? $good / $total : 0.0;
    }

    /** Per maat: true als de maat klopt (zelfde regels als score_by_measure). Voor de review. */
    public static function report_by_measure($given, $correct, $melodic, $bar, $key = 'C', $enharmonic = false, array $gaps = array(), $lead = 0) {
        return array_map(function($r) {
            return $r[0];
        }, self::measure_rows($given, $correct, $melodic, $bar, $key, $enharmonic, $gaps, $lead));
    }

    /**
     * Per maat: array(klopt (true, false of null = telt niet mee), gewicht = lengte van de maat zonder de virtuele rust).
     * $lead > 0: de bodies staan nog zonder de virtuele rust en de lege plekken in muziektijd; deze functie zet ze in het raster.
     */
    protected static function measure_rows($given, $correct, $melodic, $bar, $key, $enharmonic, array $gaps, $lead) {
        if ($lead > 0) {
            $given = self::with_lead($given, $lead);
            $correct = self::with_lead($correct, $lead);
            $gaps = self::shift_gaps($gaps, $lead);
        }
        $c = self::split_measures(self::parsed_events($correct, $melodic, $key, $bar, $enharmonic), $bar);
        $g = self::split_measures(self::parsed_events($given, $melodic, $key, $bar, $enharmonic), $bar);
        $out = array();
        foreach ($c as $i => $measure) {
            $weight = 0;
            foreach ($measure as $e) {
                $weight += $e['dur'];
            }
            if ($i == 0) {
                $weight -= $lead;
            }
            if ($gaps && !self::overlaps_gap($gaps, self::bar_start($bar, $i), self::bar_start($bar, $i + 1))) {
                $out[] = array(null, $weight);   // maat zonder lege plek: telt niet mee
                continue;
            }
            $out[] = array(isset($g[$i]) && self::events_signature($g[$i], $melodic) === self::events_signature($measure, $melodic), $weight);
        }
        return $out;
    }

    /**
     * Klinkende events met absolute positie. Aan elkaar gebonden noten van dezelfde
     * toonhoogte en opeenvolgende rusten worden samengevoegd: die klinken hetzelfde.
     */
    protected static function sounding_events($body, $melodic, $musickey = 'C', $bar = 32, $enharmonic = false) {
        $out = array();
        $pos = 0;   // in stappen van de rekeneenheid (TICKS per 1/32)
        foreach (self::parsed_events($body, $melodic, $musickey, $bar, $enharmonic) as $e) {
            $key = $e['rest'] ? 'R' : ($melodic ? $e['pitch'] : 'x');
            $tieout = !$e['rest'] && $e['tie'];
            $last = count($out) - 1;
            if ($last >= 0 && $out[$last]['key'] === $key && $out[$last]['end'] == $pos
                    && ($e['rest'] || $out[$last]['tieout'])) {
                $out[$last]['end'] = $pos + self::ticks($e['dur']);
                $out[$last]['tieout'] = $tieout;
            } else {
                $out[] = array('key' => $key, 'start' => $pos, 'end' => $pos + self::ticks($e['dur']), 'tieout' => $tieout);
            }
            $pos += self::ticks($e['dur']);
        }
        return $out;
    }

    /**
     * Voor de review: per gegeven noot of rust (in de volgorde van de body) of die fout is. Een noot is goed als
     * dezelfde klank (zelfde toonhoogte, begin en einde, aan elkaar gebonden noten samengevoegd) in het juiste
     * antwoord voorkomt. Geeft de indexen van de foute events.
     */
    public static function wrong_notes($given, $correct, $melodic, $key = 'C', $bar = 32, $enharmonic = false, $lead = 0) {
        if ($lead > 0) {
            $given = self::with_lead($given, $lead);
            $correct = self::with_lead($correct, $lead);
        }
        $known = array();
        foreach (self::sounding_events($correct, $melodic, $key, $bar, $enharmonic) as $ev) {
            $known[$ev['key'] . '|' . $ev['start'] . '|' . $ev['end']] = true;
        }
        $groups = array();
        $map = array();
        $pos = 0;
        foreach (self::parsed_events($given, $melodic, $key, $bar, $enharmonic) as $i => $e) {
            $ek = $e['rest'] ? 'R' : ($melodic ? $e['pitch'] : 'x');
            $tieout = !$e['rest'] && $e['tie'];
            $last = count($groups) - 1;
            if ($last >= 0 && $groups[$last]['key'] === $ek && $groups[$last]['end'] == $pos
                    && ($e['rest'] || $groups[$last]['tieout'])) {
                $groups[$last]['end'] = $pos + self::ticks($e['dur']);
                $groups[$last]['tieout'] = $tieout;
            } else {
                $groups[] = array('key' => $ek, 'start' => $pos, 'end' => $pos + self::ticks($e['dur']), 'tieout' => $tieout);
                $last = count($groups) - 1;
            }
            $map[$i] = $last;
            $pos += self::ticks($e['dur']);
        }
        $wrong = array();
        foreach ($map as $i => $g) {
            $grp = $groups[$g];
            if (!isset($known[$grp['key'] . '|' . $grp['start'] . '|' . $grp['end']])) {
                $wrong[] = ($lead > 0) ? $i - 1 : $i;   // de virtuele rust vooraan telt niet mee in de indexen
            }
        }
        if ($lead > 0) {
            $wrong = array_values(array_filter($wrong, function($i) {
                return $i >= 0;
            }));
        }
        return $wrong;
    }

    /** Beschrijving van wat er in één tel [s, e) klinkt. */
    protected static function beat_descriptor(array $events, $s, $e) {
        $parts = array();
        $s = self::ticks($s);   // de events staan in stappen van de rekeneenheid
        $e = self::ticks($e);
        foreach ($events as $ev) {
            if ($ev['end'] <= $s || $ev['start'] >= $e) {
                continue;
            }
            $parts[] = $ev['key'] . ':' . (max($ev['start'], $s) - $s) . '-' . (min($ev['end'], $e) - $s) . ':'
                    . ($ev['start'] >= $s ? 's' : 'c') . ($ev['end'] <= $e ? 'e' : 'o');
        }
        return implode(' ', $parts);
    }

    /** Deelpunten per tel: aandeel tellen waarin hetzelfde klinkt als in het juiste antwoord (0..1). */
    public static function score_by_beat($given, $correct, $melodic, $totalunits, $beat, $key = 'C', $bar = 32, $enharmonic = false, array $gaps = array(), $lead = 0) {
        $report = array_filter(self::report_by_beat($given, $correct, $melodic, $totalunits, $beat, $key, $bar, $enharmonic, $gaps, $lead), function($v) {
            return $v !== null;
        });
        if (!$report) {
            return 0.0;
        }
        return count(array_filter($report)) / count($report);
    }

    /** Per tel: true als er in die tel hetzelfde klinkt (zelfde regels als score_by_beat). Voor de review. */
    public static function report_by_beat($given, $correct, $melodic, $totalunits, $beat, $key = 'C', $bar = 32, $enharmonic = false, array $gaps = array(), $lead = 0) {
        // $beat: één lengte (gelijke tellen), de lengtes van de tellen in één maat (telverdeling), of een lijst van
        // zulke lijsten, één per maat (maatwisselingen).
        $perbar = is_array($beat) && $beat && is_array(reset($beat));
        $pattern = $perbar ? array(8) : (is_array($beat) ? array_values(array_filter(array_map('intval', $beat), function($v) {
            return $v > 0;
        })) : array(max(1, (int) $beat)));
        if (!$pattern) {
            $pattern = array(8);
        }
        // $lead > 0 (opmaat): $totalunits is de lengte van de muziek zelf; de bodies en lege plekken worden in het maatraster gezet.
        if ($lead > 0) {
            $given = self::with_lead($given, $lead);
            $correct = self::with_lead($correct, $lead);
            $gaps = self::shift_gaps($gaps, $lead);
            $totalunits += $lead;
        }
        $c = self::sounding_events($correct, $melodic, $key, $bar, $enharmonic);
        $g = self::sounding_events($given, $melodic, $key, $bar, $enharmonic);
        $out = array();
        $s = 0;
        $i = 0;
        if ($perbar) {
            $b = 0;
            while ($s < $totalunits - 1e-9) {
                $pat = array_values(array_filter(array_map('intval', self::beat_for_bar($beat, $b)), function($v) {
                    return $v > 0;
                }));
                if (!$pat) {
                    $pat = array(8);
                }
                foreach ($pat as $len) {
                    if ($s + $len > $totalunits) {
                        break 2;
                    }
                    if ($s + $len <= $lead) {
                        $out[] = null;
                    } else if ($gaps && !self::overlaps_gap($gaps, $s, $s + $len)) {
                        $out[] = null;
                    } else {
                        $out[] = (self::beat_descriptor($c, $s, $s + $len) === self::beat_descriptor($g, $s, $s + $len));
                    }
                    $s += $len;
                }
                $b++;
            }
            return $out;
        }
        while ($s + $pattern[$i % count($pattern)] <= $totalunits) {
            $len = $pattern[$i % count($pattern)];
            if ($s + $len <= $lead) {
                $out[] = null;   // tel vóór de opmaat: wordt niet gespeeld en telt niet mee
            } else if ($gaps && !self::overlaps_gap($gaps, $s, $s + $len)) {
                $out[] = null;   // tel zonder lege plek: telt niet mee
            } else {
                $out[] = (self::beat_descriptor($c, $s, $s + $len) === self::beat_descriptor($g, $s, $s + $len));
            }
            $s += $len;
            $i++;
        }
        return $out;
    }

    /** Keuzelijst voor de voortekens die in een willekeurige melodie mogen voorkomen. */
    public static function accidental_options() {
        $out = array('random' => get_string('solfege_acc_random', 'qtype_music'));
        foreach (array('F', 'C', 'G', 'D', 'A', 'E', 'B') as $letter) {
            $out[$letter . '#'] = $letter . "\u{266F}";
        }
        foreach (array('B', 'E', 'A', 'D', 'G', 'C', 'F') as $letter) {
            $out[$letter . 'b'] = $letter . "\u{266D}";
        }
        return $out;
    }

    /**
     * Verhogingen die voor een letter als "chromatisch" gelden: toegestaan en anders dan de toonsoort.
     * $allowed = null betekent willekeurig: een kruis, mol of herstellingsteken ten opzichte van de toonsoort.
     */
    protected static function chromatic_alters($letter, array $keyalt, $allowed) {
        $ka = $keyalt[$letter];
        if ($allowed === null) {
            $cands = array($ka + 1, $ka - 1);
        } else {
            $cands = isset($allowed[$letter]) ? $allowed[$letter] : array();
        }
        $out = array();
        foreach ($cands as $alter) {
            if (abs($alter) <= 1 && $alter != $ka) {
                $out[] = $alter;
            }
        }
        return $out;
    }

    // ---- Modulatie: tekstvorm "5:G;9:none;13:C" (vanaf maat N geldt die toonsoort; none = geen toonsoort) -------------

    /** Toonsoort van maat $i in een lijst per maat (de laatste geldt voor alle latere maten). */
    public static function key_at(array $keys, $i) {
        $i = max(0, (int) $i);
        return $keys ? $keys[min($i, count($keys) - 1)] : 'C';
    }

    /** Ontleedt de tekst van de modulaties: array('rows' => array(array('from' =>, 'key' =>)), 'error' => null|string). */
    public static function parse_key_spec($spec) {
        $rows = array();
        $spec = trim((string) $spec);
        if ($spec === '') {
            return array('rows' => array(), 'error' => null);
        }
        $known = self::keys();
        foreach (explode(';', $spec) as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }
            if (!preg_match('/^(\d+):(\S+)$/', $part, $m)) {
                return array('rows' => array(), 'error' => 'format');
            }
            if (!isset($known[$m[2]]) && $m[2] !== 'none') {
                return array('rows' => array(), 'error' => 'key');
            }
            $rows[] = array('from' => (int) $m[1], 'key' => $m[2]);
        }
        return array('rows' => $rows, 'error' => null);
    }

    /**
     * Toonsoort per maat in het maatraster (zelfde indeling als build_roster: index 0 = de opmaatmaat of de eerste maat).
     * $first: toonsoort van maat 1; $spec: de modulaties; $firstbar: nummer van de eerste maat; $nbars: aantal volle maten.
     */
    public static function build_keys($first, $spec, $firstbar, $pickup, $nbars) {
        $rows = self::parse_key_spec($spec)['rows'];
        $count = (int) $nbars + ($pickup ? 1 : 0);
        $out = array();
        for ($i = 0; $i < max(1, $count); $i++) {
            $n = (int) $firstbar + $i - ($pickup ? 1 : 0);
            $cur = $first;
            if (!($pickup && $i == 0)) {
                foreach ($rows as $r) {
                    if ($n >= $r['from']) {
                        $cur = $r['key'];
                    }
                }
            }
            $out[] = $cur;
        }
        return $out;
    }

    /** De tekst van de modulaties uit de formuliergegevens ('' als het vinkje uit staat of er niets is). */
    public static function key_spec_from_data($data) {
        if (empty($data['musictheory_showkeychanges']) || empty($data['musictheory_keychanges'])) {
            return '';
        }
        return trim((string) $data['musictheory_keychanges']);
    }

    /** Toonsoort voor de rekenfuncties uit de formuliergegevens: één toonsoort, of bij modulatie de lijst per maat. */
    public static function key_arg_from_data($data) {
        $key = !empty($data['musictheory_key']) ? $data['musictheory_key'] : 'C';
        $spec = self::key_spec_from_data($data);
        if ($spec === '' || self::parse_key_spec($spec)['error'] !== null) {
            return $key;
        }
        $pickup = isset($data['musictheory_pickup']) ? (int) $data['musictheory_pickup'] : 0;
        $bar = self::bar_from_data($data);
        return self::build_keys($key, $spec, isset($data['musictheory_firstbar']) ? (int) $data['musictheory_firstbar'] : 1,
                $pickup > 0 && $pickup < self::bar_first($bar), max(1, (int) $data['musictheory_measurecount']));
    }

    // ---- Tempowisselingen: tempo per maat, in de eenheid van het hoofdtempo; tekst "3:100;5:60" (maatnummers van de leerling) ----

    /** Ontleedt de tekst van de tempowisselingen: array('rows' => array(array('from' =>, 'tempo' =>)), 'error' => null|string). */
    public static function parse_tempo_spec($spec) {
        $rows = array();
        $spec = trim((string) $spec);
        if ($spec === '') {
            return array('rows' => array(), 'error' => null);
        }
        foreach (explode(';', $spec) as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }
            if (!preg_match('/^(\d+):(\d+)$/', $part, $m)) {
                return array('rows' => array(), 'error' => 'format');
            }
            $rows[] = array('from' => (int) $m[1], 'tempo' => (int) $m[2]);
        }
        return array('rows' => $rows, 'error' => null);
    }

    /**
     * Tempo (kwartnoten per minuut) per maat van het rooster (index 0 = de opmaat als die er is).
     * $first: tempo van maat 1 in kwartnoten; $spec: de wisselingen (in de gekozen eenheid $unit); de opmaat heeft het begintempo.
     */
    public static function build_tempos($first, $spec, $unit, $firstbar, $pickup, $nbars) {
        $rows = self::parse_tempo_spec($spec)['rows'];
        $count = (int) $nbars + ($pickup ? 1 : 0);
        $out = array();
        for ($i = 0; $i < max(1, $count); $i++) {
            $n = (int) $firstbar + $i - ($pickup ? 1 : 0);
            $cur = $first;
            if (!($pickup && $i == 0)) {
                foreach ($rows as $r) {
                    if ($n >= $r['from']) {
                        $cur = self::tempo_to_quarter($r['tempo'], $unit);
                    }
                }
            }
            $out[] = $cur;
        }
        return $out;
    }

    /** De tekst van de tempowisselingen uit de formuliergegevens ('' als het vinkje uit staat of er niets is). */
    public static function tempo_spec_from_data($data) {
        if (empty($data['musictheory_showtempochanges']) || empty($data['musictheory_tempochanges'])) {
            return '';
        }
        return trim((string) $data['musictheory_tempochanges']);
    }

    /** Controle van de tempowisselingen in het formulier: '' of de naam van een foutmelding. */
    public static function validate_tempo_data($data) {
        $spec = self::tempo_spec_from_data($data);
        if ($spec === '') {
            return '';
        }
        $parsed = self::parse_tempo_spec($spec);
        if ($parsed['error'] !== null) {
            return 'validation_tempos_format';
        }
        $firstbar = isset($data['musictheory_firstbar']) ? (int) $data['musictheory_firstbar'] : 1;
        $n = max(1, (int) $data['musictheory_measurecount']);
        $unit = isset($data['musictheory_tempounit']) ? (string) $data['musictheory_tempounit'] : 'q';
        $prev = null;
        foreach ($parsed['rows'] as $r) {
            if ($r['from'] <= $firstbar || $r['from'] > $firstbar + $n - 1 || ($prev !== null && $r['from'] <= $prev)) {
                return 'validation_tempos_rows';
            }
            $q = self::tempo_to_quarter($r['tempo'], $unit);
            if ($q < 30 || $q > 240) {
                return 'validation_tempos_range';
            }
            $prev = $r['from'];
        }
        return '';
    }

    /** Controle van de modulaties in het formulier: '' of de naam van een foutmelding. */
    public static function validate_key_data($data) {
        $spec = self::key_spec_from_data($data);
        if ($spec === '') {
            return '';
        }
        $parsed = self::parse_key_spec($spec);
        if ($parsed['error'] !== null) {
            return 'validation_keys_format';
        }
        $firstbar = isset($data['musictheory_firstbar']) ? (int) $data['musictheory_firstbar'] : 1;
        $n = max(1, (int) $data['musictheory_measurecount']);
        $prev = null;
        $none = false;
        foreach ($parsed['rows'] as $r) {
            if ($r['from'] <= $firstbar || $r['from'] > $firstbar + $n - 1 || ($prev !== null && $r['from'] <= $prev)) {
                return 'validation_keys_rows';
            }
            $none = $none || $r['key'] === 'none';
            $prev = $r['from'];
        }
        if ($none && isset($data['musictheory_notenamestyle']) && $data['musictheory_notenamestyle'] === 'movable'
                && isset($data['musictheory_notenamepos']) && $data['musictheory_notenamepos'] !== 'none') {
            return 'validation_keys_movable';
        }
        return '';
    }

    /**
     * Zet [K:..] in een body bij elke maat waar de toonsoort anders is dan in de maat ervoor (voor weergave en geluid).
     * $keys: lijst per maat; $bar: maatrooster (getal of lijst lengtes); $lead: lengte van het leeggelaten deel van de opmaatmaat.
     */
    public static function with_key_changes($body, $keys, $bar, $lead = 0, $tempos = null) {
        $body = (string) $body;
        $keyvary = is_array($keys) && count(array_unique($keys)) >= 2;
        $tempovary = is_array($tempos) && count(array_unique(array_map('strval', $tempos))) >= 2;
        if (!$keyvary && !$tempovary) {
            return $body;
        }
        preg_match_all('/\((\d+)(?::(\d*))?(?::(\d*))?|([\^_=]*[A-Ga-g][,\']*|[zx])(\d*)(-?)/', $body, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        $pos = (int) $lead;
        $curkey = $keyvary ? self::key_at($keys, 0) : null;
        $curtempo = $tempovary ? self::key_at($tempos, 0) : null;
        $lastidx = -1;
        $left = 0;
        $p = $q = 1;
        $groupoff = null;
        $ins = array();
        foreach ($m as $t) {
            $off = $t[0][1];
            if ($t[0][0][0] === '(') {
                $p = max(1, (int) $t[1][0]);
                $q = (isset($t[2]) && $t[2][0] !== '') ? max(1, (int) $t[2][0]) : self::tuplet_default_q($p);
                $left = (isset($t[3]) && $t[3][0] !== '') ? max(1, (int) $t[3][0]) : $p;
                $groupoff = $off;
                continue;
            }
            $nominal = ($t[5][0] === '') ? 1 : (int) $t[5][0];
            $dur = $nominal;
            $at = $off;
            if ($left > 0) {
                $dur = $nominal * $q / $p;
                if ($groupoff !== null) {
                    $at = $groupoff;
                    $groupoff = null;
                }
                $left--;
            }
            $idx = self::bar_index_at($bar, $pos);
            if ($idx != $lastidx) {
                $lastidx = $idx;
                $txt = '';
                if ($keyvary) {
                    $k = self::key_at($keys, $idx);
                    if ($k !== $curkey) {
                        $curkey = $k;
                        $txt .= '[K:' . ($k === 'none' ? 'C' : $k) . '] ';
                    }
                }
                if ($tempovary) {
                    $tp = self::key_at($tempos, $idx);
                    if ((string) $tp !== (string) $curtempo) {
                        $curtempo = $tp;
                        $txt .= '[Q:' . self::q_mark($tp) . '] ';
                    }
                }
                if ($txt !== '') {
                    $ins[$at] = $txt;
                }
            }
            $pos = self::snap($pos + $dur);
        }
        krsort($ins);
        foreach ($ins as $at => $txt) {
            $body = substr($body, 0, $at) . $txt . substr($body, $at);
        }
        return $body;
    }

    /** Voortekens per toonsoort: letter => -1 (mol), 0 of 1 (kruis). */
    public static function key_alterations($key) {
        $map = array('C' => 0, 'G' => 1, 'D' => 2, 'A' => 3, 'E' => 4, 'B' => 5, 'F#' => 6, 'C#' => 7,
                     'F' => -1, 'Bb' => -2, 'Eb' => -3, 'Ab' => -4, 'Db' => -5, 'Gb' => -6, 'Cb' => -7,
                     'Am' => 0, 'Em' => 1, 'Bm' => 2, 'F#m' => 3, 'C#m' => 4, 'G#m' => 5, 'D#m' => 6, 'A#m' => 7,
                     'Dm' => -1, 'Gm' => -2, 'Cm' => -3, 'Fm' => -4, 'Bbm' => -5, 'Ebm' => -6, 'Abm' => -7);
        $n = isset($map[$key]) ? $map[$key] : 0;
        $alt = array('A' => 0, 'B' => 0, 'C' => 0, 'D' => 0, 'E' => 0, 'F' => 0, 'G' => 0);
        $sharps = array('F', 'C', 'G', 'D', 'A', 'E', 'B');
        $flats = array('B', 'E', 'A', 'D', 'G', 'C', 'F');
        for ($i = 0; $i < abs($n); $i++) {
            if ($n > 0) {
                $alt[$sharps[$i]] = 1;
            } else {
                $alt[$flats[$i]] = -1;
            }
        }
        return $alt;
    }

    /**
     * Vervangt de toonhoogte van elk event door de werkelijk bedoelde toonhoogte, zoals in ABC en op papier:
     * de toonsoort geldt, een voorteken geldt voor de rest van de maat (voor dezelfde toonhoogte in hetzelfde
     * octaaf) en een herstellingsteken heft een kruis of mol op. Resultaat: letter+octaaf+'~'+verhoging,
     * bv. "c~1" voor cis. Zo zijn "^c c" en "^c ^c" in dezelfde maat gelijk.
     */
    public static function resolve_events(array $events, $key, $bar, $enharmonic = false) {
        // $key: één toonsoort, of een lijst met de toonsoort per maat (modulatie; 'none' = geen toonsoort).
        $keyalt = self::key_alterations(is_array($key) ? self::key_at($key, 0) : $key);
        $carry = array();
        $pos = 0;
        $lastbar = -1;
        $out = array();
        foreach ($events as $e) {
            $barindex = self::bar_index_at($bar, $pos);
            if ($barindex != $lastbar) {
                $carry = array();
                $lastbar = $barindex;
                if (is_array($key)) {
                    $keyalt = self::key_alterations(self::key_at($key, $barindex));
                }
            }
            if (!$e['rest'] && preg_match('/^([\^_=]*)([A-Ga-g])([,\']*)$/', $e['pitch'], $m)) {
                $base = $m[2] . $m[3];
                if ($m[1] !== '') {
                    $alter = (strpos($m[1], '=') !== false) ? 0 : substr_count($m[1], '^') - substr_count($m[1], '_');
                    $carry[$base] = $alter;
                } else {
                    $alter = isset($carry[$base]) ? $carry[$base] : $keyalt[strtoupper($m[2])];
                }
                // Enharmonisch gelijk: vergelijk op werkelijke toonhoogte (MIDI-nummer), niet op schrijfwijze.
                $e['pitch'] = $enharmonic ? 'm' . self::midi_number($base, $alter) : $base . '~' . $alter;
            }
            $out[] = $e;
            $pos = self::snap($pos + $e['dur']);
        }
        return $out;
    }

    /** MIDI-nummer van een toon: $base is letter + octaafmarkering (C = c1 = 60, c = 72, c' = 84), $alter is -1, 0 of 1. */
    protected static function midi_number($base, $alter) {
        $semis = array('C' => 0, 'D' => 2, 'E' => 4, 'F' => 5, 'G' => 7, 'A' => 9, 'B' => 11);
        $octave = ctype_lower($base[0]) ? 5 : 4;
        $octave += substr_count($base, "'") - substr_count($base, ',');
        return 12 * ($octave + 1) + $semis[strtoupper($base[0])] + $alter;
    }

    /** Events van een body; bij melodie met de bedoelde toonhoogtes (zie resolve_events). */
    public static function parsed_events($body, $melodic, $key = 'C', $bar = 32, $enharmonic = false) {
        $events = self::parse($body);
        return $melodic ? self::resolve_events($events, $key, $bar, $enharmonic) : $events;
    }

    /** Canonieke vorm voor vergelijking. Bij ritme telt toonhoogte niet mee. */
    public static function normalise($body, $melodic, $key = 'C', $bar = 32, $enharmonic = false) {
        $tokens = array();
        foreach (self::parsed_events($body, $melodic, $key, $bar, $enharmonic) as $e) {
            if ($e['rest']) {
                $tokens[] = 'z' . self::durstr($e['dur']);
            } else {
                $p = $melodic ? $e['pitch'] : 'x';
                $tokens[] = $p . self::durstr($e['dur']) . ($e['tie'] ? '-' : '');
            }
        }
        return implode(' ', $tokens);
    }

    public static function is_equal($a, $b, $melodic, $key = 'C', $bar = 32, $enharmonic = false, $lead = 0) {
        if ($lead > 0) {
            $a = self::with_lead($a, $lead);
            $b = self::with_lead($b, $lead);
        }
        return self::normalise($a, $melodic, $key, $bar, $enharmonic) === self::normalise($b, $melodic, $key, $bar, $enharmonic);
    }

    public static function pitch_pool($low, $high) {
        $l = array_search($low, self::PITCHES, true);
        $h = array_search($high, self::PITCHES, true);
        if ($l === false) {
            $l = 7;
        }
        if ($h === false) {
            $h = 14;
        }
        if ($h < $l) {
            list($l, $h) = array($h, $l);
        }
        return array_slice(self::PITCHES, $l, $h - $l + 1);
    }

    /**
     * Genereert een body op basis van de parameters van de docent.
     * $p: timesignature, measurecount, durations (array), allowrests, restdurations (array),
     *     restprobability (0-100), pitchlow, pitchhigh, maxstep
     */
    public static function generate(array $p, $melodic) {
        $bar = self::bar_units($p['timesignature']);
        $durs = array_values(array_unique(array_map('intval', $p['durations'])));
        sort($durs);
        if (empty($durs) || $durs[0] <= 0) {
            $durs = array(8);
        }
        $pool = $melodic ? self::pitch_pool($p['pitchlow'], $p['pitchhigh']) : array();
        // Het klavier heeft precies het gekozen bereik: een noot (met of zonder voorteken) mag nooit buiten
        // [laagste, hoogste] vallen. $okplain[i] = klinkt de gewone noot i (met voortekens van de toonsoort) binnen het bereik.
        $lo = $melodic ? self::pitch_midi($pool[0]) : 0;
        $hi = $melodic ? self::pitch_midi($pool[count($pool) - 1]) : 0;
        // Toonsoort en bijbehorende toegestane gewone noten; bij modulatie wisselt dit per maat ($p['keys'] = toonsoort per maat van het rooster).
        $keyalt = array();
        $okplain = array();
        $setkey = function($key) use (&$keyalt, &$okplain, $pool, $lo, $hi, $melodic) {
            $keyalt = self::key_alterations($key);
            $okplain = array();
            foreach ($pool as $i => $pp) {
                $mm = self::pitch_midi($pp) + $keyalt[strtoupper($pp[0])];
                $okplain[$i] = ($mm >= $lo && $mm <= $hi);
            }
            if ($melodic && !in_array(true, $okplain, true)) {
                $okplain = array_fill(0, count($pool), true);   // noodgreep: nooit een lege pool
            }
        };
        $setkey(isset($p['key']) ? $p['key'] : 'C');
        $keylist = (!empty($p['keys']) && is_array($p['keys'])) ? array_values($p['keys']) : array();
        $curkey = isset($p['key']) ? $p['key'] : 'C';
        $idx = 0;
        if ($melodic) {
            $start = array_keys(array_filter($okplain));
            $idx = $start[mt_rand(0, count($start) - 1)];
        }
        $maxstep = max(1, (int)$p['maxstep']);
        // Rustwaarden: eigen lijst, of (oudere vragen) dezelfde als de notenwaarden.
        $restdurs = !empty($p['restdurations']) ? array_values(array_unique(array_map('intval', $p['restdurations']))) : $durs;
        sort($restdurs);
        // Toegestane voortekens: null = willekeurig (kruis of mol ten opzichte van de toonsoort),
        // anders letter => lijst van verhogingen (1 = kruis, -1 = mol), bv. array('F' => array(1), 'B' => array(-1)).
        $allowed = null;
        if (!empty($p['accidentals']) && !in_array('random', $p['accidentals'], true)) {
            $allowed = array();
            foreach ($p['accidentals'] as $code) {
                if (preg_match('/^([A-G])(#|b)$/', $code, $m)) {
                    $allowed[$m[1]][] = ($m[2] === '#') ? 1 : -1;
                }
            }
        }
        $accprob = !empty($p['allowaccidentals']) ? (int) (isset($p['accidentalprobability']) ? $p['accidentalprobability'] : 0) : 0;
        // Antimetrische figuren: lijst van array(aantal, in de tijd van, lengte) en de kans per plek.
        $tuplist = array();
        if (!empty($p['tuplets'])) {
            foreach ($p['tuplets'] as $code) {
                $t = array_map('intval', explode(':', $code));
                if (count($t) === 3 && $t[1] > 0 && $t[2] % $t[1] === 0) {
                    $tuplist[] = $t;
                }
            }
        }
        $tupprob = $tuplist ? max(0, min(100, (int) (isset($p['tupletprobability']) ? $p['tupletprobability'] : 0))) : 0;
        // Kiest de volgende toonhoogte (met eventueel voorteken) en geeft het ABC-token zonder duur.
        $pickpitch = function() use (&$idx, &$carry, $pool, &$okplain, $maxstep, $accprob, $allowed, &$keyalt, $lo, $hi) {
                // Bij een noot met kruis of mol: kies een toonhoogte (binnen bereik van de vorige noot)
                // waarvoor een toegestaan voorteken bestaat. Lukt dat niet, dan wordt het een gewone noot.
                $want = null;
                if ($accprob > 0 && mt_rand(1, 100) <= $accprob) {
                    $choices = array();
                    $from = max(0, $idx - $maxstep);
                    $to = min(count($pool) - 1, $idx + $maxstep);
                    for ($i = $from; $i <= $to; $i++) {
                        foreach (self::chromatic_alters(strtoupper($pool[$i][0]), $keyalt, $allowed) as $alter) {
                            $mm = self::pitch_midi($pool[$i]) + $alter;
                            if ($mm >= $lo && $mm <= $hi) {
                                $choices[] = array($i, $alter);
                            }
                        }
                    }
                    if ($choices) {
                        $choice = $choices[mt_rand(0, count($choices) - 1)];
                        $idx = $choice[0];
                        $want = $choice[1];
                    }
                }
                if ($want === null) {
                    $cands = array();
                    for ($i = max(0, $idx - $maxstep); $i <= min(count($pool) - 1, $idx + $maxstep); $i++) {
                        if ($okplain[$i]) {
                            $cands[] = $i;
                        }
                    }
                    if ($cands) {
                        $idx = $cands[mt_rand(0, count($cands) - 1)];
                    }
                }
                $pitch = $pool[$idx];
                $letter = strtoupper($pitch[0]);
                if ($want === null) {
                    $want = $keyalt[$letter];
                }
                $cur = isset($carry[$pitch]) ? $carry[$pitch] : $keyalt[$letter];
                $prefix = '';
                if ($want != $cur) {
                    $prefix = ($want > 0) ? '^' : (($want < 0) ? '_' : '=');
                    $carry[$pitch] = $want;
                }
            return $prefix . $pitch;
        };
        $out = array();

        // Maten: bij een opmaat eerst een korte maat; bij het einde van het stuk is de laatste maat korter (opmaat + laatste = één maat).
        $pk = (!empty($p['pickup']) && $p['pickup'] > 0 && $p['pickup'] < $bar) ? (int) $p['pickup'] : 0;
        $nm = max(1, (int) $p['measurecount']);
        $segs = array();   // array(lengte, positie in de maat waar de maat begint)
        // Maatwisselingen: lengte per maat uit het rooster (bij een opmaat telt de opmaatmaat als eerste); anders overal dezelfde maat.
        $lens = (!empty($p['roster']) && is_array($p['roster'])) ? array_values($p['roster']) : array();
        $barat = function($i) use ($lens, $bar) {
            return isset($lens[$i]) ? (int) $lens[$i] : (count($lens) ? (int) $lens[count($lens) - 1] : $bar);
        };
        if ($pk) {
            $pk = ($pk < $barat(0)) ? $pk : 0;
        }
        if ($pk) {
            $segs[] = array($pk, $barat(0) - $pk);
        }
        for ($m = 0; $m < $nm; $m++) {
            $segs[] = array($barat($m + ($pk ? 1 : 0)), 0);
        }
        if ($pk && !empty($p['pickupend'])) {
            array_pop($segs);
            $segs[] = array($barat($nm) - $pk, 0);
        }
        foreach ($segs as $si => $seg) {
            $left = $seg[0];
            $carry = array();
            if ($melodic && $keylist) {
                $k = isset($keylist[$si]) ? $keylist[$si] : $keylist[count($keylist) - 1];
                if ($k !== $curkey) {
                    $curkey = $k;
                    $setkey($k);
                    if (!$okplain[$idx]) {
                        // de laatste toonhoogte past niet in de nieuwe toonsoort: naar de dichtstbijzijnde noot die wel past
                        $best = $idx;
                        $bd = 1000;
                        foreach ($okplain as $i => $ok) {
                            if ($ok && abs($i - $idx) < $bd) {
                                $bd = abs($i - $idx);
                                $best = $i;
                            }
                        }
                        $idx = $best;
                    }
                }
            }
            while ($left > 0) {
                if ($tupprob > 0 && mt_rand(1, 100) <= $tupprob) {
                    // Een antimetrische figuur die op deze plek in de maat past (begint op een veelvoud van zijn eigen lengte).
                    $fitt = array();
                    foreach ($tuplist as $t) {
                        if ($t[2] <= $left && (($seg[1] + $seg[0] - $left) % $t[2]) === 0) {
                            $fitt[] = $t;
                        }
                    }
                    if ($fitt) {
                        $t = $fitt[mt_rand(0, count($fitt) - 1)];
                        $u = (int) ($t[2] / $t[1]);
                        $slots = array();
                        for ($i = 0; $i < $t[0]; $i++) {
                            $slots[] = (!empty($p['allowrests']) && mt_rand(1, 100) <= (int) $p['restprobability']) ? 'z' : 'n';
                        }
                        if (!in_array('n', $slots, true)) {
                            $slots[mt_rand(0, $t[0] - 1)] = 'n';   // nooit alleen rusten
                        }
                        $out[] = '(' . $t[0] . ':' . $t[1] . ':' . $t[0];
                        foreach ($slots as $sl) {
                            $out[] = ($sl === 'z') ? 'z' . $u : (($melodic ? $pickpitch() : 'B') . $u);
                        }
                        $left -= $t[2];
                        continue;
                    }
                }
                $fitnotes = array();
                foreach ($durs as $d) {
                    if ($d <= $left) {
                        $fitnotes[] = $d;
                    }
                }
                $fitrests = array();
                if (!empty($p['allowrests'])) {
                    foreach ($restdurs as $d) {
                        if ($d <= $left) {
                            $fitrests[] = $d;
                        }
                    }
                }
                if (!$fitnotes && !$fitrests) {
                    foreach (self::decompose($left) as $u) {
                        $out[] = 'z' . $u;
                    }
                    break;
                }
                $isrest = $fitrests && (!$fitnotes || mt_rand(1, 100) <= (int)$p['restprobability']);
                if ($isrest) {
                    $d = $fitrests[mt_rand(0, count($fitrests) - 1)];
                    $out[] = 'z' . $d;
                } else {
                    $d = $fitnotes[mt_rand(0, count($fitnotes) - 1)];
                    if ($melodic) {
                        $out[] = $pickpitch() . $d;
                    } else {
                        $out[] = 'B' . $d;
                    }
                }
                $left -= $d;
            }
            $out[] = '|';
        }
        return implode(' ', $out);
    }

    /** Volledige ABC voor weergave/afspelen. */
    /** Tempo in kwartnoten per minuut als ABC-aanduiding, bv. "1/4=100". */
    public static function q_mark($quarter) {
        $f = self::$markunit;
        $len = ($f === 'e') ? 4 : (($f === 'dq') ? 12 : (($f === 'h') ? 16 : 8));
        $names = array(4 => '1/8', 8 => '1/4', 12 => '3/8', 16 => '1/2');
        $v = (float) $quarter * 8 / $len;
        return $names[$len] . '=' . rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');
    }
    /** Eenheid (q, e, dq, h) waarin q_mark het tempo toont; de tempi zelf blijven kwartnoten per minuut. */
    public static $markunit = 'q';

    public static function make_abc($body, $ts, $key, $melodic, $keys = null, $bar = 32, $lead = 0, $tempos = null) {
        // $keys: toonsoort per maat bij modulatie (dan staat [K:..] in de tekst); $key is dan de toonsoort van maat 1.
        // $tempos: tempo per maat (kwartnoten per minuut) bij tempowisselingen (dan staat [Q:..] in de tekst en Q: in de kop).
        $tempovary = is_array($tempos) && count(array_unique(array_map('strval', $tempos))) >= 2;
        if (($melodic && is_array($keys)) || $tempovary) {
            $body = self::with_key_changes($body, $melodic ? $keys : null, $bar, $lead, $tempovary ? $tempos : null);
        }
        $k = $melodic ? 'K:' . (($key && $key !== 'none') ? $key : 'C') : 'K: style=rhythm';
        return "X:1\nM:" . $ts . "\nL:1/32\n" . ($tempovary ? 'Q:' . self::q_mark(self::key_at($tempos, 0)) . "\n" : '') . $k . "\n" . $body;
    }

    // ---- Meerstemmig (vraagsoort solfege-poly) -----------------------------------------

    /** Splitst de opgeslagen tekst ("V:1" + body, "V:2" + body, ...) in een lijst bodies, één per stem. */
    public static function poly_split($text) {
        $voices = array();
        $cur = null;
        foreach (preg_split('/\r?\n/', (string) $text) as $line) {
            if (preg_match('/^\s*V:\s*\S+/', $line)) {
                $voices[] = '';
                $cur = count($voices) - 1;
            } else if (trim($line) !== '') {
                if ($cur === null) {
                    $voices[] = '';
                    $cur = 0;
                }
                $voices[$cur] = trim($voices[$cur] . ' ' . trim($line));
            }
        }
        return array_values(array_filter($voices, function($v) {
            return $v !== '';
        }));
    }

    /**
     * Lege plekken per stem uit "1:32-64,96-104;2:0-32" (stemnummer vanaf 1): array(stem vanaf 0 => lijst van array(begin, eind)).
     * Alleen stemmen met minstens één lege plek komen erin voor.
     */
    public static function parse_poly_gaps($str, $total, $n) {
        $out = array();
        foreach (explode(';', (string) $str) as $part) {
            if (!preg_match('/^\s*(\d+)\s*:(.*)$/s', $part, $m)) {
                continue;
            }
            $i = (int) $m[1] - 1;
            if ($i < 0 || $i >= $n) {
                continue;
            }
            $g = self::parse_gaps($m[2], $total);
            if ($g) {
                $out[$i] = $g;
            }
        }
        ksort($out);
        return $out;
    }

    /** Toegestane sleutels: G ('treble'), F ('bass') en C1 tot en met C4 (sopraan, mezzosopraan, alt, tenor). */
    public static function clef_code($c) {
        $c = trim((string) $c);
        $c = array('alto' => 'C3', 'tenor' => 'C4')[$c] ?? $c;
        return in_array($c, array('treble', 'bass', 'C1', 'C2', 'C3', 'C4'), true) ? $c : 'treble';
    }

    /** Sleutels per stem uit "treble,bass,C3": aangevuld tot $n stemmen. */
    public static function poly_clefs($csv, $n) {
        $out = array();
        $given = array_map('trim', explode(',', (string) $csv));
        for ($i = 0; $i < $n; $i++) {
            $out[] = isset($given[$i]) ? self::clef_code($given[$i]) : 'treble';
        }
        return $out;
    }

    /** Volledige ABC voor meerdere stemmen (zelfde opbouw als poly.js buildAbc). */
    public static function make_abc_poly($voices, $ts, $key, $clefs, $brace, $keys = null, $bar = 32, $lead = 0, $tempos = null) {
        $n = count($voices);
        $tempovary = is_array($tempos) && count(array_unique(array_map('strval', $tempos))) >= 2;
        foreach ($voices as $i => $vb) {
            // modulatie: [K:..] in elke stem; tempowisselingen: [Q:..] alleen in de eerste stem
            $voices[$i] = self::with_key_changes($vb, is_array($keys) ? $keys : null, $bar, $lead, ($tempovary && $i == 0) ? $tempos : null);
        }
        $ids = range(1, max(1, $n));
        $head = array('X:1', 'M:' . $ts, 'L:1/32');
        if ($tempovary) {
            $head[] = 'Q:' . self::q_mark(self::key_at($tempos, 0));
        }
        if ($n > 1) {
            $head[] = '%%score ' . (($brace && $n === 2) ? '{' . implode(' | ', $ids) . '}' : implode(' | ', $ids));
        }
        for ($i = 0; $i < $n; $i++) {
            $head[] = 'V:' . ($i + 1) . ' clef=' . (array('C1' => 'alto1', 'C2' => 'alto2', 'C3' => 'alto', 'C4' => 'tenor')[self::clef_code($clefs[$i] ?? 'treble')] ?? self::clef_code($clefs[$i] ?? 'treble'));
        }
        $head[] = 'K:' . ($key ?: 'C');
        $out = implode("\n", $head);
        for ($i = 0; $i < $n; $i++) {
            $out .= "\nV:" . ($i + 1) . "\n" . $voices[$i];
        }
        return $out;
    }
}
