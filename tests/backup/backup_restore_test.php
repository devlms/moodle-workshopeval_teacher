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

namespace workshopeval_teacher\backup;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/phpunit/classes/restore_date_testcase.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\backup_workshopeval_teacher_subplugin::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\restore_workshopeval_teacher_subplugin::class)]
/**
 * Backup and restore of the evaluation settings.
 *
 * @package    workshopeval_teacher
 * @category   test
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \backup_workshopeval_teacher_subplugin
 * @covers     \restore_workshopeval_teacher_subplugin
 */
final class backup_restore_test extends \restore_date_testcase {
    public function test_strictness_comes_back(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $workshop = $this->getDataGenerator()->create_module('workshop', ['course' => $course->id]);
        $DB->insert_record('workshopeval_teacher_settings', ['workshopid' => $workshop->id, 'strictness' => 300]);

        $newcourseid = $this->backup_and_restore($course);

        $newworkshop = $DB->get_record('workshop', ['course' => $newcourseid], '*', MUST_EXIST);
        $this->assertEquals(300, $DB->get_field(
            'workshopeval_teacher_settings',
            'strictness',
            ['workshopid' => $newworkshop->id]
        ));
    }
}
