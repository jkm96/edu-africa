<?php

namespace App\Services\Tag;

use App\Models\Tag;
use App\Support\ServiceResponse;

interface TagServiceInterface
{
    /** data: Collection<Tag> */
    public function index(): ServiceResponse;

    /** data: Tag */
    public function store(array $data): ServiceResponse;

    /** data: Tag */
    public function update(array $data, Tag $tag): ServiceResponse;

    public function destroy(Tag $tag): ServiceResponse;

    /** data: Collection<Tag>, all tags the institution now has */
    public function sync(array $slugs, string $institutionId): ServiceResponse;
}
