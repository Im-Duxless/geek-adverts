<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('advert_services', fn (Blueprint $table) => $table->timestamp('attached_at')->nullable()->index());
        DB::table('advert_services')->update(['attached_at' => DB::raw('starts_at')]);
        Schema::table('advert_services', fn (Blueprint $table) => $table->timestamp('attached_at')->nullable(false)->change());
    }

    public function down(): void
    {
        Schema::table('advert_services', fn (Blueprint $table) => $table->dropColumn('attached_at'));
    }
};
