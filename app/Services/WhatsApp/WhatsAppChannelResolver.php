<?php

namespace App\Services\WhatsApp;

use App\Enums\WhatsAppMode;
use App\Enums\WhatsAppSkipReason;
use App\Models\Exhibitor;
use App\Models\WhatsAppAccount;
use App\Models\WhatsAppTemplate;

/**
 * Which account + template to use for an exhibitor's thank-you message:
 * global switch -> exhibitor mode -> account (default or the exhibitor's own; must be
 * active) -> template (exhibitor override -> account default). Never throws: anything
 * missing becomes a skip reason that is logged on the message.
 */
class WhatsAppChannelResolver
{
    public function resolve(Exhibitor $exhibitor): ChannelResolution
    {
        if (! settings()->bool('whatsapp.enabled')) {
            return ChannelResolution::skip(WhatsAppSkipReason::GloballyDisabled);
        }

        $mode = $exhibitor->whatsapp_mode ?? WhatsAppMode::Default;

        if ($mode === WhatsAppMode::Disabled) {
            return ChannelResolution::skip(WhatsAppSkipReason::ExhibitorDisabled);
        }

        if ($mode === WhatsAppMode::Custom) {
            $account = $exhibitor->whatsapp_account_id
                ? WhatsAppAccount::query()->whereKey($exhibitor->whatsapp_account_id)->where('owner_exhibitor_id', $exhibitor->id)->first()
                : null;
            if (! $account) {
                return ChannelResolution::skip(WhatsAppSkipReason::CustomAccountMissing);
            }
            if (! $account->is_active) {
                return ChannelResolution::skip(WhatsAppSkipReason::CustomAccountInactive, $account);
            }
        } else {
            $account = WhatsAppAccount::default();
            if (! $account) {
                return ChannelResolution::skip(WhatsAppSkipReason::NoDefaultAccount);
            }
            if (! $account->is_active) {
                return ChannelResolution::skip(WhatsAppSkipReason::DefaultAccountInactive, $account);
            }
        }

        $template = $this->template($exhibitor, $account);
        if (! $template) {
            return ChannelResolution::skip(WhatsAppSkipReason::NoTemplate, $account);
        }

        return new ChannelResolution($account, $template);
    }

    private function template(Exhibitor $exhibitor, WhatsAppAccount $account): ?WhatsAppTemplate
    {
        if ($exhibitor->whatsapp_template_id) {
            $override = WhatsAppTemplate::query()
                ->whereKey($exhibitor->whatsapp_template_id)
                ->where('whatsapp_account_id', $account->id)
                ->where('is_active', true)
                ->first();
            if ($override) {
                return $override;
            }
        }

        return $account->templates()->where('is_active', true)->where('is_default', true)->first();
    }
}
