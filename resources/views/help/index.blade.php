@extends($layout)

@section('title', 'Online Help & FAQs — ' . site_name())

@section($layout === 'layouts.admin' ? 'main-content' : 'content')
@php
    $isStudentView = !$user || $user->role === 'student';
    $isInstructorView = $user && $user->role === 'instructor';
    $isAdminView = $user && $user->isAdmin();
@endphp
<div class="{{ $layout === 'layouts.admin' ? '' : 'container-fluid py-3' }}">
    <!-- Compact Role-Aware Header -->
    <div class="card border shadow-sm rounded-4 mb-4">
        <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="d-inline-flex align-items-center justify-content-center rounded-3 flex-shrink-0"
                     style="width: 46px; height: 46px; background: rgba(1, 59, 166, 0.1); color: #013ba6;">
                    <i class="fa-solid fa-circle-question fa-lg"></i>
                </div>
                <div>
                    <h1 class="h5 fw-bold text-dark mb-1">{{ site_name() }} Help &amp; FAQs</h1>
                    <p class="text-muted small mb-0">
                        Tailored guide for <strong>{{ $user->name }}</strong>
                        (<span class="badge bg-primary-subtle text-primary border">{{ $roleName }}</span>)
                    </p>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                @if($isStudentView)
                    <a href="{{ route('student.tickets.create') }}" class="btn btn-sm btn-primary rounded-pill px-3">
                        <i class="fa-solid fa-headset me-1"></i> Contact Support
                    </a>
                @endif
                <a href="{{ url()->previous() }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">Back</a>
            </div>
        </div>
    </div>

    <div class="row g-4">
        @if($isStudentView)
            <!-- Student-Only Workflows -->
            <div class="col-lg-5">
                <div class="card border shadow-sm rounded-4 h-100">
                    <div class="card-header bg-white border-bottom py-3">
                        <h2 class="h6 fw-bold text-primary mb-0"><i class="fa-solid fa-graduation-cap me-2"></i>Student Quick Guide</h2>
                    </div>
                    <div class="card-body small">
                        <div class="mb-3 pb-3 border-bottom">
                            <div class="fw-bold text-dark mb-1"><i class="fa-solid fa-play-circle text-primary me-1"></i> Modular Learning &amp; Free Previews</div>
                            <p class="text-muted mb-0">Open any online course and click <strong>Enroll &amp; Access Modules</strong> to enter the player right away. Watch free modules immediately or unlock individual paid modules anytime.</p>
                        </div>
                        <div class="mb-3 pb-3 border-bottom">
                            <div class="fw-bold text-dark mb-1"><i class="fa-solid fa-credit-card text-success me-1"></i> Payments &amp; Invoices</div>
                            <p class="text-muted mb-0">Pay per module or full course using Mobile Money / Cards (Pesapal) or <strong>IEMT OPEN UNIVERSITY Bank Transfer</strong>. Track all receipts in <em>Campus Invoices</em>.</p>
                        </div>
                        <div>
                            <div class="fw-bold text-dark mb-1"><i class="fa-solid fa-certificate text-warning me-1"></i> Quizzes, Assignments &amp; Certificates</div>
                            <p class="text-muted mb-0">Complete module quizzes and practical activities to earn your QR-verified <code>OUT-CERT-...</code> certificate under <em>My Certificates</em>.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Student FAQs Accordion -->
            <div class="col-lg-7">
                <div class="card border shadow-sm rounded-4 h-100">
                    <div class="card-header bg-white border-bottom py-3">
                        <h2 class="h6 fw-bold text-primary mb-0"><i class="fa-solid fa-comments-question me-2"></i>Frequently Asked Questions (FAQs)</h2>
                    </div>
                    <div class="card-body p-3">
                        <div class="accordion accordion-flush" id="studentFaqAccordion">
                            <div class="accordion-item">
                                <h3 class="accordion-header">
                                    <button class="accordion-button fw-semibold small" type="button" data-bs-toggle="collapse" data-bs-target="#sFaq1">
                                        Can I watch free modules before paying for the rest of a course?
                                    </button>
                                </h3>
                                <div id="sFaq1" class="accordion-collapse collapse show" data-bs-parent="#studentFaqAccordion">
                                    <div class="accordion-body small text-muted">
                                        Yes. Click <strong>Enroll &amp; Access Modules</strong> on any online course to open the learning workspace. Free modules play immediately, and you can unlock individual paid modules whenever you are ready.
                                    </div>
                                </div>
                            </div>
                            <div class="accordion-item">
                                <h3 class="accordion-header">
                                    <button class="accordion-button collapsed fw-semibold small" type="button" data-bs-toggle="collapse" data-bs-target="#sFaq2">
                                        How do I pay for a specific module or upload a bank slip?
                                    </button>
                                </h3>
                                <div id="sFaq2" class="accordion-collapse collapse" data-bs-parent="#studentFaqAccordion">
                                    <div class="accordion-body small text-muted">
                                        Click <strong>Unlock This Module</strong> on any locked topic inside the course player. Choose Pesapal (M-Pesa, Tigo Pesa, Airtel Money, Card) for instant unlock, or upload your <strong>IEMT OPEN UNIVERSITY</strong> bank transfer receipt for verification.
                                    </div>
                                </div>
                            </div>
                            <div class="accordion-item">
                                <h3 class="accordion-header">
                                    <button class="accordion-button collapsed fw-semibold small" type="button" data-bs-toggle="collapse" data-bs-target="#sFaq3">
                                        Where do I download and verify my certificate?
                                    </button>
                                </h3>
                                <div id="sFaq3" class="accordion-collapse collapse" data-bs-parent="#studentFaqAccordion">
                                    <div class="accordion-body small text-muted">
                                        Once all required lessons, quizzes, and assignments are completed, visit <strong>Earned Certificates</strong> in your sidebar to download your PDF. Anyone can verify it at <strong>Verify Certificate</strong> using the printed serial number or QR code.
                                    </div>
                                </div>
                            </div>
                            <div class="accordion-item">
                                <h3 class="accordion-header">
                                    <button class="accordion-button collapsed fw-semibold small" type="button" data-bs-toggle="collapse" data-bs-target="#sFaq4">
                                        Why was I signed out or asked to reset my password?
                                    </button>
                                </h3>
                                <div id="sFaq4" class="accordion-collapse collapse" data-bs-parent="#studentFaqAccordion">
                                    <div class="accordion-body small text-muted">
                                        For your security, idle sessions expire automatically and only one active browser session is permitted at a time. Passwords must be at least 8 characters with uppercase, lowercase, numbers, and symbols.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @elseif($isInstructorView)
            <!-- Instructor-Only Workflows & FAQs -->
            <div class="col-lg-6">
                <div class="card border shadow-sm rounded-4 h-100">
                    <div class="card-header bg-white border-bottom py-3"><h2 class="h6 fw-bold text-primary mb-0">Instructor Guide</h2></div>
                    <div class="card-body small">
                        <ul class="mb-0">
                            <li class="mb-2"><strong>Course Builder (Module &rarr; Sub-Topic):</strong> Author Modules with Sub-Topics, Practical Activities, Self-Assessment Quizzes, and Key Terms, or use <em>Add OUT/IEMT Module Template</em>.</li>
                            <li class="mb-2"><strong>Adaptive Video Vault:</strong> Uploaded lecture videos stream via private signed URLs and auto-transcode to Adaptive HLS (360p/480p/720p).</li>
                            <li class="mb-0"><strong>Campus Attendance &amp; Grading:</strong> Track Paid vs Unpaid rosters, run QR attendance check-ins, and review assignment submissions.</li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card border shadow-sm rounded-4 h-100">
                    <div class="card-header bg-white border-bottom py-3"><h2 class="h6 fw-bold text-primary mb-0">Instructor FAQs</h2></div>
                    <div class="card-body small">
                        <p class="mb-2"><strong>How does modular pricing work?</strong> Set individual modules as Free or Paid in Step 2 (Curriculum) so learners can sample free modules and purchase specific modules.</p>
                        <p class="mb-0"><strong>How do payouts work?</strong> Request withdrawals in your Instructor Dashboard using Pesapal or bank details once balances clear.</p>
                    </div>
                </div>
            </div>
        @elseif($isAdminView)
            <!-- Admin / Staff Workflows & Security Policies -->
            <div class="col-lg-6">
                <div class="card border shadow-sm rounded-4 h-100">
                    <div class="card-header bg-white border-bottom py-3"><h2 class="h6 fw-bold text-primary mb-0">Administration, Center &amp; Academic Operations</h2></div>
                    <div class="card-body small">
                        <ul class="mb-0">
                            <li class="mb-2"><strong>Campus &amp; Intake:</strong> Manage regional centers, venues (double-booking protected), timetables, offline bank slip verification, and certificate clearances.</li>
                            <li class="mb-2"><strong>Sovereign Infrastructure:</strong> Monitor OUT RustFS buckets, Adaptive HLS workers, and OUT Moodle Bridge sync in <em>Sovereign Vault &amp; Moodle</em>.</li>
                            <li class="mb-0"><strong>Reports &amp; Audit Logs:</strong> Export PDF/Excel/CSV center and financial reports and review immutable security audit logs.</li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card border shadow-sm rounded-4 h-100">
                    <div class="card-header bg-white border-bottom py-3"><h2 class="h6 fw-bold text-primary mb-0">Security &amp; Governance Policies (SRS Section 5.1)</h2></div>
                    <div class="card-body small">
                        <ul class="mb-0">
                            <li class="mb-2"><strong>RBAC &amp; Branch Isolation:</strong> Permissions and regional center scopes are enforced via Spatie roles, <code>CheckRole</code>, and <code>BranchScoped</code> models.</li>
                            <li class="mb-2"><strong>Session &amp; Lockout Controls:</strong> Idle timeouts, temporary lockouts on repeated failed logins, and forced first-login password resets protect staff accounts.</li>
                            <li class="mb-0"><strong>Form Draft Recovery:</strong> Unsaved non-password form data is cached locally for 15 minutes across accidental refreshes.</li>
                        </ul>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
