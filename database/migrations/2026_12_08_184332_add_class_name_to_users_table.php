<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'class_name')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('class_name', 60)->nullable()->after('phone');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'class_name')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('class_name');
            });
        }
    }
};
