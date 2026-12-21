<?php

namespace App\Enums;

enum WhatsAppSkipReason: string
{
    use EnumHelpers;

    case GloballyDisabled = 'globally_disabled';
    case ExhibitorDisabled = 'exhibitor_disabled';
    case NoDefaultAccount = 'no_default_account';
    case DefaultAccountInactive = 'default_account_inactive';
    case CustomAccountMissing = 'custom_account_missing';
    case CustomAccountInactive = 'custom_account_inactive';
    case NoTemplate = 'no_template';
    case InvalidNumber = 'invalid_number';
}
