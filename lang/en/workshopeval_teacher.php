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
 * Strings for workshopeval_teacher.
 *
 * @package    workshopeval_teacher
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['configstrictness'] = 'Default strictness when a workshop first uses comparison with the teacher\'s assessment.';
$string['howitworks'] = 'Each reviewer\'s assessment of a submission is compared with the teacher\'s assessment of the same submission, criterion by criterion. Submissions the teacher did not assess give no grade for assessment, so you can assess a sample. Staff assessments are the reference and get no grade for assessment themselves.';
$string['pluginname'] = 'Comparison with the teacher\'s assessment';
$string['privacy:metadata'] = 'The comparison with the teacher\'s assessment plugin stores only a setting per workshop, no personal data.';
$string['strictness'] = 'Strictness';
$string['strictness100'] = 'fair: 1 point off per point of difference';
$string['strictness200'] = 'strict: 2 points off per point of difference';
$string['strictness300'] = 'very strict: 3 points off per point of difference';
$string['strictness50'] = 'lax: half a point off per point of difference';
$string['strictness_help'] = 'Every criterion is put on a scale of 0 to 100. The average difference between the reviewer and the teacher is taken off 100, multiplied by this factor. Example: the teacher gives 8/10 and the reviewer 10/10 on one of two criteria, and the same on the other: the average difference is 10 points, so the grade for assessment is 90% (fair), 80% (strict) or 95% (lax).';
