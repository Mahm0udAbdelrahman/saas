<?php

namespace App\Enums;

enum Role: string
{
    /** Center owner or solo teacher: full access, manages staff. */
    case Owner = 'owner';
    /** Teacher working inside a center: sees only their own groups. */
    case Teacher = 'teacher';
    /** Assistant / secretary: registers students, takes attendance, collects fees. */
    case Assistant = 'assistant';
}
