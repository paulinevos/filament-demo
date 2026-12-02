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
        Schema::create('enclosure_keeper', function (Blueprint $table) {
            $table->foreignId('enclosure_id')->constrained()->cascadeOnDelete();
            $table->foreignId('keeper_id')->constrained()->cascadeOnDelete();
            $table->string('role')->nullable();
            $table->date('assigned_at')->nullable();
            $table->primary(['enclosure_id', 'keeper_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('enclosure_keeper');
    }
};
