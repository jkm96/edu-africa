<?php

namespace App\Models;

use App\Utils\Enums\ProgramLevel;
use App\Utils\Enums\ProgramMode;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;

class Program extends Model
{
    use HasFactory;

    protected $fillable = [
        'institution_id',
        'name',
        'slug',
        'level',
        'mode',
        'duration',
        'faculty_or_school',
        'entry_requirements',
        'tuition_fee',
        'currency',
        'language_of_instruction',
    ];

    protected static function booted()
    {
        static::creating(function ($program) {
            if (empty($program->slug)) {
                $program->slug = Str::slug($program->name.'-'.uniqid());
            }
        });
    }

    protected $casts = [
        'level' => ProgramLevel::class,
        'mode' => ProgramMode::class,
    ];

    public function institution()
    {
        return $this->belongsTo(Institution::class);
    }

    public static function findByIdOrSlug(int|string $key): ?self
    {
        return ctype_digit((string) $key)
            ? static::find((int) $key)
            : static::where('slug', $key)->first();
    }

    public static function findByIdOrSlugOrFail(int|string $key): self
    {
        return static::findByIdOrSlug($key)
            ?? throw (new ModelNotFoundException)->setModel(static::class, [$key]);
    }
}
