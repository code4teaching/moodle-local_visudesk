<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace local_visudesk\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use local_visudesk\local\planstore;
use local_visudesk\local\settingsstore;

/**
 * Returns the caller's own app settings shared between devices (e.g. which course belongs to which lesson).
 *
 * @package    local_visudesk
 * @copyright  2026 Holger Sebastião
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_settings extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'since' => new external_value(
                PARAM_INT,
                'Only settings changed after this time (milliseconds), 0 = all',
                VALUE_DEFAULT,
                0
            ),
        ]);
    }

    /**
     * Reads.
     *
     * @param int $since
     * @return array
     */
    public static function execute(int $since = 0): array {
        global $USER;
        $params = self::validate_parameters(self::execute_parameters(), ['since' => $since]);
        get_plan::check_user();
        return ['settings' => settingsstore::get((int)$USER->id, max(0, $params['since'])), 'servertime' => planstore::now()];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'settings' => new external_multiple_structure(new external_single_structure([
                'name' => new external_value(PARAM_ALPHANUMEXT, 'Setting name'),
                'value' => new external_value(PARAM_RAW, 'JSON value'),
                'timemodified' => new external_value(PARAM_INT, 'Last change, milliseconds'),
            ])),
            'servertime' => new external_value(PARAM_INT, 'Server time in milliseconds, for the next "since"'),
        ]);
    }
}
