<?php

namespace App\Services\Contact;

use App\Models\Contact;
use App\Models\Institution;
use App\Support\BaseService;
use App\Support\ServiceResponse;

class ContactService extends BaseService implements ContactServiceInterface
{
    public function index(string $institutionId): ServiceResponse
    {
        return $this->execute(
            fn () => Institution::findActiveOrFail($institutionId)->contacts()->orderBy('id')->get(),
            'Unable to retrieve contacts',
            'Contacts retrieved successfully'
        );
    }

    public function show(string $institutionId, int $contactId): ServiceResponse
    {
        return $this->execute(
            fn () => Institution::findActiveOrFail($institutionId)->contacts()->findOrFail($contactId),
            'Unable to retrieve the contact',
            'Contact retrieved successfully'
        );
    }

    public function store(array $data, string $institutionId): ServiceResponse
    {
        return $this->execute(
            fn () => Institution::findByIdOrSlugOrFail($institutionId)->contacts()->create($data),
            'Unable to create the contact',
            'Contact created successfully'
        );
    }

    public function update(array $data, string $institutionId, int $contactId): ServiceResponse
    {
        return $this->execute(function () use ($data, $institutionId, $contactId) {
            $contact = $this->find($institutionId, $contactId);
            $contact->update($data);

            return $contact;
        }, 'Unable to update the contact', 'Contact updated successfully');
    }

    public function destroy(string $institutionId, int $contactId): ServiceResponse
    {
        return $this->execute(function () use ($institutionId, $contactId) {
            $this->find($institutionId, $contactId)->delete();
        }, 'Unable to delete the contact', 'Contact deleted successfully');
    }

    private function find(string $institutionId, int $contactId): Contact
    {
        return Institution::findByIdOrSlugOrFail($institutionId)->contacts()->findOrFail($contactId);
    }
}
