<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Vets always live on SQLite, whichever connection the zoo domain uses, so
 * that they are a SQL parent reaching a MongoDB chain.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('sqlite')->create('vets', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::connection('sqlite')->dropIfExists('vets');
    }
};
