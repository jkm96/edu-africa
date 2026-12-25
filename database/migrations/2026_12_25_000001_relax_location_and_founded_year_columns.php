<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('locations', function (Blueprint $table) {
            $table->string('region')->nullable()->change();
            $table->string('city')->nullable()->change();
        });

        // MySQL's YEAR type only covers 1901-2155; some universities are far older.
        Schema::table('institutions', function (Blueprint $table) {
            $table->unsignedSmallInteger('founded_year')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('locations', function (Blueprint $table) {
            $table->string('region')->nullable(false)->change();
            $table->string('city')->nullable(false)->change();
        });

        Schema::table('institutions', function (Blueprint $table) {
            $table->year('founded_year')->nullable()->change();
        });
    }
};
