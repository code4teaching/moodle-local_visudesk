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
 * Creates a page (mod_page) with HTML content in a course section.
 *
 * @package    local_visudesk
 * @copyright  2026 Holger Sebastião
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class create_page extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'Course ID'),
            'sectionnum' => new external_value(PARAM_INT, 'Section number (0-based)'),
            'name' => new external_value(PARAM_TEXT, 'Name shown in the course'),
            'content' => new external_value(PARAM_RAW, 'Page content (HTML)'),
            'intro' => new external_value(PARAM_RAW, 'Description (HTML)', VALUE_DEFAULT, ''),
            'visible' => new external_value(PARAM_INT, 'Visible (1) or hidden (0)', VALUE_DEFAULT, 0),
        ]);
    }

    /**
     * Creates the page.
     *
     * @param int $courseid
     * @param int $sectionnum
     * @param string $name
     * @param string $content
     * @param string $intro
     * @param int $visible
     * @return array
     */
    public static function execute(
        int $courseid,
        int $sectionnum,
        string $name,
        string $content,
        string $intro = '',
        int $visible = 0
    ): array {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/course/lib.php');
        require_once($CFG->dirroot . '/course/modlib.php');
        require_once($CFG->libdir . '/resourcelib.php');

        $params = self::validate_parameters(self::execute_parameters(), [
            'courseid' => $courseid, 'sectionnum' => $sectionnum, 'name' => $name, 'content' => $content,
            'intro' => $intro, 'visible' => $visible,
        ]);

        $course = get_course($params['courseid']);
        $context = \context_course::instance($course->id);
        self::validate_context($context);
        require_capability('moodle/course:manageactivities', $context);
        require_capability('mod/page:addinstance', $context);

        $config = get_config('page');
        $page = new \stdClass();
        $page->modulename = 'page';
        $page->module = $DB->get_field('modules', 'id', ['name' => 'page'], MUST_EXIST);
        $page->course = $course->id;
        $page->section = $params['sectionnum'];
        $page->visible = $params['visible'] ? 1 : 0;
        $page->name = $params['name'];
        $page->introeditor = ['text' => $params['intro'], 'format' => FORMAT_HTML, 'itemid' => 0];
        $page->cmidnumber = '';
        $page->content = $params['content'];
        $page->contentformat = FORMAT_HTML;
        $page->revision = 1;
        $page->display = (int)($config->display ?? RESOURCELIB_DISPLAY_OPEN);
        $page->printintro = (int)($config->printintro ?? 0);
        $page->printlastmodified = (int)($config->printlastmodified ?? 1);
        $page->popupwidth = (int)($config->popupwidth ?? 620);
        $page->popupheight = (int)($config->popupheight ?? 450);

        $page = create_module(set_moduleinfo_defaults($page));

        return ['cmid' => (int)$page->coursemodule, 'pageid' => (int)$page->instance];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'cmid' => new external_value(PARAM_INT, 'Course module ID'),
            'pageid' => new external_value(PARAM_INT, 'Page ID'),
        ]);
    }
}
