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
 * Grading evaluation: compare each reviewer with the teacher's assessment.
 *
 * @package    workshopeval_teacher
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../lib.php');
require_once($CFG->libdir . '/gradelib.php');
require_once(__DIR__ . '/settings_form.php');

/**
 * Evaluator; the class name is fixed by workshop::grading_evaluation_instance().
 *
 * @package    workshopeval_teacher
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class workshop_teacher_evaluation extends workshop_evaluation {
    /** @var int[] Allowed strictness values (percent). */
    public const LEVELS = [50, 100, 200, 300];

    /** @var stdClass|false Settings last used in this workshop. */
    protected $settings;

    /**
     * Constructor.
     *
     * @param workshop $workshop
     */
    public function __construct(workshop $workshop) {
        global $DB;
        $this->workshop = $workshop;
        $this->settings = $DB->get_record('workshopeval_teacher_settings', ['workshopid' => $workshop->id]);
    }

    /**
     * Calculate grades for assessment and store them in workshop_assessments.gradinggrade.
     *
     * @param stdClass $settings ->strictness
     * @param null|int|array $restrict Only update these reviewers; the teacher's assessments are always read.
     */
    public function update_grading_grades(stdClass $settings, $restrict = null) {
        global $DB;
        $strictness = in_array((int) ($settings->strictness ?? 0), self::LEVELS, true) ? (int) $settings->strictness : 100;
        if (empty($this->settings)) {
            $DB->insert_record(
                'workshopeval_teacher_settings',
                ['workshopid' => $this->workshop->id, 'strictness' => $strictness]
            );
        } else if ((int) $this->settings->strictness !== $strictness) {
            $DB->set_field('workshopeval_teacher_settings', 'strictness', $strictness, ['workshopid' => $this->workshop->id]);
        }
        $this->settings = (object) ['workshopid' => $this->workshop->id, 'strictness' => $strictness];

        if ($restrict !== null) {
            $restrict = array_flip((array) $restrict);
        }
        $staff = get_users_by_capability($this->workshop->context, 'mod/workshop:viewallassessments', 'u.id');
        $grader = $this->workshop->grading_strategy_instance();
        $diminfo = $grader->get_dimensions_info();

        $rs = $grader->get_assessments_recordset(null);
        $batch = [];
        $current = null;
        foreach ($rs as $row) {
            if ($current !== null && $row->submissionid != $current) {
                $this->process_submission($batch, $diminfo, $staff, $strictness, $restrict);
                $batch = [];
            }
            $current = $row->submissionid;
            $batch[] = $row;
        }
        $this->process_submission($batch, $diminfo, $staff, $strictness, $restrict);
        $rs->close();
    }

    /**
     * Settings form with the strictness select.
     *
     * @param moodle_url|null $actionurl
     * @return workshop_teacher_evaluation_settings_form
     */
    public function get_settings_form(?moodle_url $actionurl = null) {
        $customdata = ['workshop' => $this->workshop, 'current' => $this->settings];
        return new workshop_teacher_evaluation_settings_form(
            $actionurl,
            $customdata,
            'post',
            '',
            ['class' => 'evalsettingsform teacher']
        );
    }

    /**
     * Remove the settings of a deleted workshop.
     *
     * @param int $workshopid
     */
    public static function delete_instance($workshopid) {
        global $DB;
        $DB->delete_records('workshopeval_teacher_settings', ['workshopid' => $workshopid]);
    }

    /**
     * Grade the assessments of one submission.
     *
     * @param array $rows Recordset rows of one submission.
     * @param array $diminfo Criteria by id (->min, ->max, ->weight).
     * @param array $staff Users whose assessments are the reference, by id.
     * @param int $strictness Percent.
     * @param array|null $restrict Reviewers to update (flipped), or null for all.
     */
    protected function process_submission(array $rows, array $diminfo, array $staff, int $strictness, ?array $restrict): void {
        global $DB;
        if (!$rows) {
            return;
        }
        $assessments = [];
        foreach ($rows as $row) {
            if (!isset($assessments[$row->assessmentid])) {
                $assessments[$row->assessmentid] = (object) [
                    'id' => $row->assessmentid,
                    'weight' => (int) $row->assessmentweight,
                    'reviewerid' => $row->reviewerid,
                    'gradinggrade' => $row->gradinggrade,
                    'dims' => [],
                ];
            }
            if (isset($diminfo[$row->dimensionid]) && $row->grade !== null) {
                $info = $diminfo[$row->dimensionid];
                $range = $info->max - $info->min;
                $assessments[$row->assessmentid]->dims[$row->dimensionid] =
                    $range == 0 ? 100.0 : ($row->grade - $info->min) / $range * 100;
            }
        }

        $reference = $this->reference($assessments, $staff);
        foreach ($assessments as $assessment) {
            if ($restrict !== null && !isset($restrict[$assessment->reviewerid])) {
                continue;
            }
            $new = null;
            if (!isset($staff[$assessment->reviewerid]) && $reference !== null) {
                $distance = $this->distance($assessment->dims, $reference, $diminfo);
                if ($distance !== null) {
                    $new = grade_floatval(max(0, min(100, 100 - $distance * $strictness / 100)));
                }
            }
            if ($new === null ? $assessment->gradinggrade !== null : grade_floats_different($new, $assessment->gradinggrade)) {
                $DB->update_record('workshop_assessments', (object) ['id' => $assessment->id, 'gradinggrade' => $new], true);
            }
        }
    }

    /**
     * The weighted average of the staff assessments, per criterion, or null when there is none.
     *
     * @param array $assessments
     * @param array $staff
     * @return array|null [dimensionid => 0..100]
     */
    protected function reference(array $assessments, array $staff): ?array {
        $sums = [];
        $weights = [];
        foreach ($assessments as $a) {
            if (!isset($staff[$a->reviewerid]) || $a->weight <= 0) {
                continue;
            }
            foreach ($a->dims as $dimid => $value) {
                $sums[$dimid] = ($sums[$dimid] ?? 0) + $value * $a->weight;
                $weights[$dimid] = ($weights[$dimid] ?? 0) + $a->weight;
            }
        }
        if (!$sums) {
            return null;
        }
        $reference = [];
        foreach ($sums as $dimid => $sum) {
            $reference[$dimid] = $sum / $weights[$dimid];
        }
        return $reference;
    }

    /**
     * Average absolute difference per criterion (0..100), weighted by criterion weight.
     *
     * @param array $dims Reviewer's values.
     * @param array $reference Teacher's values.
     * @param array $diminfo
     * @return float|null Null when no criterion can be compared.
     */
    protected function distance(array $dims, array $reference, array $diminfo): ?float {
        $sum = 0;
        $weights = 0;
        foreach ($reference as $dimid => $value) {
            if (!isset($dims[$dimid])) {
                continue;
            }
            $weight = max(0, (float) ($diminfo[$dimid]->weight ?? 1));
            $sum += abs($dims[$dimid] - $value) * $weight;
            $weights += $weight;
        }
        return $weights > 0 ? round($sum / $weights, 5) : null;
    }
}
