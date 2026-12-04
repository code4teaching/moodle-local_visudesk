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
use core_external\external_single_structure;
use core_external\external_value;
use local_visudesk\local\settingsstore;

/**
 * Saves or removes one of the caller's own shared app settings. If another device changed it meanwhile, nothing is
 * overwritten and the stored value comes back with conflict = true.
 *
 * @package    local_visudesk
 * @copyright  2026 Holger Sebastião
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class save_setting extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'name' => new external_value(PARAM_RAW, 'Setting name: a-z, digits, _, at most 30 characters'),
            'value' => new external_value(PARAM_RAW, 'JSON value; empty removes the setting'),
            'basis' => new external_value(PARAM_INT, 'Time of the value the app knew (milliseconds), 0 = none'),
        ]);
    }

    /**
     * Saves.
     *
     * @param string $name
     * @param string $value
     * @param int $basis
     * @return array
     */
    public static function execute(string $name, string $value, int $basis): array {
        global $USER;
        $params = self::validate_parameters(
            self::execute_parameters(),
            ['name' => $name, 'value' => $value, 'basis' => $basis]
        );
        get_plan::check_user();
        return settingsstore::save((int)$USER->id, $params['name'], $params['value'], $params['basis']);
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'name' => new external_value(PARAM_ALPHANUMEXT, 'Setting name'),
            'value' => new external_value(PARAM_RAW, 'JSON value stored now, empty = none'),
            'timemodified' => new external_value(PARAM_INT, 'Time of the stored value, milliseconds, 0 = none'),
            'conflict' => new external_value(PARAM_BOOL, 'Another device changed it meanwhile; nothing was saved'),
        ]);
    }
}
