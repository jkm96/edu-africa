<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Moves moderators and admins from users to a table of their own.
 */
return new class extends Migration
{
    /**
     * SQLite rebuilds tables to change foreign keys. Inside a transaction it cannot switch the keys
     * off for that, and would clear the columns that point at the rebuilt table.
     */
    public $withinTransaction = false;

    private const STAFF = ['moderator', 'admin'];

    private const USER = 'App\\Models\\User';

    private const ADMIN = 'App\\Models\\Admin';

    private const COLUMNS = [
        'name', 'email', 'password', 'role', 'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at',
        'password_set_at', 'disabled_at', 'session_version', 'remember_token', 'created_at', 'updated_at',
    ];

    public function up(): void
    {
        Schema::create('admins', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('role', 20)->default('moderator');
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
            $table->timestamp('password_set_at')->nullable();
            $table->timestamp('disabled_at')->nullable();
            // Raising this number signs the admin out everywhere.
            $table->unsignedInteger('session_version')->default(0);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('admin_password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::table('submissions', function (Blueprint $table) {
            $table->foreignId('admin_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
            $table->dropForeign(['reviewed_by']);
        });
        Schema::table('revisions', fn (Blueprint $table) => $table->foreignId('admin_id')->nullable()->after('user_id')->constrained()->nullOnDelete());

        DB::transaction(function () {
            $staff = fn () => DB::table('users')->whereIn('role', self::STAFF);

            // The ids stay the same, so invitations that were already sent still lead to the right person.
            DB::table('admins')->insertUsing(['id', ...self::COLUMNS], $staff()->select('id', ...self::COLUMNS));

            foreach (['submissions', 'revisions'] as $table) {
                DB::table($table)->whereIn('user_id', $staff()->select('id'))
                    ->update(['admin_id' => DB::raw('user_id')]);
                DB::table($table)->whereNotNull('admin_id')->update(['user_id' => null]);
            }

            // Reviewers who are no longer staff have no admin account to point at.
            DB::table('submissions')->whereNotNull('reviewed_by')
                ->whereNotIn('reviewed_by', DB::table('admins')->select('id'))
                ->update(['reviewed_by' => null]);

            DB::table('personal_access_tokens')->where('tokenable_type', self::USER)
                ->whereIn('tokenable_id', $staff()->select('id'))
                ->update(['tokenable_type' => self::ADMIN]);

            $staff()->delete();
        });

        Schema::table('submissions', fn (Blueprint $table) => $table->foreign('reviewed_by')->references('id')->on('admins')->nullOnDelete());
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn([
            'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at', 'password_set_at',
        ]));
    }

    public function down(): void
    {
        $shared = DB::table('admins')->whereIn('email', DB::table('users')->select('email'))->pluck('email');

        if ($shared->isNotEmpty()) {
            throw new RuntimeException('Nothing was changed. These addresses are in both users and admins, so delete or rename one of each first: '.$shared->implode(', '));
        }

        Schema::table('users', function (Blueprint $table) {
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
            $table->timestamp('password_set_at')->nullable();
        });
        Schema::table('submissions', fn (Blueprint $table) => $table->dropForeign(['reviewed_by']));

        DB::transaction(function () {
            // The ids may be taken by now, so the accounts get new ones and are matched by email.
            DB::table('users')->insertUsing(
                [...self::COLUMNS, 'email_verified_at'],
                DB::table('admins')->select([...self::COLUMNS, 'password_set_at as verified_at'])
            );
            $newId = fn (string $column) => DB::raw("(select users.id from users join admins on admins.email = users.email where admins.id = {$column})");

            foreach (['submissions', 'revisions'] as $table) {
                DB::table($table)->whereNotNull('admin_id')->update(['user_id' => $newId("{$table}.admin_id")]);
            }

            DB::table('submissions')->whereNotNull('reviewed_by')->update(['reviewed_by' => $newId('submissions.reviewed_by')]);

            DB::table('personal_access_tokens')->where('tokenable_type', self::ADMIN)
                ->update(['tokenable_id' => $newId('personal_access_tokens.tokenable_id'), 'tokenable_type' => self::USER]);
        });

        Schema::table('submissions', function (Blueprint $table) {
            $table->foreign('reviewed_by')->references('id')->on('users')->nullOnDelete();
            $table->dropConstrainedForeignId('admin_id');
        });
        Schema::table('revisions', fn (Blueprint $table) => $table->dropConstrainedForeignId('admin_id'));
        Schema::dropIfExists('admin_password_reset_tokens');
        Schema::dropIfExists('admins');
    }
};
