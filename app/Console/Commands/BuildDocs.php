<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class BuildDocs extends Command
{
    protected $signature = 'docs:build';

    protected $description = 'Write the API documentation. Use a database with sample data only';

    public function handle(): int
    {
        if ($this->call('scribe:generate') !== self::SUCCESS) {
            return self::FAILURE;
        }

        // Scribe leaves these in storage, which is not in git. The site serves the copies in docs/.
        foreach (['openapi.yaml', 'collection.json'] as $file) {
            $this->write(base_path("docs/{$file}"), (string) Storage::disk('local')->get("scribe/{$file}"));
        }

        // The page must show the address of the site it runs on, not of the computer that made it.
        $view = resource_path('views/scribe/index.blade.php');
        $this->write($view, str_replace(
            (string) config('scribe.base_url'),
            "{{ rtrim(config('app.url'), '/') }}",
            (string) file_get_contents($view),
        ));

        return self::SUCCESS;
    }

    private function write(string $path, string $contents): void
    {
        if ($contents === '' || file_put_contents($path, $contents) === false) {
            throw new RuntimeException("Could not write {$path}");
        }
    }
}
