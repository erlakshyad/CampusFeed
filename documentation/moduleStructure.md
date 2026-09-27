Yep bro. We finished **Phase 1.4 — Define Feedback Types**.

Now we move to:

# Phase 1.5 — Define Major System Functions / Modules

The goal here is **not database design or coding yet**. We simply decide **what CampusFeed must be able to do**.

Based on the four actual feedback forms, the provisional six-role model, and the DDS, I’d structure CampusFeed into these modules:

---

## 1. Authentication & User Management

Handles who can access the system.

### Functions

* Login
* Logout
* Change password
* Password hashing
* User account activation/deactivation
* Role-based access
* User profile management

### Used by

* Admin
* Student
* Alumni
* Teaching Staff
* Non-Teaching Staff
* Reporting/IQAC

---

## 2. Master Data Management

Admin maintains the basic institutional data used throughout the system.

### Functions

* Departments
* Programs
* Academic years
* Semesters
* Subjects
* Subject offerings
* Students
* Alumni
* Facilities/services

This module provides the data that other modules depend on.

For example:

```text
Program
   ↓
Subject
   ↓
Subject Offering
   ↓
Student eligibility
   ↓
Course Outcome Feedback
```

---

## 3. Feedback Form Management

This is where Admin manages the four feedback forms.

### Functions

* Create/manage feedback forms
* Add/edit questions
* Set question type
* Set required/optional
* Configure rating scale
* Configure rating options
* Set question weight
* Activate/deactivate forms
* Open/close feedback cycles

The four forms are:

```text
SFB1 → Alumni Feedback
SFB2 → Course Outcome Feedback
SFB3 → Institute Facility Feedback
SFB4 → Program Feedback
```

We should **not create four completely separate programming systems** for these. They should use one common feedback engine with type-specific context.

---

## 4. Feedback Cycle & Activation Management

This deserves its own module because the system needs to know **when a feedback form is available**.

### Functions

* Create academic feedback cycle
* Select academic year
* Select Odd/Even/Annual period where applicable
* Set opening date
* Set closing date
* Activate a feedback form for a cycle
* Close feedback
* Prevent submissions after closing
* Prevent duplicate submissions

Example:

```text
Academic Year: 2026–27
Semester: 5
Term: Odd
        ↓
Course Outcome Feedback
        ↓
Open: 01/09/2026
Close: 15/09/2026
```

This will also solve one of the weaknesses we found in the original DDS design: simply using `academic_year_id` for duplicate prevention isn't enough for semester-based feedback.

---

# 5. Student Feedback Module

This is the student-facing feedback system.

Students should be able to:

* Login
* See eligible feedback forms
* See pending/completed status
* Fill SFB2 Course Outcome Feedback
* Fill SFB3 Institute Facility Feedback
* Fill SFB4 Program Feedback
* Submit feedback
* See confirmation
* Cannot edit after final submission unless the college later decides otherwise

The important part is **eligibility**.

For example, a student shouldn't simply be able to select:

> Computer Networks — Semester 3

if that subject isn't actually applicable to them.

That validation will be implemented later.

---

# 6. Alumni Feedback Module

Separate from student feedback because SFB1 has different information and context.

### Functions

* Alumni login
* Alumni profile
* View available Alumni Feedback
* Fill SFB1
* Enter/update required profile information
* Submit feedback
* View submission status

The alumni feedback should retain context such as:

```text
Program
Graduation Year / Cohort
Alumni
       ↓
SFB1
```

---

# 7. Feedback Response & Submission Module

This is the **common backend engine** behind student and alumni feedback.

Instead of writing separate storage logic for every form:

```text
Student → SFB2
Student → SFB3
Student → SFB4
Alumni  → SFB1
```

all responses eventually go through the same basic mechanism:

```text
Feedback Form
      ↓
Questions
      ↓
User answers
      ↓
Submission
      ↓
Responses
```

### It handles

* Create submission
* Validate form is active
* Validate user role
* Validate eligibility/context
* Validate required questions
* Save responses
* Prevent duplicate submission
* Record submission time
* Preserve response data

This is one of the **core modules** of CampusFeed.

---

# 8. Scoring & Calculation Module

This converts responses into meaningful scores.

For example:

```text
Excellent           → ?
Good                → ?
Satisfactory        → ?
Average             → ?
Needs Improvement  → ?
```

The **exact points/formula are not yet fixed** because the college has not provided the scoring formula.

So for Phase 1.5 we only define the module.

### Functions

* Configure scoring scheme
* Assign points to options
* Apply question weights where required
* Calculate question-wise scores
* Calculate overall scores
* Calculate category/type-specific scores
* Preserve scoring scheme/version used

Later we'll design the actual formula and test it against known Excel calculations.

---

# 9. Dashboard & Analytics Module

This converts feedback data into useful analysis.

### Student/alumni

Mostly their own submission status.

### Teaching Staff

Authorized aggregated Course Outcome analysis for their assigned subjects.

Example:

```text
Subject: DBMS
Semester: 5
Academic Year: 2026–27

Question 1 → 4.2 / 5
Question 2 → 4.0 / 5
Question 3 → 3.8 / 5
```

### Non-Teaching Staff

Authorized institute/facility-related analysis.

### Reporting/IQAC

Institution-level authorized aggregated analysis.

### Admin

Full authorized dashboard.

Charts can later use **Chart.js**, as planned in the DDS.

---

# 10. Reports Module

Converts analysed data into reports.

### Functions

* Generate feedback reports
* Filter reports
* Question-wise reports
* Subject-wise reports
* Program-wise reports
* Facility/service-wise reports
* Alumni/program/cohort reports
* PDF generation
* Possibly Excel export

PDF generation is planned using **Dompdf**.

---

# 11. Historical Data Import Module

This is important because the existing college system already has historical Google Form/Excel data.

The workflow should eventually be:

```text
Old Google Forms / Excel
          ↓
Import Template
          ↓
Validation
          ↓
Mapping
          ↓
Import
          ↓
CampusFeed Database
```

### Functions

* Upload historical data
* Validate data
* Map old fields to CampusFeed fields
* Show errors
* Import valid records
* Record import batch
* Maintain import history

We should **not build this first**. It comes much later.

---

# 12. Administration / Audit Functions

Rather than creating a huge vague "System Administration" module, we'll keep only useful administrative functions.

### Examples

* View important system activity
* Track historical imports
* Manage configuration
* Monitor feedback cycles
* Manage users/roles
* Maintain system settings where necessary

Detailed audit logging can be added where it actually provides value.

---

# So our Phase 1.5 module structure is

```text
CampusFeed
│
├── 1. Authentication & User Management
│
├── 2. Master Data Management
│
├── 3. Feedback Form Management
│
├── 4. Feedback Cycle & Activation Management
│
├── 5. Student Feedback
│
├── 6. Alumni Feedback
│
├── 7. Feedback Submission & Response Engine
│
├── 8. Scoring & Calculation
│
├── 9. Dashboard & Analytics
│
├── 10. Reports
│
├── 11. Historical Data Import
│
└── 12. Administration / Audit Functions
```

### One important design decision

We **do not** need:

```text
SFB1 Module
SFB2 Module
SFB3 Module
SFB4 Module
```

as four completely independent systems.

Instead:

```text
                 ┌── SFB1 Alumni
                 ├── SFB2 Course Outcome
Feedback Engine ─┼── SFB3 Institute Facility
                 └── SFB4 Program
```

That's what will keep CampusFeed maintainable.

---

## Phase 1.5 status

**Defined:** major modules ✅

**Still to define:**
**Phase 1.6 — Important Business Rules**

That is where we'll decide rules such as:

* Who can submit which feedback?
* How many times can they submit?
* What happens after submission?
* What makes a student eligible for a subject?
* When is a form considered open/closed?
* Which questions are mandatory?
* Can Admin modify a form after responses exist?
* How scoring should behave?
* What data each staff/IQAC role can see?

Those rules are actually very important because they'll directly affect our **database + PHP code** later.

