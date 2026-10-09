Yes. Let's **finalize the permission model properly now**.

One important distinction: the DDS only formally defines **Admin, Student, and Alumni**; the reporting/IQAC role was explicitly proposed as something to confirm. Teaching Staff and Non-Teaching Staff were not defined there. So the six-role model below is our **provisional CampusFeed design decision**, based on the system we actually want to build—not something we should pretend the DDS already specified. 

Also, I recommend **permissions rather than six completely separate systems**. A user has a role, and the role grants permissions.

# Phase 1.3 — Finalized Role & Permission Model

## 1. Roles

| Role                   | Main purpose                                                         |
| ---------------------- | -------------------------------------------------------------------- |
| **Admin**              | Complete system configuration and management                         |
| **Student**            | Submit student feedback and view own submission status               |
| **Alumni**             | Submit alumni feedback and view own submission status                |
| **Teaching Staff**     | View feedback/performance relevant to teaching and assigned subjects |
| **Non-Teaching Staff** | View authorized institute/facility-related feedback and reports      |
| **Reporting / IQAC**   | Read-only access to institutional feedback analytics and reports     |

**Status:** Provisional until mentor/college confirms these six roles.

---

# 2. Admin

### Admin can:

### A. Authentication

* Login
* Logout
* Change password
* Manage own account/session

### B. User management

* Create users
* Edit users
* Activate/deactivate users
* Suspend users
* Assign roles
* Reset/change user passwords
* View user accounts
* Import student/alumni records

### C. Academic master data

* Manage departments
* Manage programs
* Manage academic years
* Manage semesters
* Manage subjects
* Manage subject offerings
* Manage student academic information
* Manage alumni academic information

The DDS explicitly assigns master-data and user management to Admin. 

### D. Feedback form management

* Create feedback forms
* Edit draft forms
* Configure questions
* Configure question types
* Configure rating scales/options
* Configure question weights
* Configure option points
* Activate forms
* Deactivate/close forms
* Configure feedback cycles
* Configure eligible contexts

### E. Feedback management

* View all submissions
* View submission status
* Monitor participation
* View response data
* Handle valid administrative corrections/imports

### F. Scoring

* Configure approved scoring scheme
* Assign scoring scheme to an activation
* Run/recalculate scoring where permitted
* View calculated results

**Important:** Admin should **not invent/change the college scoring formula casually**. The DDS explicitly says the college's actual formula is not yet available and should not be invented. 

### G. Analytics

Admin can access all authorized dashboards:

* Course Outcome
* Program
* Institute Facility
* Alumni
* Academic-year filtering
* Program filtering
* Subject filtering
* Facility/question filtering
* Graduation-year filtering where applicable
* Aggregated performance analysis

The DDS specifies filterable dashboards and feedback-type-specific analysis. 

### H. Reports

* Generate PDF reports
* View reports
* Download reports
* Select feedback type/cycle/context
* Generate institution-level reports

### I. Historical data

* Create import batch
* Upload historical data
* Map old fields to CampusFeed fields
* Validate imported data
* Import historical responses
* View import status/errors

### J. System administration

* View system activity/audit information
* Monitor system status
* Manage configuration

### Admin restriction

Admin should **not normally submit feedback as a Student/Alumni**.

---

# 3. Student

The Student role is a **feedback respondent**, not a system administrator.

### Student can:

* Login
* Logout
* Change password
* View own profile
* View eligible feedback forms
* See pending feedback
* See completed feedback
* Open an eligible feedback form
* Submit Course Outcome Feedback
* Submit Institute Facility Feedback
* Submit Program Feedback
* Provide rating responses
* Provide suggestions/comments
* View submission confirmation/status

The DDS specifically defines Student access to eligible Course Outcome, Facility and Program feedback and submission status. 

### Student cannot:

* Create users
* Manage users
* Change another student's data
* Create/edit feedback forms
* Change questions
* Change rating options
* Change scoring
* Activate/deactivate forms
* View other students' individual responses
* View unrestricted institution-wide analytics
* Generate administrative reports
* Import historical data
* Access Admin pages

### Important privacy rule

A Student should **not be able to see individual responses of other students**.

---

# 4. Alumni

Alumni is similar to Student but with a different feedback scope.

### Alumni can:

* Login
* Logout
* Change password
* View own profile
* View available Alumni Feedback
* Submit Alumni Feedback
* Provide rating responses
* Provide suggestions
* View own submission status/confirmation

The actual SFB1 form is specifically an Alumni feedback form, so this separation is appropriate.

### Alumni cannot:

* Submit Course Outcome feedback
* Submit Institute Facility feedback
* Submit Program feedback
* Manage users
* Manage forms/questions/options
* Configure scoring
* View other alumni's responses
* View unrestricted institutional analytics
* Generate administrative reports
* Import historical data

---

# 5. Teaching Staff

This is the important new role.

We should **not make Teaching Staff administrators**.

Their primary purpose is:

> **View feedback/performance related to teaching and subjects assigned to them.**

### Teaching Staff can:

* Login/logout
* View own profile
* View assigned subjects/subject offerings
* View feedback results related to their assigned subjects
* View aggregated Course Outcome feedback
* View subject-wise performance
* View question-wise aggregated results for their assigned subjects
* View trends for their assigned subjects/courses
* View approved charts
* Generate/view reports restricted to their authorized subjects

### Example

If Prof. X teaches:

* Java
* DBMS
* Operating Systems

then Prof. X can see the relevant aggregated feedback for those subjects.

They should **not automatically see** feedback for every subject in the college.

### Teaching Staff cannot:

* Create users
* Change roles
* Manage students
* Edit feedback responses
* Delete feedback responses
* Change questions
* Change rating options
* Change scoring formulas
* Activate/deactivate forms
* Modify historical feedback
* Import historical data
* View another teacher's restricted data unless authorized
* Access unrestricted Admin functions

### Very important design point

For this role to work properly, we eventually need a relationship such as:

```text
Teaching Staff
      ↓
Subject Offering
      ↓
Subject
      ↓
Feedback Results
```

So we shouldn't just create a `teacher` role and give everyone all subject results.

The exact teacher-subject assignment structure should be confirmed before implementing this part.

---

# 6. Non-Teaching Staff

This role needs narrower permissions than Teaching Staff.

Their purpose should be:

> **View feedback/results relevant to institute facilities and administrative services for which they are authorized.**

### Non-Teaching Staff can:

* Login/logout
* View own profile
* View authorized institute-facility feedback
* View aggregated facility/service results
* View relevant charts
* View authorized reports

For example, if the college assigns a staff member responsibility related to:

* Library
* Office services
* Internet/Wi-Fi
* Canteen
* Infrastructure

they can potentially see the relevant **aggregated** feedback.

### Non-Teaching Staff cannot:

* View student identities attached to feedback
* Edit feedback
* Create questions
* Change scoring
* Manage users
* Manage academic master data
* Activate/deactivate forms
* View unrestricted Course Outcome results
* Modify historical records
* Import data
* Access Admin configuration

### Why restrict it?

SFB3 contains feedback about many institute facilities/services. We should avoid giving every non-teaching employee access to every internal result.

So eventually:

```text
Non-Teaching Staff
        ↓
Authorized facility/service scope
        ↓
Aggregated SFB3 results
```

This is safer and more realistic.

---

# 7. Reporting / IQAC

This should be a **read-only analytics role**.

The DDS itself proposed a read-only reporting role for something such as an IQAC/accreditation cell. 

### Reporting/IQAC can:

* Login/logout
* View dashboards
* Filter dashboards
* View aggregated feedback results
* Compare permitted academic years/cycles
* View Course Outcome analysis
* View Program analysis
* View Institute Facility analysis
* View Alumni analysis
* Generate/view PDF reports
* Download authorized reports

### Reporting/IQAC cannot:

* Create users
* Change roles
* Edit student/alumni records
* Create questions
* Edit questions
* Change rating scales
* Change option points
* Change scoring formulas
* Activate/deactivate forms
* Submit feedback
* Edit feedback responses
* Delete feedback
* Import historical data
* Modify academic master data

So:

> **Admin = manage + configure + analyze**
> **IQAC = analyze + report, read-only**

That's a very useful separation.

---

# 8. Final Permission Matrix

This is the table I recommend we use as our **Phase 1 permission baseline**.

| Permission                          |         Admin         |  Student |  Alumni  | Teaching Staff | Non-Teaching Staff | Reporting/IQAC |
| ----------------------------------- | :-------------------: | :------: | :------: | :------------: | :----------------: | :------------: |
| Login/logout                        |           ✅           |     ✅    |     ✅    |        ✅       |          ✅         |        ✅       |
| Own profile                         |           ✅           |     ✅    |     ✅    |        ✅       |          ✅         |        ✅       |
| Change password                     |           ✅           |     ✅    |     ✅    |        ✅       |          ✅         |        ✅       |
| Manage users                        |           ✅           |     ❌    |     ❌    |        ❌       |          ❌         |        ❌       |
| Assign roles                        |           ✅           |     ❌    |     ❌    |        ❌       |          ❌         |        ❌       |
| Manage departments                  |           ✅           |     ❌    |     ❌    |        ❌       |          ❌         |        ❌       |
| Manage programs                     |           ✅           |     ❌    |     ❌    |        ❌       |          ❌         |        ❌       |
| Manage academic years               |           ✅           |     ❌    |     ❌    |        ❌       |          ❌         |        ❌       |
| Manage semesters                    |           ✅           |     ❌    |     ❌    |        ❌       |          ❌         |        ❌       |
| Manage subjects                     |           ✅           |     ❌    |     ❌    |        ❌       |          ❌         |        ❌       |
| Manage subject offerings            |           ✅           |     ❌    |     ❌    |        ❌       |          ❌         |        ❌       |
| Manage students                     |           ✅           |     ❌    |     ❌    |        ❌       |          ❌         |        ❌       |
| Manage alumni                       |           ✅           |     ❌    |     ❌    |        ❌       |          ❌         |        ❌       |
| Manage facilities                   |           ✅           |     ❌    |     ❌    |        ❌       |          ❌         |        ❌       |
| Create feedback forms               |           ✅           |     ❌    |     ❌    |        ❌       |          ❌         |        ❌       |
| Configure questions                 |           ✅           |     ❌    |     ❌    |        ❌       |          ❌         |        ❌       |
| Configure options/scales            |           ✅           |     ❌    |     ❌    |        ❌       |          ❌         |        ❌       |
| Configure weights                   |           ✅           |     ❌    |     ❌    |        ❌       |          ❌         |        ❌       |
| Configure scoring                   |           ✅*          |     ❌    |     ❌    |        ❌       |          ❌         |        ❌       |
| Create feedback cycles              |           ✅           |     ❌    |     ❌    |        ❌       |          ❌         |        ❌       |
| Activate/close feedback             |           ✅           |     ❌    |     ❌    |        ❌       |          ❌         |        ❌       |
| View eligible forms                 |          ❌**          |     ✅    |     ✅    |        ❌       |          ❌         |        ❌       |
| Submit feedback                     |           ❌           |     ✅    |     ✅    |        ❌       |          ❌         |        ❌       |
| View own submission status          |          ❌**          |     ✅    |     ✅    |        ❌       |          ❌         |        ❌       |
| View all submissions                |           ✅           |     ❌    |     ❌    |        ❌       |          ❌         |        ❌       |
| View subject feedback               |           ✅           |     ❌    |     ❌    |      ✅***      |          ❌         |        ✅       |
| View facility feedback              |           ✅           |     ❌    |     ❌    |  ❌/limited***  |        ✅***        |        ✅       |
| View program feedback               |           ✅           |     ❌    |     ❌    |  ❌/limited***  |          ❌         |        ✅       |
| View alumni analysis                |           ✅           |     ❌    |     ❌    |        ❌       |          ❌         |        ✅       |
| View dashboards                     |           ✅           |     ❌    |     ❌    |      ✅***      |        ✅***        |        ✅       |
| Generate PDF reports                |           ✅           |     ❌    |     ❌    |      ✅***      |        ✅***        |        ✅       |
| Historical data import              |           ✅           |     ❌    |     ❌    |        ❌       |          ❌         |        ❌       |
| Modify feedback responses           | Admin-controlled only |     ❌    |     ❌    |        ❌       |          ❌         |        ❌       |
| Delete feedback responses           | Admin-controlled only |     ❌    |     ❌    |        ❌       |          ❌         |        ❌       |
| View individual respondent identity |       Controlled      | Own only | Own only |        ❌       |          ❌         |        ❌       |
| View system/audit information       |           ✅           |     ❌    |     ❌    |        ❌       |          ❌         |        ❌       |

* Only according to the **approved college scoring rules**.

** Admin doesn't need to submit feedback as part of the normal workflow.

*** **Scope-restricted**. This is important.

---

# 9. The most important security principle

Don't implement permissions like:

```php
if ($role == 'teacher') {
    show_dashboard();
}
```

and then let the teacher see everything.

Instead:

```text
ROLE
  ↓
PERMISSION
  ↓
DATA SCOPE
```

For example:

### Teaching Staff

```text
Teaching Staff
      ↓
VIEW_SUBJECT_ANALYTICS
      ↓
Only assigned subject offerings
```

### Non-Teaching Staff

```text
Non-Teaching Staff
      ↓
VIEW_FACILITY_ANALYTICS
      ↓
Only authorized facilities/services
```

### IQAC

```text
Reporting/IQAC
      ↓
VIEW_ANALYTICS
VIEW_REPORTS
      ↓
Institution-level aggregated data
```

### Admin

```text
Admin
      ↓
Full management permissions
      ↓
All authorized system data
```

This gives us a much more maintainable system than creating six completely separate dashboards.

---

# 10. One thing we should NOT build yet

We should **not start coding all six dashboards now**.

The roles are now defined, but two authorization relationships still need to be designed later:

```text
Teaching Staff → Which subjects/classes can they see?
Non-Teaching Staff → Which facilities/services can they see?
```

Those are **data-scope rules**, not basic roles.

The DDS already emphasizes role-based access and role-boundary testing, while its original core role set only covered Admin/Student/Alumni. 

### Phase 1.3 status

**✅ Role and permission baseline finalized**

Our six provisional roles are:

> **Admin → Student → Alumni → Teaching Staff → Non-Teaching Staff → Reporting/IQAC**

with **RBAC + data-scope restrictions**.

Next, we should move to **Phase 1.4: define the four feedback types completely** — for each one we'll lock down **who fills it, what it is about, when it is available, what context is required, and what result/analysis it produces**. That will directly determine our final database and eligibility logic.


===
Yes bro — **for the actual college deployment, I would consider the privilege model finalized only after adding a few operational/admin privileges that are easy to overlook.**

The 4 roles themselves are finalized. The **Root Admin privilege set** should cover:

### Final Root Admin privilege set

1. **User Management**

   * Root Admins
   * Department Incharges
   * Students
   * Alumni
   * Activate/deactivate accounts
   * Manage department assignment where applicable
   * Credential/password reset mechanisms
   * View/search/filter users

2. **Academic Management**

   * Academic years
   * Departments
   * Sections
   * Courses
   * Course offerings
   * Semester-related configuration already supported by the schema

3. **Feedback Form Management**

   * Feedback types
   * Forms
   * Questions
   * Question ordering
   * Required/optional configuration
   * Rating scales/options
   * Form activation/versioning

4. **Feedback Cycle Management**

   * Create/configure cycles
   * Open/close cycles
   * Activate/deactivate cycles
   * Associate forms with cycles

5. **Scoring Management**

   * Scoring schemes
   * Rating-to-score mappings
   * Result calculation configuration

6. **Facility Management**

   * Create/edit facilities
   * Activate/deactivate facilities
   * Facility-feedback configuration

7. **Submission Management / Monitoring**

   * View all submissions
   * Search/filter submissions
   * View submission details
   * Monitor participation
   * College-wide visibility

8. **Reports & Analytics**

   * College-wide reports
   * Department-wise reports
   * Course-wise analysis
   * Facility analysis
   * Program analysis
   * Alumni analysis
   * Historical/current analysis

9. **Historical Data / Imports**

   * Manage import batches
   * Validate imports
   * View imported historical data
   * Maintain historical/current distinction

10. **System Administration**

* View system/configuration status
* Manage account status
* Manage administrative access
* Access appropriate audit/history information if the system provides it

11. **College-wide Scope**

* Root Admin can operate across **every department**.
* Department Incharge is restricted to **their assigned department**.

---

### And there are important restrictions

Root Admin **must not** be able to:

* Modify submitted feedback responses
* Submit feedback pretending to be a student/alumni
* Bypass feedback eligibility
* Circumvent duplicate-submission rules
* Alter historical responses to manipulate reports
* Destructively modify published forms that already have responses
* Bypass authentication/authorization/security controls

These aren't "missing privileges"; they're **security/business-rule boundaries**.

### One thing I would NOT add

I would **not** give Root Admin random technical privileges such as:

* Direct database administration
* PHP/file-system administration
* Server/XAMPP control
* Changing application source code from the website
* Arbitrary SQL execution

Those belong to the **deployment/developer/server administrator**, not the CampusFeed Root Admin.

### So the final hierarchy is

```text
                    CAMPUSFEED
                        │
              ┌─────────┴─────────┐
              │                   │
          ROOT ADMIN       DEPARTMENT INCHARGE
       College-wide            Own department
              │                   │
       ┌──────┴──────┐       Department data
       │             │
   Students       Alumni
       │             │
       └──────┬──────┘
              │
        Feedback System
```

**Bottom line:** I wouldn't add another functional role. The **4-role model is sufficient for a real college deployment**, and the Root Admin privileges above are comprehensive enough for the application's administrative responsibilities.

The next important thing isn't adding more privileges — it's making sure **every privilege is actually enforced in PHP**, especially department scoping, user management, published-form protection, submission protection, and audit/security controls.
