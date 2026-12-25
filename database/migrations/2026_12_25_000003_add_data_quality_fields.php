<?php

use App\Utils\Countries;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('institutions', function (Blueprint $table) {
            $table->string('accreditation_body')->nullable();
            $table->date('accreditation_expires_on')->nullable();
            $table->string('source_url')->nullable();
            $table->date('last_verified_on')->nullable();
            $table->index('type');
            $table->index('ownership_type');
            $table->index('accreditation_status');
            $table->index('updated_at');
        });

        Schema::table('programs', fn (Blueprint $table) => $table->index('updated_at'));
        Schema::table('locations', fn (Blueprint $table) => $table->index(['country', 'region', 'city']));

        // Country names become ISO codes. Unknown names are kept, and logged for fixing by hand.
        foreach (DB::table('locations')->distinct()->pluck('country') as $country) {
            $code = Countries::codeFor($country);

            $code === null
                ? Log::warning("Location country \"{$country}\" has no known ISO code")
                : DB::table('locations')->where('country', $country)->update(['country' => $code]);
        }
    }

    public function down(): void
    {
        foreach (Countries::NAMES as $code => $name) {
            DB::table('locations')->where('country', $code)->update(['country' => $name]);
        }

        Schema::table('locations', fn (Blueprint $table) => $table->dropIndex(['country', 'region', 'city']));
        Schema::table('programs', fn (Blueprint $table) => $table->dropIndex(['updated_at']));

        Schema::table('institutions', function (Blueprint $table) {
            $table->dropIndex(['type']);
            $table->dropIndex(['ownership_type']);
            $table->dropIndex(['accreditation_status']);
            $table->dropIndex(['updated_at']);
            $table->dropColumn(['accreditation_body', 'accreditation_expires_on', 'source_url', 'last_verified_on']);
        });
    }
};
