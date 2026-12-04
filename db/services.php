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

/**
 * Web service functions.
 *
 * @package    local_visudesk
 * @copyright  2026 Holger Sebastião
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_visudesk_get_plan' => [
        'classname'    => 'local_visudesk\external\get_plan',
        'description'  => 'Returns the caller\'s own lesson planning (topic, plan, how far the class got) for a date range. ' .
            'Each user only sees their own planning.',
        'type'         => 'read',
    ],
    'local_visudesk_save_plan_entry' => [
        'classname'    => 'local_visudesk\external\save_plan_entry',
        'description'  => 'Saves changes to one lesson of the caller\'s own planning, field by field. A field changed meanwhile ' .
            'on another device is refused instead of overwritten.',
        'type'         => 'write',
    ],
    'local_visudesk_import_plan' => [
        'classname'    => 'local_visudesk\external\import_plan',
        'description'  => 'First upload of a planning an app kept locally. Fields the server already has stay as they are.',
        'type'         => 'write',
    ],
    'local_visudesk_get_settings' => [
        'classname'    => 'local_visudesk\external\get_settings',
        'description'  => 'Returns the caller\'s own app settings shared between devices, e.g. which course belongs to which ' .
            'lesson of the timetable. Each user only sees their own settings.',
        'type'         => 'read',
    ],
    'local_visudesk_save_setting' => [
        'classname'    => 'local_visudesk\external\save_setting',
        'description'  => 'Saves or removes one of the caller\'s own shared app settings. A setting changed meanwhile on another ' .
            'device is not overwritten.',
        'type'         => 'write',
    ],
    'local_visudesk_create_resource' => [
        'classname'    => 'local_visudesk\external\create_resource',
        'description'  => 'Creates a file resource (e.g. a PDF worksheet) in a course section. The file is sent base64 encoded. ' .
            'New resources are hidden unless visible=1.',
        'type'         => 'write',
        'capabilities' => 'mod/resource:addinstance',
    ],
    'local_visudesk_create_folder' => [
        'classname'    => 'local_visudesk\external\create_folder',
        'description'  => 'Creates a folder with several files (base64 encoded) in a course section.',
        'type'         => 'write',
        'capabilities' => 'mod/folder:addinstance',
    ],
    'local_visudesk_update_files' => [
        'classname'    => 'local_visudesk\external\update_files',
        'description'  => 'Replaces the file of a file resource or all files of a folder, e.g. with a newer version. ' .
            'The activity keeps its ID, place and settings.',
        'type'         => 'write',
        'capabilities' => 'moodle/course:manageactivities',
    ],
    'local_visudesk_create_section' => [
        'classname'    => 'local_visudesk\external\create_section',
        'description'  => 'Creates a course section at the end or at a given position (hidden unless visible=1).',
        'type'         => 'write',
        'capabilities' => 'moodle/course:update',
    ],
    'local_visudesk_update_section' => [
        'classname'    => 'local_visudesk\external\update_section',
        'description'  => 'Changes name, summary or visibility of a course section.',
        'type'         => 'write',
        'capabilities' => 'moodle/course:update, moodle/course:sectionvisibility',
    ],
    'local_visudesk_move_section' => [
        'classname'    => 'local_visudesk\external\move_section',
        'description'  => 'Moves a course section to another position; its activities move with it.',
        'type'         => 'write',
        'capabilities' => 'moodle/course:movesections',
    ],
    'local_visudesk_set_visibility' => [
        'classname'    => 'local_visudesk\external\set_visibility',
        'description'  => 'Shows or hides an activity or resource.',
        'type'         => 'write',
        'capabilities' => 'moodle/course:activityvisibility',
    ],
    'local_visudesk_set_course_visibility' => [
        'classname'    => 'local_visudesk\external\set_course_visibility',
        'description'  => 'Shows or hides a whole course for students (only this setting).',
        'type'         => 'write',
        'capabilities' => 'moodle/course:visibility',
    ],
    'local_visudesk_create_label' => [
        'classname'    => 'local_visudesk\external\create_label',
        'description'  => 'Creates a text and media area (a note or heading on the course page) in a course section. ' .
            'New ones are hidden unless visible=1.',
        'type'         => 'write',
        'capabilities' => 'mod/label:addinstance',
    ],
    'local_visudesk_update_label' => [
        'classname'    => 'local_visudesk\external\update_label',
        'description'  => 'Changes the text of a text and media area.',
        'type'         => 'write',
        'capabilities' => 'moodle/course:manageactivities',
    ],
    'local_visudesk_create_url' => [
        'classname'    => 'local_visudesk\external\create_url',
        'description'  => 'Creates a link (http or https) in a course section, by default opening in a new window. ' .
            'New links are hidden unless visible=1.',
        'type'         => 'write',
        'capabilities' => 'mod/url:addinstance',
    ],
    'local_visudesk_update_url' => [
        'classname'    => 'local_visudesk\external\update_url',
        'description'  => 'Changes name and/or address of a link.',
        'type'         => 'write',
        'capabilities' => 'moodle/course:manageactivities',
    ],
    'local_visudesk_create_page' => [
        'classname'    => 'local_visudesk\external\create_page',
        'description'  => 'Creates a page with HTML content in a course section. New pages are hidden unless visible=1.',
        'type'         => 'write',
        'capabilities' => 'mod/page:addinstance',
    ],
    'local_visudesk_update_page' => [
        'classname'    => 'local_visudesk\external\update_page',
        'description'  => 'Changes name and/or content of a page.',
        'type'         => 'write',
        'capabilities' => 'moodle/course:manageactivities',
    ],
    'local_visudesk_set_completion' => [
        'classname'    => 'local_visudesk\external\set_completion',
        'description'  => 'Sets when an activity counts as done: none, manual (students tick it off), view or submit ' .
            '(assignments). Switches completion tracking on in the course if needed.',
        'type'         => 'write',
        'capabilities' => 'moodle/course:manageactivities',
    ],
    'local_visudesk_create_assign' => [
        'classname'    => 'local_visudesk\external\create_assign',
        'description'  => 'Creates an assignment (file submissions, due date, task with attached files, feedback files on).',
        'type'         => 'write',
        'capabilities' => 'moodle/course:manageactivities, mod/assign:addinstance',
    ],
    'local_visudesk_set_assign_duedate' => [
        'classname'    => 'local_visudesk\external\set_assign_duedate',
        'description'  => 'Changes the due date of an assignment.',
        'type'         => 'write',
        'capabilities' => 'moodle/course:manageactivities',
    ],
    'local_visudesk_update_assign' => [
        'classname'    => 'local_visudesk\external\update_assign',
        'description'  => 'Changes an assignment: name, task description, attached files and due date (only what is passed).',
        'type'         => 'write',
        'capabilities' => 'moodle/course:manageactivities',
    ],
    'local_visudesk_get_assign_grading' => [
        'classname'    => 'local_visudesk\external\get_assign_grading',
        'description'  => 'Grading overview of an assignment: grade type, scale items, marking workflow and per participant '
            . 'the grade, workflow state, feedback comment and number of feedback files.',
        'type'         => 'read',
        'capabilities' => 'mod/assign:grade',
    ],
    'local_visudesk_grade_submission' => [
        'classname'    => 'local_visudesk\external\grade_submission',
        'description'  => 'Grades one participant: grade, feedback comment and marking workflow state.',
        'type'         => 'write',
        'capabilities' => 'mod/assign:grade',
    ],
    'local_visudesk_release_grades' => [
        'classname'    => 'local_visudesk\external\release_grades',
        'description'  => 'Releases grades of an assignment with marking workflow, so students see them.',
        'type'         => 'write',
        'capabilities' => 'mod/assign:grade, mod/assign:releasegrades',
    ],
    'local_visudesk_set_feedback_files' => [
        'classname'    => 'local_visudesk\external\set_feedback_files',
        'description'  => 'Replaces the feedback files of one student in an assignment (the grade stays).',
        'type'         => 'write',
        'capabilities' => 'mod/assign:grade',
    ],
    'local_visudesk_set_availability' => [
        'classname'    => 'local_visudesk\external\set_availability',
        'description'  => 'Plans when an activity becomes available: a date restriction "from" (or none) and visible.',
        'type'         => 'write',
        'capabilities' => 'moodle/course:manageactivities, moodle/course:activityvisibility',
    ],
    'local_visudesk_backup_course' => [
        'classname'    => 'local_visudesk\external\backup_course',
        'description'  => 'Creates a Moodle backup (.mbz) of a course without user data and returns a download address. ' .
            'Refuses if the site forces user data into backups.',
        'type'         => 'write',
        'capabilities' => 'moodle/backup:backupcourse, moodle/backup:downloadfile',
    ],
    'local_visudesk_request_course' => [
        'classname'    => 'local_visudesk\external\request_course',
        'description'  => 'Asks for a new course (Moodle course request). Needs course requests to be enabled on the site.',
        'type'         => 'write',
        'capabilities' => 'moodle/course:request',
    ],
    'local_visudesk_get_course_requests' => [
        'classname'    => 'local_visudesk\external\get_course_requests',
        'description'  => 'Lists pending course requests: the caller\'s own, or all of them for approvers (all=1).',
        'type'         => 'read',
    ],
    'local_visudesk_approve_course_request' => [
        'classname'    => 'local_visudesk\external\approve_course_request',
        'description'  => 'Approves a course request, optionally with a corrected name and another category. ' .
            'Moodle creates the course, enrols the requester as teacher and notifies them.',
        'type'         => 'write',
        'capabilities' => 'moodle/site:approvecourse',
    ],
    'local_visudesk_reject_course_request' => [
        'classname'    => 'local_visudesk\external\reject_course_request',
        'description'  => 'Rejects a course request; the reason is sent to the requester.',
        'type'         => 'write',
        'capabilities' => 'moodle/site:approvecourse',
    ],
    'local_visudesk_get_self_enrolment' => [
        'classname'    => 'local_visudesk\external\get_self_enrolment',
        'description'  => 'Reads the self enrolment of a course: on or off and the enrolment key.',
        'type'         => 'read',
        'capabilities' => 'enrol/self:config',
    ],
    'local_visudesk_set_self_enrolment' => [
        'classname'    => 'local_visudesk\external\set_self_enrolment',
        'description'  => 'Turns self enrolment of a course on or off and sets the enrolment key; adds the method if missing.',
        'type'         => 'write',
        'capabilities' => 'enrol/self:config, moodle/course:enrolconfig',
    ],
    'local_visudesk_get_autoapproved_courses' => [
        'classname'    => 'local_visudesk\external\get_autoapproved_courses',
        'description'  => 'Lists courses created automatically from course requests, for the approver to check.',
        'type'         => 'read',
        'capabilities' => 'moodle/site:approvecourse',
    ],
    'local_visudesk_check_autoapproved_course' => [
        'classname'    => 'local_visudesk\external\check_autoapproved_course',
        'description'  => 'Marks an automatically created course as checked.',
        'type'         => 'write',
        'capabilities' => 'moodle/site:approvecourse',
    ],
    'local_visudesk_vg_fetch' => [
        'classname'    => 'local_visudesk\external\vg_fetch',
        'description'  => 'VisuGrade sync: returns the caller\'s own encrypted changes after a number, and the snapshot '
            . 'if the device has a gap. Moodle cannot read the content.',
        'type'         => 'read',
    ],
    'local_visudesk_vg_push' => [
        'classname'    => 'local_visudesk\external\vg_push',
        'description'  => 'VisuGrade sync: appends the caller\'s encrypted changes, only on top of the newest number '
            . '(otherwise: fetch first).',
        'type'         => 'write',
    ],
    'local_visudesk_vg_set_snapshot' => [
        'classname'    => 'local_visudesk\external\vg_set_snapshot',
        'description'  => 'VisuGrade sync: stores the caller\'s encrypted snapshot of the whole grade book.',
        'type'         => 'write',
    ],
    'local_visudesk_vg_purge' => [
        'classname'    => 'local_visudesk\external\vg_purge',
        'description'  => 'VisuGrade sync: deletes the caller\'s changes up to a number that the snapshot covers '
            . '(deletion period).',
        'type'         => 'write',
    ],
    'local_visudesk_vg_pair' => [
        'classname'    => 'local_visudesk\external\vg_pair',
        'description'  => 'VisuGrade sync: relays the pairing of a new device of the caller (public key in, encrypted key out).',
        'type'         => 'write',
    ],
    'local_visudesk_vg_delete_all' => [
        'classname'    => 'local_visudesk\external\vg_delete_all',
        'description'  => 'VisuGrade sync: ends the caller\'s sync and deletes all their sync data in Moodle.',
        'type'         => 'write',
    ],
];

// The VisuGrade sync functions go into their own service, all others into the VisuDesk service.
$vgfunctions = array_values(array_filter(array_keys($functions), fn($f) => str_starts_with($f, 'local_visudesk_vg_')));

$services = [
    'VisuDesk Plugin Service' => [
        'functions'       => array_values(array_diff(array_keys($functions), $vgfunctions)),
        'shortname'       => 'local_visudesk',
        'restrictedusers' => 1,
        'enabled'         => 1,
        'uploadfiles'     => 1,
        'downloadfiles'   => 1,
    ],
    // VisuGrade (grade book app) has its own service with nothing but the sync functions, so its token can do
    // nothing else in Moodle. Anyone may use it (restrictedusers 0); each call only touches the caller's own data.
    'VisuGrade Sync' => [
        'functions'       => $vgfunctions,
        'shortname'       => 'local_visudesk_visugrade',
        'restrictedusers' => 0,
        'enabled'         => 1,
        'uploadfiles'     => 0,
        'downloadfiles'   => 0,
    ],
];
