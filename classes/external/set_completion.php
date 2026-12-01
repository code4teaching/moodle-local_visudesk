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
 * Sets when an activity counts as done (activity completion): not tracked, ticked off by the students themselves,
 * automatically when viewed, or automatically when submitted (assignments only).
 *
 * If completion tracking is off in the course, it is switched on there (needs moodle/course:update). States students
 * already have for this activity are recalculated, as Moodle does when the setting is changed in the form.
 *
 * @package    local_visudesk
 * @copyright  2026 Holger Sebastião
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class set_completion extends external_api {
    /** @var string[] The modes this function knows. */
    const MODES = ['none', 'manual', 'view', 'submit'];

    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'Course module ID'),
            'mode' => new external_value(
                PARAM_ALPHA,
                'none = not tracked, manual = students tick it off, view = done when viewed, ' .
                    'submit = done when submitted (assignments only)'
            ),
        ]);
    }

    /**
     * Sets the completion rule.
     *
     * @param int $cmid
     * @param string $mode
     * @return array
     */
    public static function execute(int $cmid, string $mode): array {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/course/lib.php');
        require_once($CFG->libdir . '/completionlib.php');

        $params = self::validate_parameters(self::execute_parameters(), ['cmid' => $cmid, 'mode' => $mode]);
        if (!in_array($params['mode'], self::MODES, true)) {
            throw new \invalid_parameter_exception('mode must be one of ' . implode(', ', self::MODES));
        }
        $cm = get_coursemodule_from_id('', $params['cmid'], 0, false, MUST_EXIST);
        $course = get_course($cm->course);
        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('moodle/course:manageactivities', $context);
        if (empty($CFG->enablecompletion)) {
            throw new \moodle_exception('completiondisabled', 'local_visudesk');
        }
        $mode = $params['mode'];
        if ($mode === 'view' && !plugin_supports('mod', $cm->modname, FEATURE_COMPLETION_TRACKS_VIEWS, false)) {
            throw new \moodle_exception('completionnoview', 'local_visudesk', '', $cm->modname);
        }
        if ($mode === 'submit' && $cm->modname !== 'assign') {
            throw new \moodle_exception('completionsubmitassign', 'local_visudesk');
        }
        if ($mode !== 'none' && plugin_supports('mod', $cm->modname, FEATURE_NO_VIEW_LINK, false)) {
            // Text and media areas and similar items are not opened by students, so there is nothing to complete.
            throw new \moodle_exception('completionnotsupported', 'local_visudesk', '', $cm->modname);
        }

        // Completion has to be on in the course, otherwise the rule has no effect.
        $courseenabled = false;
        if ($mode !== 'none' && empty($course->enablecompletion)) {
            require_capability('moodle/course:update', \context_course::instance($course->id));
            $DB->set_field('course', 'enablecompletion', 1, ['id' => $course->id]);
            $course->enablecompletion = 1;
            $courseenabled = true;
        }

        $tracking = [
            'none' => COMPLETION_TRACKING_NONE,
            'manual' => COMPLETION_TRACKING_MANUAL,
            'view' => COMPLETION_TRACKING_AUTOMATIC,
            'submit' => COMPLETION_TRACKING_AUTOMATIC,
        ][$mode];
        $DB->update_record('course_modules', (object)[
            'id' => $cm->id,
            'completion' => $tracking,
            'completionview' => $mode === 'view' ? COMPLETION_VIEW_REQUIRED : COMPLETION_VIEW_NOT_REQUIRED,
            'completiongradeitemnumber' => null,
            'completionpassgrade' => 0,
        ]);
        if ($cm->modname === 'assign') {
            $DB->set_field('assign', 'completionsubmit', $mode === 'submit' ? 1 : 0, ['id' => $cm->instance]);
        }

        rebuild_course_cache($course->id, true);
        $cm = get_coursemodule_from_id('', $cm->id, 0, false, MUST_EXIST);
        $completion = new \completion_info($course);
        $completion->reset_all_state($cm);
        \core\event\course_module_updated::create_from_cm($cm, $context)->trigger();

        return ['cmid' => (int)$cm->id, 'mode' => $mode, 'courseenabled' => $courseenabled];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'cmid' => new external_value(PARAM_INT, 'Course module ID'),
            'mode' => new external_value(PARAM_ALPHA, 'The rule now'),
            'courseenabled' => new external_value(PARAM_BOOL, 'Completion tracking was switched on in the course'),
        ]);
    }
}
