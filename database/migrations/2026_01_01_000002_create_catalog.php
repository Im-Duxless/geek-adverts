<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('categories')->restrictOnDelete();
            $table->unsignedBigInteger('parent_scope')->storedAs('COALESCE(parent_id, 0)');
            $table->string('name', 120);
            $table->string('slug', 150)->unique();
            $table->unique(['parent_scope', 'name']);
        });
        Schema::create('adverts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->text('body');
            $table->decimal('price', 10, 2);
            $table->unsignedInteger('views')->default(0);
            $table->string('status', 16);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'category_id', 'created_at', 'id']);
            $table->index(['user_id', 'status']);
            $table->index(['created_at', 'id']);
            $table->index(['price', 'id']);
            $table->index(['views', 'id']);
        });
        Schema::create('advert_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('advert_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->unsignedSmallInteger('position');
            $table->unique(['advert_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('advert_photos');
        Schema::dropIfExists('adverts');
        Schema::dropIfExists('categories');
    }
};
