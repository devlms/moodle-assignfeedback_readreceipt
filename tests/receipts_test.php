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

namespace assignfeedback_readreceipt;

use mod_assign_test_generator;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/assign/tests/generator.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\assign_feedback_readreceipt::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\assignfeedback_readreceipt\receipts::class)]
/**
 * Tests for feedback read receipts.
 *
 * @package    assignfeedback_readreceipt
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \assign_feedback_readreceipt
 * @covers     \assignfeedback_readreceipt\receipts
 */
final class receipts_test extends \advanced_testcase {
    use mod_assign_test_generator;

    /** @var \stdClass */
    private \stdClass $course;

    /** @var \stdClass */
    private \stdClass $teacher;

    /** @var \stdClass */
    private \stdClass $student;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->course = $this->getDataGenerator()->create_course();
        $this->teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        $this->student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
    }

    /**
     * An assignment with read receipts.
     *
     * @param array $settings
     * @return \assign
     */
    private function assign(array $settings = []): \assign {
        return $this->create_instance($this->course, $settings + [
            'assignfeedback_readreceipt_enabled' => 1,
            'assignfeedback_comments_enabled' => 1,
            'assignsubmission_onlinetext_enabled' => 1,
        ]);
    }

    /**
     * Grade the student as the teacher.
     *
     * @param \assign $assign
     * @param float|null $grade
     * @param string $comment
     * @return \stdClass assign_grades record
     */
    private function grade(\assign $assign, ?float $grade = 70, string $comment = ''): \stdClass {
        $this->setUser($this->teacher);
        $data = (object)['attemptnumber' => -1, 'grade' => $grade ?? -1,
            'assignfeedbackcomments_editor' => ['text' => $comment, 'format' => FORMAT_HTML]];
        $assign->testable_apply_grade_to_user($data, $this->student->id, 0);
        return $assign->get_user_grade($this->student->id, false);
    }

    /**
     * The plugin.
     *
     * @param \assign $assign
     * @return \assign_feedback_readreceipt
     */
    private function plugin(\assign $assign): \assign_feedback_readreceipt {
        return $assign->get_feedback_plugin_by_type('readreceipt');
    }

    /**
     * What a user sees for the grade.
     *
     * @param \assign $assign
     * @param \stdClass $grade
     * @param \stdClass $viewer
     * @return string
     */
    private function seen(\assign $assign, \stdClass $grade, \stdClass $viewer): string {
        $this->setUser($viewer);
        $showviewlink = true;
        return $this->plugin($assign)->view_summary($grade, $showviewlink);
    }

    public function test_settings_are_saved(): void {
        $assign = $this->assign(['assignfeedback_readreceipt_nextsteps' => receipts::NEXTSTEPS_REQUIRED]);
        $this->assertEquals(receipts::NEXTSTEPS_REQUIRED, $this->plugin($assign)->get_config('nextsteps'));
    }

    public function test_nothing_to_read_until_there_is_a_grade_or_feedback(): void {
        $assign = $this->assign();
        $plugin = $this->plugin($assign);
        $this->assertTrue($plugin->is_empty($assign->get_user_grade($this->student->id, true)));
        $this->assertFalse($plugin->is_empty($this->grade($assign, null, '<p>Good structure.</p>')));
        $this->assertFalse($plugin->is_empty($this->grade($assign, 65)));
    }

    public function test_student_is_asked_and_teacher_sees_not_read_yet(): void {
        $assign = $this->assign();
        $grade = $this->grade($assign);
        $this->assertStringContainsString(
            get_string('confirmread', 'assignfeedback_readreceipt'),
            $this->seen($assign, $grade, $this->student)
        );
        $this->assertStringContainsString('name="pluginaction" value="read"', $this->seen($assign, $grade, $this->student));
        $this->assertStringContainsString(
            get_string('notread', 'assignfeedback_readreceipt'),
            $this->seen($assign, $grade, $this->teacher)
        );
    }

    public function test_reading_is_recorded_with_next_steps(): void {
        $assign = $this->assign(['assignfeedback_readreceipt_nextsteps' => receipts::NEXTSTEPS_OPTIONAL]);
        $grade = $this->grade($assign);
        $sink = $this->redirectEvents();
        $this->setUser($this->student);
        receipts::record($assign, $grade, 'Plan the essay before writing.');
        $events = $sink->get_events();

        $this->assertCount(1, $events);
        $this->assertInstanceOf(\assignfeedback_readreceipt\event\feedback_read::class, $events[0]);
        $student = $this->seen($assign, $grade, $this->student);
        $this->assertStringContainsString('Plan the essay before writing.', $student);
        $this->assertStringNotContainsString('name="pluginaction" value="read"', $student);
        $teacher = $this->seen($assign, $grade, $this->teacher);
        $this->assertStringContainsString(get_string(
            'read',
            'assignfeedback_readreceipt',
            userdate(time(), get_string('strftimedatetimeshort', 'langconfig'))
        ), $teacher);
        $this->assertStringContainsString('Plan the essay before writing.', $teacher);
    }

    public function test_new_feedback_after_reading_asks_again(): void {
        global $DB;
        $assign = $this->assign();
        $grade = $this->grade($assign);
        $this->setUser($this->student);
        receipts::record($assign, $grade, '');
        $DB->set_field('assignfeedback_readreceipt', 'timeread', time() - 100, ['grade' => $grade->id]);
        $grade = $this->grade($assign, 80);

        $this->assertStringContainsString('name="pluginaction" value="read"', $this->seen($assign, $grade, $this->student));
        $this->assertStringContainsString(get_string(
            'readbeforechange',
            'assignfeedback_readreceipt',
            userdate(time() - 100, get_string('strftimedatetimeshort', 'langconfig'))
        ), $this->seen($assign, $grade, $this->teacher));
    }

    public function test_only_the_student_can_confirm_their_released_feedback(): void {
        $assign = $this->assign(['markingworkflow' => 1]);
        $grade = $this->grade($assign);
        $other = $this->getDataGenerator()->create_and_enrol($this->course, 'student');

        $this->assertSame('notyours', receipts::why_not($assign, $grade, (int)$other->id));
        $this->assertSame('notreleased', receipts::why_not($assign, $grade, (int)$this->student->id));

        $flags = $assign->get_user_flags($this->student->id, true);
        $flags->workflowstate = ASSIGN_MARKING_WORKFLOW_STATE_RELEASED;
        $assign->update_user_flags($flags);
        $this->assertNull(receipts::why_not($assign, $grade, (int)$this->student->id));

        $ungraded = $assign->get_user_grade($other->id, true);
        $flags = $assign->get_user_flags($other->id, true);
        $flags->workflowstate = ASSIGN_MARKING_WORKFLOW_STATE_RELEASED;
        $assign->update_user_flags($flags);
        $this->assertSame('nothingtoread', receipts::why_not($assign, $ungraded, (int)$other->id));
    }

    public function test_deleting_the_assignment_deletes_receipts(): void {
        global $DB;
        $assign = $this->assign();
        $grade = $this->grade($assign);
        $this->setUser($this->student);
        receipts::record($assign, $grade, '');
        $this->setAdminUser();
        $assign->delete_instance();
        $this->assertSame(0, $DB->count_records('assignfeedback_readreceipt'));
    }
}
