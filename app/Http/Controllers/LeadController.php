<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class LeadController extends Controller
{
    public function form()
    {
        return view('lead', ['brand' => config('lead.brand'), 'canScan' => filled(config('lead.gemini.key'))]);
    }

    public function list()
    {
        return view('leads', [
            'brand' => config('lead.brand'),
            'leads' => Lead::latest('id')->paginate(50),
        ]);
    }

    /* ---------- visiting card scan (Gemini) ---------- */
    public function scan(Request $request)
    {
        $request->validate(['card' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192']]);

        $key = config('lead.gemini.key');
        if (blank($key)) {
            return response()->json(['message' => 'GEMINI_API_KEY is not configured.'], 422);
        }

        $file = $request->file('card');
        $prompt = "This is a photo of a business card. Extract: name (the person's name, not company), "
            . "mobile (mobile number; if several numbers prefer the mobile; digits only), company. "
            . "Use an empty string if not clearly visible. Never guess.";

        try {
            $res = Http::withHeaders(['x-goog-api-key' => $key])->timeout(40)->post(
                'https://generativelanguage.googleapis.com/v1beta/models/' . config('lead.gemini.model') . ':generateContent',
                [
                    'contents' => [['parts' => [
                        ['text' => $prompt],
                        ['inline_data' => ['mime_type' => $file->getMimeType(), 'data' => base64_encode(file_get_contents($file->getRealPath()))]],
                    ]]],
                    'generationConfig' => [
                        'temperature' => 0,
                        'responseMimeType' => 'application/json',
                        'responseSchema' => [
                            'type' => 'OBJECT',
                            'properties' => [
                                'name' => ['type' => 'STRING'],
                                'mobile' => ['type' => 'STRING'],
                                'company' => ['type' => 'STRING'],
                            ],
                            'required' => ['name', 'mobile', 'company'],
                        ],
                    ],
                ]
            );

            if ($res->status() === 429) {
                return response()->json(['message' => 'Gemini has reached its usage limit. Try again later or enter the details manually.'], 422);
            }
            if (! $res->successful()) {
                return response()->json(['message' => 'Gemini error: ' . ($res->json('error.message') ?: $res->status())], 422);
            }

            $data = json_decode((string) $res->json('candidates.0.content.parts.0.text'), true);
            if (! is_array($data)) {
                return response()->json(['message' => 'The card could not be read. Try again with a clearer photo.'], 422);
            }

            $mobile = $this->normalize($data['mobile'] ?? '');

            return response()->json([
                'name' => trim($data['name'] ?? ''),
                'mobile' => $mobile ? substr($mobile, 2) : preg_replace('/[^\d+]/', '', $data['mobile'] ?? ''),
                'company' => trim($data['company'] ?? ''),
            ]);
        } catch (Throwable $e) {
            report($e);
            return response()->json(['message' => 'Scanning failed. Please enter the details manually.'], 422);
        }
    }

    /* ---------- submit + WhatsApp ---------- */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'mobile' => ['required', 'string', 'max:20', function ($attr, $value, $fail) {
                if (! $this->normalize($value)) {
                    $fail('Please enter a valid 10-digit mobile number.');
                }
            }],
            'company' => ['nullable', 'string', 'max:150'],
            'comments' => ['nullable', 'string', 'max:1000'],
        ], [
            'name.required' => 'Name is required.',
            'mobile.required' => 'Mobile number is required.',
        ]);

        $lead = Lead::create([
            'name' => trim($data['name']),
            'mobile' => $this->normalize($data['mobile']),
            'company' => filled($data['company'] ?? null) ? trim($data['company']) : null,
            'comments' => filled($data['comments'] ?? null) ? trim($data['comments']) : null,
        ]);

        try {
            $provider = $this->sendWhatsApp($lead);
            $lead->update(['wa_status' => $provider['status'], 'wa_sent_at' => now(), 'wa_error' => null]);
        } catch (Throwable $e) {
            Log::warning('WhatsApp failed: ' . $e->getMessage());
            $lead->update(['wa_status' => 'failed', 'wa_error' => Str::limit($e->getMessage(), 400)]);
            $provider = ['status' => 'failed', 'message' => null];
        }

        return response()->json([
            'status' => $lead->wa_status,
            'error' => $lead->wa_error,
            'provider_message' => $provider['message'],
            'test_mode' => config('lead.whatsapp.driver') === 'log',
        ]);
    }

    private function sendWhatsApp(Lead $lead): array
    {
        $c = config('lead.whatsapp');

        $values = ['name' => $lead->name, 'company' => $lead->company, 'brand' => config('lead.brand')];
        $params = array_map(function ($k) use ($values) {
            $v = trim(preg_replace('/\s+/u', ' ', (string) ($values[$k] ?? '')));  // WhatsApp: no newlines
            return ['type' => 'text', 'text' => $v !== '' ? Str::limit($v, 60, '') : 'there'];
        }, $c['params']);

        if ($c['driver'] === 'log') {
            Log::info("[TEST] WhatsApp to {$lead->mobile}", ['template' => $c['template'], 'params' => $params]);
            return ['status' => 'test', 'message' => 'Test mode: no WhatsApp message was sent.'];
        }

        if ($c['driver'] === 'mart2meta') {
            if (blank($c['api_url']) || blank($c['token']) || blank($c['phone_id'])) {
                throw new \RuntimeException('Mart2Meta API URL, token, or phone ID is not configured.');
            }

            $payload = [
                'from_phone_number_id' => $c['phone_id'],
                'phone_number' => $lead->mobile,
                'template_name' => $c['template'],
                'template_language' => $c['language'],
                'template_media_type' => 'simple',
                'dynamic_url_1' => '',
                'dynamic_url_2' => '',
                'dynamic_url_3' => '',
            ];
            if ($params) {
                $payload['parameters'] = implode(',', array_map(
                    fn ($param) => '{' . str_replace(',', ' ', $param['text']) . '}',
                    $params
                ));
            }

            $res = Http::withToken($c['token'])->acceptJson()->timeout(20)->post($c['api_url'], $payload);

            if (! $res->successful()) {
                $detail = $res->json('message')
                    ?: $res->json('error.message')
                    ?: trim(substr($res->body(), 0, 500))
                    ?: 'Mart2Meta API error ' . $res->status();
                throw new \RuntimeException('HTTP ' . $res->status() . ': ' . $detail);
            }

            $responseData = $res->json();
            $responseBody = $res->body();
            $explicitFailure = is_array($responseData) && (
                ($responseData['result'] ?? null) === 'failed'
                || ($responseData['status'] ?? null) === false
                || ($responseData['success'] ?? null) === false
                || ($responseData['ok'] ?? null) === false
                || isset($responseData['error'])
            );
            if ($explicitFailure || preg_match('/invalid template id|sync template|reaction_code|\b(error|failed)\b/i', $responseBody)) {
                $detail = $res->json('message')
                    ?: $res->json('error.message')
                    ?: trim(substr($responseBody, 0, 500))
                    ?: 'Mart2Meta rejected the template.';
                throw new \RuntimeException('Mart2Meta rejected the request: ' . $detail);
            }

            $providerMessage = $res->json('messages.0.message_status') ?: $res->json('message');
            Log::info('Mart2Meta accepted WhatsApp request', [
                'lead_id' => $lead->id,
                'http_status' => $res->status(),
                'result' => $res->json('result'),
                'message_status' => $res->json('messages.0.message_status'),
                'message_id' => $res->json('messages.0.id'),
                'message' => $providerMessage,
            ]);

            return [
                'status' => 'accepted',
                'message' => is_string($providerMessage) ? $providerMessage : null,
            ];
        }

        if (blank($c['token']) || blank($c['phone_id'])) {
            throw new \RuntimeException('WHATSAPP_TOKEN or WHATSAPP_PHONE_NUMBER_ID is not configured.');
        }

        $template = ['name' => $c['template'], 'language' => ['code' => $c['language']]];
        if ($params) {
            $template['components'] = [['type' => 'body', 'parameters' => $params]];
        }

        $res = Http::withToken($c['token'])->timeout(15)->post(
            "https://graph.facebook.com/v21.0/{$c['phone_id']}/messages",
            ['messaging_product' => 'whatsapp', 'to' => $lead->mobile, 'type' => 'template', 'template' => $template]
        );

        if (! $res->successful()) {
            throw new \RuntimeException($res->json('error.message') ?: 'WhatsApp API error ' . $res->status());
        }

        return [
            'status' => 'accepted',
            'message' => is_string($res->json('messages.0.id')) ? 'WhatsApp Cloud API accepted the request.' : null,
        ];
    }

    /** "98765-43210", "+91 98765 43210", "09876543210" -> 919876543210, warna null */
    private function normalize(?string $raw): ?string
    {
        $raw = preg_replace_callback('/[\x{0966}-\x{096F}]/u', fn ($m) => (string) (mb_ord($m[0]) - 0x0966), (string) $raw);
        $d = preg_replace('/\D+/', '', $raw);

        return preg_match('/^(?:91|0)?([6-9]\d{9})$/', $d, $m) ? '91' . $m[1] : null;
    }
}
