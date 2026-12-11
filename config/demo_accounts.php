<?php

/**
 * Application configuration for demo_accounts.
 *
 * @author Renatus Bernardo
 */

return [
    'domain' => 'lsmout.ac.tz',
    'default_password' => 'password',

    /*
    |--------------------------------------------------------------------------
    | One-Click Demo Accounts Across All RBAC Roles & Isolation Scopes
    |--------------------------------------------------------------------------
    | Used by AdminSeeder and the /login quick-access panel
    | so credentials, RBAC permissions, and branch/portal isolation stay aligned.
    */
    'roles' => [
        // ──────────────── Cross-Branch & Global Governance (2) ────────────────
        [
            'spatie_role' => 'super-admin',
            'role' => 'admin',
            'group' => 'global',
            'label' => 'System Admin',
            'name' => 'System Administrator',
            'email' => 'sysadmin@lsmout.ac.tz',
            'password' => 'password',
            'branch_name' => null,
            'icon' => 'fa-solid fa-server',
            'scope_type' => 'global',
            'scope_badge' => 'Global • All 17 Branches & IT',
            'short_rbac' => 'Unrestricted administrative governance, IT, security, roles, backups, courses & finance',
            'allowed_modules' => 'All 17 Branches, Courses, Bundles, Finance, Staff & IT Security, Roles, Backups, Audit Logs, CMS, Settings',
            'restricted_from' => 'None — full cross-branch administrative, academic, finance & IT governance',
        ],
        [
            'spatie_role' => 'marketing-officer',
            'role' => 'admin',
            'group' => 'global',
            'label' => 'Marketing Officer',
            'name' => 'Marketing Officer',
            'email' => 'marketing@lsmout.ac.tz',
            'password' => 'password',
            'branch_name' => null,
            'icon' => 'fa-solid fa-bullhorn',
            'scope_type' => 'global',
            'scope_badge' => 'Cross-Branch • Growth',
            'short_rbac' => 'Applicants, courses, bundles, coupons, CMS & campaigns',
            'allowed_modules' => 'All-Center Applicants, Courses, Bundles, Coupons, Frontend CMS, Banners, Notifications, Reports',
            'restricted_from' => 'Blocked (403): Venues, Timetables, Attendance, Branches, Roles, Staff, Backups, Audit Logs',
        ],

        // ──────────────── Branch-Isolated Staff (2) ────────────────
        [
            'spatie_role' => 'coordinator',
            'role' => 'admin',
            'group' => 'branch',
            'label' => 'Coordinator',
            'name' => 'Regional Coordinator (Singida)',
            'email' => 'coordinator@lsmout.ac.tz',
            'password' => 'password',
            'branch_name' => 'Singida Regional Center',
            'icon' => 'fa-solid fa-calendar-check',
            'scope_type' => 'branch',
            'scope_badge' => 'Branch: Singida Center',
            'short_rbac' => 'Singida courses, venues, schedules, attendance & clearances',
            'allowed_modules' => 'Singida Applicants, Venues, Timetables, Attendance, Courses, Countries, Clearances, Reports',
            'restricted_from' => 'Isolated to Singida Regional Center only; blocked (403) from Invoices, Installments, Payments, Staff, Roles, Settings',
        ],
        [
            'spatie_role' => 'accountant',
            'role' => 'admin',
            'group' => 'branch',
            'label' => 'Accountant',
            'name' => 'Branch Accountant (OUT HQ)',
            'email' => 'accountant@lsmout.ac.tz',
            'password' => 'password',
            'branch_name' => 'OUT Headquarters',
            'icon' => 'fa-solid fa-file-invoice-dollar',
            'scope_type' => 'branch',
            'scope_badge' => 'Branch: OUT Headquarters',
            'short_rbac' => 'HQ invoices, payments, installments & financial reports',
            'allowed_modules' => 'HQ Invoices, Billing, Payments, Installments, Coupons, Withdrawals, Finance Reports',
            'restricted_from' => 'Isolated to OUT Headquarters only; blocked (403) from Applicants, Venues, Timetables, Courses, Staff, Roles',
        ],

        // ──────────────── Academic Delivery & Learner Portals (2) ────────────────
        [
            'spatie_role' => 'instructor',
            'role' => 'instructor',
            'group' => 'portal',
            'label' => 'Tutor / Instructor',
            'name' => 'Prof. Daniel Carter',
            'email' => 'instructor@lsmout.ac.tz',
            'password' => 'password',
            'branch_name' => 'OUT Headquarters',
            'icon' => 'fa-solid fa-chalkboard-user',
            'scope_type' => 'portal',
            'scope_badge' => 'Portal: /instructor/* Only',
            'short_rbac' => 'Assigned courses, campus Paid/Unpaid roster & attendance',
            'allowed_modules' => 'Own Courses & Materials, Assigned Campus Classes, Attendance Marking, Fee Status Roster, Earnings',
            'restricted_from' => 'Portal-isolated to /instructor/*; blocked (403) on all /admin/* & /student/* routes',
        ],
        [
            'spatie_role' => 'student',
            'role' => 'student',
            'group' => 'portal',
            'label' => 'Student',
            'name' => 'Alex Rivera',
            'email' => 'student@lsmout.ac.tz',
            'password' => 'password',
            'branch_name' => 'OUT Headquarters',
            'icon' => 'fa-solid fa-graduation-cap',
            'scope_type' => 'portal',
            'scope_badge' => 'Portal: /student/* Only',
            'short_rbac' => 'Own enrolled courses, campus timetable, invoices & certs',
            'allowed_modules' => 'My Courses, Campus Timetable, Invoices, Official Payment Receipts, QR Certificates, Support Tickets',
            'restricted_from' => 'Self-isolated to own learner records in /student/*; blocked (403) on all /admin/* & /instructor/* routes',
        ],
    ],
];
