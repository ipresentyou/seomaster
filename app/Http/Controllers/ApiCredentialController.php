<?php

namespace App\Http\Controllers;

use App\Models\ApiCredential;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ApiCredentialController extends Controller
{
    /** Felder, die beim Bearbeiten nicht angezeigt werden (leer = unverändert). */
    private const SECRET_FIELDS = ['client_secret', 'api_key', 'gsc_client_secret', 'gsc_refresh_token', 'api_token'];

    public function index()
    {
        $credentials = auth()->user()->apiCredentials()->get()->groupBy('provider');
        return view('credentials.index', compact('credentials'));
    }

    public function create(Request $request)
    {
        $preselected = $request->get('provider', 'shopware'); // Default to shopware
        \Log::info('API Credential Create:', ['preselected' => $preselected, 'request_provider' => $request->get('provider')]);
        return view('credentials.create', compact('preselected'));
    }

    public function store(Request $request)
    {
        // Normalize openai/gemini credentials from provider-specific field names
        $provider = $request->input('provider');
        if (in_array($provider, ['openai', 'gemini'])) {
            $request->merge(['credentials' => $request->input('cred_' . $provider, [])]);
        }

        $data = $request->validate([
            'provider' => ['required', 'in:shopware,openai,gemini,google_search_console'],
            'label'    => ['nullable', 'string', 'max:100'],
            'credentials' => ['required', 'array'],
        ]);

        // Provider-spezifische Validierung
        $validationResult = $this->validateProviderCredentials($data['provider'], $data['credentials']);
        if ($validationResult !== true) {
            return $validationResult; // Return the redirect with errors
        }

        try {
            $credentials = $this->cleanCredentials($data['credentials']);

            // Gelöschte Zugänge bleiben per SoftDelete in der DB und blockieren
            // sonst den Unique-Index (user_id, provider, label) → wiederherstellen.
            $existing = ApiCredential::withTrashed()
                ->where('user_id', auth()->id())
                ->where('provider', $data['provider'])
                ->where('label', $data['label'])
                ->first();

            if ($existing) {
                if ($existing->trashed()) {
                    $existing->restore();
                }
                $existing->update([
                    'credentials'    => $credentials,
                    'is_active'      => true,
                    'last_tested_at' => null,
                    'last_test_ok'   => null,
                ]);
            } else {
                auth()->user()->apiCredentials()->create([
                    'provider'    => $data['provider'],
                    'label'       => $data['label'],
                    'credentials' => $credentials,
                ]);
            }

            return redirect()->route('credentials.index')
                ->with('success', '✅ API-Credentials gespeichert.');

        } catch (\Exception $e) {
            \Log::error('API Credential Store Error:', ['error' => $e->getMessage()]);
            return back()
                ->withInput()
                ->withErrors(['general' => '⚠️ Ein Fehler ist aufgetreten. Bitte versuche es erneut.']);
        }
    }

    public function edit(ApiCredential $credential)
    {
        $this->authorizeOwner($credential);

        return view('credentials.edit', [
            'credential' => $credential,
            'values'     => $credential->credentials,
        ]);
    }

    public function update(Request $request, ApiCredential $credential)
    {
        $this->authorizeOwner($credential);

        $provider = $credential->provider;
        $data = $request->validate([
            'label'       => ['nullable', 'string', 'max:100'],
            'credentials' => ['nullable', 'array'],
        ]);

        // Geheimnisse: leeres Feld = bisherigen Wert behalten
        $merged = $credential->credentials;
        foreach ($this->cleanCredentials($data['credentials'] ?? []) as $key => $value) {
            if (in_array($key, self::SECRET_FIELDS, true) && ($value === null || $value === '')) {
                continue;
            }
            $merged[$key] = $value;
        }

        $validationResult = $this->validateProviderCredentials($provider, $merged);
        if ($validationResult !== true) {
            return $validationResult;
        }

        $label = $data['label'] ?? null;
        if ($label !== $credential->label) {
            $conflict = ApiCredential::withTrashed()
                ->where('user_id', $credential->user_id)
                ->where('provider', $provider)
                ->where('label', $label)
                ->where('id', '!=', $credential->id)
                ->first();

            if ($conflict && ! $conflict->trashed()) {
                return back()->withInput()
                    ->withErrors(['label' => '⚠️ Es gibt bereits einen Zugang mit diesem Label. Bitte wähle ein anderes Label.']);
            }
            // Ein gelöschter Eintrag soll das Label nicht dauerhaft blockieren.
            $conflict?->forceDelete();
        }

        $changed = $merged !== $credential->credentials;

        $credential->update(array_merge(
            ['label' => $label, 'credentials' => $merged],
            $changed ? ['last_tested_at' => null, 'last_test_ok' => null] : []
        ));

        return redirect()->route('credentials.index')
            ->with('success', '✅ Zugang aktualisiert.');
    }

    public function destroy(ApiCredential $credential)
    {
        $this->authorizeOwner($credential);
        $credential->delete();
        return back()->with('success', '🗑️ Credentials gelöscht.');
    }

    public function test(ApiCredential $credential)
    {
        $this->authorizeOwner($credential);

        $ok = match($credential->provider) {
            'shopware'               => $this->testShopware($credential),
            'openai'                 => $this->testOpenAi($credential),
            'gemini'                 => $this->testGemini($credential),
            'google_search_console'  => $this->testGsc($credential),
            default                  => false,
        };

        $credential->update([
            'last_tested_at' => now(),
            'last_test_ok'   => $ok,
        ]);

        return response()->json(['ok' => $ok]);
    }

    // ─── Provider Tests ───────────────────────────────────────────────────────

    private function testShopware(ApiCredential $cred): bool
    {
        try {
            $creds = $cred->credentials;
            $shopUrl = rtrim($creds['shop_url'], '/'); // Remove trailing slash
            $url = $shopUrl . '/api/oauth/token';
            
            \Log::info('Shopware API Test:', [
                'url' => $url,
                'client_id' => $creds['client_id'],
                'has_client_secret' => !empty($creds['client_secret'])
            ]);
            
            $res = Http::timeout(5)->post($url, [
                'grant_type'    => 'client_credentials',
                'client_id'     => $creds['client_id'],
                'client_secret' => $creds['client_secret'],
            ]);
            
            \Log::info('Shopware API Response:', [
                'status' => $res->status(),
                'successful' => $res->successful(),
            ]);
            
            return $res->successful() && isset($res->json()['access_token']);
        } catch (\Throwable $e) {
            \Log::error('Shopware API Test Exception:', ['error' => $e->getMessage()]);
            return false;
        }
    }

    private function testOpenAi(ApiCredential $cred): bool
    {
        try {
            $res = Http::withToken($cred->getCredential('api_key'))
                ->timeout(5)
                ->get('https://api.openai.com/v1/models');
            return $res->successful();
        } catch (\Throwable) {
            return false;
        }
    }

    private function testGemini(ApiCredential $cred): bool
    {
        try {
            $key = $cred->getCredential('api_key');
            $res = Http::timeout(5)->get(
                "https://generativelanguage.googleapis.com/v1beta/models?key={$key}"
            );
            return $res->successful();
        } catch (\Throwable) {
            return false;
        }
    }

    private function testGsc(ApiCredential $cred): bool
    {
        // GSC OAuth2 – vereinfacht: prüfe ob refresh_token vorhanden
        return ! empty($cred->getCredential('refresh_token'));
    }

    // ─── Hilfsfunktionen ──────────────────────────────────────────────────────

    private function authorizeOwner(ApiCredential $credential): void
    {
        abort_unless((int) $credential->user_id === (int) auth()->id(), 404);
    }

    /** Entfernt Leerzeichen/Zeilenumbrüche, die beim Kopieren mitkommen. */
    private function cleanCredentials(array $creds): array
    {
        return array_map(fn ($v) => is_string($v) ? trim($v) : $v, $creds);
    }

    // ─── Validierung ──────────────────────────────────────────────────────────

    private function validateProviderCredentials(string $provider, array $creds): mixed
    {
        $required = match($provider) {
            'shopware'               => ['shop_url', 'client_id', 'client_secret'],
            'openai'                 => ['api_key'],
            'gemini'                 => ['api_key'],
            'google_search_console'  => ['gsc_client_id', 'gsc_client_secret', 'gsc_refresh_token'],
        };

        $errs = [];
        foreach ($required as $field) {
            if (!isset($creds[$field]) || $creds[$field] === '' || trim($creds[$field]) === '') {
                $errs["credentials.{$field}"] = "Bitte {$field} ausfuellen.";
            }
        }
        if (!empty($errs)) {
            return back()->withInput()->withErrors($errs);
        }
        
        return true; // Success
    }
}
