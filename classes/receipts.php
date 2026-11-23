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

use assign;
use stdClass;

/**
 * Read receipts: who confirmed reading their feedback, when, and whether the feedback changed since.
 *
 * @package    assignfeedback_readreceipt
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class receipts {
    /** @var int students are not asked for next steps */
    public const NEXTSTEPS_OFF = 0;

    /** @var int students may write next steps */
    public const NEXTSTEPS_OPTIONAL = 1;

    /** @var int students must write next steps */
    public const NEXTSTEPS_REQUIRED = 2;

    /** @var string table */
    public const TABLE = 'assignfeedback_readreceipt';

    /**
     * The receipt for a grade.
     *
     * @param int $gradeid
     * @return stdClass|null
     */
    public static function get(int $gradeid): ?stdClass {
        global $DB;
        return $DB->get_record(self::TABLE, ['grade' => $gradeid]) ?: null;
    }

    /**
     * Whether a receipt covers the feedback as it is now (the teacher has not changed it since).
     *
     * @param stdClass $receipt
     * @param stdClass $grade assign_grades record
     * @return bool
     */
    public static function is_current(stdClass $receipt, stdClass $grade): bool {
        return (int)$receipt->timeread >= (int)$grade->timemodified;
    }

    /**
     * Whether the grade has something to read: a grade, or feedback from another feedback plugin.
     *
     * @param assign $assign
     * @param stdClass $grade
     * @return bool
     */
    public static function has_feedback(assign $assign, stdClass $grade): bool {
        if ($grade->grade !== null && (float)$grade->grade >= 0) {
            return true;
        }
        foreach ($assign->get_feedback_plugins() as $plugin) {
            if (
                $plugin->get_type() !== 'readreceipt' && $plugin->is_enabled() && $plugin->is_visible()
                    && !$plugin->is_empty($grade)
            ) {
                return true;
            }
        }
        return false;
    }

    /**
     * Why a user may not confirm reading this feedback, or null when they may.
     *
     * @param assign $assign
     * @param stdClass $grade
     * @param int $userid
     * @return string|null notyours, notreleased or nothingtoread
     */
    public static function why_not(assign $assign, stdClass $grade, int $userid): ?string {
        if ((int)$grade->userid !== $userid || (int)$grade->assignment !== (int)$assign->get_instance()->id) {
            return 'notyours';
        }
        if ($assign->get_instance()->markingworkflow) {
            $flags = $assign->get_user_flags($userid, false);
            if (!$flags || $flags->workflowstate !== ASSIGN_MARKING_WORKFLOW_STATE_RELEASED) {
                return 'notreleased';
            }
        }
        if (!self::has_feedback($assign, $grade)) {
            return 'nothingtoread';
        }
        return null;
    }

    /**
     * Record that the current user read their feedback.
     *
     * @param assign $assign
     * @param stdClass $grade
     * @param string $nextsteps
     * @return stdClass the receipt
     */
    public static function record(assign $assign, stdClass $grade, string $nextsteps): stdClass {
        global $DB;
        $receipt = self::get((int)$grade->id) ?? (object)['assignment' => $assign->get_instance()->id, 'grade' => $grade->id];
        $receipt->timeread = time();
        $receipt->nextsteps = trim($nextsteps);
        if (empty($receipt->id)) {
            $receipt->id = $DB->insert_record(self::TABLE, $receipt);
        } else {
            $DB->update_record(self::TABLE, $receipt);
        }
        \assignfeedback_readreceipt\event\feedback_read::create([
            'context' => $assign->get_context(),
            'objectid' => $receipt->id,
            'relateduserid' => $grade->userid,
            'other' => ['assignid' => $assign->get_instance()->id, 'gradeid' => $grade->id],
        ])->trigger();
        return $receipt;
    }
}
