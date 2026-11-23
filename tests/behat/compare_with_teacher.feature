@mod @mod_workshop @workshopeval @workshopeval_teacher
Feature: Grade reviewers by how close they are to the teacher
  In order to reward careful peer assessment
  As a teacher
  I need grades for assessment that compare each reviewer with my own assessment

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Student1  | 1        | student1@example.com |
      | student2 | Student2  | 2        | student2@example.com |
      | student3 | Student3  | 3        | student3@example.com |
      | teacher1 | Teacher   | 1        | teacher1@example.com |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | student1 | C1     | student        |
      | student2 | C1     | student        |
      | student3 | C1     | student        |
      | teacher1 | C1     | editingteacher |
    And the following "activities" exist:
      | activity | name       | course | idnumber | submissiontypetext | grade | gradinggrade | gradedecimals |
      | workshop | Workshop 1 | C1     | W1       | 2                  | 10    | 5            | 1             |
    And I am on the "Course 1" course page logged in as teacher1
    And I edit assessment form in workshop "Workshop 1" as:
      | id_description__idx_0_editor | Aspect 1 |
      | id_description__idx_1_editor |          |
      | id_description__idx_2_editor |          |
    And I change phase in workshop "Workshop 1" to "Submission phase"
    And I am on the "Workshop 1" "workshop activity" page logged in as student1
    And I add a submission in workshop "Workshop 1" as:
      | Title              | Submitted by s1    |
      | Submission content | Some content by s1 |

  Scenario: Reviewers closer to the teacher get a higher grade for assessment
    Given I am on the "Workshop 1" "workshop activity" page logged in as teacher1
    And I allocate submissions in workshop "Workshop 1" as:
      | Participant | Reviewer   |
      | Student1 1  | Student2 2 |
      | Student1 1  | Student3 3 |
    And I change phase in workshop "Workshop 1" to "Assessment phase"
    And I am on the "Workshop 1" "workshop activity" page logged in as student2
    And I assess submission "Student1" in workshop "Workshop 1" as:
      | grade__idx_0 | 8 / 10 |
    And I am on the "Workshop 1" "workshop activity" page logged in as student3
    And I assess submission "Student1" in workshop "Workshop 1" as:
      | grade__idx_0 | 10 / 10 |
    And I am on the "Workshop 1" "workshop activity" page logged in as teacher1
    And I click on "Submitted by s1" "link"
    And I press "Assess"
    And I set the field "grade__idx_0" to "8 / 10"
    And I press "Save and close"
    When I change phase in workshop "Workshop 1" to "Grading evaluation phase"
    And I select "Comparison with the teacher's assessment" from the "eval" singleselect
    And I should see "Each reviewer's assessment of a submission is compared with the teacher's assessment"
    And I set the field "Strictness" to "fair: 1 point off per point of difference"
    And I press "Re-calculate grades"
    Then the following should exist in the "grading-report" table:
      | First name / Last name | Grades given | Grade for assessment (of 5.0) |
      | Student2 2             | 8.0 (5.0)    | 5.0                           |
      | Student3 3             | 10.0 (4.0)   | 4.0                           |
