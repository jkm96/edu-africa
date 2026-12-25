<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Contact\UpsertContactRequest;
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
        return $this->contactService->index($institution);
    }

    /**
     * Show a contact.
     */
    public function show(string $institution, int $contact)
    {
        return $this->contactService->show($institution, $contact);
    }

    /**
     * Add a contact.
     *
     * @authenticated
     */
    public function store(UpsertContactRequest $request, string $institution)
    {
        return $this->contactService->store($request, $institution);
    }

    /**
     * Update a contact.
     *
     * @authenticated
     */
    public function update(UpsertContactRequest $request, string $institution, int $contact)
    {
        return $this->contactService->update($request, $institution, $contact);
    }

    /**
     * Delete a contact.
     *
     * @authenticated
     */
    public function destroy(string $institution, int $contact)
    {
        return $this->contactService->destroy($institution, $contact);
    }
}
