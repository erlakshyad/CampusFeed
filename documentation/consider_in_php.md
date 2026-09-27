Yes bro. **This is exactly what we should handle in PHP/business logic instead of touching the schema unnecessarily.** Based on our current schema and the actual CampusFeed requirements, here is the practical checklist.

## PHP/business logic issues to handle

| #  | Issue                                         | How PHP should handle it                                                                                                                                                                                                                           | Schema change? |
| -- | --------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------- |
| 1  | **Alumni + semester issue**                   | Alumni feedback is not tied to a student's semester. When an alumni feedback form is activated, PHP should allow eligible alumni based on the feedback cycle/form rules rather than checking student semester enrollment.                          | ❌ No           |
| 2  | **Duplicate feedback submission**             | Before showing/submitting a form, PHP checks whether that user has already submitted that specific activation. Also check again during INSERT to prevent double-click/race-condition submissions.                                                  | ❌ No           |
| 3  | **Student linked to section, not semester**   | Don't treat `student.section_id` as meaning “this student is permanently in this section.” For a particular feedback cycle, PHP determines the student's **current course offerings/enrollments** and therefore their applicable semester/section. | ❌ No           |
| 4  | **Section A/B/C support**                     | A student belongs to one section, and each `COURSE_OFFERING` belongs to a section. PHP matches the student's section with the relevant course offering. So A/B/C/D all work; nothing is hardcoded to Section A.                                    | ❌ No           |
| 5  | **Student → course eligibility**              | For Course Outcome Feedback, PHP checks `STUDENT_COURSE_ENROLLMENTS` for the student's eligible `course_offering_id`. Student should only see courses actually assigned to them.                                                                   | ❌ No           |
| 6  | **Wrong course/section combination**          | When admin creates a course offering, PHP verifies that the course's department and section's department are compatible.                                                                                                                           | ❌ No           |
| 7  | **Wrong student section**                     | Admin/student assignment logic validates that the student's section belongs to the correct department.                                                                                                                                             | ❌ No           |
| 8  | **Wrong faculty course assignment**           | PHP checks that the faculty and course offering belong to compatible departments before creating `FACULTY_COURSE_OFFERINGS`.                                                                                                                       | ❌ No           |
| 9  | **Facility feedback eligibility**             | Student sees the Institute Facility form based on the active feedback cycle, not because they are linked to a particular facility. This matches the actual SFB3 form.                                                                              | ❌ No           |
| 10 | **Program feedback eligibility**              | PHP determines the student's department/program context from their section/department and shows the active Program Feedback form accordingly.                                                                                                      | ❌ No           |
| 11 | **Alumni department**                         | Alumni feedback uses `alumni.department_id` and `passing_year`/profile information rather than student course enrollment.                                                                                                                          | ❌ No           |
| 12 | **Alumni profile fields**                     | Validate required profile fields such as program/department, qualification, position, etc. separately from feedback answers.                                                                                                                       | ❌ No           |
| 13 | **Rating vs text question**                   | If `question_type = rating`, PHP requires a valid `rating_option_id`. If `question_type = text`, PHP requires/accepts `response_text` instead.                                                                                                     | ❌ No           |
| 14 | **Rating option from wrong scale**            | PHP checks that the selected option actually belongs to the rating scale assigned to that question.                                                                                                                                                | ❌ No           |
| 15 | **Required questions**                        | PHP verifies every `is_required = 1` question has a valid answer before submission.                                                                                                                                                                | ❌ No           |
| 16 | **Inactive questions**                        | PHP only loads questions whose status is active. Old/inactive questions shouldn't suddenly appear in new submissions.                                                                                                                              | ❌ No           |
| 17 | **Draft/published/open/closed form**          | PHP controls what users can see based on `FEEDBACK_FORMS.status` and activation dates.                                                                                                                                                             | ❌ No           |
| 18 | **Activation dates**                          | PHP checks `opens_at <= NOW() <= closes_at` before allowing submission.                                                                                                                                                                            | ❌ No           |
| 19 | **Cycle dates**                               | PHP verifies that the feedback cycle is currently valid before accepting a submission.                                                                                                                                                             | ❌ No           |
| 20 | **One form per cycle**                        | Existing unique activation prevents duplicate activation of the same form in the same cycle; PHP should additionally prevent admins from creating logically duplicate active configurations.                                                       | ❌ No           |
| 21 | **Question ordering**                         | PHP loads questions using `display_order ASC`.                                                                                                                                                                                                     | ❌ No           |
| 22 | **Question weights**                          | PHP validates that weights are valid/non-negative and uses them during scoring.                                                                                                                                                                    | ❌ No           |
| 23 | **Scoring scheme compatibility**              | PHP ensures the scoring scheme attached to a form is appropriate for that feedback type.                                                                                                                                                           | ❌ No           |
| 24 | **Scoring calculation**                       | PHP implements the actual college-approved calculation rather than assuming the DDS's formula is correct.                                                                                                                                          | ❌ No           |
| 25 | **Historical scoring**                        | PHP uses the scoring scheme/version associated with the historical submission rather than recalculating old data using today's scheme.                                                                                                             | ❌ No           |
| 26 | **Historical imports**                        | Imported old Google Forms/Excel records are marked as historical and linked to an `IMPORT_BATCH`. Normal submissions leave `import_batch_id` NULL.                                                                                                 | ❌ No           |
| 27 | **Imported data validation**                  | PHP import process validates rows, options, dates, department/course mappings, duplicate records, etc. before inserting.                                                                                                                           | ❌ No           |
| 28 | **Student cannot submit someone else's form** | PHP gets the logged-in user's ID from the session and never trusts a submitted `user_id`.                                                                                                                                                          | ❌ No           |
| 29 | **Alumni cannot submit student forms**        | PHP checks the logged-in user's role before allowing submission.                                                                                                                                                                                   | ❌ No           |
| 30 | **Student cannot access admin pages**         | RBAC middleware/check on every protected PHP page.                                                                                                                                                                                                 | ❌ No           |
| 31 | **Faculty sees only assigned courses**        | Faculty dashboard queries only course offerings connected through `FACULTY_COURSE_OFFERINGS`.                                                                                                                                                      | ❌ No           |
| 32 | **NTS sees only authorized facilities**       | Dashboard/report queries are restricted using `NON_TEACHING_STAFF_FACILITY_SCOPE`.                                                                                                                                                                 | ❌ No           |
| 33 | **IQAC read-only**                            | PHP allows analytics/reports but blocks configuration/edit/delete operations.                                                                                                                                                                      | ❌ No           |
| 34 | **Department filtering**                      | PHP applies department scope to dashboards/reports based on role and selected filters.                                                                                                                                                             | ❌ No           |
| 35 | **Section filtering**                         | Reports can filter by section through the relevant submission/course-offering context.                                                                                                                                                             | ❌ No           |
| 36 | **Course-wise feedback**                      | Course Outcome reports use `course_offering_id`, not merely `course_id`, so the same course taught in different semesters/sections remains distinguishable.                                                                                        | ❌ No           |
| 37 | **Semester/year filtering**                   | PHP gets academic year through `semester → academic_year`; don't duplicate academic-year logic unnecessarily.                                                                                                                                      | ❌ No           |
| 38 | **Student changing section**                  | If college updates the student's section, future eligibility uses the current assignment; previous submissions retain their `section_id` snapshot.                                                                                                 | ❌ No           |
| 39 | **Deleted/changed master data**               | Prefer deactivation (`is_active`) rather than deleting records that historical submissions depend on. PHP admin UI should enforce this.                                                                                                            | ❌ No           |
| 40 | **Duplicate student enrollment assignment**   | Check before inserting into `STUDENT_COURSE_ENROLLMENTS`; the DB unique constraint already provides a second layer.                                                                                                                                | ❌ No           |
| 41 | **Duplicate faculty assignment**              | Same approach for `FACULTY_COURSE_OFFERINGS`.                                                                                                                                                                                                      | ❌ No           |
| 42 | **Invalid section for course offering**       | Admin form should dynamically restrict available sections to the course's department.                                                                                                                                                              | ❌ No           |
| 43 | **Invalid course for student**                | Course-selection page should show only courses from the student's actual enrollments.                                                                                                                                                              | ❌ No           |
| 44 | **Back-button/resubmission problem**          | After successful submission, redirect to a confirmation/status page and use POST → Redirect → GET.                                                                                                                                                 | ❌ No           |
| 45 | **Double-click submission**                   | Disable submit button with JS for UX, but PHP must still perform the real duplicate check.                                                                                                                                                         | ❌ No           |
| 46 | **CSRF**                                      | Every state-changing form gets a CSRF token checked server-side.                                                                                                                                                                                   | ❌ No           |
| 47 | **Session security**                          | Regenerate session ID after login, timeout inactive sessions, and validate authenticated role on each protected request.                                                                                                                           | ❌ No           |
| 48 | **SQL injection**                             | PDO prepared statements everywhere; never concatenate user input into SQL.                                                                                                                                                                         | ❌ No           |
| 49 | **XSS**                                       | Escape database/user content when displaying it with `htmlspecialchars()`.                                                                                                                                                                         | ❌ No           |
| 50 | **Admin accidentally changes published form** | PHP should prevent editing/deleting questions/options that are already being used by submitted feedback; create a new form version instead.                                                                                                        | ❌ No           |

---

# The important one: Student + Section + Semester

Your concern here is valid, but **the schema does not mean the system only works for Section A.**

Suppose:

### Semester 5, Computer Engineering

| Student | Section |
| ------- | ------- |
| 24CM001 | A       |
| 24CM002 | A       |
| 24CM030 | B       |
| 24CM031 | B       |
| 24CM050 | C       |

And:

```text
FC4502 Operating System
```

has offerings:

```text
FC4502 + Sem 5 + Section A
FC4502 + Sem 5 + Section B
FC4502 + Sem 5 + Section C
```

Your database handles these as **three different `COURSE_OFFERINGS`**.

Then:

```text
Student
   ↓
STUDENT_COURSE_ENROLLMENTS
   ↓
COURSE_OFFERING
   ↓
Course + Semester + Section
```

So PHP does **not** say:

```php
if ($student['section_id'] == 1) ...
```

Instead it does conceptually:

```text
Logged-in Student
       ↓
Find student's current section
       ↓
Find student's course enrollments
       ↓
Find corresponding course offerings
       ↓
Check current feedback cycle
       ↓
Show eligible Course Outcome forms
```

Therefore **A/B/C are handled by data, not hardcoded PHP logic.**

---

# One thing I want you to be particularly careful about

### Don't write PHP like this:

```php
$semester = 5;
$section = 'A';
$department = 'Computer Engineering';
```

That would make the system bad.

Instead:

```text
USER
 ↓
STUDENT
 ↓
SECTION
 ↓
DEPARTMENT

STUDENT
 ↓
STUDENT_COURSE_ENROLLMENTS
 ↓
COURSE_OFFERINGS
 ↓
COURSE + SEMESTER + SECTION
```

PHP should **query the database to determine the student's actual context**.

---

# Another important distinction

There are really **three different kinds of eligibility**.

### 1. Course Outcome

```text
Student
→ Current course enrollment
→ Course Offering
→ Active Course Outcome Feedback
→ Can submit
```

### 2. Institute Facility

```text
Student
→ Current student/academic context
→ Active Institute Facility Feedback
→ Can submit once
```

There is **no facility assignment for the student**.

### 3. Program Feedback

```text
Student
→ Department / academic context
→ Active Program Feedback
→ Can submit once
```

### 4. Alumni

```text
Alumni
→ Department + passing year/profile
→ Active Alumni Feedback
→ Can submit
```

So we should **not force every feedback type through the same eligibility logic**.

---

# Things that should NOT become PHP-only

There are a few protections where we already have database constraints, and we should **keep both layers**:

```text
PHP validation
      +
Database constraint
```

For example:

```text
Duplicate student-course enrollment
        ↓
PHP checks
        +
UNIQUE(student_id, course_offering_id)
```

Same for:

```text
Faculty + Course Offering
Submission + Question
Section + Section Code
Course Offering
Form Version
Form Activation
```

That's good architecture.

---

# Our implementation rule from now on

For every feature, we'll ask:

> **Can this be safely handled as application/business logic?**

If yes → **PHP.**

If the database structure would actually make the required functionality impossible or unsafe → consider schema change.

So **we should not keep altering the schema just because we can find edge cases.**

Your current schema is good enough to start implementation. The next major work is building the PHP logic around these rules, especially:

1. **Login + session/RBAC**
2. **Student eligibility**
3. **Alumni eligibility**
4. **Feedback form loading**
5. **Submission + duplicate prevention**
6. **Response validation**
7. **Scoring**
8. **Admin management**
9. **Dashboards/reports**
10. **Historical import**

And importantly, **Section A/B/C/D is already supported by the schema**; we just need to implement the PHP queries correctly.

