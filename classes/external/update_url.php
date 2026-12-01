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

/**
 * Changes name and/or address of a link (mod_url); values not given stay as they are.
 *
 * @package    local_visudesk
 * @copyright  2026 Holger Sebastião
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class update_url extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'Course module ID of the link'),
            'name' => new external_value(PARAM_TEXT, 'New name ("" = unchanged)', VALUE_DEFAULT, ''),
            'url' => new external_value(PARAM_RAW_TRIMMED, 'New address ("" = unchanged)', VALUE_DEFAULT, ''),
        ]);
    }

    /**
     * Changes the link.
     *
     * @param int $cmid
     * @param string $name
     * @param string $url
     * @return array
     */
    public static function execute(int $cmid, string $name = '', string $url = ''): array {
        global $DB;

        $params = self::validate_parameters(self::execute_parameters(), ['cmid' => $cmid, 'name' => $name, 'url' => $url]);
        $cm = get_coursemodule_from_id('url', $params['cmid'], 0, false, MUST_EXIST);
        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('moodle/course:manageactivities', $context);

        $record = $DB->get_record('url', ['id' => $cm->instance], '*', MUST_EXIST);
        if (trim($params['name']) !== '') {
            $record->name = trim($params['name']);
        }
        if ($params['url'] !== '') {
            $record->externalurl = create_url::clean_url($params['url']);
        }
        $record->timemodified = time();
        $DB->update_record('url', $record);

        rebuild_course_cache($cm->course, true);
        \core\event\course_module_updated::create_from_cm($cm, $context)->trigger();

        return ['cmid' => (int)$cm->id, 'name' => $record->name, 'url' => $record->externalurl];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'cmid' => new external_value(PARAM_INT, 'Course module ID'),
            'name' => new external_value(PARAM_TEXT, 'Name now'),
            'url' => new external_value(PARAM_RAW, 'Address now'),
        ]);
    }
}
