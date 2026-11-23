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
 * Feedback read receipts: students confirm they read their feedback; teachers see who did.
 *
 * @package    assignfeedback_readreceipt
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use assignfeedback_readreceipt\receipts;

/**
 * The read receipt feedback plugin.
 */
class assign_feedback_readreceipt extends assign_feedback_plugin {
    /**
     * Column heading in the grading table.
     *
     * @return string
     */
    public function get_name() {
        return get_string('pluginname', 'assignfeedback_readreceipt');
    }

    /**
     * Assignment setting: ask for next steps.
     *
     * @param MoodleQuickForm $mform
     */
    public function get_settings(MoodleQuickForm $mform) {
        $mform->addElement(
            'select',
            'assignfeedback_readreceipt_nextsteps',
            get_string('asknextsteps', 'assignfeedback_readreceipt'),
            [
                receipts::NEXTSTEPS_OFF => get_string('nextstepsoff', 'assignfeedback_readreceipt'),
                receipts::NEXTSTEPS_OPTIONAL => get_string('nextstepsoptional', 'assignfeedback_readreceipt'),
                receipts::NEXTSTEPS_REQUIRED => get_string('nextstepsrequired', 'assignfeedback_readreceipt'),
            ]
        );
        $mform->setDefault('assignfeedback_readreceipt_nextsteps', (int)$this->get_config('nextsteps'));
        $mform->addHelpButton('assignfeedback_readreceipt_nextsteps', 'asknextsteps', 'assignfeedback_readreceipt');
        $mform->hideIf('assignfeedback_readreceipt_nextsteps', 'assignfeedback_readreceipt_enabled', 'notchecked');
    }

    /**
     * Save the setting.
     *
     * @param stdClass $data
     * @return bool
     */
    public function save_settings(stdClass $data) {
        $value = (int)($data->assignfeedback_readreceipt_nextsteps ?? receipts::NEXTSTEPS_OFF);
        $this->set_config('nextsteps', in_array($value, [receipts::NEXTSTEPS_OFF, receipts::NEXTSTEPS_OPTIONAL,
            receipts::NEXTSTEPS_REQUIRED], true) ? $value : receipts::NEXTSTEPS_OFF);
        return true;
    }

    /**
     * Teachers do not fill anything in.
     *
     * @param stdClass|null $grade
     * @param MoodleQuickForm $mform
     * @param stdClass $data
     * @param int $userid
     * @return bool
     */
    public function get_form_elements_for_user($grade, MoodleQuickForm $mform, stdClass $data, $userid) {
        return false;
    }

    /**
     * Teachers never change a receipt when grading.
     *
     * @param stdClass $grade
     * @param stdClass $data
     * @return bool
     */
    public function is_feedback_modified(stdClass $grade, stdClass $data) {
        return false;
    }

    /**
     * Empty while there is no grade or feedback to read, so students see nothing before the teacher gives feedback.
     *
     * @param stdClass $grade
     * @return bool
     */
    public function is_empty(stdClass $grade) {
        return !receipts::has_feedback($this->assignment, $grade);
    }

    /**
     * Students see the button or their confirmation; teachers see who read it and when.
     *
     * @param stdClass $grade
     * @param bool $showviewlink
     * @return string
     */
    public function view_summary(stdClass $grade, &$showviewlink) {
        global $OUTPUT, $USER;
        $showviewlink = false;
        $receipt = receipts::get((int)$grade->id);
        $current = $receipt && receipts::is_current($receipt, $grade);
        $format = get_string('strftimedatetimeshort', 'langconfig');

        if ((int)$grade->userid === (int)$USER->id) {
            if ($current) {
                return html_writer::div(s(get_string(
                    'youread',
                    'assignfeedback_readreceipt',
                    userdate($receipt->timeread, $format)
                ))) . $this->nextsteps_html($receipt);
            }
            if (receipts::why_not($this->assignment, $grade, (int)$USER->id) !== null) {
                return '';
            }
            $url = new moodle_url('/mod/assign/view.php', ['id' => $this->assignment->get_course_module()->id,
                'action' => 'viewpluginpage', 'plugin' => 'readreceipt', 'pluginsubtype' => 'assignfeedback',
                'pluginaction' => 'read', 'gradeid' => $grade->id]);
            return $OUTPUT->single_button(
                $url,
                get_string('confirmread', 'assignfeedback_readreceipt'),
                'get',
                ['type' => single_button::BUTTON_PRIMARY]
            );
        }

        if (!$receipt) {
            return html_writer::span(get_string('notread', 'assignfeedback_readreceipt'), 'text-muted');
        }
        $key = $current ? 'read' : 'readbeforechange';
        return html_writer::div(s(get_string($key, 'assignfeedback_readreceipt', userdate($receipt->timeread, $format))))
            . $this->nextsteps_html($receipt);
    }

    /**
     * The student's next steps, if any.
     *
     * @param stdClass $receipt
     * @return string
     */
    private function nextsteps_html(stdClass $receipt): string {
        if (trim((string)$receipt->nextsteps) === '') {
            return '';
        }
        return html_writer::div(html_writer::tag('strong', get_string('nextsteps', 'assignfeedback_readreceipt')) . ' ' .
            s($receipt->nextsteps), 'small');
    }

    /**
     * Same as the summary.
     *
     * @param stdClass $grade
     * @return string
     */
    public function view(stdClass $grade) {
        $showviewlink = false;
        return $this->view_summary($grade, $showviewlink);
    }

    /**
     * The page where students confirm reading (and write next steps when asked).
     *
     * @param string $action
     * @return string
     */
    public function view_page($action) {
        global $DB, $OUTPUT, $USER;
        if ($action !== 'read') {
            throw new moodle_exception('invalidformdata');
        }
        $cmid = $this->assignment->get_course_module()->id;
        $back = new moodle_url('/mod/assign/view.php', ['id' => $cmid]);
        $grade = $DB->get_record('assign_grades', ['id' => required_param('gradeid', PARAM_INT)], '*', MUST_EXIST);
        $reason = receipts::why_not($this->assignment, $grade, (int)$USER->id);
        if ($reason !== null) {
            throw new moodle_exception($reason, 'assignfeedback_readreceipt', $back);
        }

        $nextsteps = (int)$this->get_config('nextsteps');
        $form = new \assignfeedback_readreceipt\form\read_form(null, ['id' => $cmid, 'gradeid' => $grade->id,
            'nextsteps' => $nextsteps]);
        if ($form->is_cancelled()) {
            redirect($back);
        }
        if ($data = $form->get_data()) {
            receipts::record($this->assignment, $grade, (string)($data->nextsteps ?? ''));
            redirect($back, get_string('thanks', 'assignfeedback_readreceipt'), null, \core\output\notification::NOTIFY_SUCCESS);
        }
        $intro = get_string(
            $nextsteps === receipts::NEXTSTEPS_OFF ? 'pageintro' : 'pageintronextsteps',
            'assignfeedback_readreceipt'
        );
        return $OUTPUT->heading(get_string('confirmread', 'assignfeedback_readreceipt'), 3) .
            html_writer::tag('p', $intro) . $form->render();
    }

    /**
     * Remove receipts with the assignment.
     *
     * @return bool
     */
    public function delete_instance() {
        global $DB;
        $DB->delete_records(receipts::TABLE, ['assignment' => $this->assignment->get_instance()->id]);
        return true;
    }

    /**
     * Settings for web service clients.
     *
     * @return array
     */
    public function get_config_for_external() {
        return (array)$this->get_config();
    }
}
