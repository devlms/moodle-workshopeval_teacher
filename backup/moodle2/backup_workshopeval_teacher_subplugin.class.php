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
 * Backup of the strictness setting.
 *
 * @package    workshopeval_teacher
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_workshopeval_teacher_subplugin extends backup_subplugin {
    /**
     * Settings element under the workshop.
     *
     * @return backup_subplugin_element
     */
    protected function define_workshop_subplugin_structure() {
        $subplugin = $this->get_subplugin_element();
        $wrapper = new backup_nested_element($this->get_recommended_name());
        $settings = new backup_nested_element('workshopeval_teacher_settings', null, ['strictness']);
        $subplugin->add_child($wrapper);
        $wrapper->add_child($settings);
        $settings->set_source_table('workshopeval_teacher_settings', ['workshopid' => backup::VAR_ACTIVITYID]);
        return $subplugin;
    }
}
