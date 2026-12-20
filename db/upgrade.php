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
 * @copyright  2015 Eric Brisson
 * @copyright  2026 Roy Huiskes (extensions: solfege, playback)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();

/**
 * Upgrade code for the Music question type.
 *
 * Release 1.0.0 is the first release under this name. The data of the earlier plugin qtype_musictheory is taken over
 * when this plugin is installed (see db/install.php), so there are no upgrade steps yet.
 * Future versions add their steps below, for example: if ($oldversion < 2027010100) { ... }.
 *
 * @param int $oldversion the version we are upgrading from.
 * @return bool
 */
function xmldb_qtype_music_upgrade($oldversion) {
    return true;
}
