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
 * Overview of the anonymous timing and pitch deviations of Playback en check attempts (administrators only).
 *
 * @package    qtype_music
 * @copyright  2026 Roy Huiskes
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
require_once(__DIR__ . '/../../../../config.php');
require_once($CFG->libdir . '/adminlib.php');
require_once(__DIR__ . '/playback_helper.php');

require_login();
$context = context_system::instance();
require_capability('moodle/site:config', $context);

$url = new moodle_url('/question/type/music/solfege/playbackstats.php');
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('pbstats_title', 'qtype_music'));
$PAGE->set_heading(get_string('pbstats_title', 'qtype_music'));

$table = 'qtype_music_pbstat';
if (optional_param('clear', 0, PARAM_BOOL) && confirm_sesskey()) {
    $DB->delete_records($table);
    redirect($url, get_string('pbstats_cleared', 'qtype_music'));
}

/** Percentiel (0..1) van een lijst getallen. */
function qtype_music_pbstats_pct(array $v, $p) {
    if (!$v) {
        return null;
    }
    sort($v);
    $i = (int) ceil($p * count($v)) - 1;
    return $v[max(0, min(count($v) - 1, $i))];
}

/** Standaarddeviatie van een lijst getallen. */
function qtype_music_pbstats_sd(array $v) {
    $n = count($v);
    if ($n < 3) {
        return null;
    }
    $m = array_sum($v) / $n;
    $s = 0;
    foreach ($v as $x) {
        $s += ($x - $m) * ($x - $m);
    }
    return sqrt($s / ($n - 1));
}

function qtype_music_pbstats_fmt($x, $dec = 0) {
    return $x === null ? '-' : number_format($x, $dec, ',', '');
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('pbstats_title', 'qtype_music'));
echo html_writer::tag('p', get_string('pbstats_intro', 'qtype_music'));

$rows = $DB->get_manager()->table_exists($table) ? $DB->get_recordset($table, null, 'id ASC') : array();
$groups = array();
$count = 0;
$oldest = null;
foreach ($rows as $r) {
    $count++;
    $oldest = ($oldest === null) ? (int) $r->timecreated : min($oldest, (int) $r->timecreated);
    $key = $r->level . '|' . $r->source . '|' . (int) $r->melodic;
    if (!isset($groups[$key])) {
        $groups[$key] = array('level' => $r->level, 'source' => $r->source, 'melodic' => (int) $r->melodic, 'n' => 0,
            'exp' => 0, 'hit' => 0, 'extra' => 0, 'pbad' => 0, 'abs' => array(), 'sd' => array(), 'cabs' => array());
    }
    $g =& $groups[$key];
    $g['n']++;
    $g['exp'] += (int) $r->nexpected;
    $g['hit'] += (int) $r->nhit;
    $g['extra'] += (int) $r->nextra;
    $g['pbad'] += (int) $r->npitchbad;
    $d = json_decode((string) $r->deltas, true);
    if (is_array($d)) {
        foreach ($d as $x) {
            $g['abs'][] = abs((int) $x);
        }
        $sd = qtype_music_pbstats_sd(array_map('intval', $d));
        if ($sd !== null) {
            $g['sd'][] = $sd;
        }
    }
    $c = json_decode((string) $r->cents, true);
    if (is_array($c)) {
        foreach ($c as $x) {
            $g['cabs'][] = abs((int) $x);
        }
    }
    unset($g);
}
if (is_object($rows) && method_exists($rows, 'close')) {
    $rows->close();
}

if (!$count) {
    echo $OUTPUT->notification(get_string('pbstats_none', 'qtype_music'), 'info');
} else {
    echo html_writer::tag('p', get_string('pbstats_since', 'qtype_music',
            (object) array('n' => $count, 'date' => userdate($oldest, get_string('strftimedate')))));
    $lv = qtype_music_playback_helper::level_values();
    $t = new html_table();
    $t->head = array(get_string('pbstats_level', 'qtype_music'), get_string('pbstats_source', 'qtype_music'),
        get_string('pbstats_kind', 'qtype_music'), get_string('pbstats_attempts', 'qtype_music'),
        get_string('pbstats_missed', 'qtype_music'), get_string('pbstats_extras', 'qtype_music'),
        get_string('pbstats_med', 'qtype_music'), get_string('pbstats_p90', 'qtype_music'),
        get_string('pbstats_sd', 'qtype_music'), get_string('pbstats_cmed', 'qtype_music'),
        get_string('pbstats_cp90', 'qtype_music'), get_string('pbstats_pbad', 'qtype_music'),
        get_string('pbstats_setting', 'qtype_music'));
    $t->attributes['class'] = 'generaltable';
    $order = array('strict' => 0, 'normal' => 1, 'loose' => 2);
    uasort($groups, function($a, $b) use ($order) {
        return array($order[$a['level']], $a['melodic'], $a['source']) <=> array($order[$b['level']], $b['melodic'], $b['source']);
    });
    foreach ($groups as $g) {
        $l = $lv[$g['level']];
        $missed = $g['exp'] ? 100 * (1 - $g['hit'] / $g['exp']) : null;
        $pbad = ($g['melodic'] && $g['hit']) ? 100 * $g['pbad'] / $g['hit'] : null;
        $t->data[] = array(
            get_string('playback_strict_' . $g['level'], 'qtype_music'),
            get_string('pbstats_' . $g['source'], 'qtype_music'),
            get_string($g['melodic'] ? 'pbstats_melody' : 'pbstats_rhythm', 'qtype_music'),
            $g['n'],
            qtype_music_pbstats_fmt($missed) . '%',
            qtype_music_pbstats_fmt($g['n'] ? $g['extra'] / $g['n'] : null, 1),
            qtype_music_pbstats_fmt(qtype_music_pbstats_pct($g['abs'], 0.5)),
            qtype_music_pbstats_fmt(qtype_music_pbstats_pct($g['abs'], 0.9)),
            qtype_music_pbstats_fmt($g['sd'] ? qtype_music_pbstats_pct($g['sd'], 0.5) : null),
            $g['melodic'] ? qtype_music_pbstats_fmt(qtype_music_pbstats_pct($g['cabs'], 0.5)) : '',
            $g['melodic'] ? qtype_music_pbstats_fmt(qtype_music_pbstats_pct($g['cabs'], 0.9)) : '',
            $g['melodic'] ? qtype_music_pbstats_fmt($pbad) . '%' : '',
            $l['min'] . '-' . $l['max'] . ' ms' . ($g['melodic'] ? ', ' . $l['cents'] . ' cent' : ''),
        );
    }
    echo html_writer::table($t);
    echo html_writer::start_tag('form', array('method' => 'post', 'action' => $url->out(false)));
    echo html_writer::empty_tag('input', array('type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()));
    echo html_writer::empty_tag('input', array('type' => 'hidden', 'name' => 'clear', 'value' => 1));
    echo html_writer::empty_tag('input', array('type' => 'submit', 'class' => 'btn btn-secondary',
        'value' => get_string('pbstats_clear', 'qtype_music'),
        'onclick' => 'return confirm(' . json_encode(get_string('pbstats_confirm', 'qtype_music')) . ');'));
    echo html_writer::end_tag('form');
}
echo $OUTPUT->footer();
