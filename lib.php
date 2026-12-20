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
 * Serves the files of the music theory question type (recordings of "Playback en check").
 *
 * @package    qtype_music
 * @copyright  2026 Roy Huiskes
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();

/**
 * Serves a recording to the student who made it and to teachers who may view the attempt.
 *
 * @param stdClass $course
 * @param stdClass|null $cm
 * @param context $context
 * @param string $filearea
 * @param array $args itemid (usage id), slot, filename
 * @param bool $forcedownload
 * @param array $options
 * @return bool false if the file could not be served
 */
function qtype_music_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = array()) {
    global $CFG;
    require_once($CFG->libdir . '/questionlib.php');
    require_once(__DIR__ . '/solfege/solfege_helper.php');
    require_once(__DIR__ . '/solfege/playback_access.php');

    if ($filearea !== 'playback_audio' || count($args) !== 3) {
        return false;
    }
    $usageid = (int) $args[0];
    $slot = (int) $args[1];
    $filename = clean_param($args[2], PARAM_FILE);
    if ($usageid < 1 || $slot < 1 || !preg_match('/^[a-f0-9]{24}\.(webm|ogg|mp4)$/', $filename)) {
        return false;
    }
    // Controleert ook wie erbij mag (eigenaar van de poging of docent met rechten).
    list($quba, , , $owningcontext) = qtype_music_playback_access::load($usageid, $slot, false);
    if ((int) $owningcontext->id !== (int) $context->id) {
        return false;
    }
    $fs = get_file_storage();
    $file = $fs->get_file($context->id, 'qtype_music', 'playback_audio', $usageid, '/' . $slot . '/', $filename);
    if (!$file || $file->is_directory()) {
        return false;
    }
    send_stored_file($file, 0, 0, false, $options);
}
