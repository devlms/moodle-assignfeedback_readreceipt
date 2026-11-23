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
 * Behat steps for read receipts.
 *
 * @package    assignfeedback_readreceipt
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.
require_once(__DIR__ . '/../../../../../../lib/behat/behat_base.php');

/**
 * Steps for read receipts.
 */
class behat_assignfeedback_readreceipt extends behat_base {
    /**
     * Grade a student without the grader's JavaScript.
     *
     * @Given /^"(?P<username>[^"]*)" is given a grade of "(?P<grade>[^"]*)" in the assignment "(?P<name>[^"]*)"$/
     * @param string $username
     * @param string $grade
     * @param string $name
     */
    public function is_given_a_grade_in_the_assignment(string $username, string $grade, string $name): void {
        global $CFG, $DB, $USER;
        require_once($CFG->dirroot . '/mod/assign/locallib.php');
        $user = $DB->get_record('user', ['username' => $username], '*', MUST_EXIST);
        $instance = $DB->get_record('assign', ['name' => $name], '*', MUST_EXIST);
        $cm = get_coursemodule_from_instance('assign', $instance->id, 0, false, MUST_EXIST);
        $assign = new assign(context_module::instance($cm->id), $cm, $instance->course);
        $previous = $USER;
        \core\session\manager::set_user(get_admin());
        $assign->save_grade($user->id, (object)['grade' => (float)$grade, 'attemptnumber' => -1, 'addattempt' => 0,
            'applytoall' => 0]);
        \core\session\manager::set_user($previous);
    }
}
