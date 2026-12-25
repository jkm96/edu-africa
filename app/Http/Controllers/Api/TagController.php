<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tag\SyncTagsRequest;
use App\Http\Requests\Tag\UpsertTagRequest;
use App\Models\Tag;
use App\Services\Tag\TagServiceInterface;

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
        return $this->tagService->index();
    }

    /**
     * Show a tag.
     */
    public function show(Tag $tag)
    {
        return $this->tagService->show($tag);
    }

    /**
     * Create a tag.
     *
     * @authenticated
     */
    public function store(UpsertTagRequest $request)
    {
        return $this->tagService->store($request);
    }

    /**
     * Update a tag.
     *
     * @authenticated
     */
    public function update(UpsertTagRequest $request, Tag $tag)
    {
        return $this->tagService->update($request, $tag);
    }

    /**
     * Delete a tag.
     *
     * @authenticated
     */
    public function destroy(Tag $tag)
    {
        return $this->tagService->destroy($tag);
    }

    /**
     * Set the tags of an institution.
     *
     * @authenticated
     */
    public function sync(SyncTagsRequest $request, string $institution)
    {
        return $this->tagService->sync($request, $institution);
    }
}
