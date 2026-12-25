<?php

namespace App\Utils\Enums;

enum SubmissionStatus: string
{
    case UNVERIFIED = 'unverified';
    case PENDING = 'pending';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';
    case REVERTED = 'reverted';
    case WITHDRAWN = 'withdrawn';
}
