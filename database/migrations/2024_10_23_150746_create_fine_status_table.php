<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fine_status', function (Blueprint $table) {
            $table->id();
            $table->string('student_matricNumber')->unique();
            $table->text('fine_details');
            $table->date('fine_date');
            $table->time('fine_time');
            $table->string('fine_status');
            $table->json('kesalahan')->nullable();
            $table->string('nama_pelajar')->nullable();
            $table->string('kod_program')->nullable();
            $table->string('kolej')->nullable();
            $table->string('fakulti')->nullable();
            $table->timestamps();

            $table->foreign('student_matricNumber')->references('matric_number')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fine_status');
    }
};
