<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_channels', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('name');
            $table->text('config')->nullable();
            $table->boolean('is_enabled')->default(true);
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->unique(['workspace_id', 'type', 'name']);
            $table->index(['workspace_id', 'is_enabled']);
        });

        Schema::create('notification_preferences', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('event', 40);
            $table->boolean('email_enabled')->default(true);
            $table->boolean('telegram_enabled')->default(true);
            $table->timestamps();

            $table->index(['workspace_id', 'event']);
        });

        DB::statement("CREATE UNIQUE INDEX notification_preferences_unique ON notification_preferences (workspace_id, COALESCE(user_id::text, '*'), event)");

        Schema::create('notification_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('incident_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('channel_id')->nullable()->constrained('notification_channels')->nullOnDelete();
            $table->string('event', 40);
            $table->string('channel_type', 20);
            $table->string('recipient')->nullable();
            $table->string('status', 20)->default('pending');
            $table->text('error')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['workspace_id', 'created_at']);
            $table->index(['incident_id', 'event']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_logs');
        Schema::dropIfExists('notification_preferences');
        Schema::dropIfExists('notification_channels');
    }
};
