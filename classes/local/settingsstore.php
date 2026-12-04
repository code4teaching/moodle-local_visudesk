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

namespace local_visudesk\local;

/**
 * A teacher's own app settings that should be the same on every device, e.g. which Moodle course belongs to which
 * lesson of the timetable. One record per setting; the value is JSON the app builds. Course ids, classes, subjects and
 * times – no data about students.
 *
 * Saving is guarded like the planning: the app sends the time it last knew. If another device changed the setting
 * meanwhile, nothing is overwritten and the app gets the stored value back (conflict).
 *
 * @package    local_visudesk
 * @copyright  2026 Holger Sebastião
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class settingsstore {
    /** @var string Table. */
    const TABLE = 'local_visudesk_setting';

    /** @var string Setting names. */
    const NAME = '/^[a-z][a-z0-9_]{0,29}$/';

    /** @var int Largest value in bytes (JSON). */
    const MAXBYTES = 65536;

    /**
     * Checks a setting name.
     *
     * @param string $name
     * @return string
     */
    public static function check_name(string $name): string {
        if (!preg_match(self::NAME, $name)) {
            throw new \invalid_parameter_exception('Invalid setting name');
        }
        return $name;
    }

    /**
     * Settings of a user, optionally only those changed after $since.
     *
     * @param int $userid
     * @param int $since Milliseconds, 0 = all
     * @return array Each ['name', 'value' (JSON, '' = removed), 'timemodified']
     */
    public static function get(int $userid, int $since = 0): array {
        global $DB;
        $records = $DB->get_records_select(
            self::TABLE,
            'userid = :userid AND timemodified > :since',
            ['userid' => $userid, 'since' => $since],
            'name'
        );
        $out = [];
        foreach ($records as $record) {
            $out[] = ['name' => $record->name, 'value' => $record->value, 'timemodified' => (int)$record->timemodified];
        }
        return $out;
    }

    /**
     * Saves or removes one setting unless another device changed it since $basis.
     *
     * @param int $userid
     * @param string $name
     * @param string $value JSON; '' removes the setting
     * @param int $basis Time of the value the app knew, milliseconds; 0 = the app knew none
     * @return array ['name', 'value' (now stored, '' = none), 'timemodified', 'conflict' (bool)]
     */
    public static function save(int $userid, string $name, string $value, int $basis): array {
        global $DB;
        self::check_name($name);
        if ($value !== '') {
            if (strlen($value) > self::MAXBYTES) {
                throw new \invalid_parameter_exception('Setting too large');
            }
            json_decode($value);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \invalid_parameter_exception('Setting is not valid JSON');
            }
        }
        return self::locked($userid, function () use ($DB, $userid, $name, $value, $basis) {
            $record = $DB->get_record(self::TABLE, ['userid' => $userid, 'name' => $name]);
            $known = $record ? (int)$record->timemodified : 0;
            if ($known !== $basis) {
                return ['name' => $name, 'value' => $record ? $record->value : '', 'timemodified' => $known,
                    'conflict' => true];
            }
            if ($value === '' && !$record) {
                return ['name' => $name, 'value' => '', 'timemodified' => 0, 'conflict' => false];
            }
            // Removing keeps the record with an empty value and its time, so a device that still has the old value
            // cannot bring it back unnoticed.
            $now = max(planstore::now(), $known + 1);
            if ($record) {
                $DB->update_record(self::TABLE, (object)['id' => $record->id, 'value' => $value, 'timemodified' => $now]);
            } else {
                $DB->insert_record(self::TABLE, (object)['userid' => $userid, 'name' => $name, 'value' => $value,
                    'timemodified' => $now]);
            }
            return ['name' => $name, 'value' => $value, 'timemodified' => $now, 'conflict' => false];
        });
    }

    /**
     * Runs $work while holding a lock for the user, so that two devices saving at once cannot lose a change.
     *
     * @param int $userid
     * @param callable $work
     * @return mixed
     */
    protected static function locked(int $userid, callable $work) {
        $factory = \core\lock\lock_config::get_lock_factory('local_visudesk_setting');
        $lock = $factory->get_lock('user' . $userid, 10);
        if (!$lock) {
            throw new \moodle_exception('locktimeout');
        }
        try {
            return $work();
        } finally {
            $lock->release();
        }
    }

    /**
     * Removes all settings of a user.
     *
     * @param int $userid
     */
    public static function delete_user(int $userid): void {
        global $DB;
        $DB->delete_records(self::TABLE, ['userid' => $userid]);
    }
}
