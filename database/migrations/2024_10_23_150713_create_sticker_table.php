<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stickers', function (Blueprint $table) {
            $table->id();
            $table->string('unique_id', 50)->unique();
            $table->string('student_matricNumber');
            $table->string('status_sticker');
            $table->date('requested_date');
            $table->dateTime('accepted_date')->nullable();
            $table->dateTime('expired_date')->nullable();
            $table->timestamps();

            $table->foreign('student_matricNumber')->references('matric_number')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stickers');
    }
};
