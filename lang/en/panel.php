<?php

return [
    'status' => [
        'unverified' => 'Email not confirmed', 'pending' => 'Waiting', 'approved' => 'Approved',
        'rejected' => 'Rejected', 'reverted' => 'Undone', 'withdrawn' => 'Withdrawn',
    ],
    'status_help' => [
        'create' => [
            'unverified' => 'Open the link in the email we sent to confirm it.',
            'pending' => 'A moderator will review it.',
            'approved' => 'It is now public.',
            'rejected' => 'It was not published.',
            'reverted' => 'It was published, then taken back.',
            'withdrawn' => 'The sender took it back.',
        ],
        'update' => [
            'unverified' => 'Open the link in the email we sent to confirm it.',
            'pending' => 'A moderator will review it.',
            'approved' => "The institution's page now shows your changes.",
            'rejected' => 'Your changes were not published.',
            'reverted' => 'Your changes were published, then taken back.',
            'withdrawn' => 'The sender took it back.',
        ],
    ],
    'outcome' => [
        'approved' => 'Approved', 'rejected' => 'Rejected', 'would_approve' => 'Will be approved',
        'would_reject' => 'Will be rejected', 'skipped' => 'Skipped', 'failed' => 'Failed',
    ],
    'kind' => ['create' => 'New institution', 'update' => 'Correction'],
    'flag' => [
        'missing_source' => 'No source', 'suspicious_content' => 'Suspicious text',
        'accreditation_change' => 'Accreditation change', 'possible_duplicate' => 'Possible duplicate',
    ],
    'flag_help' => [
        'missing_source' => 'The submitter gave no page that confirms the data.',
        'suspicious_content' => 'A text field contains a web address or HTML.',
        'accreditation_change' => 'The correction changes accreditation details. Check them with the regulator.',
        'possible_duplicate' => 'An institution or another submission has a similar name or the same website.',
    ],
    'role' => ['contributor' => 'Contributor', 'partner' => 'Partner', 'moderator' => 'Moderator', 'admin' => 'Admin'],
    'type' => ['university' => 'University', 'college' => 'College', 'high_school' => 'High school', 'vocational' => 'Vocational'],
    'ownership_type' => ['public' => 'Public', 'private' => 'Private', 'religious' => 'Religious', 'ngo' => 'NGO'],
    'accreditation_status' => ['accredited' => 'Accredited', 'unaccredited' => 'Not accredited', 'unknown' => 'Unknown'],
    'level' => ['certificate' => 'Certificate', 'diploma' => 'Diploma', 'degree' => 'Degree', 'masters' => 'Masters', 'phd' => 'PhD'],
    'mode' => ['full_time' => 'Full time', 'part_time' => 'Part time', 'online' => 'Online'],
    'contact_type' => ['email' => 'Email', 'phone' => 'Phone', 'whatsapp' => 'WhatsApp', 'telegram' => 'Telegram'],
    'action' => ['created' => 'Created', 'updated' => 'Changed', 'deleted' => 'Deleted', 'restored' => 'Restored'],
    'field' => [
        'name' => 'Name', 'type' => 'Type', 'ownership_type' => 'Ownership', 'accreditation_status' => 'Accreditation',
        'accreditation_body' => 'Accredited by', 'accreditation_expires_on' => 'Accreditation ends on',
        'founded_year' => 'Founded in', 'website_url' => 'Website', 'email' => 'Email', 'phone' => 'Phone',
        'logo_url' => 'Logo address', 'source_url' => 'Source', 'last_verified_on' => 'Last verified on',
        'location_id' => 'Location number', 'slug' => 'Slug',
        'deactivated_at' => 'Deactivated on', 'deactivation_reason' => 'Reason',
        'location' => [
            'country' => 'Country', 'region' => 'Region', 'city' => 'City', 'postal_code' => 'Postal code',
            'latitude' => 'Latitude', 'longitude' => 'Longitude', 'timezone' => 'Time zone',
        ],
        'duration' => 'Duration', 'level' => 'Level', 'mode' => 'Mode', 'faculty_or_school' => 'Faculty or school',
        'entry_requirements' => 'Entry requirements', 'tuition_fee' => 'Tuition fee', 'currency' => 'Currency',
        'language_of_instruction' => 'Language', 'institution_id' => 'Institution number',
    ],
];
