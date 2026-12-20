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
// Hulpfuncties voor het vraagtype "Playback en check": verwachte aanslagen uit de notatie en vergelijking met wat de leerling speelde.
defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/solfege_helper.php');

class qtype_music_playback_helper {

    /** Maximum aantal pogingen dat in een antwoord wordt bewaard. */
    const MAXATTEMPTS = 30;

    /**
     * Verwachte aanslagen uit een ritme-body. Tempo = kwartnoten per minuut; een eenheid is 1/32.
     * Rusten en aangebonden vervolgnoten geven geen aanslag.
     * @return array lijst van array('ms' => float, 'idx' => index van het event in de body)
     */
    public static function expected_onsets($body, $tempo, array $gaps = array(), $melodic = false, $key = 'C', $bar = 32, $lead = 0, $tempos = null) {
        $unitms = 60000 / max(30, (int) $tempo) / 8;
        $vary = is_array($tempos) && count(array_unique(array_map('strval', $tempos))) >= 2;
        $t0 = $vary ? self::ms_at($lead, $bar, $tempos) : 0;
        $flags = self::gap_flags($body, $gaps);
        $out = array();
        $pos = 0;
        $prevtie = false;
        $h = 'qtype_music_solfege_helper';
        // Bij melodie: de bedoelde toonhoogte (MIDI) van elke noot, met toonsoort en voortekens verwerkt.
        if ($melodic && $lead > 0) {
            // Opmaat: voortekens gelden per maat, dus eerst met een rust ervoor oplossen en die rust daarna weer weghalen.
            $events = $h::parsed_events($h::with_lead($body, $lead), true, $key, $bar, true);
            array_shift($events);
        } else {
            $events = $melodic ? $h::parsed_events($body, true, $key, $bar, true) : $h::parse($body);
        }
        foreach ($events as $i => $e) {
            if (!$e['rest'] && !$prevtie) {
                $item = array('ms' => $vary ? round(self::ms_at($pos + $lead, $bar, $tempos) - $t0, 2) : round($pos * $unitms, 2), 'idx' => $i);
                if ($melodic && preg_match('/^m(\d+)$/', (string) $e['pitch'], $mm)) {
                    $item['midi'] = (int) $mm[1];
                }
                if (!empty($flags[$i])) {
                    $item['gap'] = true;   // een noot van de leerling (blauw); de andere noten zijn gegeven
                }
                $out[] = $item;
            }
            $prevtie = (!$e['rest'] && $e['tie']);
            $pos += $e['dur'];
        }
        return $out;
    }

    /**
     * Per event van de body: ligt het (op dezelfde manier als bij het maskeren van de lege plekken) in een lege plek?
     * Een antimetrische figuur gaat altijd helemaal of helemaal niet in een lege plek.
     * @return array event-index => true (alleen de events in een lege plek)
     */
    public static function gap_flags($body, array $gaps) {
        $flags = array();
        if (!$gaps) {
            return $flags;
        }
        $h = 'qtype_music_solfege_helper';
        $events = $h::parse($body);
        $pos = 0;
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
            $pos = $h::snap($pos + $e['dur']);
        }
        foreach ($events as $i => $e) {
            $gi = $gapof[$i];
            if ($e['tup'] && isset($groupgap[$e['tup']['gid']])) {
                $gi = $groupgap[$e['tup']['gid']];
            }
            if ($gi >= 0) {
                $flags[$i] = true;
            }
        }
        return $flags;
    }

    /**
     * Tijd (ms) vanaf het begin van maat 0 tot positie $abs (eenheden van 1/32) als elke maat een eigen tempo heeft.
     * $bar = maatlengte (getal) of lijst met lengtes per maat; $tempos = kwartnoten per minuut per maat (na de laatste maat blijft het laatste gelden).
     */
    public static function ms_at($abs, $bar, array $tempos) {
        $t = 0.0;
        $start = 0;
        $n = count($tempos);
        for ($i = 0; ; $i++) {
            $len = is_array($bar) ? $bar[min($i, count($bar) - 1)] : $bar;
            $um = 60000 / max(30, (float) $tempos[min($i, $n - 1)]) / 8;
            if ($abs < $start + $len || $len <= 0) {
                return $t + ($abs - $start) * $um;
            }
            $t += $len * $um;
            $start += $len;
        }
    }

    /** Totale lengte van de body in ms. */
    public static function total_ms($body, $tempo, $bar = 32, $lead = 0, $tempos = null) {
        if (is_array($tempos) && count(array_unique(array_map('strval', $tempos))) >= 2) {
            $u = qtype_music_solfege_helper::total_units($body);
            return self::ms_at($u + $lead, $bar, $tempos) - self::ms_at($lead, $bar, $tempos);
        }
        return qtype_music_solfege_helper::total_units($body) * 60000 / max(30, (int) $tempo) / 8;
    }

    /** Latentiebereik (ms) waarin de opnamevertraging wordt gezocht. */
    const LAT_MIN = -50;
    const LAT_MAX = 350;

    /** Mediaan van de vertraging van eerdere, goede pogingen (score >= 0.75); null als die er niet zijn. */
    public static function prior_offset(array $results) {
        $o = array();
        foreach ($results as $r) {
            if (is_array($r) && isset($r['offset']) && isset($r['score']) && $r['score'] >= 0.75) {
                $o[] = (float) $r['offset'];
            }
        }
        if (!$o) {
            return null;
        }
        sort($o);
        $k = count($o);
        return ($k % 2) ? $o[intdiv($k, 2)] : ($o[$k / 2 - 1] + $o[$k / 2]) / 2;
    }

    /** Wijst gespeelde aanslagen (al gecorrigeerd voor de vertraging) toe aan de verwachte; geeft hits, extras en aantal. */
    private static function match(array $expected, array $adj, $tol) {
        $n = count($expected);
        $hits = array_fill(0, $n, null);
        $used = array();
        $count = 0;
        foreach ($expected as $i => $e) {
            $bestj = null;
            $bestd = null;
            foreach ($adj as $j => $p) {
                if (isset($used[$j])) {
                    continue;
                }
                $d = $p - $e['ms'];
                if (abs($d) <= $tol && ($bestd === null || abs($d) < abs($bestd))) {
                    $bestj = $j;
                    $bestd = $d;
                }
            }
            if ($bestj !== null) {
                $used[$bestj] = true;
                $hits[$i] = array('played' => round($adj[$bestj], 1), 'delta' => round($bestd, 1), 'j' => $bestj);
                $count++;
            }
        }
        $extras = array();
        foreach ($adj as $j => $p) {
            if (!isset($used[$j])) {
                $extras[] = round($p, 1);
            }
        }
        return array($hits, $extras, $count);
    }

    /** De toestemmingstekst voor audio-opnamen (instelling van de beheerder, anders de standaardtekst met de bewaartermijn). */
    public static function consent_text() {
        $days = get_config('qtype_music', 'audioretentiondays');
        $days = ($days === false || $days === '') ? 365 : (int) $days;
        $consent = trim((string) get_config('qtype_music', 'audioconsent'));
        if ($consent === '') {
            $consent = get_string('playback_consent_default', 'qtype_music', $days);
        }
        return $consent;
    }

    /**
     * Legt vast dat een gebruiker toestemming geeft (of intrekt) voor audio-opnamen bij een toetspoging.
     * Het is een logboek: alleen een wijziging krijgt een nieuwe regel. Geeft de actuele stand terug.
     */
    public static function record_consent($DB, $userid, $usageid, $slot, $granted) {
        $granted = $granted ? 1 : 0;
        $last = self::consent_given($DB, $userid, $usageid, true);
        if ($last !== null && (int) $last->granted === $granted) {
            return $granted;
        }
        $text = self::consent_text();
        $DB->insert_record('qtype_music_pbconsent', (object) array(
            'userid' => (int) $userid,
            'usageid' => (int) $usageid,
            'slot' => (int) $slot,
            'texthash' => md5($text),
            'consenttext' => $text,
            'granted' => $granted,
            'timecreated' => time(),
        ));
        return $granted;
    }

    /**
     * Is er voor deze gebruiker en toetspoging op dit moment toestemming? (De laatste regel telt.)
     * Met $raw = true komt de laatste regel zelf terug (of null).
     */
    public static function consent_given($DB, $userid, $usageid, $raw = false) {
        $rows = $DB->get_records('qtype_music_pbconsent', array('userid' => (int) $userid, 'usageid' => (int) $usageid),
                'id DESC', '*', 0, 1);
        $last = $rows ? reset($rows) : null;
        if ($raw) {
            return $last;
        }
        return $last !== null && (int) $last->granted === 1;
    }

    /** Standaardwaarden van de niveaus: timing (min ms, max ms, aandeel % van de kortste afstand) en toonhoogte (cent). */
    public static function level_defaults() {
        return array(
            'strict' => array('min' => 40, 'max' => 70, 'frac' => 30, 'cents' => 25),
            'normal' => array('min' => 60, 'max' => 150, 'frac' => 40, 'cents' => 40),
            'loose' => array('min' => 90, 'max' => 250, 'frac' => 45, 'cents' => 50),
        );
    }

    /** Een getal uit de beheerinstellingen, begrensd; bij ontbreken of onzin de standaardwaarde. */
    private static function level_cfg($name, $default, $lo, $hi) {
        if (!function_exists('get_config')) {
            return $default;
        }
        $v = get_config('qtype_music', $name);
        if ($v === false || $v === null || $v === '' || !is_numeric($v)) {
            return $default;
        }
        return max($lo, min($hi, (float) $v));
    }

    /** De waarden van de niveaus zoals de beheerder ze heeft ingesteld (met de standaardwaarden als terugval). */
    public static function level_values() {
        $out = array();
        foreach (self::level_defaults() as $k => $d) {
            $min = self::level_cfg('pbtol_' . $k . '_min', $d['min'], 10, 1000);
            $max = max($min, self::level_cfg('pbtol_' . $k . '_max', $d['max'], 10, 2000));
            $out[$k] = array(
                'min' => (int) round($min),
                'max' => (int) round($max),
                'frac' => (int) round(self::level_cfg('pbtol_' . $k . '_frac', $d['frac'], 10, 50)),
                'cents' => (int) round(self::level_cfg('pbpitch_' . $k, $d['cents'], 5, 100)),
            );
        }
        return $out;
    }

    /**
     * Legt de afwijkingen van één poging anoniem vast (geen leerling, vraag of tekst), om de niveaus te kunnen afstellen.
     * Doet niets als de tabel nog niet bestaat (voor de upgrade); een fout hier mag het nakijken nooit verstoren.
     */
    public static function log_stats($DB, $level, $source, $melodic, array $res, $popts = null) {
        try {
            $deltas = array();
            $cents = array();
            $nhit = 0;
            $npitchbad = 0;
            foreach ($res['hits'] as $h) {
                if ($h === null) {
                    continue;
                }
                $nhit++;
                $deltas[] = (int) round($h['delta']);
                if ($melodic && isset($h['pdev']) && $h['pdev'] !== null) {
                    $cents[] = (int) round($h['pdev'] * 100);
                }
                if ($melodic && empty($h['pok'])) {
                    $npitchbad++;
                }
            }
            if (!$nhit) {
                return;
            }
            $rec = new stdClass();
            $rec->level = in_array($level, array('strict', 'normal', 'loose'), true) ? $level : 'normal';
            $rec->source = ($source === 'midi') ? 'midi' : 'mic';
            $rec->melodic = $melodic ? 1 : 0;
            $rec->nexpected = count($res['hits']);
            $rec->nhit = $nhit;
            $rec->nextra = count($res['extras']);
            $rec->npitchbad = $npitchbad;
            $rec->deltas = json_encode($deltas);
            $rec->cents = $melodic ? json_encode($cents) : null;
            $rec->tolms = (int) round($res['tol']);
            $rec->tolcents = ($melodic && is_array($popts) && isset($popts['tol'])) ? (int) round($popts['tol'] * 100) : 0;
            $rec->timecreated = time();
            $DB->insert_record('qtype_music_pbstat', $rec);
        } catch (\Throwable $e) {
            debugging('Playback statistics could not be recorded: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }

    /** Toegestane afwijking van de toonhoogte (in halve tonen) per nauwkeurigheid. */
    public static function pitch_levels() {
        $out = array();
        foreach (self::level_values() as $k => $v) {
            $out[$k] = $v['cents'] / 100;
        }
        return $out;
    }

    /**
     * Beoordeelt de toonhoogte van de gevonden noten (alleen bij melodie).
     * $pitchbyj: gemeten toonhoogte (MIDI, kommagetal of null) per gespeelde aanslag (zelfde volgorde als $adj).
     * $po: array(shift => halve tonen die het instrument lager (-) of hoger (+) klinkt dan genoteerd,
     *            octave => true als het octaaf niet uitmaakt, tol => toegestane afwijking in halve tonen).
     * Een vaste afwijking van de stemming (tot 40 cent) wordt weggerekend.
     * @return array(per verwachte noot: array(ok, pitch, pdev) of null, stemming in cent)
     */
    private static function pitch_eval(array $expected, array $hits, array $pitchbyj, array $po) {
        $dev = array();
        $fracs = array();
        foreach ($hits as $i => $hit) {
            if ($hit === null || !isset($expected[$i]['midi'])) {
                continue;
            }
            $pm = isset($pitchbyj[$hit['j']]) ? $pitchbyj[$hit['j']] : null;
            if ($pm === null) {
                $dev[$i] = null;
                continue;
            }
            $d = $pm - ($expected[$i]['midi'] + $po['shift']);
            if ($po['octave']) {
                $d = $d - 12 * round($d / 12);
            }
            $dev[$i] = $d;
            $fracs[] = $d - round($d);
        }
        $t = 0.0;
        if ($fracs) {
            sort($fracs);
            $k = count($fracs);
            $t = ($k % 2) ? $fracs[intdiv($k, 2)] : ($fracs[$k / 2 - 1] + $fracs[$k / 2]) / 2;
            $t = max(-0.4, min(0.4, $t));
        }
        $out = array();
        foreach ($dev as $i => $d) {
            if ($d === null) {
                $out[$i] = array('ok' => false, 'pitch' => null, 'pdev' => null);
            } else {
                $a = $d - $t;
                $out[$i] = array('ok' => abs($a) <= $po['tol'] + 1e-9, 'pitch' => round($pitchbyj[$hits[$i]['j']], 2), 'pdev' => round($a, 2));
            }
        }
        return array($out, round($t * 100));
    }

    /**
     * Vergelijkt de gespeelde aanslagen (ms vanaf het begin van maat 1) met de verwachte.
     * De opnamevertraging wordt gezocht in een realistisch bereik (LAT_MIN..LAT_MAX): de waarde met de beste score wint.
     * Bij gelijke score wint de waarde waarbij de goede aanslagen gemiddeld het dichtst op de juiste plek liggen;
     * daarna de waarde het dichtst bij de vertraging van eerdere goede pogingen ($prior) of de mediaan van de afwijkingen.
     * Bij melodie ($pitches niet null) moet ook de toonhoogte kloppen (zie pitch_eval); $pitches hoort bij $played.
     * @return array hits (per verwachte aanslag: null of array(played, delta[, pitch, pdev, pok])), extras (ms), offset, score (0..1)
     */
    public static function compare(array $expected, array $played, $level = 'normal', $prior = null, $pitches = null, $popts = null) {
        // Nauwkeurigheid: ruimte in ms (minimum, maximum) en aandeel van de kortste afstand tussen twee noten.
        $lv = self::level_values();
        $lv = isset($lv[$level]) ? $lv[$level] : $lv['normal'];
        $tmin = $lv['min'];
        $tmax = $lv['max'];
        $tfrac = $lv['frac'] / 100;
        // Gespeelde aanslagen samen met hun toonhoogte sorteren.
        $pairs = array();
        foreach (array_values($played) as $k => $v) {
            $pm = (is_array($pitches) && isset($pitches[$k]) && is_numeric($pitches[$k]) && $pitches[$k] > 0) ? (float) $pitches[$k] : null;
            $pairs[] = array((float) $v, $pm);
        }
        usort($pairs, function($a, $b) {
            return $a[0] < $b[0] ? -1 : ($a[0] > $b[0] ? 1 : 0);
        });
        $played = array();
        $pitchbyj = array();
        foreach ($pairs as $k => $pr) {
            $played[$k] = $pr[0];
            $pitchbyj[$k] = $pr[1];
        }
        $melody = is_array($pitches);
        $po = array('shift' => 0, 'octave' => true, 'tol' => 0.40);
        if (is_array($popts)) {
            $po = array_merge($po, $popts);
        }
        $n = count($expected);
        $result = array('hits' => array_fill(0, $n, null), 'extras' => array(), 'offset' => 0, 'score' => 0.0);
        if ($n == 0) {
            return $result;
        }
        // Tolerantie: ruim genoeg voor menselijke onnauwkeurigheid, maar nooit meer dan de helft van de kortste afstand.
        $min = 1e9;
        for ($i = 1; $i < $n; $i++) {
            $min = min($min, $expected[$i]['ms'] - $expected[$i - 1]['ms']);
        }
        $tol = max($tmin, min($tmax, $tfrac * $min));
        // Invuloefening: aantal noten van de leerling (blauw). Alleen die tellen mee voor de score.
        $blue = 0;
        foreach ($expected as $e) {
            if (!empty($e['gap'])) {
                $blue++;
            }
        }

        // Referentie voor gelijke scores: eerdere vertraging, anders de mediaan van de afwijkingen tot 250 ms.
        $ref = null;
        if ($prior !== null) {
            $ref = max(self::LAT_MIN, min(self::LAT_MAX, (float) $prior));
        } else {
            $deltas = array();
            foreach ($played as $p) {
                $best = null;
                foreach ($expected as $e) {
                    $d = $p - $e['ms'];
                    if (abs($d) <= 250 && ($best === null || abs($d) < abs($best))) {
                        $best = $d;
                    }
                }
                if ($best !== null) {
                    $deltas[] = $best;
                }
            }
            if (count($deltas) >= 3) {
                sort($deltas);
                $k = count($deltas);
                $ref = ($k % 2) ? $deltas[intdiv($k, 2)] : ($deltas[$k / 2 - 1] + $deltas[$k / 2]) / 2;
                $ref = max(self::LAT_MIN, min(self::LAT_MAX, $ref));
            }
        }
        if ($ref === null) {
            $ref = 0.0;
        }

        // Beste vertraging zoeken.
        $bestoff = null;
        $bestobj = null;
        $bestdist = null;
        $bestmean = null;
        $cands = array();
        for ($o = self::LAT_MIN; $o <= self::LAT_MAX; $o += 5) {
            $cands[] = $o;
        }
        $cands[] = round($ref);
        // Met minder dan 3 aanslagen is de vertraging niet te schatten, behalve bij een invuloefening zonder eerdere poging
        // (daar speelt de leerling maar een paar noten): dan telt wat het best past.
        if (count($played) >= 3 || ($blue > 0 && $prior === null && count($played) >= 1)) {
            foreach ($cands as $o) {
                $adj = array();
                foreach ($played as $p) {
                    $adj[] = $p - $o;
                }
                list($h, $x, $c) = self::match($expected, $adj, $tol);
                $pe = $melody ? self::pitch_eval($expected, $h, $pitchbyj, $po)[0] : array();
                // Waarde van deze uitlijning: elke treffer telt 1 (bij invuloefening: gegeven noten 0,01; bij melodie met een
                // goede toonhoogte 1,2, zodat de timing de doorslag geeft en de toonhoogte alleen helpt bij gelijke timing),
                // elke extra aanslag kost een halve punt.
                $obj = -0.5 * count($x);
                $sum = 0;
                foreach ($h as $hi => $hit) {
                    if ($hit === null) {
                        continue;
                    }
                    $w = ($blue > 0) ? (!empty($expected[$hi]['gap']) ? 1 : 0.01) : 1;
                    $obj += $w * ($melody ? (!empty($pe[$hi]['ok']) ? 1.2 : 1) : 1);
                    $sum += abs($hit['delta']);
                }
                $obj = round($obj, 3);
                $mean = round($sum / max(1, $c), 0);   // gemiddelde afwijking van de goede aanslagen (ms)
                $dist = abs($o - $ref);
                if ($bestobj === null || $obj > $bestobj || ($obj == $bestobj && ($mean < $bestmean || ($mean == $bestmean && $dist < $bestdist)))) {
                    $bestobj = $obj;
                    $bestoff = $o;
                    $bestmean = $mean;
                    $bestdist = $dist;
                }
            }
        }
        $offset = ($bestoff === null) ? ($prior !== null ? $ref : 0) : $bestoff;
        $result['offset'] = round($offset, 1);
        $adj = array();
        foreach ($played as $p) {
            $adj[] = $p - $offset;
        }
        list($hits, $extras, $count) = self::match($expected, $adj, $tol);
        // Toonhoogte bij melodie: een treffer met een verkeerde toonhoogte telt niet als goed (en is ook geen extra aanslag).
        $good = array();
        if ($melody) {
            list($pe, $tune) = self::pitch_eval($expected, $hits, $pitchbyj, $po);
            foreach ($hits as $i => $hit) {
                if ($hit !== null) {
                    $hits[$i]['pok'] = !empty($pe[$i]['ok']);
                    $hits[$i]['pitch'] = isset($pe[$i]['pitch']) ? $pe[$i]['pitch'] : null;
                    $hits[$i]['pdev'] = isset($pe[$i]['pdev']) ? $pe[$i]['pdev'] : null;
                    $good[$i] = $hits[$i]['pok'];
                }
            }
            $result['tune'] = $tune;
            $result['melody'] = true;
        } else {
            foreach ($hits as $i => $hit) {
                if ($hit !== null) {
                    $good[$i] = true;
                }
            }
        }
        foreach ($hits as $i => $hit) {
            if ($hit !== null) {
                unset($hits[$i]['j']);
            }
        }
        $result['hits'] = $hits;
        $result['extras'] = $extras;
        // Invuloefening: alleen de noten van de leerling (blauw) tellen mee; aanslagen op de gegeven noten kosten niets.
        $okcount = 0;
        $bluehits = 0;
        foreach ($expected as $i => $e) {
            if (!empty($good[$i])) {
                $okcount++;
                if (!empty($e['gap'])) {
                    $bluehits++;
                }
            }
        }
        if ($blue > 0) {
            $result['score'] = max(0.0, min(1.0, ($bluehits - 0.5 * count($extras)) / $blue));
        } else {
            $result['score'] = max(0.0, min(1.0, ($okcount - 0.5 * count($extras)) / $n));
        }
        $result['tol'] = round($tol, 1);
        return $result;
    }

    /**
     * Antwoord (JSON) => lijst van pogingen. Elke poging: array(onsets => ms-waarden, pitches => MIDI-toonhoogtes (kommagetallen,
     * 0 = onbekend) in dezelfde volgorde of null, shift => halve tonen die het instrument van de leerling anders klinkt dan genoteerd).
     */
    public static function parse_attempts($answer) {
        $data = json_decode((string) $answer, true);
        $out = array();
        if (is_array($data) && isset($data['attempts']) && is_array($data['attempts'])) {
            foreach (array_slice($data['attempts'], 0, self::MAXATTEMPTS) as $a) {
                if (!isset($a['onsets']) || !is_array($a['onsets'])) {
                    continue;
                }
                $on = array();
                $pi = array();
                $hasp = isset($a['pitches']) && is_array($a['pitches']);
                foreach (array_values($a['onsets']) as $k => $v) {
                    if (!is_numeric($v) || count($on) >= 2000) {
                        continue;
                    }
                    $on[] = (float) $v;
                    $pv = $hasp && isset($a['pitches'][$k]) && is_numeric($a['pitches'][$k]) ? (float) $a['pitches'][$k] : 0.0;
                    $pi[] = ($pv > 0 && $pv < 128) ? $pv : 0.0;
                }
                $shift = (isset($a['shift']) && is_numeric($a['shift'])) ? max(-24, min(24, (int) $a['shift'])) : 0;
                $out[] = array('onsets' => $on, 'pitches' => $hasp ? $pi : null, 'shift' => $shift);
            }
        }
        return $out;
    }

    /** Antwoord (JSON) => lijst van pogingen, elk een lijst met ms-waarden. */
    public static function parse_answer($answer) {
        $out = array();
        foreach (self::parse_attempts($answer) as $a) {
            $out[] = $a['onsets'];
        }
        return $out;
    }

    /** Eindscore uit de scores per poging: last, best, average of first. */
    public static function combine(array $scores, $mode) {
        if (!$scores) {
            return 0.0;
        }
        switch ($mode) {
            case 'best':
                return max($scores);
            case 'average':
                return array_sum($scores) / count($scores);
            case 'first':
                return $scores[0];
            default:
                return end($scores);
        }
    }

    public static function levels() {
        return array('strict', 'normal', 'loose');
    }

    public static function modes() {
        return array('last', 'best', 'average', 'first');
    }
}
