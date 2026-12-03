<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monitors', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('type', 20)->default('website');
            $table->text('url');
            $table->string('method', 10)->default('GET');
            $table->text('headers')->nullable();
            $table->text('body')->nullable();
            $table->unsignedSmallInteger('expected_status')->default(200);
            $table->string('expected_content')->nullable();
            $table->unsignedSmallInteger('timeout_seconds')->default(30);
            $table->unsignedInteger('interval_minutes')->default(5);
            $table->unsignedSmallInteger('failure_threshold')->default(3);
            $table->unsignedSmallInteger('recovery_threshold')->default(2);
            $table->boolean('is_enabled')->default(true);
            $table->string('status', 20)->default('operational');
            $table->unsignedInteger('consecutive_failures')->default(0);
            $table->unsignedInteger('consecutive_successes')->default(0);
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamp('next_check_at')->nullable();
            $table->timestamp('ssl_expires_at')->nullable();
            $table->string('ssl_issuer')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['workspace_id', 'is_enabled']);
            $table->index(['is_enabled', 'next_check_at']);
            $table->index(['workspace_id', 'status']);
        });

        Schema::create('monitor_results', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('monitor_id')->constrained()->cascadeOnDelete();
            $table->timestamp('checked_at');
            $table->string('status', 20);
            $table->unsignedSmallInteger('status_code')->nullable();
            $table->unsignedInteger('response_time_ms')->nullable();
            $table->string('error_type', 50)->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('ssl_expires_at')->nullable();
            $table->string('ssl_issuer')->nullable();
            $table->timestamps();

            $table->index(['monitor_id', 'checked_at']);
            $table->index(['workspace_id', 'checked_at']);
            $table->index(['monitor_id', 'status', 'checked_at']);
        });

        Schema::create('incidents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('monitor_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('down');
            $table->string('severity', 20)->default('major');
            $table->timestamp('started_at');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('acknowledged_at')->nullable();
            $table->foreignUuid('acknowledged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('failure_count')->default(1);
            $table->text('last_error')->nullable();
            $table->timestamps();

            $table->index(['workspace_id', 'status', 'started_at']);
            $table->index(['monitor_id', 'resolved_at']);
        });

        DB::statement('CREATE UNIQUE INDEX incidents_one_active_per_monitor ON incidents (monitor_id) WHERE resolved_at IS NULL');

        Schema::create('incident_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('incident_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30);
            $table->text('message');
            $table->jsonb('metadata')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index(['incident_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incident_events');
        Schema::dropIfExists('incidents');
        Schema::dropIfExists('monitor_results');
        Schema::dropIfExists('monitors');
    }
};
