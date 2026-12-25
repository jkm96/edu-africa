<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Contact\UpsertContactRequest;
use App\Http\Resources\ContactResource;
use App\Services\Contact\ContactServiceInterface;

/**
 * @group Contacts
 *
 * Contact channels of an institution
 */
class ContactController extends Controller
{
    public function __construct(private ContactServiceInterface $contactService) {}

    /**
     * List an institution's contacts.
     */
    public function index(string $institution)
    {
        return $this->respond($this->contactService->index($institution), ContactResource::class);
    }

    /**
     * Show a contact.
     */
    public function show(string $institution, int $contact)
    {
        return $this->respond($this->contactService->show($institution, $contact), ContactResource::class);
    }

    /**
     * Add a contact.
     *
     * @authenticated
     */
    public function store(UpsertContactRequest $request, string $institution)
    {
        return $this->respond($this->contactService->store($request->validated(), $institution), ContactResource::class, 201);
    }

    /**
     * Update a contact.
     *
     * @authenticated
     */
    public function update(UpsertContactRequest $request, string $institution, int $contact)
    {
        return $this->respond($this->contactService->update($request->validated(), $institution, $contact), ContactResource::class);
    }

    /**
     * Delete a contact.
     *
     * @authenticated
     */
    public function destroy(string $institution, int $contact)
    {
        return $this->respond($this->contactService->destroy($institution, $contact));
    }
}
