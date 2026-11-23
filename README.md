# Comparison with the teacher's assessment (workshopeval_teacher)

A grading evaluation method for Moodle's Workshop: each reviewer's grade for assessment depends on how close their assessment is to the teacher's assessment of the same submission.

Moodle's own method, "Comparison with the best assessment", picks the assessment closest to the average of all reviewers and grades everyone against it. When most reviewers are generous, the generous assessment wins, and the careful reviewer loses marks. This method uses the teacher's judgement as the reference instead.

## Use it

1. Assess some or all submissions yourself during the assessment phase (open a submission, press **Assess**).
2. In the grading evaluation phase, choose **Comparison with the teacher's assessment** as the grading evaluation method.
3. Pick the strictness and press **Re-calculate grades**.

## How grades are worked out

- Every criterion is put on a scale of 0 to 100.
- For each assessment, the average difference from the teacher, criterion by criterion (weighted by criterion weight), is taken off 100, multiplied by the strictness: lax 0.5, fair 1, strict 2, very strict 3.
- Example: two criteria; the teacher gives 8/10 and the reviewer 10/10 on the first, both agree on the second. The average difference is 10 points: 90% (fair), 80% (strict), 95% (lax).
- Several staff assessments of the same submission are averaged (by assessment weight; weight 0 is ignored).
- Submissions you did not assess give no grade for assessment, so you can assess a sample. Each reviewer's grade for assessment is then the average over the submissions you assessed.
- Staff (anyone with `mod/workshop:viewallassessments`) are the reference and get no grade for assessment themselves.

The strictness is remembered per workshop, backed up and restored with it. The default for new workshops is set under Site administration > Plugins > Activity modules > Workshop.

Moodle 4.5 to 5.3. Built by DevLMS: https://devlms.com
