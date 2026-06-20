<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seats', function (Blueprint $table) {
            $table->id();
            
            $table->foreignId('trip_id')->constrained('trips')->onDelete('cascade');
            $table->foreignId('trip_section_id')->constrained('trip_sections')->onDelete('cascade');
            $table->string('passenger_name');
            $table->string('passenger_cpf');
            
            $table->integer('seat_number');
            $table->date('trip_date');
            $table->time('trip_time')->nullable(); 
            
            // Financeiro
            $table->decimal('amount_paid', 10, 2);
            
            $table->timestamps();

            // Reforça que o assento é único e impede a duplicidade na venda
            $table->unique(['trip_id', 'seat_number', 'trip_date'], 'unique_seat_per_trip_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seats');
    }
};