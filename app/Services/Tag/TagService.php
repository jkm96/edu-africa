<?php

namespace App\Services\Tag;

use App\Http\Requests\Tag\SyncTagsRequest;
use App\Http\Requests\Tag\UpsertTagRequest;
use App\Http\Resources\TagResource;
use App\Models\Institution;
use App\Models\Tag;
use App\Utils\Helpers\ResponseHelpers;
use Illuminate\Support\Facades\DB;

class TagService implements TagServiceInterface
{
    public function index()
    {
        return ResponseHelpers::ConvertToJsonResponseWrapper(
            TagResource::collection(Tag::orderBy('name')->get()),
            'Tags retrieved successfully',
            200
        );
    }

    public function show(Tag $tag)
    {
        return ResponseHelpers::ConvertToJsonResponseWrapper(new TagResource($tag), 'Tag retrieved successfully', 200);
    }

    public function store(UpsertTagRequest $request)
    {
        $tag = Tag::create($request->validated());

        return ResponseHelpers::ConvertToJsonResponseWrapper(new TagResource($tag), 'Tag created successfully', 201);
    }

    public function update(UpsertTagRequest $request, Tag $tag)
    {
        $tag->update($request->validated());

        return ResponseHelpers::ConvertToJsonResponseWrapper(new TagResource($tag), 'Tag updated successfully', 200);
    }

    public function destroy(Tag $tag)
    {
        $tag->delete();

        return ResponseHelpers::ConvertToJsonResponseWrapper(null, 'Tag deleted successfully', 200);
    }

    public function sync(SyncTagsRequest $request, string $institutionId)
    {
        $institution = Institution::findByIdOrSlugOrFail($institutionId);
        $ids = Tag::whereIn('slug', $request->validated('tags'))->pluck('id');

        DB::transaction(function () use ($institution, $ids) {
            $changes = $institution->tags()->sync($ids);

            // Clients that use updated_since must see tag changes too.
            if (array_filter($changes)) {
                $institution->touch();
            }
        });

        return ResponseHelpers::ConvertToJsonResponseWrapper(
            TagResource::collection($institution->tags()->orderBy('name')->get()),
            'Tags updated successfully',
            200
        );
    }
}
