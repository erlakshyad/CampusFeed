Phase 2
2.1 Architecture  
2.2 User Workflows 
2.3 Context Diagram
2.4 Use Case Diagram
2.5 DFD Level 0
2.6 DFD Level 1
2.7 ER Diagram
2.8 Final Database Schema

Phase 3
3.1 Database connection       
3.2 Application config        
3.3 Helper functions          
3.4 Session foundation        
3.5 Authentication            
3.6 Common layout             
3.7 CSRF                      
3.8 Validation/error handling 
3.9 Foundation testing        
3.10 Cleanup                  

## 2.1 Overall architecture

So our final architecture is:
```text
┌─────────────────────────────────────────────┐
│                 USERS                       │
│                                             │
│ Admin | Student | Alumni | Teaching Staff   │
│ Non-Teaching Staff | Reporting/IQAC         │
└─────────────────────┬───────────────────────┘
                      │
                      	          ▼
┌─────────────────────────────────────────────┐
│          PRESENTATION LAYER                 │
│       HTML + CSS + JS + Bootstrap 5         │
└─────────────────────┬───────────────────────┘
                      │
                                      ▼
┌─────────────────────────────────────────────┐
│       APPLICATION / BUSINESS LOGIC          │
│                  PHP 8.x                    │
│                                             │
│ Auth | Feedback | Eligibility | Scoring     │
│ Cycles | Users | Analytics | Reports        │
└─────────────────────┬───────────────────────┘
                      │
                                      ▼
┌─────────────────────────────────────────────┐
│            DATA ACCESS LAYER                │
│                    PDO                      │
└─────────────────────┬───────────────────────┘
                      │
                                       ▼
┌─────────────────────────────────────────────┐
│                  MySQL                      │
│             CampusFeed Database             │
└─────────────────────────────────────────────┘
          │                         │
                 ▼                                            ▼
     Chart.js                    Dompdf
    Analytics                    Reports 
```

Yes. Let's do **2.1, 2.2 and 2.3 together**, but keep them connected so we don't create three diagrams/designs that contradict each other.

# Phase 2 — System Design

We are now moving from:

> **What CampusFeed must do**

to:

> **How CampusFeed will work.**

---

# 2.1 Final System Architecture

For CampusFeed, I recommend a **layered monolithic web architecture**.

That sounds complicated, but the idea is simple:

# 2.2 Complete User Workflows

Now let's define what each major user actually does.

The key is that we don't design every tiny button yet. We're defining the **business flow**.

---

## A. Student Workflow

```text
Student
   ↓
Login
   ↓
Student Dashboard
   ↓
System checks eligible feedback
   ↓
Pending Feedback displayed
   ↓
Student selects feedback
   ↓
System loads correct form/context
   ↓
Student answers questions
   ↓
Submit
   ↓
Server validates
   │
   ├── Invalid → Show errors
   │
   └── Valid
          ↓
     Save submission
          ↓
     Save responses
          ↓
     Confirmation
          ↓
     Status = Completed
```

For SFB2:

```text
Student
  ↓
Eligible Subject
  ↓
Course Outcome Feedback
  ↓
Questions
  ↓
Submit
```

For SFB3:

```text
Student
  ↓
Institute Facility Feedback
  ↓
Facility/service questions
  ↓
Submit
```

For SFB4:

```text
Student
  ↓
Program Feedback
  ↓
Program-related questions
  ↓
Submit
```

---

# B. Alumni Workflow

```text
Alumni
   ↓
Login
   ↓
Alumni Dashboard
   ↓
Available Alumni Feedback
   ↓
SFB1
   ↓
Alumni profile/context
   ↓
Rating questions
   ↓
Suggestion
   ↓
Submit
   ↓
Validation
   ↓
Save
   ↓
Confirmation
```

---

# C. Admin Workflow

Admin is much broader:

```text
Admin Login
     ↓
Admin Dashboard
     ↓
┌────┴─────────────────────────────┐
│                                  │
▼                                  ▼
Master Data                   Feedback Setup (operational data)

MASTER & CONFIGURATION DATA
│
├── Institutional
│   ├── Departments
│   ├── Programs
│   ├── Academic Years
│   ├── Semesters / Terms
│   └── Classes / Divisions / Batches
│
├── Academic
│   ├── Subjects
│   ├── Subject Offerings
│   ├── Curriculum / Subject Structure
│   └── Course Outcomes [if required]
│
├── People
│   ├── Users
│   ├── Students
│   ├── Alumni
│   ├── Teaching Staff
│   └── Non-Teaching Staff
│
├── Assignments / Scope
│   ├── Student → Academic Context
│   ├── Student → Subject Offering
│   ├── Teaching Staff → Subject Offering
│   └── Non-Teaching Staff → Facility / Service
│
├── Facilities
│   └── Facilities / Services
│
└── Feedback Configuration
    ├── Feedback Forms
    ├── Questions
    ├── Rating Scales
    ├── Rating Options
    └── Scoring Schemes
    
OPERATIONAL DATA
│
├── Feedback Cycles
├── Form Activations
├── Submissions
├── Responses
├── Calculated Results / Analytics data
└── Import Batches

```

Then:

```text
Create / Configure
       ↓
Activate Feedback
       ↓
Users Submit
       ↓
Monitor
       ↓
Analytics
       ↓
Reports
```

---

# D. Teaching Staff Workflow

Provisionally:

```text
Teaching Staff Login
        ↓
Staff Dashboard
        ↓
Assigned Subjects
        ↓
Select Subject
        ↓
Course Outcome Analytics
        ↓
Question-wise / aggregated results
        ↓
View authorized reports
```

Important:

They **do not see individual students' answers/identities by default**.

We're designing this as aggregated feedback analysis.

---

# E. Non-Teaching Staff Workflow

Provisionally:

```text
Non-Teaching Staff Login
        ↓
Staff Dashboard
        ↓
Authorized Facility/Service Data
        ↓
Institute Facility Analytics
        ↓
Charts / Reports
```

Exact scope is still one of our open questions.

---

# F. Reporting / IQAC Workflow

```text
Reporting/IQAC Login
        ↓
Reporting Dashboard
        ↓
Select authorized filters
        ↓
View aggregated analytics
        ↓
Generate report
        ↓
PDF
```

Read-only.

---

# G. Historical Data Import Workflow

This isn't a normal user feedback workflow.

```text
Admin
 ↓
Historical Import
 ↓
Upload Excel / Import File
 ↓
Validate
 ↓
Show Errors
 ↓
Map Fields
 ↓
Confirm Import
 ↓
Import Records
 ↓
Create Import Batch
 ↓
Import Complete
```

This will be implemented much later.

---

# 2.3 System Context Diagram

Now we're ready for the **first actual system diagram**.

The Context Diagram should show **CampusFeed as one system** and the external actors interacting with it.

It should **not show database tables, PHP, MySQL, individual internal modules, etc.**

## Our Context Diagram

```text
                    ┌─────────────────┐
                    │     ADMIN       │
                    └────────┬────────┘
                             │
              Manage / Configure / Reports
                             │
                             ▼
┌─────────────────┐    ┌──────────────────────┐    ┌─────────────────┐
│    STUDENT      │───▶│                      │◀───│     ALUMNI      │
│                 │    │     CAMPUSFEED       │    │                 │
│ Submit Feedback │◀───│                      │───▶│ Submit Feedback │
└─────────────────┘    │ Feedback Management  │    └─────────────────┘
                       │ & Analysis System    │
┌─────────────────┐    │                      │    ┌─────────────────┐
│ TEACHING STAFF  │───▶│                      │◀───│ NON-TEACHING    │
│                 │◀───│                      │───▶│ STAFF           │
│ View Analytics  │    └──────────┬───────────┘    │ View Analytics  │
└─────────────────┘               │                └─────────────────┘
                                  │
                                  ▼
                         ┌─────────────────┐
                         │ REPORTING /     │
                         │ IQAC            │
                         │                 │
                         │ Analytics /     │
                         │ Reports         │
                         └─────────────────┘
```

But for the **actual DDS/report**, I'd make the diagram cleaner:

```text
                         ┌─────────────┐
                         │    Admin    │
                         └──────┬──────┘
                                │
                                │ Manage system,
                                │ forms & reports
                                ▼
┌────────────┐          ┌───────────────────────┐          ┌────────────┐
│  Student   │─────────▶│                       │◀─────────│   Alumni   │
└────────────┘ Feedback │                       │ Feedback └────────────┘
                        │      CAMPUSFEED       │
┌────────────┐ Analytics│                       │Analytics ┌────────────┐
│ Teaching   │◀─────────│ Feedback Management   │─────────▶│Non-Teaching│
│   Staff    │          │ & Analysis System     │          │   Staff    │
└────────────┘          │                       │          └────────────┘
                        └───────────┬───────────┘
                                    │
                                    │ Analytics /
                                    │ Reports
                                    ▼
                             ┌──────────────┐
                             │ Reporting /  │
                             │    IQAC      │
                             └──────────────┘
```

### What flows through the context diagram?

We don't need to put every field.

Broadly:

**Into CampusFeed:**

* Login/authentication information
* Master-data configuration
* Feedback responses
* Report/filter requests
* Historical data imports

**Out of CampusFeed:**

* Feedback forms
* Submission confirmations/status
* Dashboards/analytics
* Reports
* Administrative information

---



## 2.5 DFD Level 0 structure

Conceptually:
```
                         ┌────────────┐
                         │   Admin    │
                         └─────┬──────┘
                               │
                               ▼
                     ┌────────────────────┐
                     │ P1 User & Access   │
                     │    Management      │
                     └─────────┬──────────┘
                               │
                               ▼
                     ┌────────────────────┐
                     │ P2 Master Data     │
                     │    Management      │
                     └─────────┬──────────┘
                               │
                               ▼
                     ┌────────────────────┐
                     │ P3 Feedback        │
                     │ Configuration &    │
                     │ Cycle Management   │
                     └─────────┬──────────┘
                               │
          ┌────────────────────┼─────────────────────┐
          │                    │                     │
          ▼                    ▼                     ▼
     ┌──────────┐        ┌──────────┐         ┌──────────┐
     │ Student  │        │  Alumni  │         │  Staff   │
     └────┬─────┘        └────┬─────┘         └────┬─────┘
          │                   │                     │
          └───────────────────┼─────────────────────┘
                              ▼
                    ┌────────────────────┐
                    │ P4 Feedback        │
                    │ Submission         │
                    │ Management         │
                    └─────────┬──────────┘
                              │
                              ▼
                    ┌────────────────────┐
                    │ P5 Scoring &       │
                    │ Analytics          │
                    └─────────┬──────────┘
                              │
                    ┌─────────┴─────────┐
                    ▼                   ▼
              ┌──────────┐       ┌──────────────┐
              │ Reports  │       │ IQAC / Staff │
              └──────────┘       │  Analytics   │
                                 └──────────────┘
```
That's only conceptual. We should not use this exact arrangement as the final DFD drawing.

## 2.6 DFD Level 1 — complete logical flow
```
                  USER
                   │
                   ▼
        ┌─────────────────────┐
        │ P4.1 Identify User  │
        └──────────┬──────────┘
                   │
                   ▼
        ┌─────────────────────┐
        │ P4.2 Determine      │
        │ Feedback Eligibility│
        └──────────┬──────────┘
                   │
                   ▼
        ┌─────────────────────┐
        │ P4.3 Load Feedback  │
        │ Form & Questions    │
        └──────────┬──────────┘
                   │
                   ▼
               User fills
                feedback
                   │
                   ▼
        ┌─────────────────────┐
        │ P4.4 Validate       │
        │ Submission          │
        └──────────┬──────────┘
                   │
             ┌─────┴─────┐
             │           │
          Invalid       Valid
             │           │
             ▼           ▼
       Error Message ┌──────────────────┐
                     │ P4.5 Store       │
                     │ Submission &     │
                     │ Responses       │
                     └────────┬─────────┘
                              │
                              ▼
                     ┌──────────────────┐
                     │ P4.6 Confirmation │
                     │ & Status Update  │
                     └──────────────────┘
 ```       
        
        


## Entity Relationship Diagram

![ERD stored in local pc](/opt/lampp/htdocs/CampusFeed/documentation/ERD.png)

## SQL Code

```sql

-- ============================================================
-- CAMPUSFEED DATABASE
-- College Feedback Management System
-- MySQL 8.x
-- ============================================================

CREATE DATABASE IF NOT EXISTS campusfeed
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE campusfeed;

SET FOREIGN_KEY_CHECKS = 0;


-- ============================================================
-- 1. ACADEMIC YEARS
-- ============================================================

DROP TABLE IF EXISTS FEEDBACK_RESPONSES;
DROP TABLE IF EXISTS FEEDBACK_SUBMISSIONS;
DROP TABLE IF EXISTS FEEDBACK_FORM_ACTIVATIONS;
DROP TABLE IF EXISTS FEEDBACK_CYCLES;
DROP TABLE IF EXISTS FEEDBACK_QUESTIONS;
DROP TABLE IF EXISTS FEEDBACK_FORMS;
DROP TABLE IF EXISTS SCORING_SCHEME_OPTION_VALUES;
DROP TABLE IF EXISTS SCORING_SCHEMES;
DROP TABLE IF EXISTS RATING_SCALE_OPTIONS;
DROP TABLE IF EXISTS RATING_SCALES;
DROP TABLE IF EXISTS IMPORT_BATCHES;
DROP TABLE IF EXISTS NON_TEACHING_STAFF_FACILITY_SCOPE;
DROP TABLE IF EXISTS FACILITIES;
DROP TABLE IF EXISTS FACULTY_COURSE_OFFERINGS;
DROP TABLE IF EXISTS STUDENT_COURSE_ENROLLMENTS;
DROP TABLE IF EXISTS COURSE_OFFERINGS;
DROP TABLE IF EXISTS FACULTY;
DROP TABLE IF EXISTS NON_TEACHING_STAFF;
DROP TABLE IF EXISTS ALUMNI;
DROP TABLE IF EXISTS STUDENTS;
DROP TABLE IF EXISTS COURSES;
DROP TABLE IF EXISTS SECTIONS;
DROP TABLE IF EXISTS DEPARTMENTS;
DROP TABLE IF EXISTS SEMESTERS;
DROP TABLE IF EXISTS ACADEMIC_YEARS;
DROP TABLE IF EXISTS USERS;


-- ============================================================
-- 2. USERS
-- ============================================================

CREATE TABLE USERS (
    user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    email VARCHAR(255) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,

    role VARCHAR(30) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'active',

    last_login_at DATETIME NULL,

    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT uq_users_email
        UNIQUE (email),

    CONSTRAINT chk_users_role
        CHECK (
            role IN (
                'admin',
                'student',
                'alumni',
                'faculty',
                'non_teaching_staff',
                'iqac'
            )
        ),

    CONSTRAINT chk_users_status
        CHECK (
            status IN (
                'active',
                'inactive',
                'suspended'
            )
        )
) ENGINE=InnoDB;


-- ============================================================
-- 3. ACADEMIC YEARS
-- ============================================================

CREATE TABLE ACADEMIC_YEARS (
    academic_year_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    label VARCHAR(20) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,

    CONSTRAINT uq_academic_year_label
        UNIQUE (label),

    CONSTRAINT chk_academic_year_dates
        CHECK (end_date > start_date)
) ENGINE=InnoDB;


-- ============================================================
-- 4. SEMESTERS
-- ============================================================

CREATE TABLE SEMESTERS (
    semester_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    academic_year_id INT UNSIGNED NOT NULL,
    semester_number TINYINT UNSIGNED NOT NULL,
    name VARCHAR(50) NOT NULL,

    start_date DATE NULL,
    end_date DATE NULL,

    CONSTRAINT fk_semesters_academic_year
        FOREIGN KEY (academic_year_id)
        REFERENCES ACADEMIC_YEARS(academic_year_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT uq_semester_year_number
        UNIQUE (academic_year_id, semester_number),

    CONSTRAINT chk_semester_number
        CHECK (semester_number BETWEEN 1 AND 6),

    CONSTRAINT chk_semester_dates
        CHECK (
            start_date IS NULL
            OR end_date IS NULL
            OR end_date > start_date
        )
) ENGINE=InnoDB;


-- ============================================================
-- 5. DEPARTMENTS
-- ============================================================

CREATE TABLE DEPARTMENTS (
    department_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    department_code VARCHAR(30) NOT NULL,
    department_name VARCHAR(150) NOT NULL,

    is_active BOOLEAN NOT NULL DEFAULT TRUE,

    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT uq_department_code
        UNIQUE (department_code),

    CONSTRAINT uq_department_name
        UNIQUE (department_name)
) ENGINE=InnoDB;


-- ============================================================
-- 6. SECTIONS
-- ============================================================

CREATE TABLE SECTIONS (
    section_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    department_id INT UNSIGNED NOT NULL,
    section_code VARCHAR(20) NOT NULL,

    is_active BOOLEAN NOT NULL DEFAULT TRUE,

    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_sections_department
        FOREIGN KEY (department_id)
        REFERENCES DEPARTMENTS(department_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT uq_section_department
        UNIQUE (department_id, section_code)
) ENGINE=InnoDB;


-- ============================================================
-- 7. COURSES
-- ============================================================

CREATE TABLE COURSES (
    course_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    course_code VARCHAR(30) NOT NULL,
    course_name VARCHAR(200) NOT NULL,

    department_id INT UNSIGNED NOT NULL,

    is_active BOOLEAN NOT NULL DEFAULT TRUE,

    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT uq_course_code
        UNIQUE (course_code),

    CONSTRAINT fk_courses_department
        FOREIGN KEY (department_id)
        REFERENCES DEPARTMENTS(department_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;


-- ============================================================
-- 8. COURSE OFFERINGS
-- ============================================================

CREATE TABLE COURSE_OFFERINGS (
    course_offering_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    course_id INT UNSIGNED NOT NULL,
    semester_id INT UNSIGNED NOT NULL,
    section_id INT UNSIGNED NOT NULL,

    is_active BOOLEAN NOT NULL DEFAULT TRUE,

    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_course_offerings_course
        FOREIGN KEY (course_id)
        REFERENCES COURSES(course_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_course_offerings_semester
        FOREIGN KEY (semester_id)
        REFERENCES SEMESTERS(semester_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_course_offerings_section
        FOREIGN KEY (section_id)
        REFERENCES SECTIONS(section_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT uq_course_offering
        UNIQUE (
            course_id,
            semester_id,
            section_id
        ),

    INDEX idx_course_offerings_semester (semester_id),
    INDEX idx_course_offerings_section (section_id)
) ENGINE=InnoDB;


-- ============================================================
-- 9. STUDENTS
-- ============================================================

CREATE TABLE STUDENTS (
    student_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    user_id INT UNSIGNED NULL,

    enrollment_no VARCHAR(30) NOT NULL,
    full_name VARCHAR(150) NOT NULL,

    section_id INT UNSIGNED NOT NULL,
    admission_academic_year_id INT UNSIGNED NOT NULL,

    status VARCHAR(20) NOT NULL DEFAULT 'active',

    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT uq_student_user
        UNIQUE (user_id),

    CONSTRAINT uq_student_enrollment
        UNIQUE (enrollment_no),

    CONSTRAINT fk_students_user
        FOREIGN KEY (user_id)
        REFERENCES USERS(user_id)
        ON UPDATE CASCADE
        ON DELETE SET NULL,

    CONSTRAINT fk_students_section
        FOREIGN KEY (section_id)
        REFERENCES SECTIONS(section_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_students_admission_year
        FOREIGN KEY (admission_academic_year_id)
        REFERENCES ACADEMIC_YEARS(academic_year_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT chk_student_status
        CHECK (
            status IN (
                'active',
                'inactive',
                'graduated',
                'left'
            )
        ),

    INDEX idx_students_section (section_id),
    INDEX idx_students_admission_year (admission_academic_year_id)
) ENGINE=InnoDB;


-- ============================================================
-- 10. ALUMNI
-- ============================================================

CREATE TABLE ALUMNI (
    alumni_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    user_id INT UNSIGNED NULL,

    alumni_code VARCHAR(30) NOT NULL,
    department_id INT UNSIGNED NOT NULL,

    full_name VARCHAR(150) NOT NULL,

    passing_year YEAR NOT NULL,

    present_qualification VARCHAR(200) NULL,
    present_position VARCHAR(200) NULL,
    area_of_expertise VARCHAR(200) NULL,

    address TEXT NULL,

    contact_email VARCHAR(255) NULL,
    contact_number VARCHAR(30) NULL,

    status VARCHAR(20) NOT NULL DEFAULT 'active',

    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT uq_alumni_user
        UNIQUE (user_id),

    CONSTRAINT uq_alumni_code
        UNIQUE (alumni_code),

    CONSTRAINT fk_alumni_user
        FOREIGN KEY (user_id)
        REFERENCES USERS(user_id)
        ON UPDATE CASCADE
        ON DELETE SET NULL,

    CONSTRAINT fk_alumni_department
        FOREIGN KEY (department_id)
        REFERENCES DEPARTMENTS(department_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT chk_alumni_status
        CHECK (
            status IN (
                'active',
                'inactive'
            )
        ),

    INDEX idx_alumni_department (department_id),
    INDEX idx_alumni_passing_year (passing_year)
) ENGINE=InnoDB;


-- ============================================================
-- 11. FACULTY
-- ============================================================

CREATE TABLE FACULTY (
    faculty_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    user_id INT UNSIGNED NULL,
    department_id INT UNSIGNED NOT NULL,

    employee_code VARCHAR(50) NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    designation VARCHAR(150) NULL,

    is_active BOOLEAN NOT NULL DEFAULT TRUE,

    CONSTRAINT uq_faculty_user
        UNIQUE (user_id),

    CONSTRAINT uq_faculty_employee_code
        UNIQUE (employee_code),

    CONSTRAINT fk_faculty_user
        FOREIGN KEY (user_id)
        REFERENCES USERS(user_id)
        ON UPDATE CASCADE
        ON DELETE SET NULL,

    CONSTRAINT fk_faculty_department
        FOREIGN KEY (department_id)
        REFERENCES DEPARTMENTS(department_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    INDEX idx_faculty_department (department_id)
) ENGINE=InnoDB;


-- ============================================================
-- 12. NON-TEACHING STAFF
-- ============================================================

CREATE TABLE NON_TEACHING_STAFF (
    staff_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    user_id INT UNSIGNED NULL,
    department_id INT UNSIGNED NOT NULL,

    employee_code VARCHAR(50) NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    designation VARCHAR(150) NULL,

    is_active BOOLEAN NOT NULL DEFAULT TRUE,

    CONSTRAINT uq_nts_user
        UNIQUE (user_id),

    CONSTRAINT uq_nts_employee_code
        UNIQUE (employee_code),

    CONSTRAINT fk_nts_user
        FOREIGN KEY (user_id)
        REFERENCES USERS(user_id)
        ON UPDATE CASCADE
        ON DELETE SET NULL,

    CONSTRAINT fk_nts_department
        FOREIGN KEY (department_id)
        REFERENCES DEPARTMENTS(department_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    INDEX idx_nts_department (department_id)
) ENGINE=InnoDB;


-- ============================================================
-- 13. STUDENT COURSE ENROLLMENTS
-- ============================================================

CREATE TABLE STUDENT_COURSE_ENROLLMENTS (
    enrollment_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    student_id INT UNSIGNED NOT NULL,
    course_offering_id INT UNSIGNED NOT NULL,

    enrolled_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_student_enrollment_student
        FOREIGN KEY (student_id)
        REFERENCES STUDENTS(student_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_student_enrollment_offering
        FOREIGN KEY (course_offering_id)
        REFERENCES COURSE_OFFERINGS(course_offering_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT uq_student_course_offering
        UNIQUE (
            student_id,
            course_offering_id
        )
) ENGINE=InnoDB;


-- ============================================================
-- 14. FACULTY COURSE OFFERINGS
-- ============================================================

CREATE TABLE FACULTY_COURSE_OFFERINGS (
    assignment_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    faculty_id INT UNSIGNED NOT NULL,
    course_offering_id INT UNSIGNED NOT NULL,

    assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_faculty_assignment_faculty
        FOREIGN KEY (faculty_id)
        REFERENCES FACULTY(faculty_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_faculty_assignment_offering
        FOREIGN KEY (course_offering_id)
        REFERENCES COURSE_OFFERINGS(course_offering_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT uq_faculty_course_offering
        UNIQUE (
            faculty_id,
            course_offering_id
        )
) ENGINE=InnoDB;


-- ============================================================
-- 15. FACILITIES
-- ============================================================

CREATE TABLE FACILITIES (
    facility_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    facility_code VARCHAR(50) NOT NULL,
    facility_name VARCHAR(150) NOT NULL,

    is_active BOOLEAN NOT NULL DEFAULT TRUE,

    CONSTRAINT uq_facility_code
        UNIQUE (facility_code),

    CONSTRAINT uq_facility_name
        UNIQUE (facility_name)
) ENGINE=InnoDB;


-- ============================================================
-- 16. NON-TEACHING STAFF FACILITY SCOPE
-- ============================================================

CREATE TABLE NON_TEACHING_STAFF_FACILITY_SCOPE (
    scope_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    staff_id INT UNSIGNED NOT NULL,
    facility_id INT UNSIGNED NOT NULL,

    assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_nts_scope_staff
        FOREIGN KEY (staff_id)
        REFERENCES NON_TEACHING_STAFF(staff_id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT fk_nts_scope_facility
        FOREIGN KEY (facility_id)
        REFERENCES FACILITIES(facility_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT uq_nts_facility_scope
        UNIQUE (
            staff_id,
            facility_id
        )
) ENGINE=InnoDB;


-- ============================================================
-- 17. FEEDBACK TYPES
-- ============================================================

CREATE TABLE FEEDBACK_TYPES (
    feedback_type_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    code VARCHAR(50) NOT NULL,
    name VARCHAR(150) NOT NULL,
    description TEXT NULL,

    is_active BOOLEAN NOT NULL DEFAULT TRUE,

    CONSTRAINT uq_feedback_type_code
        UNIQUE (code),

    CONSTRAINT uq_feedback_type_name
        UNIQUE (name)
) ENGINE=InnoDB;


-- ============================================================
-- 18. RATING SCALES
-- ============================================================

CREATE TABLE RATING_SCALES (
    rating_scale_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    name VARCHAR(100) NOT NULL,
    description TEXT NULL,

    is_active BOOLEAN NOT NULL DEFAULT TRUE,

    CONSTRAINT uq_rating_scale_name
        UNIQUE (name)
) ENGINE=InnoDB;


-- ============================================================
-- 19. RATING SCALE OPTIONS
-- ============================================================

CREATE TABLE RATING_SCALE_OPTIONS (
    option_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    rating_scale_id INT UNSIGNED NOT NULL,

    option_label VARCHAR(100) NOT NULL,
    display_order INT UNSIGNED NOT NULL,

    is_active BOOLEAN NOT NULL DEFAULT TRUE,

    CONSTRAINT fk_rating_options_scale
        FOREIGN KEY (rating_scale_id)
        REFERENCES RATING_SCALES(rating_scale_id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT uq_rating_option_label
        UNIQUE (
            rating_scale_id,
            option_label
        ),

    CONSTRAINT uq_rating_option_order
        UNIQUE (
            rating_scale_id,
            display_order
        )
) ENGINE=InnoDB;


-- ============================================================
-- 20. SCORING SCHEMES
-- ============================================================

CREATE TABLE SCORING_SCHEMES (
    scoring_scheme_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    feedback_type_id INT UNSIGNED NOT NULL,

    version_number INT UNSIGNED NOT NULL,

    name VARCHAR(150) NOT NULL,
    description TEXT NULL,

    is_active BOOLEAN NOT NULL DEFAULT TRUE,

    effective_from DATE NULL,
    effective_to DATE NULL,

    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_scoring_scheme_type
        FOREIGN KEY (feedback_type_id)
        REFERENCES FEEDBACK_TYPES(feedback_type_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT uq_scoring_scheme_version
        UNIQUE (
            feedback_type_id,
            version_number
        ),

    CONSTRAINT chk_scoring_scheme_dates
        CHECK (
            effective_from IS NULL
            OR effective_to IS NULL
            OR effective_to >= effective_from
        )
) ENGINE=InnoDB;


-- ============================================================
-- 21. SCORING SCHEME OPTION VALUES
-- ============================================================

CREATE TABLE SCORING_SCHEME_OPTION_VALUES (
    scheme_option_value_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    scoring_scheme_id INT UNSIGNED NOT NULL,
    option_id INT UNSIGNED NOT NULL,

    point_value DECIMAL(10,2) NOT NULL,

    CONSTRAINT fk_scheme_option_scheme
        FOREIGN KEY (scoring_scheme_id)
        REFERENCES SCORING_SCHEMES(scoring_scheme_id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT fk_scheme_option_value
        FOREIGN KEY (option_id)
        REFERENCES RATING_SCALE_OPTIONS(option_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT uq_scheme_option
        UNIQUE (
            scoring_scheme_id,
            option_id
        )
) ENGINE=InnoDB;


-- ============================================================
-- 22. FEEDBACK FORMS
-- ============================================================

CREATE TABLE FEEDBACK_FORMS (
    feedback_form_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    feedback_type_id INT UNSIGNED NOT NULL,

    version_number INT UNSIGNED NOT NULL,

    title VARCHAR(200) NOT NULL,
    description TEXT NULL,

    scoring_scheme_id INT UNSIGNED NULL,

    created_by INT UNSIGNED NOT NULL,

    status VARCHAR(20) NOT NULL DEFAULT 'draft',

    effective_from DATE NULL,
    effective_to DATE NULL,

    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_feedback_form_type
        FOREIGN KEY (feedback_type_id)
        REFERENCES FEEDBACK_TYPES(feedback_type_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_feedback_form_scoring
        FOREIGN KEY (scoring_scheme_id)
        REFERENCES SCORING_SCHEMES(scoring_scheme_id)
        ON UPDATE CASCADE
        ON DELETE SET NULL,

    CONSTRAINT fk_feedback_form_creator
        FOREIGN KEY (created_by)
        REFERENCES USERS(user_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT uq_feedback_form_version
        UNIQUE (
            feedback_type_id,
            version_number
        ),

    CONSTRAINT chk_feedback_form_status
        CHECK (
            status IN (
                'draft',
                'published',
                'open',
                'closed',
                'archived'
            )
        ),

    CONSTRAINT chk_feedback_form_dates
        CHECK (
            effective_from IS NULL
            OR effective_to IS NULL
            OR effective_to >= effective_from
        )
) ENGINE=InnoDB;


-- ============================================================
-- 23. FEEDBACK QUESTIONS
-- ============================================================

CREATE TABLE FEEDBACK_QUESTIONS (
    question_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    feedback_form_id INT UNSIGNED NOT NULL,

    rating_scale_id INT UNSIGNED NULL,
    facility_id INT UNSIGNED NULL,

    display_order INT UNSIGNED NOT NULL,

    weight DECIMAL(10,4) NOT NULL DEFAULT 1.0000,

    question_type VARCHAR(30) NOT NULL,

    question_text TEXT NOT NULL,

    is_required BOOLEAN NOT NULL DEFAULT TRUE,

    status VARCHAR(20) NOT NULL DEFAULT 'active',

    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_feedback_question_form
        FOREIGN KEY (feedback_form_id)
        REFERENCES FEEDBACK_FORMS(feedback_form_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_feedback_question_scale
        FOREIGN KEY (rating_scale_id)
        REFERENCES RATING_SCALES(rating_scale_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_feedback_question_facility
        FOREIGN KEY (facility_id)
        REFERENCES FACILITIES(facility_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT uq_feedback_question_order
        UNIQUE (
            feedback_form_id,
            display_order
        ),

    CONSTRAINT chk_question_type
        CHECK (
            question_type IN (
                'rating',
                'text'
            )
        ),

    CONSTRAINT chk_question_weight
        CHECK (weight >= 0),

    CONSTRAINT chk_question_status
        CHECK (
            status IN (
                'active',
                'inactive'
            )
        )
) ENGINE=InnoDB;


-- ============================================================
-- 24. FEEDBACK CYCLES
-- ============================================================

CREATE TABLE FEEDBACK_CYCLES (
    feedback_cycle_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    semester_id INT UNSIGNED NOT NULL,

    cycle_type VARCHAR(50) NOT NULL,
    name VARCHAR(150) NOT NULL,

    status VARCHAR(20) NOT NULL DEFAULT 'draft',

    start_at DATETIME NOT NULL,
    end_at DATETIME NOT NULL,

    created_by INT UNSIGNED NOT NULL,

    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_feedback_cycle_semester
        FOREIGN KEY (semester_id)
        REFERENCES SEMESTERS(semester_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_feedback_cycle_creator
        FOREIGN KEY (created_by)
        REFERENCES USERS(user_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT chk_feedback_cycle_dates
        CHECK (end_at > start_at),

    CONSTRAINT chk_feedback_cycle_status
        CHECK (
            status IN (
                'draft',
                'scheduled',
                'open',
                'closed',
                'archived'
            )
        ),

    INDEX idx_feedback_cycles_semester (semester_id)
) ENGINE=InnoDB;


-- ============================================================
-- 25. FEEDBACK FORM ACTIVATIONS
-- ============================================================

CREATE TABLE FEEDBACK_FORM_ACTIVATIONS (
    activation_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    feedback_cycle_id INT UNSIGNED NOT NULL,
    feedback_form_id INT UNSIGNED NOT NULL,

    opens_at DATETIME NOT NULL,
    closes_at DATETIME NOT NULL,

    is_active BOOLEAN NOT NULL DEFAULT TRUE,

    CONSTRAINT fk_activation_cycle
        FOREIGN KEY (feedback_cycle_id)
        REFERENCES FEEDBACK_CYCLES(feedback_cycle_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_activation_form
        FOREIGN KEY (feedback_form_id)
        REFERENCES FEEDBACK_FORMS(feedback_form_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT uq_cycle_form_activation
        UNIQUE (
            feedback_cycle_id,
            feedback_form_id
        ),

    CONSTRAINT chk_activation_dates
        CHECK (closes_at > opens_at),

    INDEX idx_activation_cycle (feedback_cycle_id),
    INDEX idx_activation_form (feedback_form_id)
) ENGINE=InnoDB;


-- ============================================================
-- 26. IMPORT BATCHES
-- ============================================================

CREATE TABLE IMPORT_BATCHES (
    import_batch_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    feedback_type_id INT UNSIGNED NOT NULL,
    imported_by INT UNSIGNED NOT NULL,

    source_description TEXT NOT NULL,

    status VARCHAR(20) NOT NULL DEFAULT 'pending',

    row_count INT UNSIGNED NOT NULL DEFAULT 0,

    notes TEXT NULL,

    imported_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_import_batch_type
        FOREIGN KEY (feedback_type_id)
        REFERENCES FEEDBACK_TYPES(feedback_type_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_import_batch_user
        FOREIGN KEY (imported_by)
        REFERENCES USERS(user_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT chk_import_status
        CHECK (
            status IN (
                'pending',
                'processing',
                'completed',
                'failed'
            )
        )
) ENGINE=InnoDB;


-- ============================================================
-- 27. FEEDBACK SUBMISSIONS
-- ============================================================

CREATE TABLE FEEDBACK_SUBMISSIONS (
    submission_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    activation_id INT UNSIGNED NOT NULL,
    submitted_by_user_id INT UNSIGNED NOT NULL,

    department_id INT UNSIGNED NULL,
    section_id INT UNSIGNED NULL,
    course_offering_id INT UNSIGNED NULL,

    import_batch_id INT UNSIGNED NULL,

    submission_status VARCHAR(20) NOT NULL DEFAULT 'submitted',

    is_historical_import BOOLEAN NOT NULL DEFAULT FALSE,

    submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_submission_activation
        FOREIGN KEY (activation_id)
        REFERENCES FEEDBACK_FORM_ACTIVATIONS(activation_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_submission_user
        FOREIGN KEY (submitted_by_user_id)
        REFERENCES USERS(user_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_submission_department
        FOREIGN KEY (department_id)
        REFERENCES DEPARTMENTS(department_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_submission_section
        FOREIGN KEY (section_id)
        REFERENCES SECTIONS(section_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_submission_course_offering
        FOREIGN KEY (course_offering_id)
        REFERENCES COURSE_OFFERINGS(course_offering_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_submission_import_batch
        FOREIGN KEY (import_batch_id)
        REFERENCES IMPORT_BATCHES(import_batch_id)
        ON UPDATE CASCADE
        ON DELETE SET NULL,

    CONSTRAINT chk_submission_status
        CHECK (
            submission_status IN (
                'draft',
                'submitted',
                'invalid',
                'withdrawn'
            )
        ),

    INDEX idx_submission_activation (activation_id),
    INDEX idx_submission_user (submitted_by_user_id),
    INDEX idx_submission_department (department_id),
    INDEX idx_submission_section (section_id),
    INDEX idx_submission_course (course_offering_id),
    INDEX idx_submission_import_batch (import_batch_id)
) ENGINE=InnoDB;


-- ============================================================
-- 28. FEEDBACK RESPONSES
-- ============================================================

CREATE TABLE FEEDBACK_RESPONSES (
    response_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    submission_id INT UNSIGNED NOT NULL,
    question_id INT UNSIGNED NOT NULL,

    rating_option_id INT UNSIGNED NULL,

    response_text TEXT NULL,

    response_label_snapshot VARCHAR(100) NULL,

    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_response_submission
        FOREIGN KEY (submission_id)
        REFERENCES FEEDBACK_SUBMISSIONS(submission_id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT fk_response_question
        FOREIGN KEY (question_id)
        REFERENCES FEEDBACK_QUESTIONS(question_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_response_rating_option
        FOREIGN KEY (rating_option_id)
        REFERENCES RATING_SCALE_OPTIONS(option_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT uq_submission_question
        UNIQUE (
            submission_id,
            question_id
        ),

    INDEX idx_response_question (question_id),
    INDEX idx_response_rating_option (rating_option_id)
) ENGINE=InnoDB;


-- ============================================================
-- 29. FINAL FOREIGN KEY CHECK
-- ============================================================

SET FOREIGN_KEY_CHECKS = 1;


-- ============================================================
-- 30. INITIAL MASTER DATA
-- ============================================================

INSERT INTO FEEDBACK_TYPES
    (code, name, description)
VALUES
    ('ALUMNI', 'Alumni Feedback',
     'Feedback collected from alumni.'),
     
    ('COURSE_OUTCOME', 'Course Outcome Feedback',
     'Course-wise feedback collected from students.'),
     
    ('INSTITUTE_FACILITY', 'Institute Facility Feedback',
     'Feedback regarding institute facilities and services.'),
     
    ('PROGRAM', 'Program Feedback',
     'Overall program feedback collected from students.');


-- ============================================================
-- END OF CAMPUSFEED DATABASE SCHEMA
-- ============================================================
```


