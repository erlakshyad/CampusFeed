follow one fixed path from start to finish.

For CampusFeed, I recommend we complete it in these **phases**, in this exact order:

## CampusFeed — Complete Development Roadmap

### Phase 1 — Freeze the requirements

1. Finalize what the 4 feedback forms contain.
2. Finalize who can submit each form.
3. Finalize the academic-cycle concept.
4. Finalize what Admin can manage.
5. Finalize what reports/dashboard must show.
6. Record the few remaining decisions instead of constantly changing the architecture.

**Output:** `Requirements v1.0`

---

### Phase 2 — Finalize the database

7. Finalize the ER design.
8. Finalize the SQL schema.
9. Create the database in XAMPP MySQL.
10. Create all tables.
11. Add foreign keys, unique constraints and important checks.
12. Insert basic master data:

* Departments
* Programs
* Academic years
* Users
* Subjects
* etc.

13. Insert the four feedback forms.
14. Insert their actual questions from SFB1–SFB4.
15. Insert the rating options.

**Output:** A working CampusFeed database.

This is where we are **right now**.

---

### Phase 3 — Build the PHP foundation

16. Connect PHP to MySQL using PDO.
17. Create the common configuration files.
18. Create common header/footer/navigation.
19. Create session handling.
20. Create authentication functions.
21. Create reusable database/helper functions.

Something like:

```text
CampusFeed/
├── config/
├── includes/
├── admin/
├── student/
├── alumni/
├── reports/
├── assets/
└── database/
```

**Output:** PHP can communicate with the database properly.

---

### Phase 4 — Login & authentication

22. Create login page.
23. Verify username/password.
24. Use `password_hash()` / `password_verify()`.
25. Create sessions.
26. Regenerate session ID after login.
27. Implement logout.
28. Implement role-based access.

For example:

```text
Admin
   ↓
Admin Dashboard

Student
   ↓
Student Dashboard

Alumni
   ↓
Alumni Dashboard
```

**Output:** Users can securely log in and reach the correct dashboard.

---

# Phase 5 — Admin Panel

Build Admin before building the student feedback screens, because Admin controls what feedback becomes available.

29. Admin dashboard.
30. Department management.
31. Program management.
32. Academic year management.
33. Student management.
34. Alumni management.
35. Subject management.
36. Subject offering management.
37. Feedback form management.
38. Question management.
39. Rating scale/option management.
40. Feedback cycle management.
41. Activate/deactivate feedback forms.

**Output:**

Admin can configure the system without directly editing the database.

---

# Phase 6 — Build the Feedback Engine

This is the **core of CampusFeed**.

42. Create common feedback form page.
43. Load questions dynamically from database.
44. Display rating questions.
45. Display suggestion/text questions.
46. Validate required questions.
47. Validate rating selections.
48. Save submission.
49. Save individual responses.
50. Prevent duplicate submission.
51. Check whether the feedback cycle is open.
52. Check user eligibility.
53. Show successful submission page.

Instead of creating four completely separate systems, we'll make one reusable engine:

```text
Feedback Engine
       │
       ├── SFB1 Alumni
       ├── SFB2 Course Outcome
       ├── SFB3 Institute Facility
       └── SFB4 Program
```

That will save a **lot** of duplicate code.

---

# Phase 7 — Student Feedback

Now connect the engine to the student dashboard.

54. Student dashboard.
55. Show available feedback.
56. SFB2 — Course Outcome Feedback.
57. Select eligible subject.
58. Load SFB2 questions.
59. Submit SFB2.
60. SFB3 — Institute Facility Feedback.
61. Submit SFB3.
62. SFB4 — Program Feedback.
63. Submit SFB4.
64. Show submitted/completed status.

Student experience should become:

```text
Login
 ↓
Student Dashboard
 ↓
Available Feedback
 ↓
Select Feedback
 ↓
Fill Questions
 ↓
Submit
 ↓
Success
```

---

# Phase 8 — Alumni Feedback

65. Alumni dashboard.
66. Load alumni profile.
67. SFB1 Alumni Feedback.
68. Display profile information.
69. Display rating questions.
70. Display suggestion box.
71. Submit feedback.
72. Prevent duplicate submission.

Flow:

```text
Alumni Login
     ↓
Alumni Dashboard
     ↓
Alumni Feedback
     ↓
Profile + Questions
     ↓
Submit
     ↓
Success
```

---

# Phase 9 — Scoring System

Only after actual responses can be submitted should we properly implement scoring.

73. Finalize the scoring formula.
74. Test the formula against the college's existing Excel calculations where possible.
75. Configure scoring scheme.
76. Calculate rating scores.
77. Calculate aggregate scores.
78. Store/reproduce scoring information properly.
79. Test with sample responses.

Example:

```text
Excellent          → ?
Good               → ?
Satisfactory       → ?
Average            → ?
Needs Improvement  → ?
```

We **will not randomly assume the college's formula**. Since the forms don't give us the exact calculation formula, this is one of the things we need to define/test.

---

# Phase 10 — Dashboard & Analytics

80. Admin analytics dashboard.
81. Overall feedback statistics.
82. Feedback-type filters.
83. Academic-year filters.
84. Program filters.
85. Subject-wise analysis for SFB2.
86. Program analysis for SFB4.
87. Institute/facility analysis for SFB3.
88. Alumni analysis for SFB1.
89. Add Chart.js graphs.

Example:

```text
Admin Dashboard

Total Responses
Total Students
Total Alumni
Active Feedback

        ↓

Course Outcome
Subject-wise analysis

        ↓

Program Feedback
Program-level analysis

        ↓

Institute Facility
Parameter-wise analysis

        ↓

Alumni
Program / graduation-year analysis
```

---

# Phase 11 — Reports

90. Create report generation system.
91. Generate PDF reports using Dompdf.
92. Add filters.
93. Generate selected report.
94. Test PDF formatting.
95. Add Excel export using PhpSpreadsheet **if time permits**.

---

# Phase 12 — Historical Data Migration

Because you confirmed that old data needs to be migrated:

96. Study the old Google Forms/Excel structure.
97. Create import template.
98. Clean historical data.
99. Map old questions/options to CampusFeed questions/options.
100. Validate imported data.
101. Import historical responses.
102. Verify totals against original Excel calculations.

Flow:

```text
Old Google Forms / Excel
          ↓
       Clean
          ↓
        Map
          ↓
      Validate
          ↓
       Import
          ↓
      CampusFeed
```

---

# Phase 13 — Security & Validation

103. Test authentication.
104. Test role restrictions.
105. Test SQL injection protection.
106. Test XSS protection.
107. Test CSRF protection.
108. Test duplicate submissions.
109. Test invalid form submissions.
110. Test unauthorized URLs.
111. Test session timeout/logout.
112. Protect generated reports.
113. Check database permissions/configuration.

---

# Phase 14 — Testing

Now test the **whole system**, not individual pages only.

### Functional testing

114. Admin login.
115. Student login.
116. Alumni login.
117. Form activation.
118. Form submission.
119. Duplicate prevention.
120. Scoring.
121. Dashboard.
122. Reports.
123. Historical import.

### Database testing

124. Foreign keys.
125. Duplicate constraints.
126. Invalid data.
127. Missing required data.

### UI testing

128. Desktop.
129. Mobile/responsive layout.
130. Different browsers.

---

# Phase 15 — Documentation

Then update the DDS and project documentation based on the **actual implemented system**.

131. Final requirements.
132. System architecture.
133. Context diagram.
134. Use Case Diagram.
135. DFD Level 0.
136. DFD Level 1.
137. ER Diagram.
138. Architecture diagram.
139. Feedback submission flowchart.
140. Scoring flowchart.
141. Admin workflow.
142. Student/Alumni workflow.
143. Database description.
144. Module descriptions.
145. Testing documentation.
146. Screenshots.

This is important: **don't force the implementation to match the old DDS.** We will make the DDS match the final, working system.

---

# Phase 16 — Final deployment/demo

147. Clean database.
148. Insert realistic demo data.
149. Create demo accounts.
150. Test complete workflow from beginning to end.
151. Backup database.
152. Push final code to GitHub.
153. Prepare project presentation.
154. Prepare project demonstration.
155. Prepare viva questions/answers.

---

# The entire project in one line

```text
Requirements
     ↓
Database
     ↓
PHP Foundation
     ↓
Login
     ↓
Admin Panel
     ↓
Feedback Engine
     ↓
Student Feedback
     ↓
Alumni Feedback
     ↓
Scoring
     ↓
Dashboard
     ↓
Reports
     ↓
Historical Import
     ↓
Security
     ↓
Testing
     ↓
Documentation
     ↓
Final Demo
```

