<?php

namespace App\Services\Contact;

use App\Http\Requests\Contact\UpsertContactRequest;

interface ContactServiceInterface
{
    public function index(string $institutionId);

    public function show(string $institutionId, int $contactId);

    public function store(UpsertContactRequest $request, string $institutionId);

    public function update(UpsertContactRequest $request, string $institutionId, int $contactId);

    public function destroy(string $institutionId, int $contactId);
}
