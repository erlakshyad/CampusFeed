Yep. **Next is Phase 1.4 — Define the four feedback types completely.**

We already have the actual college forms, so here we should **use the real SFB1–SFB4 forms as the source**, not invent a generic feedback structure.

## Phase 1.4 — Feedback Types

CampusFeed will handle exactly these **four feedback types**:

| Code     | Feedback Type               | Filled by | Main context                              |
| -------- | --------------------------- | --------- | ----------------------------------------- |
| **SFB1** | Alumni Feedback             | Alumni    | Program + graduation/cohort information   |
| **SFB2** | Course Outcome Feedback     | Student   | Subject/course + academic year + semester |
| **SFB3** | Institute Facility Feedback | Student   | Institute/facility-related services       |
| **SFB4** | Program Feedback            | Student   | Academic program                          |

These four forms are the actual forms supplied for CampusFeed, so we should treat them as the baseline rather than creating additional feedback categories.

---

## 1. SFB1 — Alumni Feedback

### Who fills it?

**Alumni**

### What is it about?

The alumni's experience with the institution/program and suggestions for improvement.

### Information/context

The actual form contains profile/context information such as:

* Program
* Alumni name
* Present qualification
* Present position
* Area of expertise
* Address
* Email
* Contact number

Then it contains rating questions and an overall suggestion field.

### Response types

* Rating questions
* Free-text suggestion

The rating scale used is:

**Excellent → Good → Satisfactory → Average → Needs Improvement**

### Frequency

**Not yet formally confirmed from the form.**

We should not assume annual/semester frequency until the college confirms it.

### Analysis

CampusFeed should eventually support:

```text
Alumni Feedback
      ↓
Program
      ↓
Graduation year/cohort
      ↓
Aggregated results
```

Possible outputs:

* Overall alumni feedback
* Program-wise analysis
* Graduation-year/cohort analysis
* Question-wise results
* Suggestions/comments

---

# 2. SFB2 — Course Outcome Feedback

This one is especially important because it has the strongest academic context.

### Who fills it?

**Student**

### What is it about?

Feedback regarding a particular **course/subject**.

### Required context

The actual form contains:

* Academic Year
* Odd/Even
* Semester
* Course Code
* Course Name

It also states that the feedback is implemented **every semester**.

Therefore, for CampusFeed we should model SFB2 around:

```text
Academic Year
      +
Odd/Even
      +
Semester
      +
Subject/Course
```

rather than treating it as generic student feedback.

### Response types

* Rating questions
* Suggestion/free-text question

### Analysis

The primary analysis should be:

```text
Course Outcome Feedback
          ↓
Subject
          ↓
Semester / Academic Year
          ↓
Aggregated result
```

Possible outputs:

* Subject-wise score
* Question-wise analysis
* Semester-wise analysis
* Academic-year analysis
* Student participation
* Suggestions

### CO-level issue

Whether each question must be mapped to **CO1, CO2, CO3...** is still a separate requirement to confirm.

For now:

> **Subject-level feedback is required; individual CO-level tracking remains provisional.**

This is consistent with the DDS, which listed CO-level tracking as an open question. 

---

# 3. SFB3 — Institute Facility Feedback

### Who fills it?

**Student**

### What is it about?

The institute's facilities/services.

Important correction from our earlier analysis:

**SFB3 is NOT a separate form for each facility.**

It is **one Institute Facility Feedback form containing multiple facility/institute-related parameters**.

Therefore, we should **not** design the system as:

```text
Facility Feedback
   ↓
Select one facility
   ↓
Answer questions
```

Instead:

```text
Institute Facility Feedback
          ↓
Multiple facility/service questions
          ↓
Student rates each parameter
```

### Examples of areas covered

The actual form includes areas such as:

* Library
* Sports ground
* Office staff
* Canteen
* Cooperative store
* Internet
* Wi-Fi
* Website
* Classroom infrastructure
* Girls' common room
* Drinking water
* Washrooms
* Greenery
* Cleanliness
* Hostel
* Parking
* Security

### Response types

* Rating questions
* Overall suggestion/free-text question

### Analysis

The system should be able to calculate results **question/parameter-wise**.

For example:

```text
Institute Facility
       ↓
Library infrastructure → Result
Library books/journals → Result
Internet               → Result
Wi-Fi                  → Result
Canteen                → Result
...
```

This is why our current database design allowing a `facility_id` to **tag individual SFB3 questions** is more appropriate than forcing one facility to be the form's context.

### Frequency

**Not confirmed from the actual form.**

Do not hard-code annual/semester frequency yet.

---

# 4. SFB4 — Program Feedback

### Who fills it?

**Student**

### What is it about?

The student's overall experience with their academic program.

### Main context

**Program**

For example:

```text
Computer Engineering
Information Technology
...
```

### Response types

* Rating questions
* Suggestion/free-text question

### Areas covered

The actual form includes aspects such as:

* Lecture quality
* Course content
* Faculty support
* Career preparation
* Communication
* Curriculum
* Laboratory facilities
* Life-skills programs
* Overall program expectations

### Analysis

```text
Program Feedback
       ↓
Program
       ↓
Academic Year
       ↓
Aggregated results
```

Possible outputs:

* Program-level score
* Question-wise results
* Academic-year results
* Participation
* Suggestions

---

# 5. Final Feedback Model

So our system's feedback structure becomes:

```text
                         CAMPUSFEED
                             │
             ┌───────────────┼───────────────┐
             │               │               │
          STUDENT          ALUMNI          ADMIN
             │               │
       ┌─────┼─────┐         │
       │     │     │         │
      SFB2  SFB3  SFB4      SFB1
       │     │     │         │
    Course Facility Program Alumni
```

And for analysis:

```text
SFB1 → Alumni → Program / Graduation Cohort
SFB2 → Student → Subject / Semester / Academic Year
SFB3 → Student → Institute Facility Parameters
SFB4 → Student → Program / Academic Year
```

---

# 6. What is now fixed vs still open?

### ✅ Fixed

* Exactly **4 feedback types**
* SFB1 = Alumni
* SFB2 = Course Outcome
* SFB3 = Institute Facility
* SFB4 = Program
* Student submits SFB2/SFB3/SFB4
* Alumni submits SFB1
* Rating + free-text responses are supported
* Standard 5-point rating structure is supported
* SFB2 is semester-based
* SFB2 requires subject/course context
* SFB4 is program-level
* SFB3 is institute-level with multiple facility/service parameters

### 🟡 Still needs confirmation

1. Exact submission frequency for SFB1
2. Exact submission frequency for SFB3
3. Exact submission frequency for SFB4
4. Whether SFB2 requires **CO1/CO2/etc. mapping**
5. Exact scoring formula for each feedback type
6. Whether teachers should see only assigned-subject results
7. Which facilities/services each non-teaching staff member can see
8. Exact access scope for IQAC/reporting

The DDS itself identifies several of these as open questions rather than confirmed requirements. 

### Phase 1.4 status

**✅ Feedback types defined.**

The next part is **Phase 1.5 — Define the major system functions/modules**.

That's where we'll turn these requirements into the actual CampusFeed components: **Authentication, User Management, Master Data, Form Management, Feedback Submission, Scoring, Dashboard, Reports, Historical Import, etc.**

