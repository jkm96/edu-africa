<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('institutions', function (Blueprint $table) {
            $table->timestamp('deactivated_at')->nullable()->index();
            $table->string('deactivation_reason', 500)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('institutions', function (Blueprint $table) {
            $table->dropIndex(['deactivated_at']);
            $table->dropColumn(['deactivated_at', 'deactivation_reason']);
        });
    }
};
