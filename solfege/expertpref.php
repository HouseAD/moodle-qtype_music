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
// Onthoudt per Moodle-account of het vinkje "Expert-instellingen" in het vragenformulier aanstond.
// Verzoek (POST): sesskey, value (0 of 1). Antwoord (JSON): {ok: true}
define('AJAX_SCRIPT', true);

require_once(__DIR__ . '/../../../../config.php');

require_login(null, false);
require_sesskey();

$value = optional_param('value', 0, PARAM_INT) ? 1 : 0;
set_user_preference('qtype_music_expert', $value);
header('Content-Type: application/json; charset=utf-8');
echo json_encode(array('ok' => true, 'value' => $value));
