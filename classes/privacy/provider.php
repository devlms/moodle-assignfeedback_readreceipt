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

use core_privacy\local\metadata\collection;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\writer;
use mod_assign\privacy\assign_plugin_request_data;
use mod_assign\privacy\useridlist;

/**
 * Read receipts belong to the student's grade; mod_assign finds them.
 *
 * @package    assignfeedback_readreceipt
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \mod_assign\privacy\assignfeedback_provider,
    \mod_assign\privacy\assignfeedback_user_provider {
    /** @var string table */
    private const TABLE = 'assignfeedback_readreceipt';

    /**
     * What is stored.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        return $collection->add_database_table(self::TABLE, [
            'assignment' => 'privacy:metadata:assignmentid',
            'grade' => 'privacy:metadata:gradeid',
            'timeread' => 'privacy:metadata:timeread',
            'nextsteps' => 'privacy:metadata:nextsteps',
        ], 'privacy:metadata:tablesummary');
    }

    /**
     * Found through assign_grades by mod_assign.
     *
     * @param int $userid
     * @param contextlist $contextlist
     */
    public static function get_context_for_userid_within_feedback(int $userid, contextlist $contextlist) {
    }

    /**
     * Found through assign_grades by mod_assign.
     *
     * @param useridlist $useridlist
     */
    public static function get_student_user_ids(useridlist $useridlist) {
    }

    /**
     * Found through assign_grades by mod_assign.
     *
     * @param \core_privacy\local\request\userlist $userlist
     */
    public static function get_userids_from_context(\core_privacy\local\request\userlist $userlist) {
    }

    /**
     * Export the receipt of a grade.
     *
     * @param assign_plugin_request_data $exportdata
     */
    public static function export_feedback_user_data(assign_plugin_request_data $exportdata) {
        global $DB;
        $receipt = $DB->get_record(self::TABLE, ['grade' => $exportdata->get_pluginobject()->id]);
        if (!$receipt) {
            return;
        }
        $path = array_merge($exportdata->get_subcontext(), [get_string('privacy:path', 'assignfeedback_readreceipt')]);
        writer::with_context($exportdata->get_context())->export_data($path, (object)[
            'timeread' => transform::datetime($receipt->timeread),
            'nextsteps' => (string)$receipt->nextsteps,
        ]);
    }

    /**
     * Delete every receipt of the assignment.
     *
     * @param assign_plugin_request_data $requestdata
     */
    public static function delete_feedback_for_context(assign_plugin_request_data $requestdata) {
        global $DB;
        $DB->delete_records(self::TABLE, ['assignment' => $requestdata->get_assignid()]);
    }

    /**
     * Delete the receipt of one grade.
     *
     * @param assign_plugin_request_data $requestdata
     */
    public static function delete_feedback_for_grade(assign_plugin_request_data $requestdata) {
        global $DB;
        $DB->delete_records(self::TABLE, ['assignment' => $requestdata->get_assignid(),
            'grade' => $requestdata->get_pluginobject()->id]);
    }

    /**
     * Delete the receipts of several grades.
     *
     * @param assign_plugin_request_data $deletedata
     */
    public static function delete_feedback_for_grades(assign_plugin_request_data $deletedata) {
        global $DB;
        if (empty($deletedata->get_gradeids())) {
            return;
        }
        [$sql, $params] = $DB->get_in_or_equal($deletedata->get_gradeids(), SQL_PARAMS_NAMED);
        $params['assignid'] = $deletedata->get_assignid();
        $DB->delete_records_select(self::TABLE, "assignment = :assignid AND grade $sql", $params);
    }
}
