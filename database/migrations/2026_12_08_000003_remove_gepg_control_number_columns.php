<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('invoices')) {
            if (Schema::hasColumn('invoices', 'control_number')) {
                try {
                    Schema::table('invoices', function (Blueprint $table) {
                        $table->dropUnique('invoices_control_number_unique');
                    });
                } catch (\Throwable) {
                    // Index may have a custom or already-dropped name
                }
            }

            Schema::table('invoices', function (Blueprint $table) {
                if (Schema::hasColumn('invoices', 'control_number_generated_at')) {
                    $table->dropColumn('control_number_generated_at');
                }
                if (Schema::hasColumn('invoices', 'control_number')) {
                    $table->dropColumn('control_number');
                }
            });
        }

        if (Schema::hasTable('payments')) {
            DB::table('payments')
                ->where('payment_method', 'control_number')
                ->update(['payment_method' => 'bank_transfer']);
        }

        if (Schema::hasTable('payment_gateway_settings')) {
            DB::table('payment_gateway_settings')
                ->where('type', 'offline')
                ->update([
                    'name' => 'Bank Transfer / Campus Desk',
                    'offline_instructions' => 'Pay via approved university bank transfer or campus finance desk and upload your payment receipt in the Student Portal for verification.',
                ]);
        }

        if (Schema::hasTable('notification_templates')) {
            DB::table('notification_templates')
                ->where('key', 'invoice_control_number')
                ->update([
                    'name' => 'Campus Invoice Issued',
                    'subject' => 'Your OUT LMS Invoice ({invoice_number})',
                    'body' => "Hello {student_name},\n\nYour registration for {course_title} at {branch_name} is confirmed as pending payment.\n\nInvoice Number: {invoice_number}\nAmount Due: {amount_due}\nDue Date: {due_date}\n\nYou may pay online or upload your bank payment receipt via your Student Portal.",
                ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('invoices')) {
            Schema::table('invoices', function (Blueprint $table) {
                if (! Schema::hasColumn('invoices', 'control_number')) {
                    $table->string('control_number', 32)->nullable()->unique()->after('invoice_number');
                }
                if (! Schema::hasColumn('invoices', 'control_number_generated_at')) {
                    $table->timestamp('control_number_generated_at')->nullable()->after('control_number');
                }
            });
        }
    }
};
