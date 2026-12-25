<?php

namespace App\Services\Tag;

use App\Models\Institution;
use App\Models\Tag;
use App\Support\BaseService;
use App\Support\ServiceResponse;
use Illuminate\Support\Facades\DB;

class TagService extends BaseService implements TagServiceInterface
{
    public function index(): ServiceResponse
    {
        return $this->execute(
            fn () => Tag::orderBy('name')->get(),
            'Unable to retrieve tags',
            'Tags retrieved successfully'
        );
    }

    public function store(array $data): ServiceResponse
    {
        return $this->execute(fn () => Tag::create($data), 'Unable to create the tag', 'Tag created successfully');
    }

    public function update(array $data, Tag $tag): ServiceResponse
    {
        return $this->execute(function () use ($data, $tag) {
            $tag->update($data);

            return $tag;
        }, 'Unable to update the tag', 'Tag updated successfully');
    }

    public function destroy(Tag $tag): ServiceResponse
    {
        return $this->execute(function () use ($tag) {
            $tag->delete();
        }, 'Unable to delete the tag', 'Tag deleted successfully');
    }

    public function sync(array $slugs, string $institutionId): ServiceResponse
    {
        return $this->execute(function () use ($slugs, $institutionId) {
            $institution = Institution::findByIdOrSlugOrFail($institutionId);
            $ids = Tag::whereIn('slug', $slugs)->pluck('id');

            DB::transaction(function () use ($institution, $ids) {
                $changes = $institution->tags()->sync($ids);

                // Clients that use updated_since must see tag changes too.
                if (array_filter($changes)) {
                    $institution->touch();
                }
            });

            return $institution->tags()->orderBy('name')->get();
        }, 'Unable to update the tags', 'Tags updated successfully');
    }
}
