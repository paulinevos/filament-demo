<?php

use App\Support\Database\ZooMigration;
use App\Support\Database\ZooModelAlias;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feedings are embedded in the animal documents on MongoDB, so only SQL needs
 * a table for them.
 */
return new class extends ZooMigration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (ZooModelAlias::usesMongoDb()) {
            return;
        }

        Schema::create('feedings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('animal_id')->constrained()->cascadeOnDelete();
            $table->date('fed_at');
            $table->string('food');
            $table->decimal('portion_kg', 6, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (ZooModelAlias::usesMongoDb()) {
            return;
        }

        Schema::dropIfExists('feedings');
    }
};
