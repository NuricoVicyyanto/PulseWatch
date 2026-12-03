<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Subscription billing is disabled temporarily. Keep every workspace on
     * the limited free plan until the billing module is re-enabled.
     */
    public function up(): void
    {
        DB::table('subscriptions')->update([
            'plan_id' => 'free',
            'status' => 'active',
        ]);
    }

    public function down(): void
    {
        // No automatic upgrade path is defined.
    }
};
