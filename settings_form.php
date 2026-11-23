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
 * Settings form of the comparison with the teacher's assessment.
 *
 * @package    workshopeval_teacher
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../lib.php');

/**
 * Settings form for this evaluation method.
 *
 * @package    workshopeval_teacher
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class workshop_teacher_evaluation_settings_form extends workshop_evaluation_settings_form {
    /**
     * Strictness select and a short explanation.
     */
    protected function definition_sub() {
        $mform = $this->_form;
        $mform->addElement('static', 'howitworks', '', get_string('howitworks', 'workshopeval_teacher'));
        $options = [];
        foreach (workshop_teacher_evaluation::LEVELS as $level) {
            $options[$level] = get_string('strictness' . $level, 'workshopeval_teacher');
        }
        $mform->addElement('select', 'strictness', get_string('strictness', 'workshopeval_teacher'), $options);
        $mform->addHelpButton('strictness', 'strictness', 'workshopeval_teacher');
        $mform->setDefault('strictness', get_config('workshopeval_teacher', 'strictness') ?: 100);
        if (!empty($this->_customdata['current'])) {
            $this->set_data(['strictness' => $this->_customdata['current']->strictness]);
        }
    }
}
