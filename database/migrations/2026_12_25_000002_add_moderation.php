<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('contributor');
        });

        Schema::table('institutions', fn (Blueprint $table) => $table->softDeletes());
        Schema::table('programs', fn (Blueprint $table) => $table->softDeletes());

        Schema::create('submissions', function (Blueprint $table) {
            $table->id();
            $table->ulid('reference')->unique();
            $table->string('kind', 20);
            $table->string('status', 20)->index();
            $table->foreignId('institution_id')->nullable()->constrained()->nullOnDelete();
            $table->json('payload');
            $table->string('source_url')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('submitter_email')->nullable();
            $table->string('dedupe_key', 64)->nullable()->index();
            $table->string('ip_hash', 64)->nullable();
            $table->ulid('batch_id')->nullable()->index();
            $table->json('flags')->nullable();
            $table->timestamp('checked_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('rejection_reason', 500)->nullable();
            $table->string('last_error', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('revisions', function (Blueprint $table) {
            $table->id();
            $table->morphs('revisionable');
            $table->string('action', 20);
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('submission_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('revisions');
        Schema::dropIfExists('submissions');
        Schema::table('programs', fn (Blueprint $table) => $table->dropSoftDeletes());
        Schema::table('institutions', fn (Blueprint $table) => $table->dropSoftDeletes());
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('role'));
    }
};
