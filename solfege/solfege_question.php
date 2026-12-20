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
// Solfege-vraagtypes voor qtype_music.
// Wordt geladen onderaan de root question.php, na de abstracte vraagklasse:
//     require_once(__DIR__ . '/solfege/solfege_question.php');
defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/solfege_helper.php');

/**
 * Random vragen: de oefening wordt bij start_attempt gegenereerd en in de
 * attempt-step bewaard, zodat review exact dezelfde oefening toont.
 */
trait qtype_music_solfege_random_trait {

    public function start_attempt(question_attempt_step $step, $variant) {
        $this->solfege_abcbody = qtype_music_solfege_helper::generate(
                $this->get_generator_params(), $this->melodic);
        $step->set_qt_var('_var_abcbody', $this->solfege_abcbody);
        parent::start_attempt($step, $variant);
    }

    public function apply_attempt_state(question_attempt_step $step) {
        $this->solfege_abcbody = $step->get_qt_var('_var_abcbody');
        parent::apply_attempt_state($step);
    }
}

abstract class qtype_music_solfege_base extends qtype_music_question implements qtype_music_subtype {

    /** @var bool melodisch (toonhoogte telt mee) of ritmisch. */
    protected $melodic = false;
    /** @var bool Willekeurige vraag: de oefening is dan door de computer gekozen. */
    protected $israndom = false;
    /** @var string Gegenereerde body van het juiste antwoord (random vragen). */
    public $solfege_abcbody = '';

    // ---- Opties (velden komen uit de XML via questiontype.php) -----------------------

    public function get_timesignature() {
        return !empty($this->musictheory_timesignature) ? $this->musictheory_timesignature : '4/4';
    }

    public function get_key() {
        return !empty($this->musictheory_key) ? $this->musictheory_key : 'C';
    }

    public function get_measurecount() {
        return max(1, isset($this->musictheory_measurecount) ? (int)$this->musictheory_measurecount : 1);
    }

    /** Heeft deze vraagsoort een opmaat? Ritme en melodie, vast en willekeurig; meerstemmig overschrijft dit. */
    public function supports_pickup() {
        return true;
    }

    /** Lengte van de opmaat in 1/32 (0 = geen opmaat); altijd korter dan een maat. */
    public function get_pickup() {
        if (!$this->supports_pickup() || empty($this->musictheory_pickup)) {
            return 0;
        }
        $bar = qtype_music_solfege_helper::bar_units($this->get_timesignature());
        $p = (int) $this->musictheory_pickup;
        return ($p > 0 && $p < $bar) ? $p : 0;
    }

    /** Verschuiving o = maatlengte - opmaat (0 zonder opmaat): de plaats van de muziek in het maatraster. */
    public function get_pickup_lead() {
        $bar = qtype_music_solfege_helper::bar_units($this->get_timesignature());
        return qtype_music_solfege_helper::pickup_lead($bar, $this->get_pickup());
    }

    /** Is dit het einde van het stuk: de laatste maat is dan korter (opmaat + laatste maat samen één maat)? */
    public function get_pickup_end() {
        return $this->get_pickup() > 0 && !empty($this->musictheory_pickupend);
    }

    /** Totale lengte van de muziek in 1/32: de opmaat en de maten; bij het einde van het stuk is de laatste maat korter. */
    public function get_total_units() {
        $roster = $this->get_bar_roster();
        $p = $this->get_pickup();
        $n = $this->get_measurecount();
        if ($p <= 0) {
            return qtype_music_solfege_helper::bar_start($roster, $n);
        }
        // Met opmaat: de maten staan vanaf rastermaat 1; het raster begint 'lead' eenheden voor de muziek.
        $total = qtype_music_solfege_helper::bar_start($roster, $n + 1) - $this->get_pickup_lead();
        return $this->get_pickup_end() ? $total - $p : $total;
    }

    // ---- Maatwisselingen (alleen vaste ritme- en melodievragen) ----------------------------

    /** Kan deze vraagsoort maatwisselingen hebben? Vaste Ritme en Melodie; de rest volgt in latere fases. */
    public function supports_meterchanges() {
        return true;
    }

    /** Tekstvorm van de maatwisselingen (zie solfege_helper::parse_meter_spec); leeg = één maatsoort. */
    public function get_meterspec() {
        return ($this->supports_meterchanges() && !empty($this->musictheory_meterchanges)) ? (string) $this->musictheory_meterchanges : '';
    }

    /** Rooster: per maat in het maatraster de maatsoort en telverdeling. */
    public function get_roster() {
        return qtype_music_solfege_helper::build_roster($this->get_timesignature(), $this->get_beatgrouping(),
                $this->get_meterspec(), $this->get_firstbar(), $this->get_pickup() > 0, $this->get_measurecount());
    }

    /** Is er maar één maatsoort (met één telverdeling) in de hele vraag? */
    public function is_uniform_meter() {
        return qtype_music_solfege_helper::roster_is_uniform($this->get_roster());
    }

    /** Maatlengte voor de rekenfuncties: een getal bij één maatsoort, anders de lijst met lengtes per maat. */
    public function get_bar_roster() {
        if ($this->is_uniform_meter()) {
            return qtype_music_solfege_helper::bar_units($this->get_timesignature());
        }
        return qtype_music_solfege_helper::roster_lens($this->get_roster());
    }

    /** Telverdeling voor de rekenfuncties: één lijst bij één maatsoort, anders een lijst van lijsten per maat. */
    public function get_beat_roster() {
        if ($this->is_uniform_meter()) {
            return qtype_music_solfege_helper::beat_pattern($this->get_timesignature(), $this->get_beatgrouping());
        }
        return qtype_music_solfege_helper::roster_beats($this->get_roster());
    }

    // ---- Modulatie (toonsoortwissel per maat) ------------------------------------------------

    /** Tekstvorm van de modulaties (zie solfege_helper::parse_key_spec); leeg = één toonsoort. Alleen bij melodie. */
    public function get_keyspec() {
        $melodic = method_exists($this, 'is_melodic') ? $this->is_melodic() : !empty($this->melodic);
        return ($melodic && !empty($this->musictheory_keychanges)) ? trim((string) $this->musictheory_keychanges) : '';
    }

    public function has_keychanges() {
        return $this->get_keyspec() !== '';
    }

    /** Toonsoort per maat in het maatraster (zelfde indeling als get_roster). */
    public function get_keys() {
        return qtype_music_solfege_helper::build_keys($this->get_key(), $this->get_keyspec(), $this->get_firstbar(),
                $this->get_pickup() > 0, $this->get_measurecount());
    }

    /** Toonsoort voor de rekenfuncties: één toonsoort, of bij modulatie de lijst per maat. */
    public function get_key_arg() {
        return $this->has_keychanges() ? $this->get_keys() : $this->get_key();
    }

    /** Lijst met tempo per maat (kwartnoten per minuut) voor het maken van ABC (null zonder tempowisselingen). */
    public function get_tempos_or_null() {
        qtype_music_solfege_helper::$markunit = $this->get_tempo_unit();   // de weergave van [Q:] volgt de gekozen tempo-eenheid
        return $this->has_tempochanges() ? $this->get_tempos() : null;
    }

    /** Lijst met toonsoort per maat voor het maken van ABC (null zonder modulatie). */
    public function get_keys_or_null() {
        return $this->has_keychanges() ? $this->get_keys() : null;
    }

    /** De tempowisselingen als tekst, bv. "3:100;5:60" (alleen niet-willekeurig; tempo in de gekozen eenheid). */
    public function get_tempospec() {
        return !empty($this->musictheory_tempochanges) ? trim((string) $this->musictheory_tempochanges) : '';
    }

    public function has_tempochanges() {
        return $this->get_tempospec() !== '';
    }

    /** Tempo (kwartnoten per minuut) per maat van het rooster; bij één tempo allemaal gelijk. */
    public function get_tempos() {
        return qtype_music_solfege_helper::build_tempos($this->get_tempo(), $this->get_tempospec(), $this->get_tempo_unit(),
                $this->get_firstbar(), $this->get_pickup() > 0, $this->get_measurecount());
    }

    /**
     * Regelaar waarmee de leerling het tempo mag aanpassen (null als de docent dat niet heeft aangezet). Waarden in de gekozen
     * tempo-eenheid: 40 onder en boven het tempo van de vraag, binnen 30-240 kwartnoten per minuut.
     */
    public function get_tempo_adjust($key) {
        if (empty($this->musictheory_studenttempo)) {
            return null;
        }
        $h = 'qtype_music_solfege_helper';
        $unit = $this->get_tempo_unit();
        $units = $h::tempo_units();
        $len = $units[$unit];
        $base = $this->get_tempo_value();
        return array(
            'key'      => (string) $key,
            'base'     => $base,
            'min'      => max($base - 40, (int) ceil(30 * 8 / $len)),
            'max'      => min($base + 40, (int) floor(240 * 8 / $len)),
            'unit'     => $unit,
            'unitName' => get_string('solfege_tempounit_' . $unit, 'qtype_music'),
            'strings'  => array(
                'label' => get_string('solfege_stempo', 'qtype_music'),
                'reset' => get_string('solfege_stempo_reset', 'qtype_music'),
                'pct'   => get_string('solfege_stempo_pct', 'qtype_music', '{pct}'),
            ),
        );
    }

    /** Tempo-aanduiding (bv. kwartnoot = 100) boven de notatie tonen? Alleen bij tempowisselingen. */
    public function get_show_tempo() {
        return $this->has_tempochanges() && !empty($this->musictheory_showtempomarks);
    }

    /** Het rooster voor de JavaScript: leeg bij één maatsoort, één toonsoort en één tempo, anders een lijst van array(maatsoort, telverdeling, toonsoort, tempo) per maat. */
    public function get_roster_cfg() {
        if ($this->is_uniform_meter() && !$this->has_keychanges() && !$this->has_tempochanges()) {
            return array();
        }
        $keys = $this->has_keychanges() ? $this->get_keys() : null;
        $tempos = $this->has_tempochanges() ? $this->get_tempos() : null;
        $unit = $this->get_tempo_unit();
        $out = array();
        foreach (array_values($this->get_roster()) as $i => $r) {
            $out[] = array('ts' => $r['ts'], 'g' => $r['g'], 'key' => $keys ? $keys[min($i, count($keys) - 1)] : null,
                           'tempo' => $tempos ? $tempos[min($i, count($tempos) - 1)] : null,
                           'tu' => $unit);
        }
        return $out;
    }

    /** Tempo in kwartnoten per minuut. */
    /** Aftellen vóór het afspelen: 0 = uit, 1 = aan, 2 = aan, de leerling kan het uitzetten. */
    public function get_countin() {
        return isset($this->musictheory_countin) ? max(0, min(2, (int) $this->musictheory_countin)) : 0;
    }

    /** Begeleidende tik tijdens het afspelen? */
    public function get_click() {
        return !empty($this->musictheory_click);
    }

    /** Swing (alleen door de docent in te stellen): 0 = recht, anders 55, 60, 67 of 75 procent. */
    public function get_swing() {
        $v = isset($this->musictheory_swing) ? (int) $this->musictheory_swing : 0;
        return in_array($v, array(55, 60, 67, 75), true) ? $v : 0;
    }

    /** Aantal maten per regel in de notatie (standaard 4). */
    public function get_measuresperline() {
        $n = isset($this->musictheory_measuresperline) ? (int) $this->musictheory_measuresperline : 4;
        return max(1, min(8, $n));
    }

    /** Antimetrische figuren die de leerling mag invoeren (codes "p:q:duur"); leeg = geen. */
    public function get_tuplets() {
        if (!$this->israndom) {
            // Vaste vragen: komt er een antimetrische figuur in de opgave voor, dan mag de leerling precies die figuren invoeren.
            return qtype_music_solfege_helper::tuplet_codes_used($this->get_correct_body());
        }
        if (empty($this->musictheory_tuplets)) {
            return array();
        }
        $list = isset($this->musictheory_tupletlist) ? $this->musictheory_tupletlist : array();
        $list = qtype_music_solfege_helper::normalise_tuplets($list);
        return $list ? $list : qtype_music_solfege_helper::tuplet_codes();
    }

    /** Nummer van de eerste maat (standaard 1). */
    public function get_firstbar() {
        return isset($this->musictheory_firstbar) ? (int) $this->musictheory_firstbar : 1;
    }

    /** Gekozen telverdeling (bv. "2-2-3") of de standaard voor deze maatsoort; leeg = gelijke tellen. */
    public function get_beatgrouping() {
        $g = isset($this->musictheory_beatgrouping) ? $this->musictheory_beatgrouping : '';
        return qtype_music_solfege_helper::normalise_grouping($this->get_timesignature(), $g);
    }

    /** Eenheid waarin de docent het tempo gaf: q (kwart, standaard), e (achtste), dq (gepunteerde kwart) of h (halve noot). */
    public function get_tempo_unit() {
        $u = isset($this->musictheory_tempounit) ? (string) $this->musictheory_tempounit : 'q';
        $all = qtype_music_solfege_helper::tempo_units();
        return isset($all[$u]) ? $u : 'q';
    }

    /** Het tempo zoals ingevuld, in de gekozen eenheid. */
    public function get_tempo_value() {
        return isset($this->musictheory_abctempo) ? (int) $this->musictheory_abctempo : 80;
    }

    /** Tempo in kwartnoten per minuut (omgerekend uit de gekozen eenheid; een geheel getal als het kan). */
    public function get_tempo() {
        $q = qtype_music_solfege_helper::tempo_to_quarter($this->get_tempo_value(), $this->get_tempo_unit());
        if ($q < 15) {
            return 80;
        }
        return (abs($q - round($q)) < 1e-9) ? (int) round($q) : $q;
    }

    public function get_ms_per_measure() {
        $bar = qtype_music_solfege_helper::bar_units($this->get_timesignature());
        return (int)round(($bar / 8) * 60000 / $this->get_tempo());
    }

    public function get_pitch_range() {
        if (!empty($this->musictheory_pitchlow) && !empty($this->musictheory_pitchhigh)) {
            return array($this->musictheory_pitchlow, $this->musictheory_pitchhigh);
        }
        return array('C,', "c'");
    }

    /** Mag de leerling kruizen en mollen invoeren? (alleen bij melodie) */
    public function get_allowaccidentals() {
        return $this->melodic && !empty($this->musictheory_allowaccidentals);
    }

    /** Toegestane voortekens bij een willekeurige melodie, bv. array('F#', 'Bb'), of array('random'). */
    public function get_accidentals() {
        if (isset($this->musictheory_accidentals_random) && is_array($this->musictheory_accidentals_random)
                && $this->musictheory_accidentals_random) {
            return array_map('strval', $this->musictheory_accidentals_random);
        }
        return array('random');
    }

    /** Enharmonisch gelijke tonen (bv. fis en ges) goed rekenen? Standaard uit. */
    public function get_enharmonic() {
        return $this->melodic && (!isset($this->musictheory_enharmonic) || !empty($this->musictheory_enharmonic));
    }

    /** Notennamen bij de noten in de notenbalk: 'none', 'below' of 'above'. Alleen bij melodie. */
    public function get_notenamepos() {
        $p = isset($this->musictheory_notenamepos) ? (string) $this->musictheory_notenamepos : 'none';
        return ($this->melodic && in_array($p, array('below', 'above'), true)) ? $p : 'none';
    }

    /** Soort notennamen: 'letters', 'fixed' (vaste solmisatie) of 'movable' (beweeglijke solmisatie). */
    public function get_notenamestyle() {
        $s = isset($this->musictheory_notenamestyle) ? (string) $this->musictheory_notenamestyle : 'letters';
        return in_array($s, array('fixed', 'movable'), true) ? $s : 'letters';
    }

    /** Namen onder de invoerknoppen tonen? Standaard uit. */
    public function get_showlabels() {
        return !empty($this->musictheory_showlabels);
    }

    /** Alleen de invoerknoppen tonen die de oefening nodig heeft? Standaard uit (alles tonen). */
    public function get_usedonly() {
        return !empty($this->musictheory_usedonly);
    }

    /** Bronnen voor de invoerknoppen: lijst van [abc-body, lege plekken]. Standaard de hele opgave. */
    protected function used_button_sources() {
        return array(array($this->get_correct_body(), $this->get_gaps()));
    }

    /**
     * Welke invoerknoppen de oefening gebruikt (null = alles tonen).
     * Vaste vraag: de noten en rusten in de lege plekken (of in de hele opgave als er geen lege plekken zijn).
     * Willekeurige vraag: de duurwaarden die de docent heeft aangevinkt.
     * Waarden die geen macht van 2 zijn (3, 6, 12, 24) vragen om de basiswaarde plus de punt; andere lengtes worden
     * in machten van 2 gesplitst met een verbindingsboog.
     */
    public function get_used_buttons() {
        if (!$this->get_usedonly()) {
            return null;
        }
        $notes = array();
        $rests = array();
        $dot = false;
        $tie = false;
        $add = function($dur, &$list) use (&$dot, &$tie) {
            $dur = (int) $dur;
            if ($dur <= 0) {
                return;
            }
            if (in_array($dur, array(1, 2, 4, 8, 16, 32), true)) {
                $list[$dur] = true;
            } else if (in_array($dur, array(3, 6, 12, 24), true)) {
                $list[(int) ($dur * 2 / 3)] = true;
                $dot = true;
            } else {
                $tie = true;
                for ($b = 32; $b >= 1; $b = intdiv($b, 2)) {
                    if ($dur & $b) {
                        $list[$b] = true;
                    }
                }
            }
        };
        if ($this->israndom) {
            $g = $this->get_generator_params();
            foreach ($g['durations'] as $d) {
                $add($d, $notes);
            }
            if ($g['allowrests']) {
                foreach ($g['restdurations'] as $d) {
                    $add($d, $rests);
                }
            }
        } else {
            foreach ($this->used_button_sources() as $src) {
                $gaps = $src[1];
                $pos = 0;
                foreach (qtype_music_solfege_helper::parse($src[0]) as $e) {
                    $inside = !$gaps;
                    foreach ($gaps as $gp) {
                        if ($pos >= $gp[0] && $pos < $gp[1]) {
                            $inside = true;
                        }
                    }
                    $pos += $e['dur'];
                    if (!$inside || $e['tup']) {
                        continue;   // figuren hebben hun eigen knoppen
                    }
                    if ($e['tie']) {
                        $tie = true;
                    }
                    if ($e['rest']) {
                        $add($e['dur'], $rests);
                    } else {
                        $add($e['dur'], $notes);
                    }
                }
            }
        }
        $nk = array_keys($notes);
        $rk = array_keys($rests);
        rsort($nk);
        rsort($rk);
        return array('notes' => $nk, 'rests' => $rk, 'dot' => $dot, 'tie' => $tie);
    }

    /** Notennamen op de piano tonen? Standaard uit. */
    public function get_keysound() {
        return !isset($this->musictheory_keysound) || !empty($this->musictheory_keysound);
    }

    /** Instrumenten die de leerling mag kiezen (lijst voor de JS-kant). */
    public function get_instruments() {
        $sel = (isset($this->musictheory_instruments) && is_array($this->musictheory_instruments))
                ? array_map('strval', $this->musictheory_instruments) : array();
        return qtype_music_solfege_helper::instruments_for($sel, $this->melodic);
    }

    public function get_pianonames() {
        return !isset($this->musictheory_pianonames) || !empty($this->musictheory_pianonames);
    }

    /**
     * Voor de review: per maat of per tel of het antwoord klopt, afhankelijk van de beoordelingsmethode.
     * Bij "alles of niets" (en bij onbekende strategie) geldt dezelfde terugkoppeling per tel; die telt dan alleen
     * als informatie en heeft geen invloed op het cijfer.
     */
    public function get_partial_report($given) {
        $bar = $this->get_bar_roster();
        if ($this->gradingstrategy instanceof qtype_music_strategy_solfege_permeasure) {
            return array('type' => 'measure', 'pickup' => $this->get_pickup_lead() > 0, 'results' => qtype_music_solfege_helper::report_by_measure(
                    $given, $this->get_correct_body(), $this->melodic, $bar, $this->get_key_arg(), $this->get_enharmonic(), $this->get_gaps(),
                    $this->get_pickup_lead()));
        }
        $beat = $this->get_beat_roster();
        $perbar = is_array($beat) && $beat && is_array(reset($beat));
        return array('type' => 'beat', 'pickup' => $this->get_pickup_lead() > 0, 'beatspermeasure' => $perbar ? 0 : count($beat),
            'beatsperbar' => $perbar ? array_map('count', $beat) : array(),
            'results' => qtype_music_solfege_helper::report_by_beat($given, $this->get_correct_body(),
                $this->melodic, $this->get_total_units(), $beat, $this->get_key_arg(), $bar, $this->get_enharmonic(), $this->get_gaps(),
                $this->get_pickup_lead()));
    }

    /** Indexen van de foute noten en rusten in het antwoord (voor het rood kleuren in de review). */
    public function get_wrong_notes($given) {
        $bar = $this->get_bar_roster();
        return qtype_music_solfege_helper::wrong_notes($given, $this->get_correct_body(), $this->melodic,
                $this->get_key_arg(), $bar, $this->get_enharmonic(), $this->get_pickup_lead());
    }

    public function get_accidental_probability() {
        return isset($this->musictheory_accidentalprobability) ? max(0, min(100, (int) $this->musictheory_accidentalprobability)) : 0;
    }

    public function get_generator_params() {
        $durations = (isset($this->musictheory_durations_random) && is_array($this->musictheory_durations_random))
                ? array_map('intval', $this->musictheory_durations_random) : array(8);
        list($low, $high) = $this->get_pitch_range();
        return array(
            'timesignature'   => $this->get_timesignature(),
            'measurecount'    => $this->get_measurecount(),
            'durations'       => $durations,
            'allowrests'      => !empty($this->musictheory_allowrests),
            'restdurations'   => (isset($this->musictheory_restdurations_random) && is_array($this->musictheory_restdurations_random))
                    ? array_map('intval', $this->musictheory_restdurations_random) : array(),
            'restprobability' => isset($this->musictheory_restprobability) ? (int)$this->musictheory_restprobability : 20,
            'pitchlow'        => $low,
            'pitchhigh'       => $high,
            'maxstep'         => isset($this->musictheory_maxstep) ? (int)$this->musictheory_maxstep : 2,
            'key'             => $this->get_key(),
            'keys'            => $this->has_keychanges() ? $this->get_keys() : null,
            'allowaccidentals' => $this->get_allowaccidentals(),
            'accidentalprobability' => $this->get_accidental_probability(),
            'accidentals'     => $this->get_accidentals(),
            'tuplets'         => $this->get_tuplets(),
            'tupletprobability' => isset($this->musictheory_tupletprobability) ? (int) $this->musictheory_tupletprobability : 20,
            'pickup'          => $this->get_pickup(),
            'pickupend'       => $this->get_pickup_end(),
            'roster'          => $this->is_uniform_meter() ? null : qtype_music_solfege_helper::roster_lens($this->get_roster()),
        );
    }

    /** Lege plekken voor de leerling (alleen vaste vragen): lijst van array(begin, eind) in 1/32. */
    public function get_gaps() {
        if ($this->israndom) {
            return array();
        }
        $total = $this->get_total_units();
        return qtype_music_solfege_helper::parse_gaps(isset($this->musictheory_gaps) ? $this->musictheory_gaps : '', $total);
    }

    /** Hoort de leerling bij het afspelen van de opgave ook de lege plekken (ja = volledig voorbeeld)? */
    public function get_gapsplay() {
        return true;   // altijd het volledige voorbeeld; de keuze 'alleen de zichtbare delen' bestaat niet meer
    }

    /** Wat de leerling te zien krijgt: de body met de lege plekken als 'x' (zonder het juiste antwoord). */
    public function get_template() {
        $gaps = $this->get_gaps();
        return $gaps ? qtype_music_solfege_helper::mask_body($this->get_correct_body(), $gaps, 'x') : '';
    }

    /** Body van het juiste antwoord. */
    public function get_correct_body() {
        if ($this->solfege_abcbody !== '') {
            return $this->solfege_abcbody;
        }
        return isset($this->musictheory_abcbody) ? trim($this->musictheory_abcbody) : '';
    }

    /** Volledige ABC van de opgave (wat de leerling hoort). */
    public function get_exercise_abc() {
        $body = $this->get_correct_body();
        $gaps = $this->get_gaps();
        if ($gaps && !$this->get_gapsplay()) {
            $body = qtype_music_solfege_helper::mask_body($body, $gaps, 'z');
        }
        return qtype_music_solfege_helper::make_abc(
            $body, $this->get_timesignature(), $this->get_key(), $this->melodic, $this->get_keys_or_null(), $this->get_bar_roster(),
            $this->get_pickup_lead(), $this->get_tempos_or_null());
    }

    /** Maximum aantal keer afspelen van de opgave (0 = onbeperkt, -1 = niet toegestaan, alleen bij vaste vragen). */
    public function get_maxplays_exercise() {
        $value = isset($this->musictheory_maxplays_exercise) ? (int) $this->musictheory_maxplays_exercise : 0;
        // "Niet toegestaan" (-1) heeft alleen zin bij vaste vragen, waar de docent zelf de media in de vraagtekst zet.
        return $this->israndom ? max(0, $value) : max(-1, $value);
    }

    /** Maximum aantal keer afspelen van het antwoord (0 = onbeperkt, -1 = niet toegestaan). */
    public function get_maxplays_answer() {
        return isset($this->musictheory_maxplays_answer) ? max(-1, (int) $this->musictheory_maxplays_answer) : 0;
    }

    public function is_melodic() {
        return $this->melodic;
    }

    // ---- Interface -------------------------------------------------------------------

    public function get_supported_grading_strategies() {
        return array(
            'qtype_music_strategy_solfege_allornothing',
            'qtype_music_strategy_solfege_permeasure',
            'qtype_music_strategy_solfege_perbeat',
        );
    }

    public function get_expected_data() {
        return array('answer' => PARAM_RAW);
    }

    public function get_correct_response() {
        return array('answer' => $this->get_correct_body());
    }

    public function grade_response(array $response) {
        $bar = $this->get_bar_roster();
        return $this->gradingstrategy->grade($response, $this->get_correct_response(), array(
            'melodic'    => $this->melodic,
            'key'        => $this->get_key(),
            'enharmonic' => $this->get_enharmonic(),
            'barunits'   => $bar,
            'beatunits'  => $this->get_beat_roster(),
            'totalunits' => $this->get_total_units(),
            'gaps'       => $this->get_gaps(),
            'lead'       => $this->get_pickup_lead(),
        ));
    }

    public function is_complete_response(array $response) {
        if (empty($response['answer'])) {
            return false;
        }
        // Een nog lege plek ('x') betekent: de leerling is niet klaar.
        if (strpos($response['answer'], 'x') !== false) {
            return false;
        }
        return qtype_music_solfege_helper::total_units($response['answer']) == $this->get_total_units();
    }

    /**
     * Een antwoord met minstens een noot of rust wordt nagekeken, ook als het nog niet af is: Moodle geeft dan bij het
     * afronden punten voor wat goed is (per maat of per tel) in plaats van de vraag als onbeantwoord te zien.
     */
    public function is_gradable_response(array $response) {
        return !empty($response['answer']) && preg_match('/[A-Ga-gz]/', $response['answer']) === 1;
    }

    public function is_same_response(array $prev, array $new) {
        return question_utils::arrays_same_at_key_missing_is_blank($prev, $new, 'answer');
    }

    public function summarise_response(array $response) {
        return isset($response['answer']) ? trim($response['answer']) : null;
    }

    public function get_validation_error(array $response) {
        return get_string('validationerror_solfege_incomplete', 'qtype_music');
    }
}

// ---- Ritme -------------------------------------------------------------------------

class qtype_music_solfege_rhythm extends qtype_music_solfege_base {
    protected $melodic = false;

    public function get_question_text() {
        return qtype_music_solfege_helper::default_text(false);
    }
}

class qtype_music_solfege_rhythm_random extends qtype_music_solfege_rhythm {
    protected $israndom = true;

    public function get_question_text() {
        return qtype_music_solfege_helper::default_text(false, true);
    }
    use qtype_music_solfege_random_trait;
}

// ---- Melodie -----------------------------------------------------------------------

class qtype_music_solfege_melody extends qtype_music_solfege_base {
    protected $melodic = true;

    public function get_question_text() {
        return qtype_music_solfege_helper::default_text(true);
    }
}

class qtype_music_solfege_melody_random extends qtype_music_solfege_melody {
    protected $israndom = true;

    public function get_question_text() {
        return qtype_music_solfege_helper::default_text(true, true);
    }
    use qtype_music_solfege_random_trait;
}


// ---- Meerstemmig (vast): partituur met 2-4 notenbalken -------------------------------------

/**
 * Eerste versie (E1): weergave en afspelen van een partituur met meerdere stemmen (bijvoorbeeld pianopartij).
 * Invoer door de leerling en beoordeling volgen in latere versies; nu telt de vraag als beantwoord zodra hij is bekeken.
 */
class qtype_music_solfege_poly extends qtype_music_solfege_base {

    protected $melodic = true;

    public function get_question_text() {
        $mode = $this->get_entry_mode();
        if ($mode === 'gaps') {
            return get_string('questiontext_solfege_poly_gaps', 'qtype_music');
        }
        return get_string($mode === 'none' ? 'questiontext_solfege_poly' : 'questiontext_solfege_poly_entry', 'qtype_music');
    }

    /** Lijst bodies, één per stem. */
    public function get_voices() {
        return qtype_music_solfege_helper::poly_split($this->get_correct_body());
    }

    public function get_clefs() {
        return qtype_music_solfege_helper::poly_clefs(isset($this->musictheory_polyclefs) ? $this->musictheory_polyclefs : '',
                count($this->get_voices()));
    }

    public function get_brace() {
        return !empty($this->musictheory_polybrace);
    }

    /** none = alleen bekijken en beluisteren, top = bovenste balk invullen, bottom = onderste, both = alle. */
    public function get_entry_mode() {
        $m = isset($this->musictheory_polyentry) ? (string) $this->musictheory_polyentry : 'none';
        if ($m === 'gaps' && !$this->get_poly_gaps()) {
            return 'none';   // zonder lege plekken valt er niets in te vullen
        }
        if ($m === 'voices' && !$this->get_voice_list()) {
            return 'none';
        }
        return in_array($m, array('none', 'top', 'bottom', 'both', 'gaps', 'voices'), true) ? $m : 'none';
    }

    /** De stemmen die de leerling invult bij de keuze per stem (vanaf 0, oplopend, binnen het aantal stemmen). */
    protected function get_voice_list() {
        $n = count($this->get_voices());
        $out = array();
        foreach (explode(',', isset($this->musictheory_polyvoices) ? (string) $this->musictheory_polyvoices : '') as $p) {
            $i = (int) trim($p) - 1;
            if ($i >= 0 && $i < $n) {
                $out[$i] = $i;
            }
        }
        sort($out);
        return array_values($out);
    }

    /** Lege plekken per stem (alleen bij de keuze "lege plekken"): array(stem vanaf 0 => lijst van array(begin, eind) in 1/32). */
    public function get_poly_gaps() {
        if (!isset($this->musictheory_polyentry) || $this->musictheory_polyentry !== 'gaps') {
            return array();
        }
        $total = $this->get_total_units();
        return qtype_music_solfege_helper::parse_poly_gaps(isset($this->musictheory_gaps) ? $this->musictheory_gaps : '',
                $total, count($this->get_voices()));
    }

    /** Indexen (vanaf 0) van de stemmen die de leerling invult. */
    public function get_entered_voices() {
        $n = count($this->get_voices());
        switch ($this->get_entry_mode()) {
            case 'top':
                return $n ? array(0) : array();
            case 'bottom':
                return $n ? array($n - 1) : array();
            case 'both':
                return $n ? range(0, $n - 1) : array();
            case 'gaps':
                return array_keys($this->get_poly_gaps());
            case 'voices':
                return $this->get_voice_list();
        }
        return array();
    }

    /**
     * Stemmen die de leerling te zien krijgt: de gegeven stemmen als tekst, de in te vullen stemmen leeg. Bij lege plekken
     * is dat de stem met 'x' op de lege plekken (zonder het juiste antwoord).
     */
    public function get_given_voices() {
        $entered = $this->get_entered_voices();
        $gaps = $this->get_poly_gaps();
        $out = array();
        foreach ($this->get_voices() as $i => $body) {
            if (isset($gaps[$i])) {
                $out[] = qtype_music_solfege_helper::mask_body($body, $gaps[$i], 'x');
            } else {
                $out[] = in_array($i, $entered, true) ? '' : $body;
            }
        }
        return $out;
    }

    /** Tekst van de volledige oefening voor het afspelen (stuurt alleen de server uit). */
    public function get_exercise_abc() {
        return qtype_music_solfege_helper::make_abc_poly($this->get_voices(), $this->get_timesignature(), $this->get_key(),
                $this->get_clefs(), $this->get_brace(), $this->get_keys_or_null(), $this->get_bar_roster(), $this->get_pickup_lead(), $this->get_tempos_or_null());
    }

    public function get_gaps() {
        return array();
    }

    public function get_template() {
        return '';
    }

    /** Poly: de stemmen die de leerling invult (de hele stem, of alleen de lege plekken). */
    protected function used_button_sources() {
        $voices = $this->get_voices();
        $gaps = $this->get_poly_gaps();
        $out = array();
        foreach ($this->get_entered_voices() as $i) {
            if (isset($voices[$i])) {
                $out[] = array($voices[$i], isset($gaps[$i]) ? $gaps[$i] : array());
            }
        }
        return $out;
    }

    /** Antimetrische figuren in de invoer: precies de figuren die in de stemmen van de opgave voorkomen (zoals bij een vaste melodie). */
    public function get_tuplets() {
        $codes = array();
        foreach ($this->get_voices() as $v) {
            foreach (qtype_music_solfege_helper::tuplet_codes_used($v) as $c) {
                $codes[$c] = true;
            }
        }
        return array_keys($codes);
    }

    /** Bereik van het klavier: alle in te vullen stemmen samen, met twee toetsen marge (ook onder C, en boven c'' mogelijk). */
    public function get_pitch_range() {
        $voices = $this->get_voices();
        $lo = null;
        $hi = null;
        $bar = $this->get_bar_roster();   // een getal, of de lengtes per maat bij maatwisselingen
        foreach ($this->get_entered_voices() as $i) {
            $r = qtype_music_solfege_helper::body_midi_range(
                    qtype_music_solfege_helper::with_lead($voices[$i], $this->get_pickup_lead()), $this->get_key_arg(), $bar);
            if ($r) {
                $lo = ($lo === null) ? $r[0] : min($lo, $r[0]);
                $hi = ($hi === null) ? $r[1] : max($hi, $r[1]);
            }
        }
        if ($lo === null) {
            return array('C,', "c'");
        }
        // Alle natuurlijke tonen van C2 tot C7 als ABC-naam.
        $names = array();
        $letters = array(0 => 'C', 2 => 'D', 4 => 'E', 5 => 'F', 7 => 'G', 9 => 'A', 11 => 'B');
        for ($m = 36; $m <= 96; $m++) {
            if (!isset($letters[$m % 12])) {
                continue;
            }
            $o = intdiv($m, 12) - 1;
            $l = $letters[$m % 12];
            $names[$m] = ($o >= 5) ? strtolower($l) . str_repeat("'", $o - 5) : $l . str_repeat(',', 4 - $o);
        }
        $keys = array_keys($names);
        $li = 0;
        $hj = count($keys) - 1;
        foreach ($keys as $k => $m) {
            if ($m <= $lo) {
                $li = $k;
            }
        }
        for ($k = count($keys) - 1; $k >= 0; $k--) {
            if ($keys[$k] >= $hi) {
                $hj = $k;
            }
        }
        return array($names[$keys[max(0, $li - 2)]], $names[$keys[min(count($keys) - 1, $hj + 2)]]);
    }

    public function get_allowaccidentals() {
        return true;
    }

    /** Antwoord van de leerling per stem: array(stemnummer vanaf 0 => body). */
    public function parse_answer($text) {
        $out = array();
        $parts = preg_split('/(?:^|\s)V:\s*(\d+)\s*/', str_replace(array("\r", "\n"), ' ', (string) $text), -1, PREG_SPLIT_DELIM_CAPTURE);
        for ($i = 1; $i + 1 <= count($parts); $i += 2) {
            $out[(int) $parts[$i] - 1] = trim(isset($parts[$i + 1]) ? $parts[$i + 1] : '');
        }
        return $out;
    }

    /** Juiste antwoord als tekst: alleen de in te vullen stemmen, elk met "V:n". */
    public function get_correct_response() {
        if ($this->get_entry_mode() === 'none') {
            return array('answer' => 'bekeken');
        }
        $voices = $this->get_voices();
        $lines = array();
        foreach ($this->get_entered_voices() as $i) {
            $lines[] = 'V:' . ($i + 1) . "\n" . $voices[$i];
        }
        return array('answer' => implode("\n", $lines));
    }

    public function is_complete_response(array $response) {
        if (empty($response['answer'])) {
            return false;
        }
        if ($this->get_entry_mode() === 'none') {
            return true;
        }
        $given = $this->parse_answer($response['answer']);
        $expected = $this->get_total_units();
        foreach ($this->get_entered_voices() as $i) {
            if (!isset($given[$i]) || $given[$i] === '' || strpos($given[$i], 'x') !== false
                    || qtype_music_solfege_helper::total_units($given[$i]) != $expected) {
                return false;
            }
        }
        return true;
    }

    /** Zie de gewone vraag: een nog niet compleet antwoord met minstens een noot in een in te vullen stem wordt toch nagekeken. */
    public function is_gradable_response(array $response) {
        if (empty($response['answer'])) {
            return false;
        }
        if ($this->get_entry_mode() === 'none') {
            return true;
        }
        $given = $this->parse_answer($response['answer']);
        foreach ($this->get_entered_voices() as $i) {
            if (isset($given[$i]) && preg_match('/[A-Ga-gz]/', $given[$i]) === 1) {
                return true;
            }
        }
        return false;
    }

    /** Elke in te vullen stem wordt op dezelfde manier nagekeken als een gewone melodie; het cijfer is het gemiddelde. */
    public function grade_response(array $response) {
        if ($this->get_entry_mode() === 'none') {
            return array(1, question_state::graded_state_for_fraction(1));
        }
        $bar = $this->get_bar_roster();   // een getal, of de lengtes per maat bij maatwisselingen
        $voices = $this->get_voices();
        $given = $this->parse_answer(isset($response['answer']) ? $response['answer'] : '');
        $sum = 0;
        $entered = $this->get_entered_voices();
        $pgaps = $this->get_poly_gaps();
        foreach ($entered as $i) {
            list($f) = $this->gradingstrategy->grade(
                array('answer' => isset($given[$i]) ? $given[$i] : ''), array('answer' => $voices[$i]), array(
                    'melodic'    => true,
                    'key'        => $this->get_key(),
                    'enharmonic' => $this->get_enharmonic(),
                    'barunits'   => $bar,
                    'beatunits'  => $this->get_beat_roster(),
                    'totalunits' => $this->get_total_units(),
                    'gaps'       => isset($pgaps[$i]) ? $pgaps[$i] : array(),
                    'lead'       => $this->get_pickup_lead(),
                ));
            $sum += $f;
        }
        $fraction = $entered ? $sum / count($entered) : 1;
        return array($fraction, question_state::graded_state_for_fraction($fraction));
    }

    /**
     * Verslag per in te vullen stem: array(stem => verslag). Bij 'per maat' en 'per tel' is dat hetzelfde verslag als bij een
     * gewone melodie, bij 'alles of niets' alleen 'ok' (waar of onwaar).
     */
    public function get_partial_report($given) {
        if ($this->get_entry_mode() === 'none') {
            return null;
        }
        $bar = $this->get_bar_roster();   // een getal, of de lengtes per maat bij maatwisselingen
        $beat = $this->get_beat_roster();
        $voices = $this->get_voices();
        $answers = $this->parse_answer($given);
        $pgaps = $this->get_poly_gaps();
        $out = array();
        foreach ($this->get_entered_voices() as $i) {
            $g = isset($answers[$i]) ? $answers[$i] : '';
            $gaps = isset($pgaps[$i]) ? $pgaps[$i] : array();
            if ($this->gradingstrategy instanceof qtype_music_strategy_solfege_permeasure) {
                $out[$i] = array('type' => 'measure', 'pickup' => $this->get_pickup_lead() > 0, 'results' => qtype_music_solfege_helper::report_by_measure(
                        $g, $voices[$i], true, $bar, $this->get_key_arg(), $this->get_enharmonic(), $gaps, $this->get_pickup_lead()));
            } else if ($this->gradingstrategy instanceof qtype_music_strategy_solfege_perbeat) {
                $out[$i] = array('type' => 'beat', 'beatspermeasure' => count($beat), 'pickup' => $this->get_pickup_lead() > 0,
                    'results' => qtype_music_solfege_helper::report_by_beat($g, $voices[$i], true,
                        $this->get_total_units(), $beat, $this->get_key_arg(), $bar, $this->get_enharmonic(), $gaps, $this->get_pickup_lead()));
            } else {
                $ok = qtype_music_solfege_helper::is_equal($g, $voices[$i], true, $this->get_key_arg(), $bar, $this->get_enharmonic(),
                        $this->get_pickup_lead());
                $out[$i] = array('type' => 'all', 'ok' => $ok);
            }
        }
        return $out;
    }

    /** Per in te vullen stem de indexen van de foute noten en rusten (voor het rood kleuren in de review). */
    public function get_wrong_notes($given) {
        $bar = $this->get_bar_roster();   // een getal, of de lengtes per maat bij maatwisselingen
        $voices = $this->get_voices();
        $answers = $this->parse_answer($given);
        $out = array();
        foreach ($this->get_entered_voices() as $i) {
            $out[$i] = qtype_music_solfege_helper::wrong_notes(isset($answers[$i]) ? $answers[$i] : '', $voices[$i], true,
                    $this->get_key_arg(), $bar, $this->get_enharmonic(), $this->get_pickup_lead());
        }
        return $out;
    }
}

// ---- Beoordeling -------------------------------------------------------------------

class qtype_music_strategy_solfege_allornothing implements qtype_music_grading_strategy {

    public function grade($response, $correctresponse, $params = null) {
        $melodic = !empty($params['melodic']);
        $given = isset($response['answer']) ? $response['answer'] : '';
        $key = !empty($params['key']) ? $params['key'] : 'C';
        $bar = !empty($params['barunits']) ? (is_array($params['barunits']) ? $params['barunits'] : (int) $params['barunits']) : 32;
        $fraction = qtype_music_solfege_helper::is_equal($given, $correctresponse['answer'], $melodic, $key, $bar, !empty($params['enharmonic']),
                !empty($params['lead']) ? (int) $params['lead'] : 0) ? 1 : 0;
        return array($fraction, question_state::graded_state_for_fraction($fraction));
    }
}

/**
 * Deelpunten per maat: elke maat waarvan de notatie exact klopt telt mee, naar verhouding van zijn lengte
 * (een opmaat is dus korter dan een volle maat).
 */
class qtype_music_strategy_solfege_permeasure implements qtype_music_grading_strategy {

    public function grade($response, $correctresponse, $params = null) {
        $given = isset($response['answer']) ? $response['answer'] : '';
        $bar = !empty($params['barunits']) ? (is_array($params['barunits']) ? $params['barunits'] : (int) $params['barunits']) : 32;
        $key = !empty($params['key']) ? $params['key'] : 'C';
        $fraction = qtype_music_solfege_helper::score_by_measure(
                $given, $correctresponse['answer'], !empty($params['melodic']), $bar, $key, !empty($params['enharmonic']),
                !empty($params['gaps']) ? $params['gaps'] : array(), !empty($params['lead']) ? (int) $params['lead'] : 0);
        return array($fraction, question_state::graded_state_for_fraction($fraction));
    }
}

/**
 * Deelpunten per tel: elke tel waarin hetzelfde klinkt als in het juiste antwoord telt even zwaar.
 */
class qtype_music_strategy_solfege_perbeat implements qtype_music_grading_strategy {

    public function grade($response, $correctresponse, $params = null) {
        $given = isset($response['answer']) ? $response['answer'] : '';
        $beat = !empty($params['beatunits']) ? $params['beatunits'] : 8;
        $total = !empty($params['totalunits']) ? (int) $params['totalunits'] : 32;
        $key = !empty($params['key']) ? $params['key'] : 'C';
        $bar = !empty($params['barunits']) ? (is_array($params['barunits']) ? $params['barunits'] : (int) $params['barunits']) : 32;
        $fraction = qtype_music_solfege_helper::score_by_beat(
                $given, $correctresponse['answer'], !empty($params['melodic']), $total, $beat, $key, $bar, !empty($params['enharmonic']),
                !empty($params['gaps']) ? $params['gaps'] : array(), !empty($params['lead']) ? (int) $params['lead'] : 0);
        return array($fraction, question_state::graded_state_for_fraction($fraction));
    }
}
