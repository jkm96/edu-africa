<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Utils\Countries;
use App\Utils\Enums\AccreditationStatus;
use App\Utils\Enums\ContactType;
use App\Utils\Enums\InstitutionType;
use App\Utils\Enums\OwnershipType;
use App\Utils\Enums\ProgramLevel;
use App\Utils\Enums\ProgramMode;
use App\Utils\Helpers\ResponseHelpers;
use Illuminate\Support\Facades\Storage;

/**
 * @group Reference data
 */
class ReferenceController extends Controller
{
    /**
     * List countries and their codes.
     */
    public function countries()
    {
        $countries = array_map(
            fn ($code, $name) => ['code' => $code, 'name' => $name],
            array_keys(Countries::NAMES),
            Countries::NAMES
        );

        return ResponseHelpers::ConvertToJsonResponseWrapper($countries, 'Countries retrieved successfully', 200);
    }

    /**
     * List the values that fields with fixed choices accept.
     */
    public function values()
    {
        return ResponseHelpers::ConvertToJsonResponseWrapper([
            'institution_type' => InstitutionType::values(),
            'ownership_type' => OwnershipType::values(),
            'accreditation_status' => AccreditationStatus::values(),
            'program_level' => ProgramLevel::values(),
            'program_mode' => ProgramMode::values(),
            'contact_type' => ContactType::values(),
        ], 'Reference values retrieved successfully', 200);
    }

    /**
     * Download the whole dataset.
     *
     * Rebuilt every night. Use this instead of reading every page.
     *
     * @urlParam file string required One of institutions.csv, institutions.json, programs.csv, programs.json. Example: institutions.csv
     *
     * @response 200 scenario="File download" {}
     */
    public function export(string $file)
    {
        abort_unless(Storage::disk('local')->exists("exports/{$file}"), 404);

        return response()->download(Storage::disk('local')->path("exports/{$file}"))->setAutoEtag();
    }
}
