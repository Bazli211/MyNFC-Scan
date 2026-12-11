<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fines', function (Blueprint $table) {
            $table->id();
            $table->string('student_matricNum');
            $table->string('sticker_id');
            $table->date('fine_date');
            $table->string('location');
            $table->time('fine_time');
            $table->string('comment')->nullable();
            $table->json('kesalahan');
            $table->string('vehiclePlateNum')->nullable();
            $table->string('vehicle_type')->nullable();
            $table->string('vehicle_brand')->nullable();
            $table->string('session')->nullable();
            $table->string('nama_pelajar')->nullable();
            $table->string('kod_program')->nullable();
            $table->string('fakulti')->nullable();
            $table->string('kolej')->nullable();
            $table->string('student_status')->nullable();
            $table->string('di_kunci_di_saman');
            $table->string('dikompaun');
            $table->date('compounded_expiration')->nullable();
            $table->timestamps();

            $table->foreign('student_matricNum')->references('matric_number')->on('users');
            $table->index('sticker_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fines');
    }
};
