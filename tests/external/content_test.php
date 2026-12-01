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

/**
 * Tests for text and media areas, links, pages and activity completion.
 *
 * @package    local_visudesk
 * @category   test
 * @copyright  2026 Holger Sebastião
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(create_label::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(update_label::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(create_url::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(update_url::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(create_page::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(update_page::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(set_completion::class)]
final class content_test extends \advanced_testcase {
    /**
     * A teacher adds a note to a section and changes it later.
     */
    public function test_label(): void {
        global $DB;
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course(['numsections' => 2]);
        $this->setUser($gen->create_and_enrol($course, 'editingteacher'));

        $result = create_label::execute($course->id, 1, '<p>Bis Freitag bearbeiten</p>');
        $cm = get_coursemodule_from_id('label', $result['cmid'], 0, false, MUST_EXIST);
        $this->assertSame('0', (string)$cm->visible);
        $this->assertSame(1, (int)$DB->get_field('course_sections', 'section', ['id' => $cm->section]));
        $this->assertSame('<p>Bis Freitag bearbeiten</p>', $DB->get_field('label', 'intro', ['id' => $result['labelid']]));

        $updated = update_label::execute($result['cmid'], '<p>Bis Montag bearbeiten</p>');
        $this->assertSame('Bis Montag bearbeiten', $updated['name']);
        $this->assertSame('<p>Bis Montag bearbeiten</p>', $DB->get_field('label', 'intro', ['id' => $result['labelid']]));

        $this->expectException(\moodle_exception::class);
        create_label::execute($course->id, 1, '<p> </p>');
    }

    /**
     * A teacher adds a link, the address without https is completed; then name and address change.
     */
    public function test_url(): void {
        global $DB;
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course(['numsections' => 1]);
        $this->setUser($gen->create_and_enrol($course, 'editingteacher'));

        $result = create_url::execute($course->id, 1, 'VisuStruct', 'visustruct.org', '', 1, 1);
        $cm = get_coursemodule_from_id('url', $result['cmid'], 0, false, MUST_EXIST);
        $this->assertSame('1', (string)$cm->visible);
        $record = $DB->get_record('url', ['id' => $result['urlid']], '*', MUST_EXIST);
        $this->assertSame('https://visustruct.org', $record->externalurl);
        $this->assertSame(RESOURCELIB_DISPLAY_NEW, (int)$record->display);

        $updated = update_url::execute($result['cmid'], 'VisuWeb', 'https://webgoatcode.org/');
        $this->assertSame('VisuWeb', $updated['name']);
        $this->assertSame('https://webgoatcode.org/', $updated['url']);

        // Only the name: the address stays.
        $updated = update_url::execute($result['cmid'], 'VisuWeb Start');
        $this->assertSame('https://webgoatcode.org/', $updated['url']);
    }

    /**
     * Only http and https addresses are accepted.
     */
    public function test_url_rejects_other_schemes(): void {
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course(['numsections' => 1]);
        $this->setUser($gen->create_and_enrol($course, 'editingteacher'));

        try {
            create_url::execute($course->id, 1, 'Böse', 'javascript:alert(1)');
            $this->fail('javascript: was accepted');
        } catch (\moodle_exception $e) {
            $this->assertStringNotContainsString('https://', $e->getMessage());
        }
        // A host with a port is still an address.
        $this->assertSame('https://example.org:8080/x', create_url::clean_url('example.org:8080/x'));
    }

    /**
     * A teacher creates a page and replaces its content.
     */
    public function test_page(): void {
        global $DB;
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course(['numsections' => 1]);
        $this->setUser($gen->create_and_enrol($course, 'editingteacher'));

        $result = create_page::execute($course->id, 1, 'Schleifen', '<h3>Die for-Schleife</h3><p>…</p>');
        $record = $DB->get_record('page', ['id' => $result['pageid']], '*', MUST_EXIST);
        $this->assertSame('Schleifen', $record->name);
        $this->assertSame('<h3>Die for-Schleife</h3><p>…</p>', $record->content);

        $updated = update_page::execute($result['cmid'], '', true, '<p>Neu</p>');
        $this->assertSame('Schleifen', $updated['name']);
        $this->assertSame((int)$record->revision + 1, $updated['revision']);
        $this->assertSame('<p>Neu</p>', $DB->get_field('page', 'content', ['id' => $result['pageid']]));
    }

    /**
     * Completion: switched on in the course when needed, view for a page, submit for an assignment, then off again.
     */
    public function test_completion(): void {
        global $CFG, $DB;
        $this->resetAfterTest();
        $CFG->enablecompletion = 1;
        $gen = $this->getDataGenerator();
        $course = $gen->create_course(['numsections' => 1, 'enablecompletion' => 0]);
        $this->setUser($gen->create_and_enrol($course, 'editingteacher'));

        $page = create_page::execute($course->id, 1, 'Lies mich', '<p>Text</p>', '', 1);
        $result = set_completion::execute($page['cmid'], 'view');
        $this->assertTrue($result['courseenabled']);
        $this->assertSame(1, (int)$DB->get_field('course', 'enablecompletion', ['id' => $course->id]));
        $cm = $DB->get_record('course_modules', ['id' => $page['cmid']], '*', MUST_EXIST);
        $this->assertSame(COMPLETION_TRACKING_AUTOMATIC, (int)$cm->completion);
        $this->assertSame(COMPLETION_VIEW_REQUIRED, (int)$cm->completionview);

        $assign = create_assign::execute($course->id, 1, 'Abgabe', '', [], 0, 1);
        $result = set_completion::execute($assign['cmid'], 'submit');
        $this->assertFalse($result['courseenabled']);
        $this->assertSame(1, (int)$DB->get_field('assign', 'completionsubmit', ['id' => $assign['assignid']]));

        set_completion::execute($assign['cmid'], 'manual');
        $this->assertSame(0, (int)$DB->get_field('assign', 'completionsubmit', ['id' => $assign['assignid']]));
        $this->assertSame(
            COMPLETION_TRACKING_MANUAL,
            (int)$DB->get_field('course_modules', 'completion', ['id' => $assign['cmid']])
        );

        set_completion::execute($page['cmid'], 'none');
        $this->assertSame(
            COMPLETION_TRACKING_NONE,
            (int)$DB->get_field('course_modules', 'completion', ['id' => $page['cmid']])
        );

        // Submit is only for assignments.
        $this->expectException(\moodle_exception::class);
        set_completion::execute($page['cmid'], 'submit');
    }
}
