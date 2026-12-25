<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tag\SyncTagsRequest;
use App\Http\Requests\Tag\UpsertTagRequest;
use App\Http\Resources\TagResource;
use App\Models\Tag;
use App\Services\Tag\TagServiceInterface;
use App\Support\ServiceResponse;

/**
 * @group Tags
 *
 * Themes used to group institutions
 */
class TagController extends Controller
{
    public function __construct(private TagServiceInterface $tagService) {}

    /**
     * List all tags.
     */
    public function index()
    {
        return $this->respond($this->tagService->index(), TagResource::class);
    }

    /**
     * Show a tag.
     */
    public function show(Tag $tag)
    {
        return $this->respond(ServiceResponse::success($tag, 'Tag retrieved successfully'), TagResource::class);
    }

    /**
     * Create a tag.
     *
     * @authenticated
     */
    public function store(UpsertTagRequest $request)
    {
        return $this->respond($this->tagService->store($request->validated()), TagResource::class, 201);
    }

    /**
     * Update a tag.
     *
     * @authenticated
     */
    public function update(UpsertTagRequest $request, Tag $tag)
    {
        return $this->respond($this->tagService->update($request->validated(), $tag), TagResource::class);
    }

    /**
     * Delete a tag.
     *
     * @authenticated
     */
    public function destroy(Tag $tag)
    {
        return $this->respond($this->tagService->destroy($tag));
    }

    /**
     * Set the tags of an institution.
     *
     * @authenticated
     */
    public function sync(SyncTagsRequest $request, string $institution)
    {
        return $this->respond($this->tagService->sync($request->validated('tags'), $institution), TagResource::class);
    }
}
