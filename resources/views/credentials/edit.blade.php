@php
    $providerNames = [
        'shopware'              => ['icon' => '🛒', 'name' => 'Shopware 6'],
        'openai'                => ['icon' => '🤖', 'name' => 'OpenAI'],
        'gemini'                => ['icon' => '✨', 'name' => 'Google Gemini'],
        'google_search_console' => ['icon' => '📊', 'name' => 'Google Search Console'],
    ];
    $p = $providerNames[$credential->provider] ?? ['icon' => '🔑', 'name' => $credential->provider];

    // [Feld, Bezeichnung, geheim?, Platzhalter, Hinweis]
    $fields = match ($credential->provider) {
        'shopware' => [
            ['shop_url', 'Shop URL', false, 'https://dein-shop.de', 'Basis-URL deines Shopware-Shops (ohne /api am Ende)'],
            ['client_id', 'Zugangs-ID (Client ID)', false, 'SWIAXXXXXXXXXXXXXXXX', null],
            ['client_secret', 'Sicherheitsschlüssel (Client Secret)', true, null, 'Shopware zeigt den Schlüssel nur einmal an. Bei Bedarf in der Integration einen neuen Schlüssel erzeugen.'],
        ],
        'openai', 'gemini' => [
            ['api_key', 'API Key', true, null, null],
        ],
        'google_search_console' => [
            ['gsc_client_id', 'OAuth Client ID', false, 'XXXXXX.apps.googleusercontent.com', null],
            ['gsc_client_secret', 'OAuth Client Secret', true, null, null],
            ['gsc_refresh_token', 'Refresh Token', true, null, null],
        ],
        default => [],
    };
@endphp
<x-layouts.app title="Zugang bearbeiten">

<style>
.edit-card {
    max-width: 640px;
    background: var(--card-bg);
    border: 1px solid var(--card-border);
    border-radius: 12px;
    padding: 24px;
}
.form-section-title {
    font-size: 13px; font-weight: 500;
    color: var(--text-2);
    text-transform: uppercase;
    letter-spacing: 0.07em;
    margin-bottom: 16px;
    padding-bottom: 10px;
    border-bottom: 1px solid rgba(255,255,255,0.05);
}
.password-wrapper { position: relative; }
.password-toggle {
    position: absolute; right: 10px; top: 50%;
    transform: translateY(-50%);
    background: none; border: none;
    color: var(--text-3); cursor: pointer; font-size: 14px;
    padding: 4px;
}
.password-toggle:hover { color: var(--text-1); }
</style>

<div class="page-header">
    <div>
        <div class="page-title">✏️ Zugang bearbeiten</div>
        <div class="page-subtitle">{{ $p['icon'] }} {{ $p['name'] }}{{ $credential->label ? ' · ' . $credential->label : '' }}</div>
    </div>
    <a href="{{ route('credentials.index') }}" class="btn btn-secondary">← Zurück</a>
</div>

<form method="POST" action="{{ route('credentials.update', $credential) }}" class="edit-card">
    @csrf @method('PUT')

    <div class="form-group">
        <label class="form-label">Label <span style="color:var(--text-3)">(optional)</span></label>
        <input type="text" name="label" class="form-input" maxlength="100"
               value="{{ old('label', $credential->label) }}">
    </div>

    <div class="form-section-title">{{ $p['icon'] }} {{ $p['name'] }}</div>

    @foreach($fields as [$key, $label, $secret, $placeholder, $hint])
        <div class="form-group">
            <label class="form-label">{{ $label }}</label>
            @if($secret)
                <div class="password-wrapper">
                    <input type="password" name="credentials[{{ $key }}]" id="f-{{ $key }}" class="form-input"
                           placeholder="{{ !empty($values[$key]) ? 'Gespeichert – leer lassen, um ihn zu behalten' : 'Noch nicht hinterlegt' }}"
                           autocomplete="new-password" style="padding-right:40px;">
                    <button type="button" class="password-toggle" onclick="togglePw('f-{{ $key }}', this)">👁</button>
                </div>
                <div class="form-hint">Nur ausfüllen, wenn sich der Wert ändern soll.{{ $hint ? ' ' . $hint : '' }}</div>
            @else
                <input type="{{ $key === 'shop_url' ? 'url' : 'text' }}" name="credentials[{{ $key }}]" class="form-input"
                       placeholder="{{ $placeholder }}" autocomplete="off"
                       value="{{ old('credentials.' . $key, $values[$key] ?? '') }}">
                @if($hint)<div class="form-hint">{{ $hint }}</div>@endif
            @endif
        </div>
    @endforeach

    <div style="display:flex; gap:10px; margin-top:24px; padding-top:20px; border-top:1px solid rgba(255,255,255,0.05);">
        <button type="submit" class="btn btn-primary" style="flex:1;">🔒 Verschlüsselt speichern</button>
        <a href="{{ route('credentials.index') }}" class="btn btn-secondary">Abbrechen</a>
    </div>
</form>

@push('scripts')
<script>
function togglePw(id, btn) {
    const input = document.getElementById(id);
    input.type = input.type === 'password' ? 'text' : 'password';
    btn.textContent = input.type === 'password' ? '👁' : '🙈';
}
</script>
@endpush

</x-layouts.app>
