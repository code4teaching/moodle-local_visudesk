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
 * Changes the text of a text and media area (mod_label). Its place, visibility and restrictions stay.
 *
 * @package    local_visudesk
 * @copyright  2026 Holger Sebastião
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class update_label extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'Course module ID of the text and media area'),
            'text' => new external_value(PARAM_RAW, 'New text (HTML)'),
        ]);
    }

    /**
     * Changes the text.
     *
     * @param int $cmid
     * @param string $text
     * @return array
     */
    public static function execute(int $cmid, string $text): array {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/mod/label/lib.php');

        $params = self::validate_parameters(self::execute_parameters(), ['cmid' => $cmid, 'text' => $text]);
        if (trim(strip_tags($params['text'], '<img><video><audio><iframe>')) === '') {
            throw new \moodle_exception('emptytext', 'local_visudesk');
        }
        $cm = get_coursemodule_from_id('label', $params['cmid'], 0, false, MUST_EXIST);
        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('moodle/course:manageactivities', $context);

        $record = $DB->get_record('label', ['id' => $cm->instance], '*', MUST_EXIST);
        $record->intro = $params['text'];
        $record->introformat = FORMAT_HTML;
        // Moodle takes the name from the text; it needs the course module for the text's context.
        $record->name = get_label_name((object)[
            'intro' => $record->intro, 'introformat' => FORMAT_HTML, 'name' => '', 'coursemodule' => $cm->id,
        ]);
        $record->timemodified = time();
        $DB->update_record('label', $record);

        rebuild_course_cache($cm->course, true);
        \core\event\course_module_updated::create_from_cm($cm, $context)->trigger();

        return ['cmid' => (int)$cm->id, 'name' => $record->name];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'cmid' => new external_value(PARAM_INT, 'Course module ID'),
            'name' => new external_value(PARAM_TEXT, 'Name Moodle took from the text'),
        ]);
    }
}
