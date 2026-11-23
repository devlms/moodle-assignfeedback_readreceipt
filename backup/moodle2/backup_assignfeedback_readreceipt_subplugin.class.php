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
 * Backup of read receipts.
 *
 * @package    assignfeedback_readreceipt
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Adds receipts under each backed up grade.
 */
class backup_assignfeedback_readreceipt_subplugin extends backup_subplugin {
    /**
     * Receipts under the grade element.
     *
     * @return backup_subplugin_element
     */
    protected function define_grade_subplugin_structure() {
        $subplugin = $this->get_subplugin_element();
        $wrapper = new backup_nested_element($this->get_recommended_name());
        $receipt = new backup_nested_element('feedback_readreceipt', null, ['grade', 'timeread', 'nextsteps']);
        $subplugin->add_child($wrapper);
        $wrapper->add_child($receipt);
        $receipt->set_source_table('assignfeedback_readreceipt', ['grade' => backup::VAR_PARENTID]);
        return $subplugin;
    }
}
