<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('animals', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('species_id')->constrained()->cascadeOnDelete();
            $table->foreignId('enclosure_id')->nullable()->constrained()->nullOnDelete();
            $table->date('birth_date')->nullable();
            $table->string('sex');
            $table->decimal('weight_kg', 6, 2)->nullable();
            $table->string('health_status')->default('healthy');
            $table->text('special_needs')->nullable();
            $table->boolean('is_hand_reared')->default(false);
            $table->json('traits')->nullable();
            $table->json('tags')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('animals');
    }
};
