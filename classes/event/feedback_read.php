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

namespace assignfeedback_readreceipt\event;

/**
 * A student confirmed reading their feedback.
 *
 * @package    assignfeedback_readreceipt
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class feedback_read extends \core\event\base {
    #[\Override]
    protected function init() {
        $this->data['crud'] = 'c';
        $this->data['edulevel'] = self::LEVEL_PARTICIPATING;
        $this->data['objecttable'] = 'assignfeedback_readreceipt';
    }

    #[\Override]
    public static function get_name() {
        return get_string('eventfeedbackread', 'assignfeedback_readreceipt');
    }

    #[\Override]
    public function get_description() {
        return "The user with id '$this->userid' confirmed reading their feedback in the assignment with course module id " .
            "'$this->contextinstanceid'.";
    }

    #[\Override]
    public function get_url() {
        return new \moodle_url('/mod/assign/view.php', ['id' => $this->contextinstanceid]);
    }

    #[\Override]
    protected function validate_data() {
        parent::validate_data();
        if (!isset($this->other['assignid'], $this->other['gradeid'])) {
            throw new \coding_exception('assignid and gradeid must be set in other.');
        }
    }

    #[\Override]
    public static function get_objectid_mapping() {
        return ['db' => 'assignfeedback_readreceipt', 'restore' => \core\event\base::NOT_MAPPED];
    }

    #[\Override]
    public static function get_other_mapping() {
        return ['assignid' => ['db' => 'assign', 'restore' => 'assign'], 'gradeid' => \core\event\base::NOT_MAPPED];
    }
}
