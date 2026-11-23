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

namespace assignfeedback_readreceipt\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * The student's "I have read my feedback" form, with next steps when the teacher asks for them.
 *
 * @package    assignfeedback_readreceipt
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class read_form extends \moodleform {
    #[\Override]
    protected function definition() {
        $mform = $this->_form;
        $nextsteps = (int)$this->_customdata['nextsteps'];
        foreach (['id', 'gradeid'] as $name) {
            $mform->addElement('hidden', $name, $this->_customdata[$name]);
            $mform->setType($name, PARAM_INT);
        }
        foreach (
            ['action' => 'viewpluginpage', 'plugin' => 'readreceipt', 'pluginsubtype' => 'assignfeedback',
                'pluginaction' => 'read'] as $name => $value
        ) {
            $mform->addElement('hidden', $name, $value);
            $mform->setType($name, PARAM_ALPHA);
        }
        if ($nextsteps !== \assignfeedback_readreceipt\receipts::NEXTSTEPS_OFF) {
            $mform->addElement(
                'textarea',
                'nextsteps',
                get_string('nextsteps', 'assignfeedback_readreceipt'),
                ['rows' => 4, 'cols' => 60]
            );
            $mform->setType('nextsteps', PARAM_TEXT);
            $mform->addHelpButton('nextsteps', 'nextsteps', 'assignfeedback_readreceipt');
            if ($nextsteps === \assignfeedback_readreceipt\receipts::NEXTSTEPS_REQUIRED) {
                $mform->addRule('nextsteps', null, 'required', null, 'client');
            }
        }
        $this->add_action_buttons(true, get_string('confirmread', 'assignfeedback_readreceipt'));
    }

    #[\Override]
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (
            (int)$this->_customdata['nextsteps'] === \assignfeedback_readreceipt\receipts::NEXTSTEPS_REQUIRED
                && trim($data['nextsteps'] ?? '') === ''
        ) {
            $errors['nextsteps'] = get_string('required');
        }
        return $errors;
    }
}
