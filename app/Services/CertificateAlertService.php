<?php

/**
 * OUT SCLMS — Automated Certificate Clearance & Tutor Alert Service.
 *
 * @copyright 2026 Wolinet Technology (The Open University of Tanzania - OUT)
 * @author    Renatus Bernardo
 * @license   Wolinet Licence
 */

namespace App\Services;

use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;

/**
 * Scheduled Certificate-Ready Alert Service (SRS R2.7 & R6.5).
 *
 * Scans active F2F/Hybrid enrollments, promotes eligible learners to
 * certificate_status = 'ready', and dispatches email + portal notifications
 * to assigned instructors and regional coordinators.
 *
 * @author Renatus Bernardo
 */
class CertificateAlertService
{
    public function __construct(
        private readonly SrsWorkflowService $srs,
        private readonly PortalNotificationService $notifier
    ) {
    }

    /**
     * Evaluate pending certificate clearances and dispatch ready alerts.
     *
     * @return array{checked:int, promoted_ready:int, alerts_sent:int}
     */
    public function processReadyCertificateAlerts(bool $sendEmails = true): array
    {
        $enrollments = Enrollment::withoutGlobalScope('branch')
            ->with(['user', 'course.instructor', 'courseAssignment.instructor', 'branch', 'invoice'])
            ->whereIn('delivery_mode', ['face_to_face', 'hybrid'])
            ->whereIn('status', [Enrollment::STATUS_APPROVED, Enrollment::STATUS_COMPLETED])
            ->where(function ($q): void {
                $q->whereNull('certificate_status')
                    ->orWhereIn('certificate_status', ['pending', 'ready']);
            })
            ->whereNull('certificate_alert_sent_at')
            ->get();

        $checked = 0;
        $promoted = 0;
        $alertsSent = 0;

        foreach ($enrollments as $enrollment) {
            $checked++;
            if (! $this->srs->isCertificateEligible($enrollment)) {
                continue;
            }

            if ($enrollment->certificate_status !== 'ready') {
                $enrollment = $this->srs->ensureCertificate($enrollment, null, 'ready');
                $promoted++;
            }

            $recipients = collect();
            $instructor = $enrollment->courseAssignment?->instructor ?? $enrollment->course?->instructor;
            if ($instructor) {
                $recipients->push($instructor);
            }

            if ($enrollment->branch_id) {
                $coordinators = User::where('branch_id', $enrollment->branch_id)
                    ->where('is_blocked', false)
                    ->whereHas('roles', fn ($q) => $q->whereIn('name', ['coordinator', 'branch-registrar']))
                    ->get();
                $recipients = $recipients->merge($coordinators);
            }

            $recipients = $recipients->unique('id');
            $studentName = $enrollment->user?->name ?? 'Learner';
            $courseTitle = $enrollment->course?->title ?? 'Short Course';
            $branchName = $enrollment->branch?->name ?? 'Main Centre';
            $serial = $enrollment->certificate_serial ?? 'Pending';

            foreach ($recipients as $recipient) {
                $targetUrl = $recipient->isInstructor() && Route::has('instructor.campus.cohorts')
                    ? route('instructor.campus.cohorts')
                    : (Route::has('admin.campus.certificates.index') ? route('admin.campus.certificates.index') : null);

                $this->notifier->notifyUser(
                    $recipient,
                    'Certificate Ready for Clearance',
                    "{$studentName} satisfied attendance and tuition requirements for {$courseTitle} ({$branchName}). Serial: {$serial}.",
                    'success',
                    $targetUrl
                );

                if ($sendEmails && ! empty($recipient->email)) {
                    try {
                        Mail::raw(
                            "Certificate Ready Notification\n\nStudent: {$studentName}\nCourse: {$courseTitle}\nCenter: {$branchName}\nSerial: {$serial}",
                            fn ($m) => $m->to($recipient->email)->subject("Certificate Ready for Clearance - {$courseTitle}")
                        );
                    } catch (\Throwable $e) {
                        Log::warning('Certificate alert email failed', [
                            'enrollment_id' => $enrollment->id,
                            'recipient_id' => $recipient->id,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
                $alertsSent++;
            }

            $enrollment->update(['certificate_alert_sent_at' => now()]);
        }

        return [
            'checked' => $checked,
            'promoted_ready' => $promoted,
            'alerts_sent' => $alertsSent,
        ];
    }
}
