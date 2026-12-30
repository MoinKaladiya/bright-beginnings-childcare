<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('groups', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('description', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('children', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->index();
            $table->date('dateOfBirth');
            $table->string('guardianName', 100);
            $table->string('guardianPhone', 10);
            $table->string('guardianEmail')->nullable();
            $table->date('enrolmentDate');
            $table->foreignId('group_id')->constrained()->restrictOnDelete();
            $table->string('emergencyContactName', 100);
            $table->string('emergencyContactPhone', 10);
            $table->string('emergencyRelationship', 60)->nullable();
            $table->string('address', 500)->nullable();
            $table->string('status', 20)->default('Active')->index();
            $table->date('lastAttendanceDate')->nullable();
            $table->timestamps();
        });

        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->date('holidayDate')->unique();
            $table->timestamps();
        });

        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained()->cascadeOnDelete();
            $table->date('attendanceDate')->index();
            $table->string('status', 10);
            $table->string('remarks', 255)->nullable();
            $table->timestamps();
            $table->unique(['child_id', 'attendanceDate']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('attendances');
        Schema::dropIfExists('holidays');
        Schema::dropIfExists('children');
        Schema::dropIfExists('groups');
    }
};
