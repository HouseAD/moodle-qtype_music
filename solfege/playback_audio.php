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
// Server-aanroep voor "Playback en check": slaat de audio van een poging op, in stukjes.
// Verzoek (POST): sesskey, usageid, slot, action = chunk | finalize, token, ...
// Antwoord (JSON): ok, en bij finalize: file
define('AJAX_SCRIPT', true);

require_once(__DIR__ . '/../../../../config.php');
require_once($CFG->libdir . '/questionlib.php');
require_once(__DIR__ . '/solfege_helper.php');
require_once(__DIR__ . '/playback_helper.php');
require_once(__DIR__ . '/playback_access.php');

require_login(null, false);
require_sesskey();

const QTYPE_MT_PB_MAX_CHUNK = 8388608;     // 8 MB per stukje
const QTYPE_MT_PB_MAX_TOTAL = 31457280;    // 30 MB per opname
const QTYPE_MT_PB_MAX_FILES = 40;          // opnames per vraagpoging

function qtype_music_pb_fail($msg) {
    http_response_code(400);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array('ok' => false, 'error' => $msg));
    die();
}

$usageid = required_param('usageid', PARAM_INT);
$slot = required_param('slot', PARAM_INT);
$action = required_param('action', PARAM_ALPHA);
$token = optional_param('token', '', PARAM_ALPHANUM);
if ($action !== 'consent' && !preg_match('/^[a-f0-9]{24}$/', $token)) {
    qtype_music_pb_fail('token');
}

list($quba, $qa, $question, $context) = qtype_music_playback_access::load($usageid, $slot, true);
if (!$question->get_saveaudio()) {
    qtype_music_pb_fail('disabled');
}

// Toestemming voor audio-opnamen: de leerling geeft of trekt in; de server legt het vast.
if ($action === 'consent') {
    $granted = qtype_music_playback_helper::record_consent($DB, $USER->id, $usageid, $slot,
            optional_param('granted', 0, PARAM_INT) === 1);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(array('ok' => true, 'granted' => $granted));
    die();
}
// Opnames worden alleen aangenomen als er voor deze toetspoging toestemming is vastgelegd.
if (!qtype_music_playback_helper::consent_given($DB, $USER->id, $usageid)) {
    qtype_music_pb_fail('noconsent');
}

$fs = get_file_storage();
$base = array(
    'contextid' => $context->id,
    'component' => 'qtype_music',
    'filearea'  => 'playback_audio',
    'itemid'    => $usageid,
    'userid'    => $USER->id,
);
$tmppath = '/' . $slot . '/tmp/' . $token . '/';

function qtype_music_pb_parts($fs, $base, $tmppath) {
    $parts = array();
    foreach ($fs->get_directory_files($base['contextid'], $base['component'], $base['filearea'], $base['itemid'], $tmppath, false, false) as $f) {
        $parts[$f->get_filename()] = $f;
    }
    return $parts;
}

if ($action === 'chunk') {
    $seq = required_param('seq', PARAM_INT);
    if ($seq < 0 || $seq > 99 || optional_param('consent', 0, PARAM_INT) !== 1) {
        qtype_music_pb_fail('params');
    }
    if (empty($_FILES['chunk']) || !is_uploaded_file($_FILES['chunk']['tmp_name']) || $_FILES['chunk']['error'] !== UPLOAD_ERR_OK) {
        qtype_music_pb_fail('nofile');
    }
    if ($_FILES['chunk']['size'] > QTYPE_MT_PB_MAX_CHUNK) {
        qtype_music_pb_fail('toolarge');
    }
    $parts = qtype_music_pb_parts($fs, $base, $tmppath);
    $total = $_FILES['chunk']['size'];
    foreach ($parts as $name => $f) {
        if ($name !== sprintf('%03d.part', $seq)) {
            $total += $f->get_filesize();
        }
    }
    if ($total > QTYPE_MT_PB_MAX_TOTAL) {
        qtype_music_pb_fail('toolarge');
    }
    $name = sprintf('%03d.part', $seq);
    if (isset($parts[$name])) {
        $parts[$name]->delete();
    }
    $fs->create_file_from_pathname($base + array('filepath' => $tmppath, 'filename' => $name), $_FILES['chunk']['tmp_name']);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(array('ok' => true));
    die();
}

if ($action === 'finalize') {
    $count = required_param('count', PARAM_INT);
    $mime = optional_param('mime', '', PARAM_RAW_TRIMMED);
    if ($count < 1 || $count > 100) {
        qtype_music_pb_fail('params');
    }
    $ext = 'webm';
    if (stripos($mime, 'ogg') !== false) {
        $ext = 'ogg';
    } else if (stripos($mime, 'mp4') !== false) {
        $ext = 'mp4';
    }
    $filename = $token . '.' . $ext;
    $slotpath = '/' . $slot . '/';
    if ($fs->file_exists($base['contextid'], $base['component'], $base['filearea'], $usageid, $slotpath, $filename)) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('ok' => true, 'file' => $filename));
        die();
    }
    $existing = 0;
    foreach ($fs->get_directory_files($base['contextid'], $base['component'], $base['filearea'], $usageid, $slotpath, false, false) as $f) {
        $existing++;
    }
    if ($existing >= QTYPE_MT_PB_MAX_FILES) {
        qtype_music_pb_fail('toomany');
    }
    $parts = qtype_music_pb_parts($fs, $base, $tmppath);
    $data = '';
    for ($i = 0; $i < $count; $i++) {
        $name = sprintf('%03d.part', $i);
        if (!isset($parts[$name])) {
            qtype_music_pb_fail('missing');
        }
        $data .= $parts[$name]->get_content();
        if (strlen($data) > QTYPE_MT_PB_MAX_TOTAL) {
            qtype_music_pb_fail('toolarge');
        }
    }
    $fs->create_file_from_string($base + array('filepath' => $slotpath, 'filename' => $filename), $data);
    foreach ($parts as $f) {
        $f->delete();
    }
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(array('ok' => true, 'file' => $filename));
    die();
}

qtype_music_pb_fail('action');
