{{-- Shared credential fields (admin accounts and an exhibitor's own account). Secrets are never rendered back. --}}
@php $isNew = ! $account->exists; @endphp
<x-form.select name="provider" label="Provider" :options="\App\Enums\WhatsAppProviderType::options()" :value="$account->provider" required />
<x-form.input name="api_base_url" label="API URL" :value="$account->api_base_url" type="url"
              hint="Mart2Meta: the full send-template URL from your Mart2Meta panel (…/api/{UID}/contact/send-template). Meta Cloud: leave blank for https://graph.facebook.com." />
<x-form.input name="phone_number_id" label="Phone number ID" :value="$account->phone_number_id" autocomplete="off" />
<x-form.input name="api_version" label="Graph API version (Meta only)" :value="$account->api_version" placeholder="v21.0" />
<x-form.input name="business_account_id" label="WhatsApp Business Account ID (optional)" :value="$account->business_account_id" autocomplete="off" />
<x-form.input name="access_token" type="password" label="Access token" autocomplete="new-password"
              :hint="$isNew ? 'Stored encrypted.' : 'Current: '.\App\Models\WhatsAppAccount::mask($account->access_token).'. Leave blank to keep it.'" />
<x-form.input name="app_secret" type="password" label="App secret (Meta webhook signature)" autocomplete="new-password"
              :hint="$isNew ? 'Needed only for Meta delivery-status webhooks.' : 'Current: '.\App\Models\WhatsAppAccount::mask($account->app_secret).'. Leave blank to keep it.'" />
<x-form.input name="webhook_verify_token" type="password" label="Webhook verify token" autocomplete="new-password"
              :hint="$isNew ? 'Any random string (16+ characters) that you also paste in Meta.' : 'Current: '.\App\Models\WhatsAppAccount::mask($account->webhook_verify_token).'. Leave blank to keep it.'" />
