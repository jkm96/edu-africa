<?php

namespace App\Console\Commands;

use App\Models\Institution;
use App\Models\Program;
use App\Utils\Countries;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class ExportData extends Command
{
    protected $signature = 'data:export';

    protected $description = 'Write the public dataset to CSV and JSON files';

    public function handle(): int
    {
        // The nightly run and one started in the panel must not write the same files at once.
        return Cache::lock('data:export', 3600)->block(30, $this->exportAll(...));
    }

    private function exportAll(): int
    {
        Storage::disk('local')->makeDirectory('exports');

        $this->export('institutions', Institution::active()->with('location', 'tags'), fn (Institution $institution) => [
            'id' => $institution->id,
            'slug' => $institution->slug,
            'name' => $institution->name,
            'type' => $institution->type->value,
            'ownership_type' => $institution->ownership_type->value,
            'accreditation_status' => $institution->accreditation_status?->value,
            'accreditation_body' => $institution->accreditation_body,
            'accreditation_expires_on' => $institution->accreditation_expires_on,
            'founded_year' => $institution->founded_year,
            'website_url' => $institution->website_url,
            'email' => $institution->email,
            'phone' => $institution->phone,
            'country' => $institution->location->country,
            'country_name' => Countries::name($institution->location->country),
            'region' => $institution->location->region,
            'city' => $institution->location->city,
            'latitude' => $institution->location->latitude,
            'longitude' => $institution->location->longitude,
            'tags' => $institution->tags->pluck('slug')->implode('|'),
            'source_url' => $institution->source_url,
            'last_verified_on' => $institution->last_verified_on,
            'updated_at' => $institution->updated_at?->toIso8601String(),
        ]);

        $this->export('programs', Program::visible(), fn (Program $program) => [
            'id' => $program->id,
            'institution_id' => $program->institution_id,
            'slug' => $program->slug,
            'name' => $program->name,
            'level' => $program->level->value,
            'mode' => $program->mode?->value,
            'duration' => $program->duration,
            'faculty_or_school' => $program->faculty_or_school,
            'entry_requirements' => $program->entry_requirements,
            'tuition_fee' => $program->tuition_fee,
            'currency' => $program->currency,
            'language_of_instruction' => $program->language_of_instruction,
            'updated_at' => $program->updated_at?->toIso8601String(),
        ]);

        return self::SUCCESS;
    }

    private function export(string $name, Builder $query, callable $row): void
    {
        $directory = Storage::disk('local')->path('exports');
        $csv = fopen("{$directory}/{$name}.csv.tmp", 'w');
        $json = fopen("{$directory}/{$name}.json.tmp", 'w');
        $count = 0;
        fwrite($json, '[');

        foreach ($query->lazyById(500) as $model) {
            $values = $row($model);

            if ($count === 0) {
                fputcsv($csv, array_keys($values), escape: '');
            }

            fputcsv($csv, array_map($this->safeCell(...), $values), escape: '');
            fwrite($json, ($count++ ? ",\n" : "\n").json_encode($values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        }

        fwrite($json, "\n]\n");
        fclose($csv);
        fclose($json);

        // Renaming is atomic, so nobody downloads a half-written file.
        rename("{$directory}/{$name}.csv.tmp", "{$directory}/{$name}.csv");
        rename("{$directory}/{$name}.json.tmp", "{$directory}/{$name}.json");
        $this->info("{$count} {$name} exported.");
    }

    /**
     * Stop spreadsheets from running submitted text as a formula. Numbers and phone numbers are left alone.
     */
    private function safeCell(mixed $value): mixed
    {
        return is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) && ! preg_match('/^[+-][\d\s().-]+$/', $value)
            ? "'".$value
            : $value;
    }
}
