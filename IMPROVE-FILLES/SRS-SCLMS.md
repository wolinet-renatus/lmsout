#### **OPEN UNIVERSITY OF TANZANIA | INSTITUTE OF EDUCATIONAL AND MANAGEMENT TECHNOLOGIES -SRS-SCLMS-001** 



**THE OPEN UNIVERSITY OF TANZANIA (OUT) INSTITUTE OF EDUCATIONAL AND MANAGEMENT TECHNOLOGIES (IEMT)** 

**SOFTWARE REQUIREMENTS SPECIFICATION (SRS)** **_Unified Short Courses Learning Management System (SCLMS)_** 

|**Document Control**|**Details**|
|---|---|
|**Project Title**|Unified Short Courses Learning Management System (SCLMS)|
|**Document ID**|OUT-IEMT-SRS-SCLMS-001|
|**Organization**|The Open University of Tanzania (OUT) — Institute of Educational<br>and Management Technologies (IEMT)|
|**Reference Standards**|IEEE Std 830 / ISO/IEC/IEEE 29148; OUT<br>SCMIS SRS v1.0|
|**Target Version**|3.0|
|**Target Stack**|PHP<br>8.3+ (<br>Laravel 13), MySQL<br>8.0+/ MariaDB<br>10.6+, Vite<br>7/<br>Tailwind CSS<br>4/ Bootstrap 5, Laravel Sanctum REST API, OUT<br>Sovereign Media Storage (OUT RustFS (S3 Media & Backups) + FFmpeg Adaptive HLS),<br>BigBlueButton, OUT Moodle OER/LTI Bridge (local_outsso) & Cloudflare DNS/CDN|



**OUT | IEMT | VERSION 3.0** 

# **DOCUMENT APPROVAL SIGN-OFF** 

|**Approval**|**Name**|**Job Title / Role**|**Signature**|**Date**|
|---|---|---|---|---|
|**Prepared by:**||ICT Services and Quality<br>Control Unit (ISQC)|||
|**Reviewed by:**||Coordinator, ISQC|||
|**Approved**<br>**by:**||Director, Institute of<br>Educational and<br>Management<br>Technologies (IEMT)|||



# **TABLE OF CONTENTS** 

- **1. Introduction** 

 - 1.1 Purpose 

 - 1.2 Intended Audience and Reading Suggestions 

 - 1.3 Product Scope 

 - 1.4 Definitions, Acronyms, and Abbreviations 

 - 1.5 References 

- **2. Overall Description of the System** 

 - 2.1 Product Perspective 

 - 2.2 Product Functions 

 - 2.3 Key System Users 

 - 2.4 Operating Environment 

 - 2.5 Design and Implementation Constraints 

 - 2.6 User Documentation 

- **3. External Interface Requirements** 

 - 3.1 User Interfaces 

 - 3.2 Hardware Interfaces 

 - 3.3 Software Interfaces 

 - 3.4 Communications Interfaces 

- **4. Functional Requirements** 

 - R1 Student (ST) 

 - R2 Training Coordinator (TC) 

 - R3 Systems Administrator / Super Administrator (SA) 

 - R4 Marketing Officer (MO ) 

 - R5 Director and Deputy Director (DR ) 

 - R6 Instructor / Tutor (IN) 

 - R7 Accountant (AC) 

Doc ID: OUT-IEMT-SRS-SCLMS-001 

**THE OPEN UNIVERSITY OF TANZANIA (IEMT) — SCLMS SRS** 

 - R8 Regional Center Staff (CS) 

 - R9 Public Storefront, Course Catalogue, Checkout, and Modular & Invoice Billing 

 - R10 E-Learning Delivery, MOOCs, Sovereign Video Streaming, Interactive Labs, and Assessments 

 - R11 Certification, Micro-Badges, Verification, and Corporate Cohorts 

 - R12 Notifications, Communication, Analytics, Helpdesk, and Mobile API 

- **5. Non-Functional Requirements** 

 - 5.1 Security Requirements 

 - 5.2 Software Quality Attributes 

- **6. System Data Model Overview** 

**Page** 3 **of** 24 

Software Requirements Specification | Version 3.0 

Doc ID: OUT-IEMT-SRS-SCLMS-001 

**THE OPEN UNIVERSITY OF TANZANIA (IEMT) — SCLMS SRS** 

# **1. INTRODUCTION** 

## **1.1 Purpose** 

The purpose of this Software Requirements Specification (SRS) is to define the complete technical, functional, security, integration, and operational requirements for the **Unified Short Courses Learning Management System (** **SCLMS )** . The specification establishes the authoritative blueprint for engineering, quality assurance, cybersecurity validation, and institutional acceptance within the Institute of Educational and Management Technologies (IEMT). 

## **1.2 Intended Audience and Reading Suggestions** 

This document is intended for: 

- **Software Engineers and System Architects** responsible for implementing and 

- maintaining the Laravel 13 web platform, MySQL database schema, sovereign media services, payment integrations, and REST APIs. 

- **Quality Assurance and Security Auditors** verifying functional compliance, Role-Based Access Control (RBAC), branch isolation, session security, and data integrity. 

- **OUT Management and Operational Stakeholders** (Directors, Branch Managers, Training Coordinators, Accountants, Marketing Officers, Instructors, and Regional Center Staff) reviewing business workflow coverage prior to system sign-off. 

Readers should review Sections 1 through 3 for system context, technical stack, and external interfaces; Section 4 for itemized actor and module requirements (R1 –R12 ); Section 5 for mandatory security and quality constraints; and Section 6 for core domain data structures. 

## **1.3 Product Scope** 

The system provides one unified web and API platform enabling OUT and IEMT to administer, market, deliver, bill, track, and certify both **online self-paced learning (MOOCs and online short courses)** and **regional physical/blended training (Face-to-Face and Hybrid short courses)** across all OUT regional and coordination centers. 

Specifically, the system encompasses: 

**1.** Public course marketplace, search, filtering, currency switching ( TZS / USD ), language switching (en / sw), course bundling, promotions, and corporate training enrollment. 

**2.** Unified admission, invoicing, institutional invoice references , Full/Half installment management, automated overdue alerts, and integrated online/mobile/card payment gateways alongside offline bank receipt verification. 

**3.** Regional campus administration across all OUT centers: physical venue/lab capacity enforcement, cohort timetable conflict detection, QR and manual attendance verification, and attendance-gated certificate clearance. 

**Page** 4 **of** 24 

Software Requirements Specification | Version 3.0 

Doc ID: OUT-IEMT-SRS-SCLMS-001 

**THE OPEN UNIVERSITY OF TANZANIA (IEMT) — SCLMS SRS** 

**4.** Comprehensive digital learning delivery featuring OUT-owned sovereign video storage and adaptive HLS streaming (eliminating reliance on YouTube or external commercial video platforms), interactive H5P/SCORM microlearning, self-hosted BigBlueButton virtual classrooms, timed quizzes, question banks, assignment originality checks, gamification, digital badges, QR-verified PDF certificates, AI study assistance, and optional Moodle OER/SSO/question-bank interoperability. 

**5.** Enterprise RBAC across 12 institutional roles, multi-center vs. branch-isolated governance, strict authentication/session security controls, comprehensive audit logging, and Sanctum REST API endpoints for mobile clients. 

## **1.4 Definitions, Acronyms, and Abbreviations** 

|**Term / Acronym**|**Meaning**|
|---|---|
|**OUT**|The Open University of Tanzania|
|**IEMT**|Institute of Educational and Management Technologies|
|**SCLMS**|Unified Short Course Learning Management System|
|**SCMIS**|Short Courses Management Information System|
|**MOOC**|Massive Open Online Course|
|**IEMT Bank Transfer / Pesapal**|Government e-Payment Gateway (represented via institutional<br>control numbers)|
|**RBAC**|Role-Based Access Control|
|**HLS**|HTTP Live Streaming (adaptive multi-bitrate video streaming)|
|**H5P**|HTML5 Package interactive learning content standard|
|**SCORM**|Sharable Content Object Reference Model|
|**LTI 1.3**|Learning Tools Interoperability Version 1.3|
|**OER**|Open Educational Resources|
|**QR Code**|Quick Response Matrix Barcode used for classroom attendance<br>and certificate verification|



## **1.5 References** 

- IEEE Std 830-1998 / ISO/IEC/IEEE 29148: _Recommended Practice for Software Requirements Specifications_ . 

- The Open University of Tanzania (IEMT): _Software Requirements Specification — Short Courses Management Information System (SCMIS), Version 1.0_ (1st February, 2023). 

**Page** 5 **of** 24 

Software Requirements Specification | Version 3.0 

Doc ID: OUT-IEMT-SRS-SCLMS-001 

**THE OPEN UNIVERSITY OF TANZANIA (IEMT) — SCLMS SRS** 

- The Open University of Tanzania (IEMT): _Enhancement Framework for Professional Short Courses and MOOCs_ (26th August, 2026). 

# **2. OVERALL DESCRIPTION OF THE SYSTEM** 

## **2.1 Product Perspective** 

SCLMS serves as OUT's centralized institutional platform unifying short-courses operations, training administration, commercial/MOOC online learning, financial control, and sovereign digital content management inside a single Laravel 13 application architecture. 

The system is designed to: 

**1.** Centralize institutional learner, applicant, staff, course, financial, and certificate records within one relational database, eliminating manual record duplication and inter-system synchronization gaps. 

**2.** Enable rapid creation, scheduling, pricing, and publication of courses across online , face_to_face , and hybrid delivery modes. 

**3.** Provide instant search, multi-criteria filtering, sorting, and export of learner, course, financial, attendance, and certificate datasets. 

**4.** Maintain continuous real-time visibility over regional center operations, classroom utilization, fee collection, payment statuses ( paid , partial , unpaid ), and certificate clearance queues (pending , ready , issued ). 

**5.** Preserve full institutional ownership of course videos, documents, interactive packages, and user data on OUT- controlled servers and object storage. 

- **6** **.** Support interoperability with institutional portals, OUT's degree Moodle environment (for OER/question-bank exchange and single sign-on where needed), payment aggregators, and native mobile applications via token-authenticated JSON APIs. 

## **2.2 Product Functions** 

The system is organized into ten core functional domains: 

**1. Course, MOOC, and Bundle Management** : Multi-mode ( online , face-to-face , hybrid ) curriculum authoring, categories, languages, pricing ( free / paid ), TZS/USD currency support, course bundles, drip scheduling , and institutional course media management. 

**2. Regional Center, Venue, and Timetable Management** : Regional center registry (covering OUT Headquarters and all regional/coordination centers), physical classroom/lab management with capacity bounds, and automated instructor/venue timetable management. 

**3. Applicant Intake and Student Lifecycle Management** : Online instant enrollment, F2F/Hybrid application workflows, staff (50%) and custom fee waivers, automatic student account provisioning, directory search/filter/export, and cohort unenrollment. 

**Page** 6 **of** 24 

Software Requirements Specification | Version 3.0 

Doc ID: OUT-IEMT-SRS-SCLMS-001 

**THE OPEN UNIVERSITY OF TANZANIA (IEMT) — SCLMS SRS** 

**4.** **Invoicing, Installments, and Payment Gateways** : Automatic invoice and Full/Half installment schedules, overdue notifications, Pesapal v3 (Mobile Money & Cards), offline receipt upload and verification, tax computation, and co-instructor revenue sharing. 

**5. Sovereign Video Storage and Streaming Vault** : Self-hosted lecture video upload, private object/disk storage (local or OUT RustFS), asynchronous FFmpeg adaptive HLS transcoding (360p/480p/720p ), and enrollment-gated signed streaming URLs supporting low-bandwidth mobile playback without YouTube or third-party cloud video lock-in. 

**6. Interactive Learning, Live Classes, and Assessments** : Video/PDF/text/H5P/SCORM lessons, BigBlueButton self-hosted virtual classrooms (plus configurable meeting URLs), timed quizzes, randomized question banks (with CSV and Moodle XML/GIFT import), assignments with originality similarity checking, and progression/completion tracking. 

**7. Attendance, Clearance, and QR Certification** : Manual and timed QR classroom attendance capture, automated attendance threshold calculation, certificate clearance queue, automated tutor certificate-ready notifications, custom drag-and-drop PDF certificates, Open Badges micro-credentials, and public QR/serial verification. 

**8. Corporate Packages and Marketing Engagement** : Corporate organization accounts, seat-pack bulk enrollment and consolidated invoicing, coupon campaigns, CMS banners, announcements, newsletter management, and multi-channel notifications. 

**9. Communication, Community, and AI Assistance** : Support ticketing system, direct student-instructor real-time messaging, course discussion forums, peer Community Q&A, study Focus/Habit productivity tools, and AI Study Assistant / Course Authoring Studio. 

**10. Governance, Security, Analytics, and Operations** : 12-role RBAC with 3-layer enforcement, branch data isolation, strict session/password security controls, security audit trail, role-specific analytics dashboards, automated backups, and CI/CD deployment automation. 

**Page** 7 **of** 24 

Software Requirements Specification | Version 3.0 

Doc ID: OUT-IEMT-SRS-SCLMS-001 

**THE OPEN UNIVERSITY OF TANZANIA (IEMT) — SCLMS SRS** 

## **2.3 Key System Users** 

The system defines twelve (12) distinct user roles spanning executive governance, regional center administration, academic instruction, and learner portals: 

|**Inde**<br>**x**|**Role Title**|**Role Key**|**Operational Scope**|
|---|---|---|---|
|1|**Super Administrator**|super-admin|Unrestricted system governance, RBAC role<br>definition, system settings, backups,<br>maintenance, and all 17 centers|
|2|**Administrator**|admin|Full cross-branch academic, operational,<br>financial, user, CMS, and reporting<br>administration|
|3|**System**<br>**Administrator**|system-<br>administrator|Cross-branch technical & security<br>governance, user account provisioning,<br>blocking/unblocking, password resets,<br>backups, audit logs|
|4|**Director**|director|Cross-branch executive oversight of active<br>scheduled classes, regional performance,<br>ready certificates, instructor approvals,<br>reports, and security audit logs|
|5|**Deputy Director**|deputy-director|Cross-branch academic oversight, center<br>timetables, clearances, analytics, reports,<br>instructor approvals, and audit trails|
|6|**Marketing Officer**|marketing-<br>officer|Cross-branch course registration, bundles,<br>coupons, CMS banners, notifications,<br>applicant funnel tracking, and<br>marketing/demand reports|
|7|**Branch Manager /**<br>**Registrar**|branch-<br>registrar|Branch-isolated administration of assigned<br>regional center: applicants, venues,<br>timetables, attendance, invoices, clearances,<br>and center reports|
|8|**Training**<br>**Coordinator**|coordinator|Branch-isolated academic coordination:<br>course scheduling, venue assignment, tutor<br>allocation, attendance monitoring, and<br>certificate clearance|
|9|**Accountant**|accountant|Branch-isolated financial operations: IEMT Bank Transfer / Pesapal<br>invoices, control numbers, offline payment<br>verification, installment schedules, overdue<br>reminders, coupons, and financial reports|



**Page** 8 **of** 24 

Software Requirements Specification | Version 3.0 

Doc ID: OUT-IEMT-SRS-SCLMS-001 

**THE OPEN UNIVERSITY OF TANZANIA (IEMT) — SCLMS SRS** 

|**Inde**<br>**x**|**Role Title**|**Role Key**|**Operational Scope**|
|---|---|---|---|
|10|**Center Staff**|staf|Branch-isolated front-desk operations:<br>applicant walk-in intake, attendance<br>assistance, certificate lookup, and support<br>ticket resolution|
|11|**Instructor / Tutor**|instructor|Portal-isolated authoring and teaching<br>(<br>/instructor/*): courses, media/assessments,<br>live classes, assigned campus cohorts,<br>Paid/Unpaid student rosters, QR attendance<br>sessions, and payout withdrawals|
|12|**Student**|student|Portal-isolated learning and billing<br>(<br>/student/*): course/MOOC catalog<br>enrollment, learning player, quizzes,<br>assignments, campus timetable, QR check-<br>in, institutional invoices, receipts, badges, and<br>certificates|



## **2.4 Operating Environment** 

- **Application Framework and Language** : Laravel 13.x running on PHP 8.3 or higher (8.3 / 8.4 / 8.5) with PHP extensions bcmath , ctype , curl , dom , fleinfo i , gd, mbstring , openssl , pdo , pdo_mysql , tokenizer , xml , and zip . 

- **Web Server and Hosting** : Linux server (Ubuntu / AlmaLinux / RHEL) running OpenLiteSpeed (CyberPanel), Nginx with PHP-FPM, or Apache 2.4 with HTTPS/TLS termination (X-Forwarded-* proxy headers supported). 

- **Database Engine** : MySQL 8.0+ or MariaDB 10.6+ using utf8mb4_unicode_ci collation. 

- **Media and Background Processing** : FFmpeg f worker binaries for adaptive HLS video transcoding; OUT RustFS S3-compatible local object store or dedicated local server disk partitions ( 16 GB+ RAM , 2 TB+ storage ); system cron scheduler ( * * * * * php artisan schedule:run ) and Laravel Queue workers. 

- **Frontend Asset Pipeline** : Vite 7, Tailwind CSS 4, Bootstrap 4/5 , with pre-compiled static production assets served directly from public/assets/ , public/themes/ , and storage/app/public/ . 

- **Supported Client Browsers** : Modern Google Chrome, Mozilla Firefox, Microsoft Edge, Apple Safari (macOS and iOS), and mobile Chromium/WebKit browsers across desktops, tablets, touch screens, and smartphones. 

**Page** 9 **of** 24 

Software Requirements Specification | Version 3.0 

Doc ID: OUT-IEMT-SRS-SCLMS-001 

**THE OPEN UNIVERSITY OF TANZANIA (IEMT) — SCLMS SRS** 

## **2.5 Design and Implementation Constraints** 

**1. Content Sovereignty** : Instructional videos uploaded by instructors must be stored and streamed exclusively from OUT-controlled storage infrastructure without requiring thirdparty video platforms such as YouTube – (YouTube video links can be added as recource) 

**2. Branch Isolation Integrity** : Branch-scoped administrative roles (Training coordinator , accountant ) shall be prevented at both controller/middleware and ORM query levels from reading or mutating records belonging to other regional centers. 

**3. Financial Transaction Atomicity** : All invoices creations, commission splits, and enrollment activations shall execute within atomic database transactions. 

**4. Public Repository Hygiene** : Production database credentials, private keys, API secrets, and personal learner records shall remain strictly outside version control ( . env / environment secrets only). 

## **2.6 User Documentation** 

The system shall provide built-in, role-scoped interactive **Online Help** documentation accessible from /admin/help , /instructor/help , and /student/help , alongside technical deployment and administration manuals ( deploy/README.md ). 

# **3. EXTERNAL INTERFACE REQUIREMENTS** 

## **3.1 User Interfaces** 

**1. Public Storefront Portal** : Responsive web interface providing course catalogue search and filtering, category browsing, bundle discovery, regional F2F/Hybrid application forms, TZS/USD currency switching, en/sw language switching, public invoice verification ( /campus/invoice-verify/{number} ), and certificate QR/serial verification (/verify-certifcate i ). 

**2. Administrative Control Panel (** **/admin/* )** : Role-adaptive dashboard interface dynamically rendering widgets, charts, filters ( search , date_range , status , branch_id , per_page ), and named paginated tables tailored to the signed-in user's role, paired with a permission-gated collapsible sidebar and dedicated system settings workspace. 

**3. Instructor Teaching Portal** **(/instructor/* )** : Course curriculum builder, media uploader, quiz/question-bank editor, assignment grader, live class scheduler, campus cohort timetable and Paid/Unpaid roster view, QR attendance launcher, and earnings/withdrawal dashboard. 

**4. Student Learning Portal (** **/student/* )** : Responsive learning player supporting adaptive HTML5/HLS video, PDF/text/H5P/SCORM lessons, live class launch/recordings, interactive quizzes and assignments, Focus Timer and Habit Tracker, campus timetable, IEMT Bank Transfer / Pesapal invoice/receipt manager, micro-badges, and downloadable QR certificates. 

**Page** 10 **of** 24 

Software Requirements Specification | Version 3.0 

Doc ID: OUT-IEMT-SRS-SCLMS-001 

**THE OPEN UNIVERSITY OF TANZANIA (IEMT) — SCLMS SRS** 

## **3.2 Hardware Interfaces** 

- Server hardware sized for concurrent web, database, and media transcoding workloads (Gen 9+ enterprise server class, 16 GB+ RAM, 2 TB+ expandable storage). 

- Client hardware support for standard desktop displays, touch-screen kiosks/tablets, and mobile smartphone cameras (for scanning QR classroom attendance and certificate verification codes). 

## **3.3 Software Interfaces** 

|**External System /**<br>**Component**|**Protocol / Interface**|**Functional Purpose**|
|---|---|---|
|**MySQL / MariaDB**|PDO TCP/Unix Socket|Primary relational persistence for all<br>academic, campus, RBAC, billing, and<br>audit entities|
|**Pesapal v3 Payment**<br>**Gateway**|HTTPS REST + OAuth<br>Token + IPN Callback|Tanzanian Mobile Money (<br>M-Pesa,<br>Tigo<br>Pesa,<br>Airtel Money,<br>Halopesa) and card<br>payments via embedded iframe and<br>asynchronous IPN verification|
|**Stripe / PayPal /**<br>**Flutterwave**|HTTPS REST + Redirect /<br>Webhook Callbacks|International card, wallet, and regional<br>online checkout processing|
|**Modular & Invoice Billing**<br>**Interface**|Structured<br>institutional invoice references<br>Control<br>Number Generator /<br>Webhook / Receipt<br>Verification|Generation, validation, and<br>reconciliation of Tanzania government<br>payment control numbers and bank<br>payment slips|
|**Sovereign Media**<br>**Vault(**<br>**Local Disk /**<br>**OUT RustFS +**<br>**FFmpeg)**|S3 API / Filesystem +<br>HTTP 206Range / HLS<br>.m3u8+ Laravel Signed<br>URLs|Private storage, background bitrate<br>transcoding, and time-limited authorized<br>playback of lecture videos|
|**BigBlueButton Server**|HTTPS XML/REST API<br>(<br>LiveClassService)|Self-hosted OUT live classrooms,<br>webinars, breakout sessions, and<br>automated local recording ingestion|
|**H5P / SCORM**<br>**Interactive Runtime**|Embedded HTML5 JS<br>Player /<br>LTI 1.3/ JSON<br>xAPI Callbacks|Execution of interactive microlearning<br>packages, simulations, and automated<br>score write-back|
|**OUT Degree Moodle /**<br>**OER Bridge**|Moodle Web Services<br>REST API / OAuth2 SSO /<br>Moodle XML &<br>.mbz<br>Parser|Optional single sign-on with OUT's<br>degree ODL portal, OER asset sharing,<br>and import of legacy Moodle quizzes|



**Page** 11 **of** 24 

Software Requirements Specification | Version 3.0 

Doc ID: OUT-IEMT-SRS-SCLMS-001 

**THE OPEN UNIVERSITY OF TANZANIA (IEMT) — SCLMS SRS** 

|**External System /**<br>**Component**|**Protocol / Interface**|**Functional Purpose**|
|---|---|---|
|**Wolinet AI**<br>**API**|HTTPS REST<br>(<br>WolinetService)|AI Study Assistant for learners and AI<br>Course Curriculum Generator for<br>instructors/admins|
|**SMTP Mail &**<br>**Notification Channels**|SMTP (TLS/SSL) +<br>Database Web<br>Notifications|Automated transactional emails<br>(invoices, overdue reminders, payment<br>receipts, certificate-ready alerts, OTP<br>verification)|
|**Document & QR**|DomPDF,<br>FPDF,|Printable dual-crested invoices, payment|
|**Services**|PhpSpreadsheet/<br>Laravel<br>Excel,<br>QrCodeService|receipts, PDF certificates,<br>XLSX/CSV/PDF reports, and QR code<br>images|
|**Google reCAPTCHA**|HTTPS SiteVerify / TOTP|Bot protection on login/application|
|**& Two-Factor Auth**||forms and MFA verification|



## **3.4 Communications Interfaces** 

- All web portal and REST API communications shall enforce HTTPS/TLS ( 1.2+ ). 

- Authenticated mobile and external system clients shall communicate via JSON over HTTPS authenticated by **Laravel Sanctum** Bearer tokens under configurable rate limiting (throttle:api ). 

- Real-time in-portal notifications and chat threads shall update asynchronously via JSON polling endpoints. 

**Page** 12 **of** 24 

Software Requirements Specification | Version 3.0 

Doc ID: OUT-IEMT-SRS-SCLMS-001 

**THE OPEN UNIVERSITY OF TANZANIA (IEMT) — SCLMS SRS** 

# **4. FUNCTIONAL REQUIREMENTS** 

## **R1 Student (ST)** 

|**Ref**<br>R1.1|**Requirement Description**<br>The system shall allow the Student to register or sign in via<br>/loginwith optional<br>OTP / Two-Factor Authentication and automatic redirection to the Student Portal.|
|---|---|
|R1.2|The system shall allow the Student to sign out cleanly (<br>GET/<br>POST<br>/logout).|
|R1.3|The system shall allow the Student to view and update profile details, contact<br>information, and profile photo.|
|R1.4|The system shall allow the Student to change their password, enforcing password<br>complexity and first-login reset rules.|
|R1.5|The system shall allow the Student to browse and enroll in Online courses,<br>MOOCs, and Bundles, or submit F2F/Hybrid short-course applications<br>(<br>/courses/{course}/apply).|
|R1.6|The system shall allow the Student to unenroll from eligible enrollments prior to<br>completion lockouts.|
|R1.7|The system shall automatically generate an official branded Invoice upon<br>enrollment or F2F/Hybrid application.|
|R1.8|The system shall automatically generate a unique IEMT Bank Transfer / Pesapal<br>institutional invoice references<br>Control Number<br>for each issued invoice and support control number display across billing and<br>verification screens.|
|R1.9|The system shall allow the Student to pay invoices or course checkouts in<br>Full,<br>Half(50%/50%) installments) schedules where configured.|
|R1.10|The system shall allow the student to complete payments immediately online via<br>active payment gateways (Pesapal v3).|
|R1.11|The system shall allow the Student to upload scanned offline bank payment<br>receipts against an invoice and inspect live approval status (<br>pending,<br>completed,<br>rejected).|
|R1.12|The system shall automatically send payment confirmation, upcoming installment,<br>and overdue installment alerts to the Student via email and portal notifications.|
|R1.13|The system shall allow the Student to view all enrolled courses, regional locations,<br>class sessions, and course start/end dates and times in their timetable.|
|R1.14|The system shall allow the Student to view and download printable official<br>Payment Receipts and Invoices displaying OUT dual crests and branding.|
|R1.15|The system shall allow the Student to check in to physical campus classes using<br>instructor-issued timed QR codes or attendance tokens.|



**Page** 13 **of** 24 

Software Requirements Specification | Version 3.0 

Doc ID: OUT-IEMT-SRS-SCLMS-001 

**THE OPEN UNIVERSITY OF TANZANIA (IEMT) — SCLMS SRS** 

|**Ref**|**Requirement Description**|
|---|---|
|R1.16|The system shall allow the Student to access course modules, stream sovereign<br>hosted video lectures, view H5P/SCORM/PDF lessons, attempt timed quizzes,<br>submit assignments, view study progress, and download QR-verified PDF<br>certificates and micro-badges upon meeting completion and fee requirements.|
|R1.17|The system shall allow Center Officers and authorized Staff to print overdue/fee<br>alerts and official invoice slips for learners.|



## **R2 Training Coordinator (TC)** 

|**Ref**|**Requirement Description**|
|---|---|
|R2.1|The system shall allow the Training Coordinator to sign in, sign out, view/update<br>profile, and change password.|
|R2.2|The system shall allow the Training Coordinator to register and manage<br>instructors and walk-in/online applicants within their assigned regional center.|
|R2.3|The system shall allow authorized cross-<br>branch managersto register and maintain<br>regional centers (<br>branches) and allow coordinators to maintain center physical<br>rooms/computer labs(<br>venues) including seating capacities and equipment<br>metadata.|
|R2.4|The system shall allow the Training Coordinator to register courses and explicitly<br>configure delivery modes(<br>face_to_face,<br>online,<br>hybrid), pricing(<br>TZS/<br>USD), fee<br>waivers, and attendance thresholds.|
|R2.5|The system shall allow the Training Coordinator to link courses with instructors,<br>regional centers, and physical venues (<br>course assignments) with start/end dates,<br>schedule days, and session times (<br>Morning,<br>Afternoon,<br>Evening,<br>Weekend),<br>preventing double-booking conflicts on venues or instructors.|
|R2.6|The system shall allow the Training Coordinator to mark manual cohort<br>attendance, launch QR attendance sessions, and monitor learner attendance<br>percentages against certification thresholds.|
|R2.7|The system shall automatically send alert emails to assigned instructors and<br>coordinators notifying them whenever enrolled students satisfy requirements and<br>certificates reach<br>readystatus.|
|R2.8|The system shall allow the Training Coordinator to generate Weekly, Monthly,<br>Quarterly, and custom date-range center course reports structured by**Center**<br>**Name**,**Course Name**,**Total Students per Course**, and**Payment Status (**<br>**Full, **<br>**Half,**<br>**Quarter,**<br>**Paid,**<br>**Partial,**<br>**Unpaid)**, exportable in PDF, Excel(<br>.xlsx), and<br>CSV formats.|



**Page** 14 **of** 24 

Software Requirements Specification | Version 3.0 

Doc ID: OUT-IEMT-SRS-SCLMS-001 

**THE OPEN UNIVERSITY OF TANZANIA (IEMT) — SCLMS SRS** 

## **R3 Systems Administrator / Super Administrator (SA)** 

|**Ref**|**Requirement Description**|
|---|---|
|R3.1|The system shall allow the Systems Administrator to sign in and force mandatory<br>password renewal upon initial login or credential reset.|
|R3.2|The system shall allow the Systems Administrator to view/update their profile,<br>upload auto-resized profile photos, and change password.|
|R3.3|The system shall allow the Systems Administrator to create, update, and manage<br>staff, instructor, and student user accounts across all centers.|
|R3.4|The system shall allow the Systems Administrator to define custom RBAC roles,<br>assign granular permissions across 8 functional permission groups, and grant or<br>revoke user roles/permissions dynamically.|
|R3.5|The system shall allow the Systems Administrator to inspect detailed user<br>information, block/suspend user accounts with documented reasons, unblock<br>locked users, and trigger forced password resets.|
|R3.6|The system shall allow the Systems Administrator to search, filter, paginate (<br>>= 6<br>items per page), and export system users and the Student Directory (<br>Excel,<br>CSV,<br>PDF).|
|R3.7|The system shall allow the Systems Administrator to configure global platform<br>settings, payment gateway credentials, SMTP settings, CMS pages/menus/themes,<br>localization (<br>en/<br>sw), system backups, log viewer, and security audit trails.|



## **R4 Marketing Officer (MO)** 

|**Ref**|**Requirement Description**|
|---|---|
|R4.1|The system shall allow the Marketing Officer to sign in, sign out, view/edit<br>profile, and change password.|
|R4.2|The system shall allow the Marketing Officer to register and manage courses,<br>course categories, course languages, promotional bundles, and discount coupons<br>across all centers.|
|R4.3|The system shall allow the Marketing Officer to view applicants, enrolled students<br>alongside their courses, payment status, and intake conversion alerts/funnels<br>across regional centers.|
|R4.4|The system shall allow the Marketing Officer to manage storefront banners,<br>announcements, broadcast notifications, newsletter subscribers, and<br>demand/center analytics without granting destructive access to backups, RBAC<br>roles, staff CRUD, or venue operations.|



**Page** 15 **of** 24 

Software Requirements Specification | Version 3.0 

Doc ID: OUT-IEMT-SRS-SCLMS-001 

**THE OPEN UNIVERSITY OF TANZANIA (IEMT) — SCLMS SRS** 

## **R5 Director and Deputy Director (DR)** 

|**Ref**|**Requirement Description**|
|---|---|
|R5.1|The system shall allow the Director and Deputy Director to sign in, sign out,<br>view/edit profile, and change password.|
|R5.2|The system shall provide cross-branch executive dashboards displaying all<br>**Active**|
||**Scheduled Classes**<br>across regional centers, center-by-center enrollment and<br>collection rankings, and financial receivables summaries.|
|R5.3|The system shall enable the Director and Deputy Director to view, filter, and audit|
||the complete list of<br>**Ready and Issued Certificates**<br>, pending instructor<br>applications (with approve/reject workflows), executive reports, and security audit<br>logs.|



## **R6 Instructor / Tutor (IN)** 

|**Ref**|**Requirement Description**|
|---|---|
|R6.1|The system shall allow the Instructor to sign in, sign out, view/update profile, and<br>change password.|
|R6.2|The system shall allow the Instructor to author courses, topics, sovereign videos,<br>documents, live classes, quizzes, question banks, and assignments.-<br>participate in<br>discussion forum, assessment and marks assignment|
|R6.3|The system shall allow the Instructor to view enrolled students per course and per<br>assigned regional center, clearly distinguishing**Paid**,**Partial**, and**Unpaid**<br>learners in campus cohorts.|
|R6.4|The system shall allow the Instructor to view their class timetable, record<br>attendance manually, and generate timed QR attendance check-in codes.|
|R6.5|The system shall automatically deliver email and portal alerts to the Instructor<br>whenever student certificates reach<br>readystatus for their assigned cohorts.|
|R6.6|The system shall allow the Instructor to monitor earnings, revenue shares, and<br>submit payout withdrawal requests (including bank and Pesapal payout methods).|



## **R7 Accountant (AC)** 

|**Ref**|**Requirement Description**|
|---|---|
|R7.1|The system shall restrict the Accountant strictly to financial operations within|
||their assigned regional center (<br>branch_id).|



**Page** 16 **of** 24 

Software Requirements Specification | Version 3.0 

Doc ID: OUT-IEMT-SRS-SCLMS-001 

**THE OPEN UNIVERSITY OF TANZANIA (IEMT) — SCLMS SRS** 

|**Ref**|**Requirement Description**|
|---|---|
|R7.2|The system shall allow the Accountant to view invoices,<br>issue or regenerate IEMT Bank Transfer / Pesapal<br>control numbers,verify or reject uploaded offline payment slips, automatically<br>promote verified payments from<br>pendingto<br>completed(reconciling invoice|
||balances and installment schedules atomically), send overdue installment<br>reminders, and export financial reports.|



## **R8 Center Staff (CS)** 

|**Ref**|**Requirement Description**|
|---|---|
|R8.1|The system shall restrict Center Staff strictly to front-desk operations within their<br>assigned regional center (<br>branch_id<br>).|
|R8.2|The system shall allow Center Staff to register walk-in F2F/Hybrid applicants,|
||check timetable schedules, assist with classroom attendance marking, look up|
||certificate clearance statuses, and manage assigned learner support tickets without<br>exposing system administration or payout controls.|



## **R9 Public Storefront, Course Catalogue, Checkout, and Modular & Invoice Billing** 

|**Ref**|**Requirement Description**|
|---|---|
|R9.1|The system shall enforce delivery-mode checkout rules:<br>onlinecourses shall<br>support immediate gateway checkout (preventing unauthorized offline bypasses<br>when disabled), whereas<br>face_to_faceand<br>hybridcourses shall route learners<br>through the unified regional application form (<br>/courses/{course}/apply).|
|R9.2|The system shall support dual display currency switching (<br>TZSand<br>USD) across<br>public and admin views using configurable institutional exchange rates while<br>settling gateway charges consistently in the course's authoritative currency.|
|R9.3|The system shall support institutional fee discount rules including automatic 50%<br>staff waivers on eligible courses (e.g., Basic Computer Applications) and<br>verifiable discount attachments.|
|R9.4|The system shall auto-promote pending online transactions to<br>completedupon<br>valid Pesapal IPN/callback verification, server-side status check, or manual<br>administrative approval, and synchronize paid direct checkouts with official<br>invoice and control number records.|



**Page** 17 **of** 24 

Software Requirements Specification | Version 3.0 

Doc ID: OUT-IEMT-SRS-SCLMS-001 

**THE OPEN UNIVERSITY OF TANZANIA (IEMT) — SCLMS SRS** 

## **R10 E-Learning Delivery, MOOCs, Sovereign Video Streaming, Interactive Labs, and Assessments** 

|**Ref**|**Requirement Description**|
|---|---|
|R10.1|The system shall provide a Coursera/Udemy-style modular course player<br>organizing learning units by topics (<br>CourseTopic), lessons(<br>Lesson), quizzes<br>(<br>Quiz), assignments (<br>Assignment), and synchronous live classes (<br>LiveClass).|
|R10.2|The system shall store instructional video uploads exclusively within OUT-<br>controlled storage(<br>storage/or private OUT OUT RustFS object storage), process<br>uploaded lectures via background<br>fFFmpeg queues into adaptive multi-bitrate HLS<br>(<br>360p/<br>480p/<br>720p) streams for low-bandwidth regional connectivity, and authorize<br>playback through expiring signed streaming URLs supporting HTTP Byte-Range<br>seeking.|
|R10.3|The system shall unlock all paid curriculum lessons appropriately upon verified<br>payment and persist lesson completion, progress percentages, and sequential next-<br>unit navigation cleanly without server errors.|
|R10.4|The system shall support interactive H5P and SCORM 1.2/2004 microlearning<br>units, recording learner interactions and completion scores directly into course<br>progression and gradebooks.|
|R10.5|The system shall support self-hosted BigBlueButton virtual classrooms directly<br>via API (archiving recordings inside OUT sovereign video storage) alongside<br>external meeting URLs.|
|R10.6|The system shall support randomized quiz papers drawn from question banks,<br>CSV bulk import, Moodle XML/GIFT question-bank import, quiz retakes,<br>assignment file submissions with automated originality checking, and optional<br>LTI 1.3 / Moodle OER bridge synchronization.|



## **R11 Certification, Micro-Badges, Verification, and Corporate Cohorts** 

|**Ref**|**Requirement Description**|
|---|---|
|R11.1|The system shall evaluate certificate eligibility automatically against curriculum<br>completion, quiz passing scores, payment settlement (<br>paid), and configured<br>attendance_threshold(default<br>75%for F2F/Hybrid cohorts).|
|R11.2|The system shall generate customizable drag-and-drop PDF certificates<br>embedding unique serial identifiers and public QR verification codes (<br>/verify-<br>certificate/{code}).|
|R11.3|The system shall issue competency-aligned digital micro-badges (<br>Open Badges<br>metadata) and gamification XP/level milestones upon module and course<br>completion.|



**Page** 18 **of** 24 

Software Requirements Specification | Version 3.0 

Doc ID: OUT-IEMT-SRS-SCLMS-001 

**THE OPEN UNIVERSITY OF TANZANIA (IEMT) — SCLMS SRS** 

|**Ref**|**Requirement Description**|
|---|---|
|R11.4|The system shall support Corporate and Institutional Training Packages allowing|
||organizations to register corporate cohorts, settle consolidated invoices, assign|
||bulk learner seats/vouchers, and view corporate completion reports.|



## **R12 Notifications, Communication, Analytics, Helpdesk, and Mobile API** 

|**Ref**|**Requirement Description**|
|---|---|
|R12.1|The system shall trigger real-time bell notifications and configurable transactional<br>emails(<br>NotificationTemplate) across authentication, enrollment, invoice<br>generation, payment receipt verification, installment reminders, live class<br>reminders, support replies, and certificate readiness.|
|R12.2|The system shall provide direct real-time student-instructor messaging, per-course<br>discussion threads, public Community Q&A, student Focus Timer & Habit<br>Tracker tools, AI Study Assistant, and department-routed Support Tickets.|
|R12.3|The system shall expose tokenized Laravel Sanctum JSON endpoints (<br>/api/*) for<br>mobile applications covering course discovery, enrollment, payment verification,<br>lesson/HLS playback, offline packet download sync, quizzes, campus invoices,<br>QR attendance check-in, messaging, and instructor rosters.|



**Page** 19 **of** 24 

Software Requirements Specification | Version 3.0 

Doc ID: OUT-IEMT-SRS-SCLMS-001 

**THE OPEN UNIVERSITY OF TANZANIA (IEMT) — SCLMS SRS** 

# **5. NON-FUNCTIONAL REQUIREMENTS** 

## **5.1 Security Requirements** 

The system shall enforce preventive, detective, compensating, corrective, and recovery controls across all modules: 

### **5.1.1 Confidentiality** 

**1.** All sensitive credentials, passwords, and payment secrets shall be encrypted or hashed using industry-standard cryptographic algorithms (bcrypt >= 12 rounds for passwords; encrypted casts for stored gateway/SMTP secrets). 

**2.** The system shall provide secure self-service and administrator-assisted password update workflows during account initialization and ongoing use. 

**3.** All production traffic shall enforce HTTPS/TLS ( SESSION_SECURE_COOKIE=true , trusted reverse-proxy header validation), and web server configuration shall deny direct HTTP access to hidden dotfiles ( .env , .git ). 

**4.** Sensitive configuration and cross-branch datasets shall be strictly hidden from unauthorized roles. 

**5.** The system shall provide automated credential security lifecycle controls and password resets to minimize administrative overhead. 

### **5.1.2 Authentication** 

**6.** Accounts provisioned with temporary passwords ( force_password_reset = true ) shall be intercepted and forced to change passwords immediately on first login before accessing any portal feature. 

**7.** Passwords shall enforce complexity rules (minimum 8 characters containing mixed uppercase, lowercase, numeric, and symbolic characters). 

**8.** Access credentials shall be centrally validated across web sessions and Sanctum API tokens (auth:sanctum ). 

**9.** Passwords shall enforce configurable expiration (default maximum lifetime: **3 months / 90 days** ). 

**10.** Automated password reset workflows shall operate via time-limited signed email tokens. 

**11.** The system shall enforce login failure limits: **maximum 4 failed attempts** followed by **5 minutes of account cooldown lockout** . 

**12.** Repeated lockout thresholds ( **2 or more lockout events** ) shall escalate to administrative account suspension ( is_blocked = true ) requiring authorized administrator intervention. 

**13.** Automated security alerts and audit entries shall be generated upon lockout, inactivity timeout, and concurrent session events. 

**Page** 20 **of** 24 

Software Requirements Specification | Version 3.0 

Doc ID: OUT-IEMT-SRS-SCLMS-001 

**THE OPEN UNIVERSITY OF TANZANIA (IEMT) — SCLMS SRS** 

### **5.1.3 Log Audit and Traceability** 

**14.** All authentication events, login violations, lockouts, idle terminations, concurrent session invalidations, user blocks/unblocks, financial transactions, and role changes shall be recorded immutably in activity_log with actor identity, IP address, timestamp, and metadata. 

### **5.1.4 Information Access** 

**15.** Access to every route, controller action, and dataset shall follow RBAC and leastprivilege ("need to know") principles across all 12 roles. 

**16.** Read, write, update, export, and delete privileges shall be strictly mapped to verified Spatie permissions and CheckRole route guards. 

**17.** Permissions shall be grouped logically into institutional roles mapped to regional branch assignments. 

**18.** User session lifetimes shall be actively bounded and invalidated on sign-out, expiry, or suspension. 

**19.** Sessions shall automatically terminate after configurable user inactivity (default: **5 minutes** of idle time). 

**20.** The system shall support single-active-session enforcement, automatically invalidating prior active device sessions when an account signs in from a new device. 

### **5.1.5 Access Mode** 

**21.** End-user access shall occur strictly via authenticated HTTPS web browsers or authorized HTTPS mobile API clients. 

**22.** Direct server/SSH administrative access shall be restricted exclusively to authorized Systems Administrators using key-based authentication. 

### **5.1.6 Data Integrity and Continuity** 

**23.** The system shall preserve referential and transactional integrity across enrollments, invoices, payments, installments, and attendance logs via foreign-key constraints and database transactions. 

**24.** Automated regression and integrity test suites shall validate security, RBAC isolation, financial reconciliation, and academic workflows prior to every deployment. 

**25.** Complete financial and administrative transaction histories shall be retained with receipt numbers, timestamps, and approving user IDs. 

**26.** Web forms shall retain partially entered user form data locally in the browser across accidental interruptions or page reloads for at least **15 minutes** (form-draft-guard ). 

**Page** 21 **of** 24 

Software Requirements Specification | Version 3.0 

Doc ID: OUT-IEMT-SRS-SCLMS-001 

**THE OPEN UNIVERSITY OF TANZANIA (IEMT) — SCLMS SRS** 

## **5.2 Software Quality Attributes** 

### **5.2.1 Scalability and Modularity** 

**27.** The application shall use a modular service-oriented architecture ( app/Services/ ) supporting horizontal scaling, queued background jobs, and independent mobile/API consumers. 

**28.** The interface shall be device-aware and responsive across desktop monitors, laptops, tablets, touch screens, and mobile smartphones (including low-bandwidth mobile optimization and adaptive HLS streaming). 

**29.** Modular webhook, gateway, LTI 1.3, and REST API adapters shall allow integration with additional institutional stakeholders (such as national payment gateways, accreditation portals, and OUT academic systems) without refactoring core workflows. 

### **5.2.2 Usability** 

**30.** First-time visitors and learners shall navigate from course discovery to enrollment or payment intuitively without external training. 

**31.** Live search bars, multi-criteria filters, alphabetical sorting, and named pagination controls shall appear consistently across catalogs, directories, and dashboards. 

**32.** Clean, consistent institutional branding (OUT navy #013BA6 , secondary blue #228DDD , gold accent #F4ED2D , native Tanzanian course media) and clear visual hierarchy shall guide user actions. 

**33.** Contextual role-specific Online Help guides shall remain accessible from every portal. 

**34.** General end users shall require no formal training beyond system availability awareness to complete enrollment, payment, and learning workflows. 

**35.** Interactive controls shall support touch-screen gestures on mobile and tablet devices. 

**36.** Average administrative user onboarding/learning time for core workflows shall be **less than 1 day** . 

**37.** Client and server form validation, confirmation prompts, and conflict checks (e.g., venue/instructor timetable collisions, duplicate enrollments) shall prevent accidental operational mistakes. 

**38.** Full keyboard, mouse, and screen-reader-friendly navigation ( WCAG 2.1 AA semantics) shall be maintained across interactive templates. 

**39.** Menus, navigation groups, and drop-down lists shall use clear, domain-standard institutional terminology in English and Swahili. 

### **5.2.3 Performance and Response Time** 

**40.** Standard portal queries, filtered listings, and regional center reports shall render and return data within **8 seconds** under normal operating load, utilizing indexed SQL queries and 5-to-25-row paginated result sets. 

**Page** 22 **of** 24 

Software Requirements Specification | Version 3.0 

Doc ID: OUT-IEMT-SRS-SCLMS-001 

**THE OPEN UNIVERSITY OF TANZANIA (IEMT) — SCLMS SRS** 

# **6. SYSTEM DATA MODEL OVERVIEW** 

The relational database schema organizes the system into coherent, normalized entity groups: 

|**Domain Group**|**Core Tables**|**Key Relationships &**<br>**Responsibilities**|
|---|---|---|
|**Identity & RBAC**|users,<br>roles,<br>permissions,<br>model_has_roles,<br>role_has_permissions,<br>personal_access_tokens,<br>activity_log|Authentication credentials, security<br>lockout/expiry columns,<br>branch_id, 12<br>institutional roles, 42 permissions,<br>Sanctum tokens, audit trail|
|**Campus**<br>**Infrastructure**|branches,<br>venues,<br>countries,<br>course_assignments,<br>applicants,<br>attendance_records|17 regional centers, physical labs &<br>capacities, 239 country records, cohort<br>timetables, F2F/Hybrid applicants,<br>QR/manual attendance logs|
|**Curriculum &**<br>**Sovereign Media**|courses,<br>course_categories,<br>course_languages,<br>course_topics,<br>lessons,<br>lesson_progress,<br>live_classes,<br>media_assets|Online/F2F/Hybrid courses<br>(<br>price_currency), modular<br>topics/lessons, sovereign video/HLS<br>asset metadata, completion state,<br>BigBlueButton/live sessions|
|**Assessments &**<br>**Certification**|quizzes,<br>quiz_questions,<br>quiz_attempts,<br>quiz_attempt_answers,<br>question_banks,<br>assignments,<br>assignment_submissions,<br>certificate_templates,<br>badges|Timed quizzes, randomized banks,<br>assignments & originality scores,<br>certificate clearance status, QR serial<br>templates, Open Badges|
|**Billing & Commerce**|enrollments,<br>invoices,<br>payment_schedules,<br>payments,<br>payment_gateway_setting<br>s,<br>bundles,<br>coupons,<br>instructor_withdrawals,<br>corporate_cohorts|Cohort/course enrollments, IEMT Bank Transfer / Pesapal<br>institutional invoice reference numbers, installment<br>splits, gateway transaction logs<br>(Pesapal/Stripe/PayPal/Flutterwave/Offli<br>ne), revenue splits, corporate packages|



**Page** 23 **of** 24 

Software Requirements Specification | Version 3.0 

Doc ID: OUT-IEMT-SRS-SCLMS-001 

**THE OPEN UNIVERSITY OF TANZANIA (IEMT) — SCLMS SRS** 

|**Domain Group**|**Core Tables**|**Key Relationships &**<br>**Responsibilities**|
|---|---|---|
|**Communication, AI &**<br>**CMS**|notifications,<br>notification_templates,<br>support_tickets,<br>conversations,<br>chat_messages,<br>course_discussions,<br>community_questions,<br>ai_chat_messages,<br>focus_sessions,<br>habits,<br>platform_settings,<br>frontend_settings,<br>custom_pages,<br>menus,<br>banners|Transactional alert templates, helpdesk<br>ticketing, real-time chat, Q&A forums,<br>AI study logs, productivity tools, CMS<br>branding & site configuration|



**Page** 24 **of** 24 

Software Requirements Specification | Version 3.0 



---

## **7. Live Production Alignment (2026-12)**

- **Sovereign Storage & Backups:** All raw media (`out-media-raw`), adaptive HLS renditions (`out-media-hls`), Moodle objects (`out-moodle-objects`), and encrypted system backups (`out-backups`) run exclusively on **OUT RustFS** (`rustfs_media`, `rustfs_hls`, `rustfs_backups`). Cloudflare R2 storage is disabled.
- **Cloudflare Edge:** Used strictly for DNS zone management (`lmsout.wolinet.com`, `moodle-lmsout.wolinet.com`, `vault-lmsout.wolinet.com`), TLS termination, and static asset CDN caching.
- **Modular Pay-Per-Topic Commerce:** Courses support both full-course enrollment and per-module (`course_topic_id`) pay-per-topic enrollment across Pesapal, Stripe, PayPal, Flutterwave, and Offline Bank Transfer (**IEMT OPEN UNIVERSITY**).
- **Curriculum Hierarchy:** Structured uniformly as **Module (`course_topics`) -> Sub-Topic (`lessons` / Rich Content / HLS Video) -> Practical Activities (`assignments`) -> Self-Assessment (`quizzes` & Skills Checklists) -> Key Terms & Definitions**.
- **Active Roles vs. Future/Optional Roles:** `Super Admin`, `Admin`, `Instructor`, `Student`, `Accountant`, `Training Coordinator`, `Marketing Officer`, and `QA` are active in one-click demo/production workflows; `Director`, `Deputy Director`, `Branch Manager`, and `Staff` remain supported in RBAC schema for future expansion.
