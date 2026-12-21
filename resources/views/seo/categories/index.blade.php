<x-layouts.app title="Kategorien SEO – {{ $project->name }}">

@push('styles')
<style>
.seo-toolbar {
    display:flex;align-items:center;gap:10px;padding:14px 0;margin-bottom:20px;
    border-bottom:1px solid rgba(255,255,255,0.05);flex-wrap:wrap;
}
.seo-select,.seo-input {
    height:36px;padding:0 10px;background:var(--card-bg);
    border:1px solid var(--card-border);border-radius:8px;
    color:var(--text-1);font-size:13px;font-family:inherit;outline:none;
}
.seo-input { width:80px; }
.seo-select:focus,.seo-input:focus { border-color:var(--accent); }

.opt-check { display:flex;align-items:center;gap:6px;cursor:pointer; }
.opt-check input { width:15px;height:15px;accent-color:var(--accent);cursor:pointer; }

.result-row {
    margin-bottom:30px;padding-bottom:26px;
    border-bottom:1px solid rgba(255,255,255,0.05);
}
.result-breadcrumb { font-size:12px;color:var(--text-3);margin-bottom:3px;display:flex;align-items:center;gap:6px; }
.result-title-link { font-size:19px;font-weight:500;color:#8ab4f8;text-decoration:none;line-height:1.3; }
.result-title-link:hover { text-decoration:underline; }
.result-desc { font-size:13px;color:var(--text-2);margin-top:4px;line-height:1.6;max-width:620px; }
.result-meta { display:flex;gap:10px;margin-top:8px;font-size:11px;color:var(--text-3);flex-wrap:wrap; }
.result-meta span { display:flex;align-items:center;gap:4px; }
.result-meta .seo-tag-badge {
    padding:1px 8px;border-radius:99px;font-weight:500;
    background:var(--accent-light);color:var(--accent);border:1px solid #c6dafc;
}

.lang-badges { display:flex;gap:6px;margin-top:8px;flex-wrap:wrap; }
.lang-badge {
    display:flex;align-items:center;gap:4px;padding:2px 8px;border-radius:99px;
    font-size:10.5px;font-weight:500;border:1px solid transparent;
}
.lang-badge.ok   { background:rgba(34,197,94,0.12);  color:var(--success); border-color:rgba(34,197,94,0.25); }
.lang-badge.warn { background:rgba(234,179,8,0.12);   color:var(--warning); border-color:rgba(234,179,8,0.3); }
.lang-badge.current { font-weight:700; }
.result-actions { display:flex;gap:8px;margin-top:10px; }
.result-actions .btn { padding:5px 12px;font-size:12px; }

.analysis-box {
    margin-top:10px;padding:12px 14px;
    background:rgba(14,165,233,0.06);border:1px solid rgba(14,165,233,0.2);
    border-radius:8px;font-size:12px;color:var(--text-2);
}
.analysis-item { margin:3px 0;display:flex;gap:8px; }
.analysis-item .akey { color:var(--text-3);min-width:110px;flex-shrink:0; }
.analysis-item.ok   .akey { color:var(--success); }
.analysis-item.warn .akey { color:var(--warning); }
.analysis-item.err  .akey { color:var(--danger); }

.edit-panel {
    margin-top:16px;background:rgba(255,255,255,0.02);
    border:1px solid rgba(255,255,255,0.08);border-radius:10px;padding:20px;
}
.ep-field { margin-bottom:16px; }
.ep-label { font-size:12px;font-weight:500;color:var(--text-2);margin-bottom:5px;display:flex;justify-content:space-between; }
.ep-input,.ep-textarea {
    width:100%;padding:9px 12px;background:#fff;
    border:1px solid #ccc;border-radius:8px;
    color:#000;font-family:inherit;font-size:13px;outline:none;transition:border-color 0.2s;
}
.ep-textarea { resize:vertical;min-height:90px; }
.ep-input:focus,.ep-textarea:focus { border-color:#7c3aed;box-shadow:0 0 0 2px rgba(124,58,237,0.2); }
.char-bar { height:3px;border-radius:99px;margin-top:4px;background:rgba(255,255,255,0.08);overflow:hidden; }
.char-bar-fill { height:100%;border-radius:99px;transition:width 0.2s,background 0.2s; }
.char-hint { font-size:11px;color:var(--text-3);margin-top:3px;display:flex;justify-content:space-between; }
.char-hint.good { color:var(--success); }
.char-hint.warn { color:var(--warning); }
.char-hint.over { color:var(--danger); }
.ai-note { display:flex;align-items:center;gap:8px;padding:8px 12px;border-radius:6px;background:rgba(124,58,237,0.15);border:1px solid rgba(124,58,237,0.4);font-size:11px;color:#a78bfa;font-weight:500;margin-bottom:12px; }
.seo-preview-box { background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.06);border-radius:8px;padding:14px;margin-top:8px;font-size:13px;line-height:1.7; }
.seo-preview-box h2,h3 { margin:12px 0 6px; }
.seo-preview-box p { margin:6px 0; }
.seo-preview-box ul { margin:6px 0 6px 18px; }

</style>
@include('seo.partials.sidebar-styles')
@endpush

<div class="page-header">
    <div>
        <div class="page-title">📁 Kategorien SEO</div>
        <div class="page-subtitle">{{ $project->name }} · {{ number_format($total ?? count($rows), 0, ',', '.') }} Kategorien insgesamt</div>
    </div>
</div>

{{-- Toolbar --}}
<form method="GET" id="filterForm">
    <div class="seo-toolbar">
        <select class="seo-select" name="sc" onchange="this.form.submit()">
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
        <input type="text" class="seo-input" name="search" style="width:200px"
               value="{{ $search ?? '' }}" placeholder="🔍 Kategorie suchen…"
               onkeydown="if(event.key==='Enter')this.form.submit()">
        <select class="seo-select" name="sort" onchange="this.form.submit()">
            <option value="name_asc"      {{ ($sort ?? 'name_asc') === 'name_asc'      ? 'selected' : '' }}>Name A–Z</option>
            <option value="name_desc"     {{ ($sort ?? '') === 'name_desc'     ? 'selected' : '' }}>Name Z–A</option>
            <option value="missing_title" {{ ($sort ?? '') === 'missing_title' ? 'selected' : '' }}>Ohne Meta-Title zuerst</option>
            <option value="missing_desc"  {{ ($sort ?? '') === 'missing_desc'  ? 'selected' : '' }}>Ohne Beschreibung zuerst</option>
        </select>
        @php $seoTagInfo = $seoTag ?? ['name' => '', 'available' => false, 'missing' => []]; @endphp
        <select class="seo-select" name="seo" onchange="this.form.submit()"
                {{ $seoTagInfo['available'] ? '' : 'disabled' }}
                title="{{ $seoTagInfo['available'] ? 'Nach Tag „' . $seoTagInfo['name'] . '“ filtern' : 'Nicht verfügbar: Die Shopware-Integration darf keine Tags lesen' }}">
            <option value=""     {{ ($seoFilter ?? '') === ''     ? 'selected' : '' }}>Alle Kategorien</option>
            <option value="open" {{ ($seoFilter ?? '') === 'open' ? 'selected' : '' }}>Nicht optimiert</option>
            <option value="done" {{ ($seoFilter ?? '') === 'done' ? 'selected' : '' }}>Optimiert (Tag)</option>
        </select>
        <select class="seo-select" name="max" onchange="this.form.submit()" title="Kategorien pro Seite">
            @foreach([25, 50, 100, 250] as $size)
                <option value="{{ $size }}" {{ (int) $limit === $size ? 'selected' : '' }}>{{ $size }} pro Seite</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-primary" style="padding:7px 14px;font-size:13px;">Laden</button>
    </div>
</form>

@php
    $shopLabel = $project->name ?? 'diesem Shop';
    $defaultPromptDe = 'Du bist ein SEO-Experte für Shopware-Shops. Erstelle für die Kategorie "' . $shopLabel . '" optimierte SEO-Texte.

Berücksichtige dabei:
• Zielgruppe: Kunden, die nach Produktkategorien wie dieser suchen
• Keywords: Relevante Suchbegriffe für diese Kategorie
• Shop-Kontext: Kategorie aus dem Sortiment von ' . $shopLabel . '
• Brand-Voice: Professionell, vertrauenswürdig und kundenorientiert
• Länge: Meta-Titel 50-60 Zeichen, Meta-Beschreibung 150-160 Zeichen
• Call-to-Action: Klare Handlungsaufforderung zum Entdecken der Produkte

Fokus auf hohe Sichtbarkeit in Suchmaschinen und gute Klickraten.';
    $defaultPromptEn = 'You are an SEO expert for Shopware stores. Create optimized SEO copy for the category "' . $shopLabel . '".

Please consider:
• Target audience: customers searching for product categories like this one
• Keywords: relevant search terms for this category
• Shop context: category from the range of ' . $shopLabel . '
• Brand voice: professional, trustworthy, and customer-focused
• Length: meta title 50–60 characters, meta description 150–160 characters
• Call to action: a clear prompt to explore the products

Focus on strong search visibility and high click-through rates.';
    $defaultPrompt = $isGerman ? $defaultPromptDe : $defaultPromptEn;
@endphp

<div class="seo-layout">
<div class="seo-main">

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

{{-- Results --}}
@forelse($rows as $idx => $cat)
<div class="result-row" id="row-{{ $idx }}">
    <div class="result-breadcrumb">
        <span>{{ $domainName }}</span>
        @if($cat['url'])
            <span>›</span>
            <a href="{{ $cat['url'] }}" target="_blank"
               style="color:var(--text-3);text-decoration:none;max-width:400px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                {{ $cat['url'] }}
            </a>
        @endif
    </div>

    <div>
        @if($cat['url'])
            <a href="{{ $cat['url'] }}" target="_blank" class="result-title-link">
                {{ $cat['title'] ?: $cat['name'] }}
            </a>
        @else
            <span class="result-title-link" style="cursor:pointer" onclick="toggleEdit({{ $idx }})">
                {{ $cat['title'] ?: $cat['name'] }}
            </span>
        @endif
    </div>

    <div class="result-desc">
        @if($cat['metaDesc'])
            {{ $cat['metaDesc'] }}
        @else
            <span style="color:var(--text-3);font-style:italic;">Keine Meta-Description vorhanden</span>
        @endif
    </div>

    <div class="result-meta">
        <span>📄 {{ $cat['type'] }}</span>
        <span class="seo-tag-badge" id="tagbadge-{{ $idx }}" title="In Shopware mit diesem Tag als optimiert markiert"
              style="{{ !empty($cat['seoTagged']) ? '' : 'display:none' }}">🏷️ {{ $seoTagInfo['name'] }}</span>
        @if($cat['keywords'])
            <span>🔑 {{ count(explode(',', $cat['keywords'])) }} Keywords</span>
        @else
            <span style="color:var(--warning)">⚠️ Keine Keywords</span>
        @endif
        @if($cat['description']) <span>✅ SEO-Text</span> @endif
        @if(!$cat['title']) <span style="color:var(--warning)">⚠️ Kein Title</span> @endif
    </div>

    @if(count($cat['langStatus'] ?? []) > 1)
    <div class="lang-badges">
        @foreach($cat['langStatus'] as $ls)
            @php $ok = $ls['hasTitle'] && $ls['hasDesc']; @endphp
            <span class="lang-badge {{ $ok ? 'ok' : 'warn' }} {{ $ls['isCurrent'] ? 'current' : '' }}"
                  title="{{ $ls['hasTitle'] ? 'Meta-Title ✓' : 'Meta-Title fehlt' }} · {{ $ls['hasDesc'] ? 'Meta-Description ✓' : 'Meta-Description fehlt' }}">
                {{ $ok ? '✅' : '⚠️' }} {{ $ls['name'] }}
            </span>
        @endforeach
    </div>
    @endif

    <div id="analysis-{{ $idx }}" style="display:none;"></div>

    <div class="result-actions">
        @if($cat['url'])
            <button class="btn btn-secondary" onclick="analyzePage({{ $idx }}, {{ json_encode($cat['url']) }})">
                🔍 Analysieren
            </button>
        @endif
        <button class="btn btn-secondary" onclick="toggleEdit({{ $idx }})">✏️ Bearbeiten</button>
        <button class="btn btn-primary"   onclick="optimizeCategory({{ $idx }})">✨ Optimieren</button>
    </div>

    <div id="edit-{{ $idx }}" style="display:none;"></div>
</div>
@empty
<div style="text-align:center;padding:60px;color:var(--text-3);">
    <div style="font-size:40px;margin-bottom:12px;">📁</div>
    <div style="font-size:15px;color:var(--text-2);">Keine Kategorien gefunden</div>
</div>
@endforelse

@include('seo.partials.pagination')
@endisset
</div>{{-- /.seo-main --}}

    <aside class="seo-sidebar">
        <div class="side-card">
            <div class="side-title">✨ KI-Optimierung</div>
            <div class="side-options">
                <label class="opt-check"><input type="checkbox" id="opt-title"    checked> Meta Title</label>
                <label class="opt-check"><input type="checkbox" id="opt-desc"     checked> Meta Description</label>
                <label class="opt-check"><input type="checkbox" id="opt-keywords" checked> Keywords</label>
                <label class="opt-check"><input type="checkbox" id="opt-text"     checked> SEO-Text</label>
            </div>
            <div class="side-hint">Gilt für alle ✨-Buttons auf dieser Seite.</div>
            <div class="side-divider"></div>
            <div class="side-options">
                <label class="opt-check"><input type="checkbox" id="opt-overwrite"> Vorhandene überschreiben</label>
            </div>
            <div class="side-hint">Ohne Haken erzeugt „Alle optimieren“ nur fehlende Felder und überspringt bereits gepflegte Kategorien.</div>
            <div class="side-divider"></div>
            <div class="side-options">
                <label class="opt-check" style="{{ $seoTagInfo['available'] ? '' : 'opacity:.55;cursor:not-allowed;' }}">
                    <input type="checkbox" id="opt-tag" {{ $seoTagInfo['available'] ? 'checked' : 'disabled' }}>
                    Tag „{{ $seoTagInfo['name'] ?: 'SEOmaster' }}“ setzen
                </label>
            </div>
            @if($seoTagInfo['available'])
                <div class="side-hint">Gespeicherte Kategorien werden in Shopware markiert. Filter oben: „Nicht optimiert“ / „Optimiert“.</div>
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
                <button type="button" class="btn btn-secondary" onclick="analyzeAll()">🔍 Alle analysieren</button>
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
                    $noKw    = count(array_filter($rows, fn($r) => empty($r['keywords'])));
                    $noText  = count(array_filter($rows, fn($r) => empty($r['description'])));
                @endphp
                <div><span>Ohne Meta Title</span><strong class="{{ $noTitle ? 'warn' : '' }}">{{ $noTitle }}</strong></div>
                <div><span>Ohne Meta Description</span><strong class="{{ $noMeta ? 'warn' : '' }}">{{ $noMeta }}</strong></div>
                <div><span>Ohne Keywords</span><strong class="{{ $noKw ? 'warn' : '' }}">{{ $noKw }}</strong></div>
                <div><span>Ohne SEO-Text</span><strong class="{{ $noText ? 'warn' : '' }}">{{ $noText }}</strong></div>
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
            <textarea id="customPrompt" rows="12" class="form-input" style="font-size:12px;resize:vertical;">{{ $customPrompt ?? $defaultPrompt }}</textarea>
            <div style="display:flex;gap:6px;margin-top:8px;align-items:center;flex-wrap:wrap;">
                <button onclick="savePrompt()" class="ep-btn ep-btn-primary" style="font-size:12px;padding:4px 10px;">💾 Speichern</button>
                <button onclick="resetPrompt()" class="ep-btn ep-btn-secondary" style="font-size:12px;padding:4px 10px;">🔄 Zurücksetzen</button>
                <span id="prompt-status" style="font-size:11px;color:var(--text-3);"></span>
            </div>
            <div class="side-hint" style="margin-top:8px;">
                Domain: <strong>{{ $storefrontDomain ?? '' }}</strong> · Sprache: <strong>{{ $languages[$selectedLang] ?? '' }}</strong>
            </div>
        </details>
    </aside>
</div>{{-- /.seo-layout --}}

@push('scripts')
<script>
const LANG_ID   = @json($selectedLang);
const LANG_NAME = @json($languages[$selectedLang] ?? '');
const IS_GERMAN = @json($isGerman);
const DOMAIN    = @json($storefrontUrl);
const categories = @json($rows);
const DEFAULT_PROMPT_DE = @json($defaultPromptDe);
const DEFAULT_PROMPT_EN = @json($defaultPromptEn);

const ROUTES = {
    analyze:  "{{ route('seo.categories.analyze', $project) }}",
    generate: "{{ route('seo.categories.generate', $project) }}",
    save:     "{{ route('seo.categories.save', $project) }}",
    prompt:   "{{ route('seo.categories.prompt', $project) }}",
};

const csrf = () => document.querySelector('meta[name=csrf-token]').content;
const esc  = t => { const d=document.createElement('div'); d.textContent=t; return d.innerHTML; };

async function savePrompt() {
    const prompt = document.getElementById('customPrompt').value.trim();
    const status = document.getElementById('prompt-status');
    status.textContent = '⏳ Speichern...';
    const res = await fetch(ROUTES.prompt, {
        method: 'POST',
        headers: {'Content-Type':'application/json','X-CSRF-TOKEN':csrf()},
        body: JSON.stringify({prompt, langId: LANG_ID})
    });
    const data = await res.json();
    status.textContent = data.success ? '✅ Gespeichert!' : '❌ Fehler';
    setTimeout(() => status.textContent = '', 3000);
}

function toggleEdit(idx) {
    const panel = document.getElementById('edit-' + idx);
    if (panel.style.display !== 'none' && panel.innerHTML) { panel.style.display='none'; return; }
    panel.style.display = 'block';
    renderEditPanel(idx, categories[idx]);
}

// fields: welche Felder im Panel erscheinen (beim Optimieren nur die ausgewählten).
function renderEditPanel(idx, c, aiData=null, analysed=false, fields=['title','desc','keywords','text']) {
    const show = f => fields.includes(f);
    if (aiData) pending.add(idx); else pending.delete(idx);
    const titleVal    = aiData?.title    ?? c.title    ?? '';
    const descVal     = aiData?.metaDesc ?? c.metaDesc ?? '';
    const kwVal       = aiData?.keywords ?? c.keywords ?? '';
    const seoVal      = aiData?.seoText  ?? c.description ?? '';
    const tl=titleVal.length, dl=descVal.length;
    const seoTxt = seoVal.replace(/<[^>]*>/g,'').length;

    document.getElementById('edit-' + idx).innerHTML = `
    <div class="edit-panel">
        ${aiData   ? '<div class="ai-note">✨ Von KI generiert – bitte prüfen</div>' : ''}
        ${analysed ? '<div class="ai-note" style="background:rgba(14,165,233,0.08);border-color:rgba(14,165,233,0.25);color:#38bdf8;">🔍 Basierend auf Seitenanalyse optimiert</div>' : ''}

        ${show('title') ? `<div class="ep-field">
            <div class="ep-label">
                <span>Meta Title</span>
                <span id="tc-${idx}" class="char-hint ${tl>60?'over':tl>50?'good':''}">${tl}/60</span>
            </div>
            <input type="text" class="ep-input" id="title-${idx}" value="${esc(titleVal)}" maxlength="100"
                   oninput="updateCounter(${idx},'title',60)">
            <div class="char-bar"><div class="char-bar-fill" id="tb-${idx}"
                 style="width:${Math.min(tl/60*100,100)}%;background:${tl>60?'var(--danger)':tl>50?'var(--success)':'var(--warning)'}"></div></div>
        </div>` : ''}

        ${show('desc') ? `<div class="ep-field">
            <div class="ep-label">
                <span>Meta Description</span>
                <span id="dc-${idx}" class="char-hint ${dl>155?'over':dl>130?'good':''}">${dl}/155</span>
            </div>
            <textarea class="ep-textarea" id="desc-${idx}" rows="3" maxlength="300"
                      oninput="updateCounter(${idx},'desc',155)">${esc(descVal)}</textarea>
            <div class="char-bar"><div class="char-bar-fill" id="db-${idx}"
                 style="width:${Math.min(dl/155*100,100)}%;background:${dl>155?'var(--danger)':dl>130?'var(--success)':'var(--warning)'}"></div></div>
        </div>` : ''}

        ${show('keywords') ? `<div class="ep-field">
            <div class="ep-label"><span>Keywords <span style="color:var(--text-3)">(kommagetrennt)</span></span></div>
            <input type="text" class="ep-input" id="keywords-${idx}" value="${esc(kwVal)}"
                   placeholder="keyword1, keyword2, keyword3">
            <div style="font-size:11px;color:var(--text-3);margin-top:3px;">5–10 relevante Keywords für diese Kategorie</div>
        </div>` : ''}

        ${show('text') ? `<div class="ep-field">
            <div class="ep-label">
                <span>SEO-Text <span style="color:var(--text-3)">(description)</span></span>
                <span id="sc-${idx}" class="char-hint ${seoTxt>=300&&seoTxt<=600?'good':'warn'}">~${seoTxt} Zeichen</span>
            </div>
            <textarea class="ep-textarea" id="seotext-${idx}" rows="8"
                      oninput="updateSeoPreview(${idx})">${esc(seoVal)}</textarea>
            ${seoVal ? `<div class="seo-preview-box" id="preview-${idx}">${seoVal}</div>` : ''}
        </div>` : ''}

        <div style="display:flex;gap:8px;margin-top:4px;">
            <button class="btn btn-primary" onclick="saveCategory(${idx},'${categories[idx].id}')" style="flex:1;padding:8px;">
                💾 In Shopware speichern
            </button>
            <button class="btn btn-secondary" onclick="document.getElementById('edit-${idx}').style.display='none'" style="padding:8px 14px;">
                Schließen
            </button>
        </div>
    </div>`;
}

async function analyzePage(idx, url, silent=false) {
    const row = document.getElementById('row-' + idx);
    const analysisDiv = document.getElementById('analysis-' + idx);

    if (!silent) {
        const btn = row.querySelector('button[onclick*="analyzePage"]');
        if (btn) { btn.disabled=true; btn.textContent='⏳ Analysiere…'; }
        analysisDiv.style.display = 'block';
        analysisDiv.innerHTML = '<div class="analysis-box">🔍 Analysiere Seite…</div>';
    }

    const res  = await fetch(ROUTES.analyze + '?url=' + encodeURIComponent(url), { headers:{'X-CSRF-TOKEN':csrf()} });
    const data = await res.json();
    categories[idx]._scraped = data;

    if (!silent) {
        const tlCls = data.title?.length > 60 ? 'warn' : 'ok';
        const dlCls = data.metaDesc?.length > 155 ? 'warn' : 'ok';
        analysisDiv.innerHTML = `
            <div class="analysis-box">
                <div style="font-weight:500;color:var(--accent-light);margin-bottom:8px;">🔍 Analyse</div>
                <div class="analysis-item ${data.status===200?'ok':'err'}">
                    <span class="akey">HTTP Status</span><span>${data.status || '–'}</span>
                </div>
                ${data.title ? `<div class="analysis-item ${tlCls}"><span class="akey">&lt;title&gt;</span><span>${esc(data.title)} <small style="color:var(--text-3)">(${data.title.length} Zeichen)</small></span></div>` : ''}
                ${data.metaDesc ? `<div class="analysis-item ${dlCls}"><span class="akey">Meta Desc</span><span>${esc(data.metaDesc.substring(0,100))}… <small style="color:var(--text-3)">(${data.metaDesc.length})</small></span></div>` : ''}
                ${data.keywords ? `<div class="analysis-item ok"><span class="akey">Keywords</span><span>${esc(data.keywords.substring(0,80))}</span></div>` : '<div class="analysis-item warn"><span class="akey">Keywords</span><span>Nicht gefunden</span></div>'}
                ${data.h1 ? `<div class="analysis-item ok"><span class="akey">&lt;h1&gt;</span><span>${esc(data.h1)}</span></div>` : ''}
                ${data.content ? `<div class="analysis-item ok"><span class="akey">Content</span><span>${esc(data.content.substring(0,120))}…</span></div>` : ''}
            </div>`;
        document.getElementById('row-' + idx).querySelector('button[onclick*="analyzePage"]').disabled = false;
        document.getElementById('row-' + idx).querySelector('button[onclick*="analyzePage"]').textContent = '✅ Analysiert';
        setTimeout(() => {
            const b = document.getElementById('row-' + idx).querySelector('button[onclick*="analyzePage"]');
            if(b) b.textContent = '🔍 Analysieren';
        }, 2500);
    }
    return data;
}

// fieldsOverride: von „Alle optimieren“ vorgegebene Felder (nur fehlende).
async function optimizeCategory(idx, fieldsOverride = null) {
    const c     = categories[idx];
    const panel = document.getElementById('edit-' + idx);
    panel.style.display = 'block';
    panel.innerHTML = '<div class="edit-panel"><div style="color:var(--text-2);font-size:13px;">⏳ KI analysiert…</div></div>';

    let scraped = c._scraped || null;
    if (c.url && !scraped) {
        scraped = await analyzePage(idx, c.url, true);
    }

    const generate = fieldsOverride || selectedFields();
    if (!generate.length) { alert('Bitte mindestens eine Option wählen.'); return; }

    const body = {
        name:               c.name,
        content:            scraped?.content          || '',
        h1:                 scraped?.h1               || '',
        existingKeywords:   scraped?.keywords         || c.keywords || '',
        customInstructions: document.getElementById('customPrompt').value.trim(),
        targetLang:         LANG_NAME,
        domain:             DOMAIN,
        generate,
    };

    try {
        const res  = await fetch(ROUTES.generate, {method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrf()},body:JSON.stringify(body)});
        const data = await res.json();
        if (data.limitReached) aiLimitReached = true;
        if (!data.success) { panel.innerHTML=`<div class="edit-panel" style="color:var(--danger)">❌ ${esc(data.error)}</div>`; return; }
        renderEditPanel(idx, c, data, !!scraped?.content, generate);
    } catch(e) {
        panel.innerHTML = `<div class="edit-panel" style="color:var(--danger)">❌ ${esc(e.message)}</div>`;
    }
}

// Nur Felder, die im Panel stehen UND sich gegenüber Shopware geändert haben.
function readPanel(idx) {
    const c = categories[idx];
    const item = {};
    const fields = [['title','title-',c.title], ['metaDesc','desc-',c.metaDesc], ['keywords','keywords-',c.keywords], ['seoText','seotext-',c.description]];
    for (const [key, prefix, original] of fields) {
        const el = document.getElementById(prefix + idx);
        if (el && el.value !== (original || '').replace(/\r\n?/g, '\n')) item[key] = el.value;
    }
    return item;
}

// SEOmaster-Tag nach dem Speichern setzen? (Haken in der Seitenleiste)
const wantTag = () => { const el = document.getElementById('opt-tag'); return !!(el && el.checked && !el.disabled); };
function showTagBadge(idx) { const b = document.getElementById('tagbadge-' + idx); if (b) b.style.display = ''; }

async function saveCategory(idx, categoryId) {
    const item = readPanel(idx);
    const done = () => {
        const c = categories[idx];
        if ('title'    in item) c.title       = item.title;
        if ('metaDesc' in item) c.metaDesc    = item.metaDesc;
        if ('keywords' in item) c.keywords    = item.keywords;
        if ('seoText'  in item) c.description = item.seoText;
        document.getElementById('row-' + idx).querySelector('.result-title-link').textContent = c.title || c.name;
        document.getElementById('row-' + idx).querySelector('.result-desc').textContent = c.metaDesc || '';
        document.getElementById('edit-' + idx).style.display = 'none';
        pending.delete(idx);
    };
    if (!Object.keys(item).length) { done(); showToast('Keine Änderungen zu speichern'); return; }

    const res  = await fetch(ROUTES.save, {
        method:'POST', headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrf()},
        body: JSON.stringify({ ...item, categoryId, langId:LANG_ID, tag: wantTag() }),
    });
    const data = await res.json();

    if (data.success) {
        done();
        if (data.tagged) showTagBadge(idx);
        if (data.tagError) alert('⚠️ ' + data.tagError);
        else showToast('✅ Gespeichert in Shopware!');
    } else {
        alert('❌ ' + (data.error || 'Unbekannter Fehler'));
    }
}

async function analyzeAll() {
    const btn = event.target; btn.disabled=true;
    let done=0; const total=categories.filter(c=>c.url).length;
    for (let i=0;i<categories.length;i++) {
        if (categories[i].url) { btn.textContent=`⏳ ${++done}/${total}…`; await analyzePage(i,categories[i].url,false); await new Promise(r=>setTimeout(r,300)); }
    }
    btn.disabled=false; btn.textContent=`✅ ${done} analysiert!`;
    setTimeout(()=>btn.textContent='🔍 Alle analysieren',3000);
}

// Tageskontingent des Tarifs erreicht → Batch-Lauf abbrechen.
let aiLimitReached = false;

// Kategorien mit generierten, noch nicht gespeicherten Texten.
const pending = new Set();

function selectedFields() {
    const f = [];
    if (document.getElementById('opt-title').checked)    f.push('title');
    if (document.getElementById('opt-desc').checked)     f.push('desc');
    if (document.getElementById('opt-keywords').checked) f.push('keywords');
    if (document.getElementById('opt-text').checked)     f.push('text');
    return f;
}

// Angehakte Felder, die bei dieser Kategorie noch leer sind.
function missingFields(c, fields) {
    const filled = {
        title:    !!(c.title || '').trim(),
        desc:     !!(c.metaDesc || '').trim(),
        keywords: !!(c.keywords || '').trim(),
        text:     !!(c.description || '').replace(/<[^>]*>/g, '').trim(),
    };
    return fields.filter(f => !filled[f]);
}

async function generateAll() {
    const btn = event.target;
    const fields = selectedFields();
    if (!fields.length) { alert('Bitte mindestens eine Option wählen.'); return; }
    const overwrite = document.getElementById('opt-overwrite').checked;

    const plan = [];
    let skipped = 0;
    categories.forEach((c, i) => {
        const f = overwrite ? fields : missingFields(c, fields);
        if (!f.length || pending.has(i)) { skipped++; return; }
        plan.push([i, f]);
    });

    if (!plan.length) {
        showToast('Nichts zu tun – alle Kategorien auf dieser Seite sind bereits gepflegt oder warten aufs Speichern');
        return;
    }

    btn.disabled = true;
    let done = 0;
    aiLimitReached = false;
    for (const [i, f] of plan) {
        if (aiLimitReached) break;
        btn.textContent = `⏳ ${done + 1}/${plan.length}…`;
        await optimizeCategory(i, f);
        if (!aiLimitReached) done++;
        await new Promise(r => setTimeout(r, 800));
    }

    btn.disabled = false;
    const skipInfo = skipped ? `, ${skipped} übersprungen` : '';
    btn.textContent = aiLimitReached
        ? `⚠️ Tageskontingent erreicht (${done} optimiert)`
        : `✅ ${done} optimiert${skipInfo}`;
    if (skipped && !aiLimitReached) showToast(`${skipped} Kategorien übersprungen (bereits gepflegt oder noch nicht gespeichert)`);
    setTimeout(() => btn.textContent = '✨ Alle optimieren', 4000);
}

function updateCounter(idx, type, max) {
    const input = document.getElementById((type==='title'?'title':'desc')+'-'+idx);
    const len=input.value.length;
    const el=document.getElementById((type==='title'?'tc':'dc')+'-'+idx);
    const bar=document.getElementById((type==='title'?'tb':'db')+'-'+idx);
    el.textContent=len+'/'+max;
    el.className='char-hint '+(len>max?'over':len>max*0.85?'good':'');
    bar.style.width=Math.min(len/max*100,100)+'%';
    bar.style.background=len>max?'var(--danger)':len>max*0.85?'var(--success)':'var(--warning)';
}

function updateSeoPreview(idx) {
    const text=document.getElementById('seotext-'+idx).value;
    const preview=document.getElementById('preview-'+idx);
    if(preview) preview.innerHTML=text;
    const len=text.replace(/<[^>]*>/g,'').length;
    const el=document.getElementById('sc-'+idx);
    el.textContent='~'+len+' Zeichen';
    el.className='char-hint '+(len>=300&&len<=600?'good':'warn');
}

function showToast(msg) {
    const t=document.createElement('div');
    t.style.cssText='position:fixed;bottom:24px;right:24px;background:rgba(124,58,237,0.9);border:1px solid rgba(124,58,237,0.6);color:#fff;padding:10px 18px;border-radius:8px;font-size:13px;z-index:999;box-shadow:0 4px 12px rgba(124,58,237,0.3);';
    t.textContent=msg; document.body.appendChild(t); setTimeout(()=>t.remove(),3000);
}

// ── Reset Prompt ─────────────────────────────────────────────────
function resetPrompt() {
    document.getElementById('customPrompt').value = IS_GERMAN ? DEFAULT_PROMPT_DE : DEFAULT_PROMPT_EN;
    showToast('🔄 Prompt auf Standard (' + (IS_GERMAN ? 'Deutsch' : 'Englisch') + ') zurückgesetzt');
}
</script>
@endpush

</x-layouts.app>
