<x-layouts.app title="Produkte SEO – {{ $project->name }}">

@push('styles')
<style>
/* ── Toolbar ──────────────────────────────────────────── */
.seo-toolbar {
    display: flex; align-items: center; gap: 10px;
    padding: 14px 0; margin-bottom: 20px;
    border-bottom: 1px solid rgba(255,255,255,0.05);
    flex-wrap: wrap;
}
.seo-select {
    height: 36px; padding: 0 10px;
    background: var(--card-bg);
    border: 1px solid var(--card-border);
    border-radius: 8px; color: var(--text-1);
    font-size: 13px; font-family: inherit; outline: none;
}
.seo-select:focus { border-color: var(--accent); }
.seo-input {
    height: 36px; padding: 0 10px;
    background: var(--card-bg);
    border: 1px solid var(--card-border);
    border-radius: 8px; color: var(--text-1);
    font-size: 13px; font-family: inherit; outline: none;
    width: 200px;
}
.seo-input:focus { border-color: var(--accent); }

/* ── Opt Checkboxes ───────────────────────────────────── */
.opt-check { display: flex; align-items: center; gap: 6px; cursor: pointer; }
.opt-check input { width: 15px; height: 15px; accent-color: var(--accent); cursor: pointer; }

/* ── Result Row ───────────────────────────────────────── */
.result-row {
    margin-bottom: 32px;
    padding-bottom: 28px;
    border-bottom: 1px solid rgba(255,255,255,0.05);
}
.result-breadcrumb {
    font-size: 12px; color: var(--text-3);
    margin-bottom: 3px; display: flex; align-items: center; gap: 6px;
}
.result-title-link {
    font-size: 19px; font-weight: 500;
    color: #8ab4f8; text-decoration: none; line-height: 1.3;
}
.result-title-link:hover { text-decoration: underline; }
.result-desc {
    font-size: 13px; color: var(--text-2); margin-top: 4px;
    line-height: 1.6; max-width: 620px;
}
.result-meta {
    display: flex; gap: 10px; margin-top: 8px;
    font-size: 11px; color: var(--text-3); flex-wrap: wrap;
}
.result-meta span { display: flex; align-items: center; gap: 4px; }
.result-meta .seo-tag-badge {
    padding: 1px 8px; border-radius: 99px; font-weight: 500;
    background: var(--accent-light); color: var(--accent); border: 1px solid #c6dafc;
}

.lang-badges { display:flex;gap:6px;margin-top:8px;flex-wrap:wrap; }
.lang-badge {
    display:flex;align-items:center;gap:4px;padding:2px 8px;border-radius:99px;
    font-size:10.5px;font-weight:500;border:1px solid transparent;
}
.lang-badge.ok   { background:rgba(34,197,94,0.12);  color:var(--success); border-color:rgba(34,197,94,0.25); }
.lang-badge.warn { background:rgba(234,179,8,0.12);   color:var(--warning); border-color:rgba(234,179,8,0.3); }
.lang-badge.current { font-weight:700; }

.result-actions { display: flex; gap: 8px; margin-top: 10px; }
.result-actions .btn { padding: 5px 12px; font-size: 12px; }

/* ── Edit panel ───────────────────────────────────────── */
.edit-panel {
    margin-top: 16px;
    background: rgba(255,255,255,0.02);
    border: 1px solid rgba(255,255,255,0.08);
    border-radius: 10px; padding: 20px;
}
.ep-field { margin-bottom: 16px; }
.ep-label { font-size: 12px; font-weight: 500; color: var(--text-2); margin-bottom: 5px; display: flex; justify-content: space-between; }
.ep-input, .ep-textarea {
    width: 100%; padding: 9px 12px;
    background: #fff;
    border: 1px solid #ccc;
    border-radius: 8px; color: #000;
    font-family: inherit; font-size: 13px; outline: none;
    transition: border-color 0.2s;
}
.ep-textarea { resize: vertical; min-height: 100px; }
.ep-input:focus, .ep-textarea:focus { border-color: #7c3aed; box-shadow: 0 0 0 2px rgba(124,58,237,0.2); }
.char-bar {
    height: 3px; border-radius: 99px; margin-top: 4px;
    background: rgba(255,255,255,0.08); overflow: hidden;
}
.char-bar-fill { height: 100%; border-radius: 99px; transition: width 0.2s, background 0.2s; }
.char-hint { font-size: 11px; color: var(--text-3); margin-top: 3px; display: flex; justify-content: space-between; }
.char-hint.good { color: var(--success); }
.char-hint.warn { color: var(--warning); }
.char-hint.over { color: var(--danger); }

.seo-preview-box {
    background: rgba(255,255,255,0.03);
    border: 1px solid rgba(255,255,255,0.06);
    border-radius: 8px; padding: 14px;
    margin-top: 8px; font-size: 13px; line-height: 1.7;
}
.seo-preview-box h2,h3 { margin: 12px 0 6px; }
.seo-preview-box p    { margin: 6px 0; }
.seo-preview-box ul   { margin: 6px 0 6px 18px; }

.ai-note {
    display: flex; align-items: center; gap: 8px;
    padding: 8px 12px; border-radius: 6px;
    background: rgba(124,58,237,0.15); border: 1px solid rgba(124,58,237,0.4);
    color: #a78bfa;
    font-size: 11px; font-weight: 500;
    margin-bottom: 12px;
}

/* Stats bar */

/* Artikelnummern-Liste */
.numbers-active {
    display: flex; align-items: center; gap: 12px; flex-wrap: wrap;
    padding: 10px 14px; margin-bottom: 20px; border-radius: 8px; font-size: 12px;
    background: rgba(14,165,233,0.08); border: 1px solid rgba(14,165,233,0.25); color: var(--text-2);
}
.numbers-active a { color: #38bdf8; }

/* Sammel-Speichern */
.save-all-bar {
    position: fixed; bottom: 24px; left: 50%; transform: translateX(-50%); z-index: 998;
    display: none; align-items: center; gap: 12px;
    padding: 10px 14px; border-radius: 10px; font-size: 13px; color: var(--text-1);
    background: var(--card-bg); border: 1px solid var(--card-border);
    box-shadow: 0 1px 3px rgba(60,64,67,.3), 0 4px 12px 3px rgba(60,64,67,.15);
}
.save-all-bar.visible { display: flex; }
.edit-panel.save-failed { border-color: var(--danger); }
</style>
@include('seo.partials.sidebar-styles')
@endpush

<div class="page-header">
    <div>
        <div class="page-title">🏷️ Produkte SEO</div>
        <div class="page-subtitle">{{ $project->name }} · {{ number_format($total ?? count($rows), 0, ',', '.') }} Produkte insgesamt</div>
    </div>
</div>

{{-- ── Toolbar ──────────────────────────────────────────────── --}}
<form method="GET" id="filterForm">
    <input type="hidden" name="sc" id="sc-hidden" value="{{ $selectedSc }}">
    @if($numbersMode)<input type="hidden" name="numbers" value="1">@endif
    <div class="seo-toolbar">
        <select class="seo-select" name="sc" onchange="document.getElementById('sc-hidden').value=this.value;this.form.submit()">
            @foreach($salesChannels as $id => $sc)
                <option value="{{ $id }}" {{ $id === $selectedSc ? 'selected' : '' }}>{{ $sc['name'] }}</option>
            @endforeach
        </select>
        <select class="seo-select" name="lang" onchange="this.form.submit()">
            @foreach($domains[$selectedSc] ?? [] as $lId => $d)
                <option value="{{ $lId }}" {{ $lId === $selectedLang ? 'selected' : '' }}>
                    {{ $languages[$lId] ?? $lId }}
                </option>
            @endforeach
        </select>
        @if($categoryOptions)
        <select class="seo-select" name="cat" onchange="this.form.submit()" title="Nach Shopware-Kategorie filtern (inkl. Unterkategorien)" style="max-width:320px;">
            <option value="">Alle Kategorien</option>
            @foreach($categoryOptions as $cId => $cLabel)
                <option value="{{ $cId }}" {{ $cId === $categoryId ? 'selected' : '' }}>{{ $cLabel }}</option>
            @endforeach
        </select>
        @endif
        <input type="text" class="seo-input" name="search"
               value="{{ $search }}" placeholder="🔍 Name oder Produktnummer…"
               onkeydown="if(event.key==='Enter')this.form.submit()">
        <select class="seo-select" name="sort" onchange="this.form.submit()">
            <option value="name_asc"     {{ $sort === 'name_asc'     ? 'selected' : '' }}>Name A–Z</option>
            <option value="name_desc"    {{ $sort === 'name_desc'    ? 'selected' : '' }}>Name Z–A</option>
            <option value="number_asc"   {{ $sort === 'number_asc'   ? 'selected' : '' }}>Produktnummer</option>
            <option value="missing_title" {{ $sort === 'missing_title' ? 'selected' : '' }}>Ohne Meta-Title zuerst</option>
            <option value="missing_desc" {{ $sort === 'missing_desc' ? 'selected' : '' }}>Ohne Beschreibung zuerst</option>
        </select>
        @php $seoTagInfo = $seoTag ?? ['name' => '', 'available' => false, 'missing' => []]; @endphp
        <select class="seo-select" name="seo" onchange="this.form.submit()"
                {{ $seoTagInfo['available'] ? '' : 'disabled' }}
                title="{{ $seoTagInfo['available'] ? 'Nach Tag „' . $seoTagInfo['name'] . '“ filtern' : 'Nicht verfügbar: Die Shopware-Integration darf keine Tags lesen' }}">
            <option value=""     {{ ($seoFilter ?? '') === ''     ? 'selected' : '' }}>Alle Produkte</option>
            <option value="open" {{ ($seoFilter ?? '') === 'open' ? 'selected' : '' }}>Nicht optimiert</option>
            <option value="done" {{ ($seoFilter ?? '') === 'done' ? 'selected' : '' }}>Optimiert (Tag)</option>
        </select>
        <select class="seo-select" name="max" onchange="this.form.submit()" title="Produkte pro Seite">
            @foreach([25, 50, 100, 250, 500] as $size)
                <option value="{{ $size }}" {{ (int) $limit === $size ? 'selected' : '' }}>{{ $size }} pro Seite</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-primary" style="padding:7px 14px;font-size:13px;">Laden</button>
    </div>
</form>

@php
    $shopLabel = $project->name ?? 'diesem Shop';
    $defaultPromptDe = 'Du bist ein SEO-Experte für Shopware-Shops. Erstelle für das Produkt "' . $shopLabel . '" optimierte SEO-Texte.

Berücksichtige dabei:
• Zielgruppe: Kunden, die nach Produkten wie diesem suchen
• Keywords: Relevante Suchbegriffe, die Kunden verwenden würden
• Shop-Kontext: Produkte aus dem Sortiment von ' . $shopLabel . '
• Brand-Voice: Professionell, vertrauenswürdig und kundenorientiert
• Länge: Meta-Titel 50-60 Zeichen, Meta-Beschreibung 150-160 Zeichen
• Call-to-Action: Klare Handlungsaufforderung zum Kauf

Fokus auf Conversion und hohe Klickraten in Suchmaschinen.';
    $defaultPromptEn = 'You are an SEO expert for Shopware stores. Create optimized SEO copy for the product "' . $shopLabel . '".

Please consider:
• Target audience: customers searching for products like this one
• Keywords: relevant search terms customers would use
• Shop context: products from the range of ' . $shopLabel . '
• Brand voice: professional, trustworthy, and customer-focused
• Length: meta title 50–60 characters, meta description 150–160 characters
• Call to action: a clear prompt to purchase

Focus on conversion and high click-through rates in search engines.';
    $defaultPrompt = $isGerman ? $defaultPromptDe : $defaultPromptEn;
@endphp

<div class="seo-layout">
<div class="seo-main">

{{-- ── Artikelnummern-Liste ─────────────────────────────────── --}}
@if($numbersMode)
<div class="numbers-active">
    <span>📋 Artikelnummern-Liste aktiv: <strong>{{ count($numbers) }}</strong> Nummern</span>
    @if($missingNumbers)
        <span style="color:var(--warning)" title="{{ implode(', ', $missingNumbers) }}">
            ⚠️ {{ count($missingNumbers) }} nicht gefunden oder inaktiv:
            {{ implode(', ', array_slice($missingNumbers, 0, 10)) }}{{ count($missingNumbers) > 10 ? ' …' : '' }}
        </span>
    @endif
    <a href="{{ route('seo.products', array_filter(['project' => $project, 'sc' => $selectedSc, 'lang' => $selectedLang])) }}" style="margin-left:auto;">✕ Liste entfernen</a>
</div>
@endif

@isset($connectionError)
<div style="text-align:center;padding:60px;color:var(--text-3);">
    <div style="font-size:40px;margin-bottom:12px;">🔌</div>
    <div style="font-size:15px;color:var(--text-2);margin-bottom:8px;">Verbindungsproblem</div>
    <div style="font-size:13px;line-height:1.5;">{{ $connectionError }}</div>
    <div style="margin-top:16px;">
        <a href="{{ route('projects.edit', $project) }}" class="btn btn-secondary">
            ⚙️ Projekteinstellungen überprüfen
        </a>
    </div>
</div>
@else

{{-- ── Results ──────────────────────────────────────────────── --}}
@forelse($rows as $idx => $prod)
<div class="result-row" id="row-{{ $idx }}">
    <div class="result-breadcrumb">
        <span>{{ $domainName }}</span>
        @if($prod['url'])
            <span>›</span>
            <a href="{{ $prod['url'] }}" target="_blank" style="color:var(--text-3);text-decoration:none;max-width:400px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                {{ $prod['url'] }}
            </a>
        @endif
    </div>

    <div>
        @if($prod['url'])
            <a href="{{ $prod['url'] }}" target="_blank" class="result-title-link">
                {{ $prod['title'] ?: $prod['name'] }}
            </a>
        @else
            <span class="result-title-link" style="cursor:pointer" onclick="toggleEdit({{ $idx }})">
                {{ $prod['title'] ?: $prod['name'] }}
            </span>
        @endif
    </div>

    <div class="result-desc">
        @if($prod['metaDesc'])
            {{ $prod['metaDesc'] }}
        @else
            <span style="color:var(--text-3);font-style:italic;">Keine Meta-Description vorhanden</span>
        @endif
    </div>

    <div class="result-meta">
        <span>🔢 {{ $prod['productNumber'] }}</span>
        <span class="seo-tag-badge" id="tagbadge-{{ $idx }}" title="In Shopware mit diesem Tag als optimiert markiert"
              style="{{ !empty($prod['seoTagged']) ? '' : 'display:none' }}">🏷️ {{ $seoTagInfo['name'] }}</span>
        @if($prod['description']) <span>✅ Beschreibung</span> @endif
        @if(!$prod['title']) <span style="color:var(--warning)">⚠️ Kein Title</span> @endif
    </div>

    @if(count($prod['langStatus'] ?? []) > 1)
    <div class="lang-badges">
        @foreach($prod['langStatus'] as $ls)
            @php $ok = $ls['hasTitle'] && $ls['hasDesc']; @endphp
            <span class="lang-badge {{ $ok ? 'ok' : 'warn' }} {{ $ls['isCurrent'] ? 'current' : '' }}"
                  title="{{ $ls['hasTitle'] ? 'Meta-Title ✓' : 'Meta-Title fehlt' }} · {{ $ls['hasDesc'] ? 'Meta-Description ✓' : 'Meta-Description fehlt' }}">
                {{ $ok ? '✅' : '⚠️' }} {{ $ls['name'] }}
            </span>
        @endforeach
    </div>
    @endif

    <div class="result-actions">
        @if($prod['url'])
            <button class="btn btn-secondary" onclick="analyzePage({{ $idx }}, {{ json_encode($prod['url']) }})">
                🔍 Analysieren
            </button>
        @endif
        <button class="btn btn-secondary" onclick="toggleEdit({{ $idx }})">✏️ Bearbeiten</button>
        <button class="btn btn-primary"   onclick="optimizeProduct({{ $idx }})">✨ Optimieren</button>
    </div>

    <div id="edit-{{ $idx }}" style="display:none;"></div>
</div>
@empty
<div style="text-align:center;padding:60px;color:var(--text-3);">
    <div style="font-size:40px;margin-bottom:12px;">🛍️</div>
    <div style="font-size:15px;color:var(--text-2);">Keine Produkte gefunden</div>
    <div style="font-size:13px;margin-top:6px;">Lade den Sales Channel oder passe die Suche an.</div>
</div>
@endforelse

@include('seo.partials.pagination')
@endisset
</div>{{-- /.seo-main --}}

    <aside class="seo-sidebar">
        <div class="side-card">
            <div class="side-title">✨ KI-Optimierung</div>
            <div class="side-options">
                <label class="opt-check"><input type="checkbox" id="opt-title" checked> Meta Title</label>
                <label class="opt-check"><input type="checkbox" id="opt-desc"  checked> Meta Description</label>
                <label class="opt-check"><input type="checkbox" id="opt-text"  checked> Produktbeschreibung</label>
            </div>
            <div class="side-hint">Gilt für alle ✨-Buttons auf dieser Seite.</div>
            <div class="side-divider"></div>
            <div class="side-options">
                <label class="opt-check"><input type="checkbox" id="opt-overwrite"> Vorhandene überschreiben</label>
            </div>
            <div class="side-hint">Ohne Haken erzeugt „Alle optimieren“ nur fehlende Felder und überspringt bereits gepflegte Artikel.</div>
            <div class="side-divider"></div>
            <div class="side-options">
                <label class="opt-check" style="{{ $seoTagInfo['available'] ? '' : 'opacity:.55;cursor:not-allowed;' }}">
                    <input type="checkbox" id="opt-tag" {{ $seoTagInfo['available'] ? 'checked' : 'disabled' }}>
                    Tag „{{ $seoTagInfo['name'] ?: 'SEOmaster' }}“ setzen
                </label>
            </div>
            @if($seoTagInfo['available'])
                <div class="side-hint">Gespeicherte Produkte werden in Shopware markiert. Filter oben: „Nicht optimiert“ / „Optimiert“.</div>
            @elseif(!isset($connectionError))
                <div class="side-hint" style="color:var(--warning);">
                    Nicht verfügbar: Die Shopware-Integration darf keine Tags lesen{{ $seoTagInfo['missing'] ? ' (' . implode(', ', $seoTagInfo['missing']) . ')' : '' }}.
                    In Shopware unter Einstellungen → System → Integrationen die Rolle „Administrator“ oder Rechte für Tags ergänzen.
                </div>
            @endif
            <div class="side-actions">
                @if(auth()->user()->canUseBatch())
                <button type="button" class="btn btn-primary" onclick="generateAll()">✨ Alle optimieren</button>
                @else
                    @include('seo.partials.batch-locked', ['label' => 'Alle optimieren'])
                @endif
                @include('seo.partials.batch-trial-hint')
            </div>
        </div>

        @if(!isset($connectionError) && $rows)
        <div class="side-card">
            <div class="side-title">📊 Übersicht</div>
            <div class="side-stats">
                <div><span>Auf dieser Seite</span><strong>{{ count($rows) }} von {{ number_format($total ?? count($rows), 0, ',', '.') }}</strong></div>
                @php
                    $noTitle = count(array_filter($rows, fn($r) => empty($r['title'])));
                    $noMeta  = count(array_filter($rows, fn($r) => empty($r['metaDesc'])));
                    $noText  = count(array_filter($rows, fn($r) => empty($r['description'])));
                @endphp
                <div><span>Ohne Meta Title</span><strong class="{{ $noTitle ? 'warn' : '' }}">{{ $noTitle }}</strong></div>
                <div><span>Ohne Meta Description</span><strong class="{{ $noMeta ? 'warn' : '' }}">{{ $noMeta }}</strong></div>
                <div><span>Ohne Beschreibung</span><strong class="{{ $noText ? 'warn' : '' }}">{{ $noText }}</strong></div>
                @if($seoTagInfo['available'])
                <div><span>Mit Tag „{{ $seoTagInfo['name'] }}“</span><strong>{{ count(array_filter($rows, fn($r) => !empty($r['seoTagged']))) }}</strong></div>
                @endif
                <div><span>Sprache</span><strong>{{ $languages[$selectedLang] ?? $selectedLang }}</strong></div>
                @if(count($rows[0]['langStatus'] ?? []) > 1)
                    @foreach($rows[0]['langStatus'] as $ls)
                        @if(!$ls['isCurrent'])
                            @php $missing = count(array_filter($rows, fn($r) => !($r['langStatus'][$ls['langId']]['hasTitle'] && $r['langStatus'][$ls['langId']]['hasDesc']))); @endphp
                            <div><span>{{ $ls['name'] }} fehlt noch</span><strong class="{{ $missing ? 'warn' : '' }}">{{ $missing }}</strong></div>
                        @endif
                    @endforeach
                @endif
            </div>
        </div>
        @endif

        <details class="side-card">
            <summary><span class="side-title">⚙️ KI-Anweisungen ({{ $isGerman ? 'Deutsch' : 'Englisch' }})</span></summary>
            <div class="side-preview">{{ \Illuminate\Support\Str::limit(strtok($customPrompt ?? $defaultPrompt, "\n"), 60) }}</div>
            <textarea id="customPrompt" rows="12" class="form-input" style="font-size:12px;resize:vertical;"
                      placeholder="Passe die KI-Anweisungen an deine Brand-Anforderungen an…">{{ $customPrompt ?? $defaultPrompt }}</textarea>
            <div style="display:flex;gap:6px;margin-top:8px;align-items:center;flex-wrap:wrap;">
                <button onclick="savePrompt()" class="ep-btn ep-btn-primary" style="font-size:12px;padding:4px 10px;">💾 Speichern</button>
                <button onclick="resetPrompt()" class="ep-btn ep-btn-secondary" style="font-size:12px;padding:4px 10px;">🔄 Zurücksetzen</button>
                <span id="prompt-status" style="font-size:11px;color:var(--text-3);"></span>
            </div>
        </details>

        <details class="side-card" {{ $errors->has('numbers_text') ? 'open' : '' }}>
            <summary><span class="side-title">📋 Artikelnummern-Liste</span></summary>
            <div class="side-preview">Produkte gezielt über Artikelnummern laden</div>
            <form method="POST" action="{{ route('seo.products.numbers', $project) }}" style="margin-top:8px;">
                @csrf
                <input type="hidden" name="sc" value="{{ $selectedSc }}">
                <input type="hidden" name="lang" value="{{ $selectedLang }}">
                <textarea name="numbers_text" rows="6" class="form-input" style="font-size:12px;resize:vertical;"
                          placeholder="Artikelnummern einfügen – eine pro Zeile oder durch Komma/Semikolon getrennt (max. 500)">{{ old('numbers_text', $numbersMode ? implode("\n", $numbers) : '') }}</textarea>
                @error('numbers_text')<div style="color:var(--danger);font-size:12px;margin-top:4px;">{{ $message }}</div>@enderror
                <div style="display:flex;gap:8px;margin-top:6px;align-items:center;">
                    <button type="submit" class="btn btn-primary" style="padding:6px 14px;font-size:12px;">Produkte laden</button>
                    <span style="font-size:11px;color:var(--text-3);">Tipp: Spalte direkt aus Excel kopieren und einfügen.</span>
                </div>
            </form>
        </details>
    </aside>
</div>{{-- /.seo-layout --}}

@if(auth()->user()->canUseBatch())
<div class="save-all-bar" id="saveAllBar">
    <span id="saveAllInfo"></span>
    <button type="button" class="btn btn-primary" id="saveAllBtn" onclick="saveAll()" style="padding:7px 14px;font-size:13px;">
        💾 Alle speichern
    </button>
</div>
@endif

@push('scripts')
<script>
const LANG_ID   = @json($selectedLang);
const LANG_NAME = @json($languages[$selectedLang] ?? '');
const IS_GERMAN = @json($isGerman);
const DOMAIN    = @json($storefrontUrl);
const products  = @json($rows);
const DEFAULT_PROMPT_DE = @json($defaultPromptDe);
const DEFAULT_PROMPT_EN = @json($defaultPromptEn);

const ROUTES = {
    analyze:  "{{ route('seo.products.analyze', $project) }}",
    generate: "{{ route('seo.products.generate', $project) }}",
    save:     "{{ route('seo.products.save', $project) }}",
    saveBatch: "{{ route('seo.products.save-batch', $project) }}",
    prompt:   "{{ route('seo.prompt', $project) }}",
};

async function savePrompt() {
    const prompt = document.getElementById('customPrompt').value.trim();
    const status = document.getElementById('prompt-status');
    status.textContent = '⏳ Speichern...';
    const res = await fetch(ROUTES.prompt, {method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrf()},body:JSON.stringify({prompt, langId: LANG_ID})});
    const data = await res.json();
    status.textContent = data.success ? '✅ Gespeichert!' : '❌ Fehler';
    setTimeout(() => status.textContent = '', 3000);
}
const csrf = () => document.querySelector('meta[name=csrf-token]').content;
const esc  = t => { const d=document.createElement('div'); d.textContent=t; return d.innerHTML; };

// ── Edit panel ────────────────────────────────────────────────
function toggleEdit(idx) {
    const panel = document.getElementById('edit-' + idx);
    if (panel.style.display !== 'none' && panel.innerHTML) { panel.style.display='none'; return; }
    panel.style.display = 'block';
    renderEditPanel(idx, products[idx]);
}

// fields: welche Felder im Panel erscheinen (beim Optimieren nur die ausgewählten).
function renderEditPanel(idx, p, aiData = null, analysed = false, fields = ['title', 'desc', 'text']) {
    const show = f => fields.includes(f);
    const titleVal = (aiData?.title   ?? p.title)       || '';
    const descVal  = (aiData?.metaDesc ?? p.metaDesc)   || '';
    const seoVal   = (aiData?.seoText ?? p.description) || '';
    const tl = titleVal.length, dl = descVal.length;
    const seoTxt = seoVal.replace(/<[^>]*>/g,'').length;
    // KI-Ergebnisse gelten als ungespeicherte Änderung → landen in "Alle speichern".
    if (aiData) markDirty(idx);

    document.getElementById('edit-' + idx).innerHTML = `
    <div class="edit-panel">
        ${aiData ? '<div class="ai-note">✨ Von KI generiert – bitte prüfen und ggf. anpassen</div>' : ''}
        ${analysed ? '<div class="ai-note" style="background:rgba(14,165,233,0.08);border-color:rgba(14,165,233,0.25);color:#38bdf8;">🔍 Basierend auf Seitenanalyse optimiert</div>' : ''}

        ${show('title') ? `<div class="ep-field">
            <div class="ep-label">
                <span>Meta Title <span style="color:var(--text-3)">(metaTitle)</span></span>
                <span id="tc-${idx}" class="char-hint ${tl>60?'over':tl>50?'good':''}">${tl}/60</span>
            </div>
            <input type="text" class="ep-input" id="title-${idx}"
                   value="${esc(titleVal)}" maxlength="100" oninput="updateCounter(${idx},'title',60);markDirty(${idx})">
            <div class="char-bar"><div class="char-bar-fill" id="tb-${idx}" style="width:${Math.min(tl/60*100,100)}%;background:${tl>60?'var(--danger)':tl>50?'var(--success)':'var(--warning)'}"></div></div>
        </div>` : ''}

        ${show('desc') ? `<div class="ep-field">
            <div class="ep-label">
                <span>Meta Description</span>
                <span id="dc-${idx}" class="char-hint ${dl>155?'over':dl>130?'good':''}">${dl}/155</span>
            </div>
            <textarea class="ep-textarea" id="desc-${idx}" rows="3" maxlength="300"
                      oninput="updateCounter(${idx},'desc',155);markDirty(${idx})">${esc(descVal)}</textarea>
            <div class="char-bar"><div class="char-bar-fill" id="db-${idx}" style="width:${Math.min(dl/155*100,100)}%;background:${dl>155?'var(--danger)':dl>130?'var(--success)':'var(--warning)'}"></div></div>
        </div>` : ''}

        ${show('text') ? `<div class="ep-field">
            <div class="ep-label">
                <span>Produktbeschreibung <span style="color:var(--text-3)">(description)</span></span>
                <span id="sc-${idx}" class="char-hint ${seoTxt>=200&&seoTxt<=400?'good':'warn'}">~${seoTxt} Zeichen</span>
            </div>
            <textarea class="ep-textarea" id="seotext-${idx}" rows="8"
                      oninput="updateSeoPreview(${idx});markDirty(${idx})">${esc(seoVal)}</textarea>
            ${seoVal ? `<div class="seo-preview-box" id="preview-${idx}">${seoVal}</div>` : ''}
        </div>` : ''}

        <div style="display:flex;gap:8px;margin-top:4px;">
            <button class="btn btn-primary" onclick="saveProduct(${idx},'${products[idx].id}')" style="flex:1;padding:8px;">
                💾 In Shopware speichern
            </button>
            <button class="btn btn-secondary" onclick="document.getElementById('edit-${idx}').style.display='none'" style="padding:8px 14px;" title="Einklappen – Änderungen bleiben für „Alle speichern“ vorgemerkt">
                Schließen
            </button>
            <button class="btn btn-secondary" onclick="discardEdit(${idx})" style="padding:8px 14px;" title="Änderungen verwerfen">
                Verwerfen
            </button>
        </div>
    </div>`;
}

// ── Analyze ───────────────────────────────────────────────────
async function analyzePage(idx, url) {
    const row = document.getElementById('row-' + idx);
    const btn = row.querySelectorAll('.result-actions .btn')[0];
    btn.disabled = true; btn.textContent = '⏳ Analysiere…';

    const res  = await fetch(ROUTES.analyze + '?url=' + encodeURIComponent(url), { headers: { 'X-CSRF-TOKEN': csrf() } });
    const data = await res.json();

    // Store for later use
    products[idx]._scraped = data;

    btn.disabled = false; btn.textContent = '✅ Analysiert';
    setTimeout(() => btn.textContent = '🔍 Analysieren', 2500);
}

// ── Optimize (generate + open panel) ─────────────────────────
// fieldsOverride: von „Alle optimieren“ vorgegebene Felder (nur fehlende).
async function optimizeProduct(idx, fieldsOverride = null) {
    const p        = products[idx];
    const panel    = document.getElementById('edit-' + idx);
    panel.style.display = 'block';
    panel.innerHTML = '<div class="edit-panel"><div style="color:var(--text-2);font-size:13px;">⏳ KI analysiert…</div></div>';

    // Auto-analyze if URL exists and not yet scraped
    let scraped = p._scraped || null;
    if (p.url && !scraped) {
        const r = await fetch(ROUTES.analyze + '?url=' + encodeURIComponent(p.url), { headers: {'X-CSRF-TOKEN': csrf()} });
        scraped = (await r.json());
        products[idx]._scraped = scraped;
    }

    const generate = fieldsOverride || selectedFields();

    if (!generate.length) { alert('Bitte mindestens eine Option auswählen.'); return; }

    const body = {
        name:               p.name || scraped?.h1 || scraped?.title || p.productNumber,
        productNumber:      p.productNumber,
        content:            scraped?.content || '',
        h1:                 scraped?.h1      || '',
        price:              scraped?.price   || '',
        features:           (scraped?.features || []).join(', '),
        customInstructions: document.getElementById('customPrompt').value.trim(),
        targetLang:         LANG_NAME,
        domain:             DOMAIN,
        generate,
        _token: csrf(),
    };

    try {
        const res  = await fetch(ROUTES.generate, { method:'POST', headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrf()}, body: JSON.stringify(body) });
        const data = await res.json();
        if (data.limitReached) aiLimitReached = true;

        if (!data.success) { panel.innerHTML = `<div class="edit-panel" style="color:var(--danger)">❌ ${esc(data.error)}</div>`; return; }

        renderEditPanel(idx, p, data, !!scraped?.content, generate);
    } catch(e) {
        panel.innerHTML = `<div class="edit-panel" style="color:var(--danger)">❌ Netzwerkfehler: ${esc(e.message)}</div>`;
    }
}

// ── Save ──────────────────────────────────────────────────────
// Nur Felder, die im Panel stehen UND sich gegenüber Shopware geändert haben.
// So bleibt z. B. die Produktbeschreibung unangetastet, wenn nur Meta-Daten optimiert wurden.
function readPanel(idx) {
    const p = products[idx];
    const item = { productId: p.id };
    const fields = [['title', 'title-', p.title], ['metaDesc', 'desc-', p.metaDesc], ['seoText', 'seotext-', p.description]];
    for (const [key, prefix, original] of fields) {
        const el = document.getElementById(prefix + idx);
        if (el && el.value !== (original || '').replace(/\r\n?/g, '\n')) item[key] = el.value;
    }
    return item;
}

const hasChanges = item => ['title', 'metaDesc', 'seoText'].some(k => k in item);

async function saveProduct(idx, productId) {
    const item = readPanel(idx);
    if (!hasChanges(item)) { applySaved(idx, item); showToast('Keine Änderungen zu speichern'); return; }

    const res  = await fetch(ROUTES.save, {
        method:  'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf() },
        body:    JSON.stringify({ ...item, productId, langId: LANG_ID, tag: wantTag() }),
    });
    const data = await res.json();

    if (data.success) {
        applySaved(idx, item);
        if (data.tagged) showTagBadge(idx);
        if (data.tagError) alert('⚠️ ' + data.tagError);
        else showToast('✅ Gespeichert in Shopware!');
    } else {
        alert('❌ ' + (data.error || 'Unbekannter Fehler'));
    }
}

// SEOmaster-Tag nach dem Speichern setzen? (Haken in der Seitenleiste)
const wantTag = () => { const el = document.getElementById('opt-tag'); return !!(el && el.checked && !el.disabled); };
function showTagBadge(idx) { const b = document.getElementById('tagbadge-' + idx); if (b) b.style.display = ''; }

function applySaved(idx, item) {
    const p = products[idx];
    if ('title'    in item) p.title       = item.title;
    if ('metaDesc' in item) p.metaDesc    = item.metaDesc;
    if ('seoText'  in item) p.description = item.seoText;
    const row = document.getElementById('row-' + idx);
    row.querySelector('.result-title-link').textContent = p.title || p.name;
    row.querySelector('.result-desc').textContent       = p.metaDesc || '';
    document.getElementById('edit-' + idx).style.display = 'none';
    dirty.delete(idx);
    updateSaveAllBar();
}

// ── Alle speichern ────────────────────────────────────────────
// Indizes mit generierten oder bearbeiteten, noch nicht gespeicherten Texten.
const dirty = new Set();
const SAVE_BATCH_SIZE = 25;
let savingAll = false;

function markDirty(idx) {
    dirty.add(idx);
    updateSaveAllBar();
}

function discardEdit(idx) {
    const panel = document.getElementById('edit-' + idx);
    panel.innerHTML = '';
    panel.style.display = 'none';
    dirty.delete(idx);
    updateSaveAllBar();
}

function updateSaveAllBar() {
    // Ohne Batch-Tarif gibt es die Leiste nicht; gespeichert wird dann einzeln.
    if (savingAll || !document.getElementById('saveAllBar')) return;
    const n = dirty.size;
    document.getElementById('saveAllBar').classList.toggle('visible', n > 0);
    document.getElementById('saveAllInfo').textContent =
        n === 1 ? '1 Produkt mit ungespeicherten Änderungen' : `${n} Produkte mit ungespeicherten Änderungen`;
    const btn = document.getElementById('saveAllBtn');
    btn.disabled = false;
    btn.textContent = `💾 Alle ${n} in Shopware speichern`;
}

async function saveAll() {
    if (savingAll || !dirty.size) return;
    savingAll = true;
    const btn  = document.getElementById('saveAllBtn');
    const info = document.getElementById('saveAllInfo');
    btn.disabled = true;

    const queue = [...dirty].sort((a, b) => a - b);
    let saved = 0, failed = 0, tagError = null;

    for (let i = 0; i < queue.length; i += SAVE_BATCH_SIZE) {
        const chunk = queue.slice(i, i + SAVE_BATCH_SIZE);
        const items = chunk.map(readPanel);
        info.textContent = `⏳ Speichere ${Math.min(i + chunk.length, queue.length)} / ${queue.length}…`;

        let results = null;
        try {
            const res  = await fetch(ROUTES.saveBatch, {
                method:  'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf() },
                body:    JSON.stringify({ langId: LANG_ID, items, tag: wantTag() }),
            });
            const data = await res.json();
            if (data.success) results = data.results;
            if (data.tagError) tagError = data.tagError;
        } catch (e) { /* ganzer Block als fehlgeschlagen werten */ }

        chunk.forEach((idx, k) => {
            const ok = results?.[k]?.success === true;
            const panel = document.querySelector('#edit-' + idx + ' .edit-panel');
            if (ok) {
                applySaved(idx, items[k]);
                if (results[k].tagged) showTagBadge(idx);
                panel?.classList.remove('save-failed');
                saved++;
            } else {
                document.getElementById('edit-' + idx).style.display = 'block';
                panel?.classList.add('save-failed');
                failed++;
            }
        });
    }

    savingAll = false;
    updateSaveAllBar();
    if (tagError) alert('⚠️ ' + tagError);
    showToast(failed
        ? `⚠️ ${saved} gespeichert, ${failed} fehlgeschlagen (rot markiert)`
        : `✅ ${saved} Produkte in Shopware gespeichert!`);
}

window.addEventListener('beforeunload', e => {
    if (dirty.size) { e.preventDefault(); e.returnValue = ''; }
});

// ── Batch optimize ────────────────────────────────────────────
// Tageskontingent des Tarifs erreicht → Batch-Lauf abbrechen.
let aiLimitReached = false;

function selectedFields() {
    const f = [];
    if (document.getElementById('opt-title').checked) f.push('title');
    if (document.getElementById('opt-desc').checked)  f.push('desc');
    if (document.getElementById('opt-text').checked)  f.push('text');
    return f;
}

// Angehakte Felder, die bei diesem Artikel noch leer sind (inkl. vom Hauptartikel geerbter Werte).
function missingFields(p, fields) {
    const filled = {
        title: !!(p.title || '').trim(),
        desc:  !!(p.metaDesc || '').trim(),
        text:  !!(p.description || '').replace(/<[^>]*>/g, '').trim(),
    };
    return fields.filter(f => !filled[f]);
}

async function generateAll() {
    const btn = event.target;
    const fields = selectedFields();
    if (!fields.length) { alert('Bitte mindestens eine Option auswählen.'); return; }
    const overwrite = document.getElementById('opt-overwrite').checked;

    // Vorab planen: welche Artikel mit welchen Feldern. Bereits gepflegte und
    // noch ungespeicherte (schon bearbeitete) Artikel werden übersprungen.
    const plan = [];
    let skipped = 0;
    products.forEach((p, i) => {
        const f = overwrite ? fields : missingFields(p, fields);
        if (!f.length || dirty.has(i)) { skipped++; return; }
        plan.push([i, f]);
    });

    if (!plan.length) {
        showToast('Nichts zu tun – alle Artikel auf dieser Seite sind bereits gepflegt oder warten auf „Alle speichern“');
        return;
    }

    btn.disabled = true;
    let done = 0;
    aiLimitReached = false;
    for (const [i, f] of plan) {
        if (aiLimitReached) break;
        btn.textContent = `⏳ ${done + 1}/${plan.length}…`;
        await optimizeProduct(i, f);
        if (!aiLimitReached) done++;
        await new Promise(r => setTimeout(r, 800)); // rate limit
    }

    btn.disabled = false;
    const skipInfo = skipped ? `, ${skipped} übersprungen` : '';
    btn.textContent = aiLimitReached
        ? `⚠️ Tageskontingent erreicht (${done} optimiert)`
        : `✅ ${done} optimiert${skipInfo}`;
    if (skipped && !aiLimitReached) showToast(`${skipped} Artikel übersprungen (bereits gepflegt oder noch nicht gespeichert)`);
    setTimeout(() => btn.textContent = '✨ Alle optimieren', 4000);
}

// ── Counter / Preview helpers ─────────────────────────────────
function updateCounter(idx, type, max) {
    const input = document.getElementById((type==='title'?'title':'desc') + '-' + idx);
    const len   = input.value.length;
    const el    = document.getElementById((type==='title'?'tc':'dc') + '-' + idx);
    const bar   = document.getElementById((type==='title'?'tb':'db') + '-' + idx);
    el.textContent = len + '/' + max;
    el.className   = 'char-hint ' + (len > max ? 'over' : len > max*0.85 ? 'good' : '');
    bar.style.width      = Math.min(len/max*100, 100) + '%';
    bar.style.background = len > max ? 'var(--danger)' : len > max*0.85 ? 'var(--success)' : 'var(--warning)';
}

function updateSeoPreview(idx) {
    const text    = document.getElementById('seotext-' + idx).value;
    const preview = document.getElementById('preview-' + idx);
    if (preview) preview.innerHTML = text;
    const len = text.replace(/<[^>]*>/g,'').length;
    document.getElementById('sc-' + idx).textContent = '~' + len + ' Zeichen';
    document.getElementById('sc-' + idx).className   = 'char-hint ' + (len >= 200 && len <= 400 ? 'good' : 'warn');
}

// ── Toast ──────────────────────────────────────────────────────
function showToast(msg) {
    const t = document.createElement('div');
    t.style.cssText = 'position:fixed;bottom:24px;right:24px;background:rgba(124,58,237,0.9);border:1px solid rgba(124,58,237,0.6);color:#fff;padding:10px 18px;border-radius:8px;font-size:13px;z-index:999;box-shadow:0 4px 12px rgba(124,58,237,0.3);';
    t.textContent = msg;
    document.body.appendChild(t);
    setTimeout(() => t.remove(), 3000);
}

// ── Reset Prompt ─────────────────────────────────────────────────
function resetPrompt() {
    document.getElementById('customPrompt').value = IS_GERMAN ? DEFAULT_PROMPT_DE : DEFAULT_PROMPT_EN;
    showToast('🔄 Prompt auf Standard (' + (IS_GERMAN ? 'Deutsch' : 'Englisch') + ') zurückgesetzt');
}
</script>
@endpush

</x-layouts.app>
