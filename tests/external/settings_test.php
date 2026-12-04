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

use local_visudesk\local\settingsstore;

/**
 * Tests for the app settings shared between devices (e.g. which course belongs to which lesson).
 *
 * @package    local_visudesk
 * @category   test
 * @copyright  2026 Holger Sebastião
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(get_settings::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(save_setting::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(settingsstore::class)]
final class settings_test extends \advanced_testcase {
    /** @var string A timetable assignment as the app sends it. */
    const VALUE = '{"stundenplan":{"412":[{"klasse":"11BÜA","fach":"ATU"}]}}';

    /**
     * Save, read, change.
     */
    public function test_save_and_read(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertSame([], get_settings::execute()['settings']);

        $first = save_setting::execute('zuordnung', self::VALUE, 0);
        $this->assertFalse($first['conflict']);
        $this->assertGreaterThan(0, $first['timemodified']);
        $read = get_settings::execute();
        $expected = [['name' => 'zuordnung', 'value' => self::VALUE, 'timemodified' => $first['timemodified']]];
        $this->assertSame($expected, $read['settings']);
        $this->assertSame([], get_settings::execute($first['timemodified'])['settings']);

        $second = save_setting::execute('zuordnung', '{"stundenplan":{}}', $first['timemodified']);
        $this->assertFalse($second['conflict']);
        $this->assertGreaterThan($first['timemodified'], $second['timemodified']);
        $this->assertCount(1, get_settings::execute($first['timemodified'])['settings']);
    }

    /**
     * A device with an old state does not overwrite; it gets the stored value back.
     */
    public function test_conflict(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        $mac = save_setting::execute('zuordnung', self::VALUE, 0);

        $ipad = save_setting::execute('zuordnung', '{"stundenplan":{}}', 0);
        $this->assertTrue($ipad['conflict']);
        $this->assertSame(self::VALUE, $ipad['value']);
        $this->assertSame($mac['timemodified'], $ipad['timemodified']);
    }

    /**
     * Removing keeps the time, so a stale device cannot bring the old value back.
     */
    public function test_remove(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        $t = save_setting::execute('zuordnung', self::VALUE, 0)['timemodified'];

        $removed = save_setting::execute('zuordnung', '', $t);
        $this->assertFalse($removed['conflict']);
        $this->assertSame('', $removed['value']);
        $this->assertTrue(save_setting::execute('zuordnung', self::VALUE, $t)['conflict']);
        $this->assertFalse(save_setting::execute('zuordnung', self::VALUE, $removed['timemodified'])['conflict']);
    }

    /**
     * Bad names and values are refused.
     */
    public function test_refused(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        $bad = [['Zuordnung', '{}'], ['a b', '{}'], ['zuordnung', '{kaputt'], ['zuordnung', str_repeat('x', 70000)]];
        foreach ($bad as [$n, $v]) {
            try {
                save_setting::execute($n, $v, 0);
                $this->fail("accepted $n");
            } catch (\invalid_parameter_exception $e) {
                $this->assertNotEmpty($e->getMessage());
            }
        }
    }

    /**
     * Each user only sees their own settings, not even an administrator sees others; deleting the user removes them.
     */
    public function test_own_only_and_delete(): void {
        global $DB;
        $this->resetAfterTest();
        $teacher = $this->getDataGenerator()->create_user();
        $this->setUser($teacher);
        save_setting::execute('zuordnung', self::VALUE, 0);

        $this->setAdminUser();
        $this->assertSame([], get_settings::execute()['settings']);
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertSame([], get_settings::execute()['settings']);

        delete_user($teacher);
        $this->assertSame(0, $DB->count_records(settingsstore::TABLE, ['userid' => $teacher->id]));
    }

    /**
     * Guests have no settings.
     */
    public function test_guest_refused(): void {
        $this->resetAfterTest();
        $this->setGuestUser();
        $this->expectException(\require_login_exception::class);
        get_settings::execute();
    }
}
