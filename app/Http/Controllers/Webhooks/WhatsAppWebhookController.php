<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\WhatsAppAccount;
use App\Services\WhatsApp\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Meta Cloud API webhook: one URL per account (/webhooks/whatsapp/{uuid}). */
class WhatsAppWebhookController extends Controller
{
    public function __invoke(Request $request, WhatsAppAccount $account, WhatsAppService $whatsapp): Response
    {
        if ($request->isMethod('get')) {
            return $this->verify($request, $account);
        }

        $secret = (string) $account->app_secret;
        $signature = (string) $request->header('X-Hub-Signature-256');
        $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $secret);

        if ($secret === '' || $signature === '' || ! hash_equals($expected, $signature)) {
            return response('Invalid signature', 403);
        }

        $updated = 0;
        foreach ((array) $request->input('entry', []) as $entry) {
            foreach ((array) ($entry['changes'] ?? []) as $change) {
                foreach ((array) ($change['value']['statuses'] ?? []) as $status) {
                    if (is_array($status) && $whatsapp->applyWebhookStatus($account, $status)) {
                        $updated++;
                    }
                }
            }
        }

        return response('OK', 200);
    }

    private function verify(Request $request, WhatsAppAccount $account): Response
    {
        $token = (string) $account->webhook_verify_token;

        if ($request->query('hub_mode') === 'subscribe' && $token !== '' && hash_equals($token, (string) $request->query('hub_verify_token'))) {
            return response((string) $request->query('hub_challenge'), 200)->header('Content-Type', 'text/plain');
        }

        return response('Forbidden', 403);
    }
}
