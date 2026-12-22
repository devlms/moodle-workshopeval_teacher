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

namespace workshopeval_teacher;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/workshop/locallib.php');
require_once($CFG->dirroot . '/mod/workshop/eval/teacher/lib.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\workshop_teacher_evaluation::class)]
/**
 * Tests for grading reviewers against the teacher's assessment.
 *
 * @package    workshopeval_teacher
 * @category   test
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \workshop_teacher_evaluation
 */
final class evaluation_test extends \advanced_testcase {
    /** @var \workshop */
    private $workshop;
    /** @var \stdClass[] */
    private $users = [];
    /** @var int[] Dimension ids. */
    private $dims = [];
    /** @var \mod_workshop_generator */
    private $gen;

    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $record = $this->getDataGenerator()->create_module('workshop', ['course' => $course->id, 'strategy' => 'accumulative']);
        $cm = get_coursemodule_from_instance('workshop', $record->id, $course->id, false, MUST_EXIST);
        $this->workshop = new \workshop($record, $cm, $course);
        $this->gen = $this->getDataGenerator()->get_plugin_generator('mod_workshop');
        $this->users['teacher'] = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $this->users['assistant'] = $this->getDataGenerator()->create_and_enrol($course, 'teacher');
        foreach (['ana', 'ben', 'chen', 'dina'] as $name) {
            $this->users[$name] = $this->getDataGenerator()->create_and_enrol($course, 'student');
        }
        // Two criteria: out of 10 and out of 20, same weight.
        foreach ([10, 20] as $i => $max) {
            $this->dims[] = $DB->insert_record('workshopform_accumulative', ['workshopid' => $this->workshop->id,
                'sort' => $i + 1, 'description' => 'Aspect ' . ($i + 1), 'grade' => $max, 'weight' => 1]);
        }
    }

    /**
     * A submission by a user.
     *
     * @param string $author
     * @return int
     */
    private function submission(string $author): int {
        return $this->gen->create_submission($this->workshop->id, $this->users[$author]->id);
    }

    /**
     * An assessment with a grade for each criterion.
     *
     * @param int $submissionid
     * @param string $reviewer
     * @param array $grades Grade per criterion.
     * @param array $options Assessment fields.
     * @return int Assessment id.
     */
    private function assess(int $submissionid, string $reviewer, array $grades, array $options = []): int {
        global $DB;
        $id = $this->gen->create_assessment($submissionid, $this->users[$reviewer]->id, $options + ['grade' => 50]);
        foreach ($grades as $i => $grade) {
            $DB->insert_record('workshop_grades', ['assessmentid' => $id, 'strategy' => 'accumulative',
                'dimensionid' => $this->dims[$i], 'grade' => $grade, 'peercomment' => '', 'peercommentformat' => FORMAT_HTML]);
        }
        return $id;
    }

    /**
     * Run the evaluation.
     *
     * @param int $strictness
     * @param array|null $restrict
     */
    private function evaluate(int $strictness = 100, ?array $restrict = null): void {
        $evaluator = new \workshop_teacher_evaluation($this->workshop);
        $evaluator->update_grading_grades((object) ['strictness' => $strictness], $restrict);
    }

    /**
     * Stored grade for assessment.
     *
     * @param int $assessmentid
     * @return float|null
     */
    private function gg(int $assessmentid): ?float {
        global $DB;
        $value = $DB->get_field('workshop_assessments', 'gradinggrade', ['id' => $assessmentid]);
        return $value === null ? null : (float) $value;
    }

    public function test_reviewers_are_graded_by_distance_from_the_teacher(): void {
        $s = $this->submission('ana');
        $teacher = $this->assess($s, 'teacher', [8, 10]);
        $same = $this->assess($s, 'ben', [8, 10]);
        // 2 of 10 off on the first criterion (20 points), exact on the second: 10 points on average.
        $off = $this->assess($s, 'chen', [10, 10]);

        $this->evaluate();
        $this->assertSame(100.0, $this->gg($same));
        $this->assertSame(90.0, $this->gg($off));
        $this->assertNull($this->gg($teacher));
    }

    /**
     * Strictness multiplies the distance.
     *
     * @return array
     */
    public static function strictness_provider(): array {
        return [
            'lax' => [50, 95.0],
            'fair' => [100, 90.0],
            'strict' => [200, 80.0],
            'very strict' => [300, 70.0],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('strictness_provider')]
    /**
     * Each strictness level scales the distance.
     *
     * @dataProvider strictness_provider
     * @param int $strictness
     * @param float $expected
     */
    public function test_strictness(int $strictness, float $expected): void {
        $s = $this->submission('ana');
        $this->assess($s, 'teacher', [8, 10]);
        $off = $this->assess($s, 'chen', [10, 10]);
        $this->evaluate($strictness);
        $this->assertSame($expected, $this->gg($off));
    }

    public function test_grade_never_goes_below_zero(): void {
        $s = $this->submission('ana');
        $this->assess($s, 'teacher', [0, 0]);
        $off = $this->assess($s, 'chen', [10, 20]);
        $this->evaluate(300);
        $this->assertSame(0.0, $this->gg($off));
    }

    public function test_without_a_teacher_assessment_there_is_no_grade(): void {
        $s = $this->submission('dina');
        $stale = $this->assess($s, 'ben', [5, 5], ['gradinggrade' => 50]);
        $this->evaluate();
        $this->assertNull($this->gg($stale));
    }

    public function test_several_staff_assessments_are_averaged(): void {
        $s = $this->submission('ana');
        $this->assess($s, 'teacher', [6, 10]);
        $this->assess($s, 'assistant', [10, 10]);
        $same = $this->assess($s, 'ben', [8, 10]);
        $this->evaluate();
        $this->assertSame(100.0, $this->gg($same));
    }

    public function test_assessments_with_no_weight_do_not_count_as_reference(): void {
        $s = $this->submission('ana');
        $this->assess($s, 'teacher', [8, 10]);
        $this->assess($s, 'assistant', [0, 0], ['weight' => 0]);
        $same = $this->assess($s, 'ben', [8, 10]);
        $this->evaluate();
        $this->assertSame(100.0, $this->gg($same));
    }

    public function test_restricted_run_still_uses_the_teacher_and_updates_only_given_reviewers(): void {
        $s = $this->submission('ana');
        $this->assess($s, 'teacher', [8, 10]);
        $ben = $this->assess($s, 'ben', [10, 10]);
        $chen = $this->assess($s, 'chen', [10, 10], ['gradinggrade' => 12]);
        $this->evaluate(100, [$this->users['ben']->id]);
        $this->assertSame(90.0, $this->gg($ben));
        $this->assertSame(12.0, $this->gg($chen));
    }

    public function test_settings_are_remembered_per_workshop(): void {
        global $DB;
        $this->evaluate(200);
        $this->assertEquals(200, $DB->get_field(
            'workshopeval_teacher_settings',
            'strictness',
            ['workshopid' => $this->workshop->id]
        ));
        $this->evaluate(50);
        $this->assertEquals(50, $DB->get_field(
            'workshopeval_teacher_settings',
            'strictness',
            ['workshopid' => $this->workshop->id]
        ));
        \workshop_teacher_evaluation::delete_instance($this->workshop->id);
        $this->assertFalse($DB->record_exists('workshopeval_teacher_settings', ['workshopid' => $this->workshop->id]));
    }
}
