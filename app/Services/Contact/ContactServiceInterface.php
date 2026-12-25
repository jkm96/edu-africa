<?php

namespace App\Services\Contact;

use App\Support\ServiceResponse;

interface ContactServiceInterface
{
    /** data: Collection<Contact> */
    public function index(string $institutionId): ServiceResponse;

    /** data: Contact */
    public function show(string $institutionId, int $contactId): ServiceResponse;

    /** data: Contact */
    public function store(array $data, string $institutionId): ServiceResponse;

    /** data: Contact */
    public function update(array $data, string $institutionId, int $contactId): ServiceResponse;

    public function destroy(string $institutionId, int $contactId): ServiceResponse;
}
