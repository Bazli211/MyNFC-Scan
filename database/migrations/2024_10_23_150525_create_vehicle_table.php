<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('vehiclePlateNum')->unique();
            $table->string('vehicle_type');
            $table->string('vehicle_brand');
            $table->string('motorcycle_model')->nullable();
            $table->string('car_model')->nullable();
            $table->date('sticker_date');
            $table->string('vehicle_color');
            $table->date('roadtax_date');
            $table->string('student_matricNumber')->nullable()->unique();
            $table->string('status_register')->nullable();
            $table->timestamps();

            $table->foreign('student_matricNumber')->references('matric_number')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
