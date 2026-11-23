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
 * Default strictness, shown in mod_workshop's settings page.
 *
 * @package    workshopeval_teacher
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$options = [];
foreach ([50, 100, 200, 300] as $level) {
    $options[$level] = get_string('strictness' . $level, 'workshopeval_teacher');
}
$settings->add(new admin_setting_configselect(
    'workshopeval_teacher/strictness',
    get_string('strictness', 'workshopeval_teacher'),
    get_string('configstrictness', 'workshopeval_teacher'),
    100,
    $options
));
