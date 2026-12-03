<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('status_page_announcements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('status_page_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('body');
            $table->string('type', 20)->default('info');
            $table->boolean('is_published')->default(true);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();

            $table->index(['status_page_id', 'is_published', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('status_page_announcements');
    }
};
