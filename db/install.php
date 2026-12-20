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
 * Post-install code: take over the data of the older plugin qtype_musictheory, when present.
 *
 * @package    qtype_music
 * @copyright  2026 Roy Huiskes
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();

function xmldb_qtype_music_install() {
    $result = \qtype_music\local\migrate_from_musictheory::run();
    if ($result) {
        $copied = array();
        foreach ($result['tables'] as $table => $n) {
            $copied[] = $table . ': ' . $n;
        }
        debugging('qtype_music: data of qtype_musictheory taken over. Tables: ' . implode(', ', $copied) .
            '; questions: ' . $result['questions'] . '; files: ' . $result['files'] .
            '; settings: ' . $result['config'] . '; preferences: ' . $result['prefs'] .
            ($result['skipped'] ? '; skipped: ' . implode(' | ', $result['skipped']) : ''), DEBUG_DEVELOPER);
    }
    return true;
}
