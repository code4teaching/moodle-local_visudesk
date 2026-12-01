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
 * Creates a link (mod_url) in a course section, e.g. to a web app or a website.
 *
 * @package    local_visudesk
 * @copyright  2026 Holger Sebastião
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class create_url extends external_api {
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
            'url' => new external_value(PARAM_RAW_TRIMMED, 'Address (http or https)'),
            'intro' => new external_value(PARAM_RAW, 'Description (HTML)', VALUE_DEFAULT, ''),
            'newwindow' => new external_value(PARAM_INT, 'Open in a new window (1) or as Moodle sets it (0)', VALUE_DEFAULT, 1),
            'visible' => new external_value(PARAM_INT, 'Visible (1) or hidden (0)', VALUE_DEFAULT, 0),
        ]);
    }

    /**
     * Creates the link.
     *
     * @param int $courseid
     * @param int $sectionnum
     * @param string $name
     * @param string $url
     * @param string $intro
     * @param int $newwindow
     * @param int $visible
     * @return array
     */
    public static function execute(
        int $courseid,
        int $sectionnum,
        string $name,
        string $url,
        string $intro = '',
        int $newwindow = 1,
        int $visible = 0
    ): array {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/course/lib.php');
        require_once($CFG->dirroot . '/course/modlib.php');
        require_once($CFG->libdir . '/resourcelib.php');

        $params = self::validate_parameters(self::execute_parameters(), [
            'courseid' => $courseid, 'sectionnum' => $sectionnum, 'name' => $name, 'url' => $url,
            'intro' => $intro, 'newwindow' => $newwindow, 'visible' => $visible,
        ]);
        $address = self::clean_url($params['url']);

        $course = get_course($params['courseid']);
        $context = \context_course::instance($course->id);
        self::validate_context($context);
        require_capability('moodle/course:manageactivities', $context);
        require_capability('mod/url:addinstance', $context);

        $config = get_config('url');
        $link = new \stdClass();
        $link->modulename = 'url';
        $link->module = $DB->get_field('modules', 'id', ['name' => 'url'], MUST_EXIST);
        $link->course = $course->id;
        $link->section = $params['sectionnum'];
        $link->visible = $params['visible'] ? 1 : 0;
        $link->name = $params['name'];
        $link->introeditor = ['text' => $params['intro'], 'format' => FORMAT_HTML, 'itemid' => 0];
        $link->cmidnumber = '';
        $link->externalurl = $address;
        $link->display = $params['newwindow'] ? RESOURCELIB_DISPLAY_NEW : (int)($config->display ?? RESOURCELIB_DISPLAY_AUTO);
        $link->printintro = (int)($config->printintro ?? 1);
        $link->popupwidth = (int)($config->popupwidth ?? 620);
        $link->popupheight = (int)($config->popupheight ?? 450);

        $link = create_module(set_moduleinfo_defaults($link));

        return ['cmid' => (int)$link->coursemodule, 'urlid' => (int)$link->instance];
    }

    /**
     * The address as Moodle stores it; only http and https are accepted.
     *
     * @param string $url
     * @return string
     */
    public static function clean_url(string $url): string {
        $url = trim($url);
        if (preg_match('~^[a-z][a-z0-9+.-]*:(?!\d)~i', $url) && !preg_match('~^https?://~i', $url)) {
            // Another scheme such as javascript: or mailto:.
            throw new \moodle_exception('invalidurl', 'local_visudesk', '', s($url));
        }
        if ($url !== '' && !preg_match('~^https?://~i', $url)) {
            $url = 'https://' . $url;
        }
        $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
        if (!in_array($scheme, ['http', 'https'], true) || clean_param($url, PARAM_URL) === '') {
            throw new \moodle_exception('invalidurl', 'local_visudesk', '', s($url));
        }
        return $url;
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'cmid' => new external_value(PARAM_INT, 'Course module ID'),
            'urlid' => new external_value(PARAM_INT, 'URL ID'),
        ]);
    }
}
