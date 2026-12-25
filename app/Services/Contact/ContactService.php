<?php

namespace App\Services\Contact;

use App\Http\Requests\Contact\UpsertContactRequest;
use App\Http\Resources\ContactResource;
use App\Models\Contact;
use App\Models\Institution;
use App\Utils\Helpers\ResponseHelpers;

class ContactService implements ContactServiceInterface
{
    public function index(string $institutionId)
    {
        $contacts = Institution::findByIdOrSlugOrFail($institutionId)->contacts()->orderBy('id')->get();

        return ResponseHelpers::ConvertToJsonResponseWrapper(
            ContactResource::collection($contacts),
            'Contacts retrieved successfully',
            200
        );
    }

    public function show(string $institutionId, int $contactId)
    {
        return $this->respond($this->find($institutionId, $contactId), 'Contact retrieved successfully');
    }

    public function store(UpsertContactRequest $request, string $institutionId)
    {
        $contact = Institution::findByIdOrSlugOrFail($institutionId)->contacts()->create($request->validated());

        return $this->respond($contact, 'Contact created successfully', 201);
    }

    public function update(UpsertContactRequest $request, string $institutionId, int $contactId)
    {
        $contact = $this->find($institutionId, $contactId);
        $contact->update($request->validated());

        return $this->respond($contact, 'Contact updated successfully');
    }

    public function destroy(string $institutionId, int $contactId)
    {
        $this->find($institutionId, $contactId)->delete();

        return ResponseHelpers::ConvertToJsonResponseWrapper(null, 'Contact deleted successfully', 200);
    }

    private function find(string $institutionId, int $contactId): Contact
    {
        return Institution::findByIdOrSlugOrFail($institutionId)->contacts()->findOrFail($contactId);
    }

    private function respond(Contact $contact, string $message, int $status = 200)
    {
        return ResponseHelpers::ConvertToJsonResponseWrapper(new ContactResource($contact), $message, $status);
    }
}
