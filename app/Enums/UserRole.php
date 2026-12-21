<?php

namespace App\Enums;

enum UserRole: string
{
    use EnumHelpers;

    case SuperAdmin = 'super_admin';
    case Exhibitor = 'exhibitor';
}
