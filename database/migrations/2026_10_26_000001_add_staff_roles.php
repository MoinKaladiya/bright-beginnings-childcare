<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('staffAdmin');
            $table->boolean('isActive')->default(true);
        });
        DB::table('users')->where('id', DB::table('users')->min('id'))->update(['role' => 'headAdmin']);
        Schema::table('attendances', function (Blueprint $table) {
            $table->foreignId('updatedBy')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropForeign(['updatedBy']);
            $table->dropColumn('updatedBy');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'isActive']);
        });
    }
};
