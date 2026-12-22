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

namespace assignfeedback_readreceipt\privacy;

use assignfeedback_readreceipt\receipts;
use core_privacy\local\request\writer;
use mod_assign\privacy\assign_plugin_request_data;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/assign/tests/generator.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\assignfeedback_readreceipt\privacy\provider::class)]
/**
 * Privacy tests for read receipts.
 *
 * @package    assignfeedback_readreceipt
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \assignfeedback_readreceipt\privacy\provider
 */
final class provider_test extends \core_privacy\tests\provider_testcase {
    use \mod_assign_test_generator;

    /**
     * Grade a student and record their receipt.
     *
     * @param \assign $assign
     * @param \stdClass $teacher
     * @param \stdClass $student
     * @return \stdClass grade
     */
    private function read(\assign $assign, \stdClass $teacher, \stdClass $student): \stdClass {
        $this->setUser($teacher);
        $assign->testable_apply_grade_to_user((object)['attemptnumber' => -1, 'grade' => 60], $student->id, 0);
        $grade = $assign->get_user_grade($student->id, false);
        $this->setUser($student);
        receipts::record($assign, $grade, 'Use more sources.');
        return $grade;
    }

    public function test_export_and_delete(): void {
        global $DB;
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $one = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $two = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $three = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $assign = $this->create_instance($course, ['assignfeedback_readreceipt_enabled' => 1]);
        $grade = $this->read($assign, $teacher, $one);
        $gradetwo = $this->read($assign, $teacher, $two);
        $this->read($assign, $teacher, $three);
        $context = $assign->get_context();

        provider::export_feedback_user_data(new assign_plugin_request_data($context, $assign, $grade, ['Attempt 1']));
        $data = writer::with_context($context)->get_data(['Attempt 1', get_string('privacy:path', 'assignfeedback_readreceipt')]);
        $this->assertSame('Use more sources.', $data->nextsteps);

        provider::delete_feedback_for_grade(new assign_plugin_request_data($context, $assign, $grade, [], $one));
        $this->assertSame(2, $DB->count_records('assignfeedback_readreceipt'));
        $request = new assign_plugin_request_data($context, $assign);
        $request->set_userids([$two->id]);
        $request->populate_submissions_and_grades();
        provider::delete_feedback_for_grades($request);
        $this->assertFalse($DB->record_exists('assignfeedback_readreceipt', ['grade' => $gradetwo->id]));
        provider::delete_feedback_for_context(new assign_plugin_request_data($context, $assign));
        $this->assertSame(0, $DB->count_records('assignfeedback_readreceipt'));
    }
}
