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

namespace assignfeedback_readreceipt\backup;

use assignfeedback_readreceipt\receipts;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/phpunit/classes/restore_date_testcase.php');
require_once($CFG->dirroot . '/mod/assign/tests/generator.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\backup_assignfeedback_readreceipt_subplugin::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\restore_assignfeedback_readreceipt_subplugin::class)]
/**
 * Backup and restore of read receipts.
 *
 * @package    assignfeedback_readreceipt
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \backup_assignfeedback_readreceipt_subplugin
 * @covers     \restore_assignfeedback_readreceipt_subplugin
 */
final class backup_restore_test extends \restore_date_testcase {
    use \mod_assign_test_generator;

    public function test_receipts_come_back_with_their_grades(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $assign = $this->create_instance($course, ['assignfeedback_readreceipt_enabled' => 1,
            'assignfeedback_readreceipt_nextsteps' => receipts::NEXTSTEPS_REQUIRED]);
        $assign->testable_apply_grade_to_user((object)['attemptnumber' => -1, 'grade' => 55], $student->id, 0);
        $this->setUser($student);
        receipts::record($assign, $assign->get_user_grade($student->id, false), 'Check the brief twice.');
        $this->setAdminUser();

        $newcourseid = $this->backup_and_restore($course);

        $newassign = $DB->get_record('assign', ['course' => $newcourseid], '*', MUST_EXIST);
        $newgrade = $DB->get_record('assign_grades', ['assignment' => $newassign->id, 'userid' => $student->id], '*', MUST_EXIST);
        $receipt = $DB->get_record('assignfeedback_readreceipt', ['grade' => $newgrade->id], '*', MUST_EXIST);
        $this->assertSame('Check the brief twice.', $receipt->nextsteps);
        $this->assertEquals($newassign->id, $receipt->assignment);
        $this->assertEquals(receipts::NEXTSTEPS_REQUIRED, $DB->get_field('assign_plugin_config', 'value', [
            'assignment' => $newassign->id, 'plugin' => 'readreceipt', 'subtype' => 'assignfeedback', 'name' => 'nextsteps']));
    }
}
