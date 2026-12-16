<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('decline_reasons', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->boolean('requires_comment')->default(false);
        });
        Schema::create('advert_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('advert_id')->constrained()->cascadeOnDelete();
            $table->foreignId('moderator_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('decline_reason_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('from_status', 16);
            $table->string('to_status', 16);
            $table->text('comment')->nullable();
            $table->timestamp('created_at');
        });
        Schema::create('advert_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('advert_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('disabled_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('type', 16);
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->decimal('price', 10, 2);
            $table->timestamp('disabled_at')->nullable();
            $table->index(['advert_id', 'type', 'disabled_at', 'ends_at']);
            $table->index(['type', 'starts_at']);
        });
        Schema::create('export_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('moderator_id')->constrained('users')->restrictOnDelete();
            $table->json('filters');
            $table->unsignedInteger('row_count');
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('export_logs');
        Schema::dropIfExists('advert_services');
        Schema::dropIfExists('advert_status_history');
        Schema::dropIfExists('decline_reasons');
    }
};
