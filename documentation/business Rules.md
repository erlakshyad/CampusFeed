Yep bro. Now we move to **Phase 1.6 — Define Important Business Rules**.

This is basically: **“What rules must CampusFeed always follow?”**

We should freeze these before coding because they directly affect the database, PHP logic, and security.

# Phase 1.6 — Business Rules

## BR-01 — Role-based access

Every user must have an assigned role, and access must depend on:

**Role → Permission → Data Scope**

Example:

```text
Teaching Staff
      ↓
View Course Outcome Analytics
      ↓
Only assigned subjects
```

A user must not access functions outside their authorized permissions.

---

## BR-02 — Feedback type eligibility

Each feedback type has a defined target audience.

| Feedback                | Who submits |
| ----------------------- | ----------- |
| SFB1 Alumni             | Alumni      |
| SFB2 Course Outcome     | Student     |
| SFB3 Institute Facility | Student     |
| SFB4 Program            | Student     |

Therefore, for example, an alumni account must not be allowed to submit SFB2.

---

## BR-03 — Feedback must be active

A user can submit feedback only when the corresponding feedback activation is open.

Conceptually:

```text
Draft
  ↓
Published/Open
  ↓
Closed
  ↓
Archived
```

A closed feedback cycle must reject new submissions.

---

## BR-04 — One submission per applicable context

A user should not be able to submit the **same feedback for the same applicable cycle/context multiple times**.

For example, if a student has already submitted:

```text
SFB2
DBMS
Semester 5
2026–27 Odd
```

they should not be able to submit the same SFB2 again for that same context.

The exact duplicate key will be implemented later in the database.

---

## BR-05 — SFB2 must respect subject eligibility

This is particularly important.

A student should only be able to submit Course Outcome feedback for subjects/offerings that are applicable to that student.

Conceptually:

```text
Student
   ↓
Program / Academic context
   ↓
Eligible subject offering
   ↓
SFB2
```

The system must not rely only on the student manually selecting a subject.

---

## BR-06 — Required questions must be answered

If a question is marked **required**, the submission cannot be finalized until it has an answer.

For example:

```text
Q1 Rating       ✓
Q2 Rating       ✓
Q3 Rating       ✗
Suggestion      optional
```

If Q3 is required, submission is rejected until Q3 is answered.

---

## BR-07 — Rating questions accept only configured options

If a question uses the standard rating scale:

```text
Excellent
Good
Satisfactory
Average
Needs Improvement
```

the user can select **only one of the configured options**.

The browser/UI validation is not enough. The server must validate it too.

---

## BR-08 — Text questions accept text responses

The actual forms contain a suggestion/free-text question.

Therefore the system must support:

```text
Rating question → selected option
Text question   → text response
```

We should not force every question into the rating-option structure.

---

## BR-09 — Submitted responses should not normally be edited

Once a feedback submission is finalized:

```text
Draft → Submitted
```

the user should normally not be able to modify the responses.

This protects the integrity of analysis.

If the college later wants an edit/reopen facility, we can explicitly design it rather than silently allowing edits.

---

## BR-10 — Form configuration must be protected after responses exist

Suppose SFB2 has:

```text
Q1: The course content was appropriate.
```

and 500 students have answered it.

Changing that question afterward could make historical results difficult to interpret.

Therefore, once responses exist, important form configuration such as:

* question meaning
* rating options
* scoring meaning
* question weight

should not simply be changed in-place.

Instead, we can use **versioning/replacement** or controlled modification.

This is one of the improvements over the original DDS design.

---

## BR-11 — Scoring must be configurable

The college's exact scoring formula is currently not provided.

Therefore we should **not hard-code an assumed formula into the requirements**.

Instead:

```text
Feedback response
       ↓
Configured scoring scheme
       ↓
Calculated score
       ↓
Analytics / Reports
```

When we finalize the actual scoring formula, it will be documented and tested.

---

## BR-12 — Historical data must remain distinguishable

Imported historical feedback must not be mixed indistinguishably with newly collected CampusFeed data.

The system should know that a record came through a historical import.

For example:

```text
Source:
├── CampusFeed submission
└── Historical import
```

The import process should also record the import batch.

---

## BR-13 — Historical imports must be validated

The system should not blindly import an Excel file.

The intended process is:

```text
Upload
  ↓
Validate
  ↓
Show errors
  ↓
Map fields
  ↓
Confirm
  ↓
Import
```

Invalid records should be identified rather than silently inserted.

---

## BR-14 — Staff analytics must respect data scope

Teaching Staff should not automatically see every subject's Course Outcome data.

Their access should depend on assigned subjects/offerings.

Similarly, Non-Teaching Staff access to institute/facility information should depend on whatever facility/service scope the college finally approves.

These exact scopes are still **to be confirmed**.

---

## BR-15 — Reporting/IQAC is read-only

The provisional Reporting/IQAC role is intended for analysis and reporting.

Therefore:

```text
View data       ✓
View analytics  ✓
Generate report ✓
Modify data     ✗
Configure forms ✗
Change scoring  ✗
```

The exact institutional data scope still needs confirmation.

---

## BR-16 — Admin manages configuration, not normal feedback

Admin can manage:

* users
* master data
* forms
* questions
* rating options
* scoring
* cycles
* activations
* imports
* reports

But Admin is **not treated as a normal feedback respondent** unless the college later specifically requires that.

---

# Business Rules — status

### We can treat these as our Phase 1 baseline:

**Fixed / strong rules**

* BR-01 Role-based access
* BR-02 Feedback eligibility
* BR-03 Active/open feedback
* BR-04 Duplicate prevention
* BR-05 Student subject eligibility
* BR-06 Required questions
* BR-07 Valid rating options
* BR-08 Rating + text question types
* BR-09 Submission integrity
* BR-10 Protect form configuration
* BR-11 Configurable scoring
* BR-12 Historical data distinction
* BR-13 Import validation

**Dependent on college confirmation**

* BR-14 Teaching/non-teaching scope
* BR-15 IQAC scope

---

### The important thing

We're **not trying to solve the database implementation here**.

We're only saying:

> **These are the rules the final system must obey.**

Later, when we design the database and PHP code, we'll decide **how** to enforce each rule.

That keeps us from getting trapped in the ERD/schema redesign loop again.

## Next: Phase 1.7 — Open Questions & Assumptions

We'll make a **small final list of things we genuinely need to confirm**, instead of continuously finding new uncertainties.

