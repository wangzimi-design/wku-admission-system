================================================================
  WKU INTERNATIONAL ONLINE ADMISSION MANAGEMENT SYSTEM
  CPS3962 — Software Engineering · Group Project
  Deliverables Package
================================================================

CONTENTS
--------

1. WKU_Admission_System_Project_Report.docx
   Full OOAD project report (~24 pages) covering all
   Waterfall phases.

2. WKU_Admission_System_Presentation.pptx
   20-slide widescreen deck for the final demonstration.

3. wku_admission.sql
   Full MySQL 8.0 schema with 9 tables, 2 analytical views,
   and seed data for instant demo.

4. migration_announcements.sql
   Adds Announcements table only — use if you already imported
   the SQL file earlier.

5. /prototype/                ← FULL WORKING PHP APPLICATION

   Public:    index.php · register.php · forgot.php · setup.php
   Student:   student.php · payment.php · offer.php
              notifications.php · profile.php
   Officer:   officer.php · officer_verify.php
              officer_history.php
   Admin:     admin.php · admin_users.php · admin_programs.php
              admin_announcements.php
   Backend:   /actions/*.php  (16 POST handlers)
   Config:    /config/db.php
   Uploads:   /uploads/ (student-submitted files)

6. /diagrams/
   UML diagrams: 01_use_case · 02_sequence · 03_activity
                 · 04_class  (SVG + PNG)

7. HOW_TO_RUN.txt
   Detailed WAMP setup + 8-minute demo script.


====== HOW TO RUN ======

  1. Install WAMP Server, wait for green tray icon.
  2. Copy /prototype/  →  C:\wamp64\www\wku-admission\
  3. phpMyAdmin → Import → wku_admission.sql
  4. Visit  http://localhost/wku-admission/setup.php  (once)
  5. Visit  http://localhost/wku-admission/

  DEMO ACCOUNTS (after setup.php):
    Student :  alice@stu.wku.edu.cn   /  alice123
    Officer :  jwong@wku.edu.cn       /  officer123
    Admin   :  admin@wku.edu.cn       /  admin123

  See HOW_TO_RUN.txt for full details and demo script.


====== FEATURE CHECKLIST ======

EVERY button and link is now wired to real functionality:

  Student
    [✓] Register / Login / Logout / Forgot password
    [✓] Edit profile / change password
    [✓] Draft / submit application
    [✓] Upload documents (PDF/JPG/PNG, 10 MB limit)
    [✓] View own documents (secure, owner-only)
    [✓] Pay application fee (4 methods)
    [✓] View, print, accept offer letter
    [✓] Notifications inbox + mark read / mark all read
    [✓] Receive admin announcements

  Officer
    [✓] Pending queue with search
    [✓] Open application, view payment + documents
    [✓] View document files inline
    [✓] Verify / reject documents (single + bulk page)
    [✓] Approve / Reject / Request docs with remarks
    [✓] Review history with filters (mine / by decision)
    [✓] Notifications + profile
    [✓] See officer-targeted announcements

  Admin
    [✓] Live overview: charts, KPIs, upcoming deadlines
    [✓] Users: add / edit / enable-disable / delete
    [✓] Programs: full CRUD with tuition + deadlines
    [✓] Announcements: publish to ALL / STUDENT / OFFICER
    [✓] CSV reports: applications / nationality / documents
    [✓] Profile + notifications


GROUP-WORK REMINDERS
--------------------
- Every member should read the full Word report so they can
  answer questions on any part of the project.
- Fill in Appendix B (team contribution) before submitting.
- Add member names to the PPT title slide before final delivery.

================================================================
