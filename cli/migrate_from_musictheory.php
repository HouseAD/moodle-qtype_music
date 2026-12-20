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
 * Command line: run the migration from qtype_musictheory to qtype_music again (safe to repeat).
 *
 * Usage: php question/type/music/cli/migrate_from_musictheory.php
 * Make a backup of the database first. The old plugin tables must still exist.
 *
 * @package    qtype_music
 * @copyright  2026 Roy Huiskes
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../../config.php');
require_once($CFG->libdir . '/clilib.php');

$result = \qtype_music\local\migrate_from_musictheory::run();
if (!$result) {
    cli_writeln('Nothing to migrate: no qtype_musictheory tables or questions found.');
    exit(0);
}
foreach ($result['tables'] as $table => $n) {
    cli_writeln("Table $table: $n rows copied");
}
cli_writeln('Questions switched to type music: ' . $result['questions']);
cli_writeln('Files moved: ' . $result['files']);
cli_writeln('Settings copied: ' . $result['config']);
cli_writeln('User preferences moved: ' . $result['prefs']);
foreach ($result['skipped'] as $msg) {
    cli_writeln('Skipped: ' . $msg);
}
purge_all_caches();
cli_writeln('Caches purged. Done.');
exit(0);
