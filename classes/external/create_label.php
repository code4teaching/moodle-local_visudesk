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
 * Creates a text and media area (mod_label) in a course section, e.g. a note or a heading between materials.
 *
 * @package    local_visudesk
 * @copyright  2026 Holger Sebastião
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class create_label extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'Course ID'),
            'sectionnum' => new external_value(PARAM_INT, 'Section number (0-based)'),
            'text' => new external_value(PARAM_RAW, 'Text shown on the course page (HTML)'),
            'visible' => new external_value(PARAM_INT, 'Visible (1) or hidden (0)', VALUE_DEFAULT, 0),
        ]);
    }

    /**
     * Creates the text and media area.
     *
     * @param int $courseid
     * @param int $sectionnum
     * @param string $text
     * @param int $visible
     * @return array
     */
    public static function execute(int $courseid, int $sectionnum, string $text, int $visible = 0): array {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/course/lib.php');
        require_once($CFG->dirroot . '/course/modlib.php');

        $params = self::validate_parameters(self::execute_parameters(), [
            'courseid' => $courseid, 'sectionnum' => $sectionnum, 'text' => $text, 'visible' => $visible,
        ]);
        if (trim(strip_tags($params['text'], '<img><video><audio><iframe>')) === '') {
            throw new \moodle_exception('emptytext', 'local_visudesk');
        }

        $course = get_course($params['courseid']);
        $context = \context_course::instance($course->id);
        self::validate_context($context);
        require_capability('moodle/course:manageactivities', $context);
        require_capability('mod/label:addinstance', $context);

        $label = new \stdClass();
        $label->modulename = 'label';
        $label->module = $DB->get_field('modules', 'id', ['name' => 'label'], MUST_EXIST);
        $label->course = $course->id;
        $label->section = $params['sectionnum'];
        $label->visible = $params['visible'] ? 1 : 0;
        $label->name = '';   // Moodle takes the name from the text.
        $label->introeditor = ['text' => $params['text'], 'format' => FORMAT_HTML, 'itemid' => 0];
        $label->cmidnumber = '';

        $label = create_module(set_moduleinfo_defaults($label));

        return ['cmid' => (int)$label->coursemodule, 'labelid' => (int)$label->instance];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'cmid' => new external_value(PARAM_INT, 'Course module ID'),
            'labelid' => new external_value(PARAM_INT, 'Label ID'),
        ]);
    }
}
