<?php

namespace App\Services\Tag;

use App\Http\Requests\Tag\SyncTagsRequest;
use App\Http\Requests\Tag\UpsertTagRequest;
use App\Models\Tag;

interface TagServiceInterface
{
    public function index();

    public function show(Tag $tag);

    public function store(UpsertTagRequest $request);

    public function update(UpsertTagRequest $request, Tag $tag);

    public function destroy(Tag $tag);

    public function sync(SyncTagsRequest $request, string $institutionId);
}
