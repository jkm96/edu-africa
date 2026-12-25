<?php

namespace App\Utils\Enums;

enum SubmissionKind: string
{
    case CREATE = 'create';
    case UPDATE = 'update';
}
