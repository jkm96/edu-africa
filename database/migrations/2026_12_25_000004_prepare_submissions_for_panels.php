<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('submissions', function (Blueprint $table) {
            $table->timestamp('licence_accepted_at')->nullable();
            // What the submitter sent, if a moderator corrected it before approval.
            $table->json('original_payload')->nullable();
            $table->index('submitter_email');
        });
    }

    public function down(): void
    {
        Schema::table('submissions', function (Blueprint $table) {
            $table->dropIndex(['submitter_email']);
            $table->dropColumn(['licence_accepted_at', 'original_payload']);
        });
    }
};
