<?php

use App\Support\Database\ZooMigration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends ZooMigration
{
    public function up(): void
    {
        Schema::table('species', function (Blueprint $table) {
            $table->unsignedInteger('health_checks_count')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('species', function (Blueprint $table) {
            $table->dropColumn('health_checks_count');
        });
    }
};
