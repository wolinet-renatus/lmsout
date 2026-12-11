<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('payment_gateway_settings')) {
            DB::table('payment_gateway_settings')
                ->whereIn('identifier', ['stripe', 'flutterwave'])
                ->delete();
        }

        if (Schema::hasTable('payments')) {
            $dropCols = array_values(array_filter([
                'stripe_payment_intent_id',
                'stripe_client_secret',
                'flutterwave_transaction_id',
                'flutterwave_tx_ref',
            ], fn (string $col) => Schema::hasColumn('payments', $col)));

            if (!empty($dropCols)) {
                Schema::table('payments', function (Blueprint $table) use ($dropCols) {
                    $table->dropColumn($dropCols);
                });
            }
        }

        if (Schema::hasTable('users')) {
            $userDropCols = array_values(array_filter([
                'stripe_connect_account_id',
                'stripe_connect_onboarded',
            ], fn (string $col) => Schema::hasColumn('users', $col)));

            if (!empty($userDropCols)) {
                Schema::table('users', function (Blueprint $table) use ($userDropCols) {
                    $table->dropColumn($userDropCols);
                });
            }
        }
    }

    public function down(): void
    {
        // Stripe and Flutterwave gateways are permanently retired.
    }
};
