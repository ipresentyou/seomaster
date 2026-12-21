{{-- Zweispaltiges Layout für SEO-Listen: Liste links, Einstellungen rechts (mitlaufend). --}}
<style>
.seo-layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 300px;
    gap: 28px;
    align-items: start;
}
.seo-main { min-width: 0; }
.seo-sidebar {
    position: sticky;
    top: 68px; /* unter der Topbar (52px) */
    max-height: calc(100vh - 84px);
    overflow-y: auto;
    display: flex; flex-direction: column; gap: 12px;
    padding-bottom: 4px;
}
.side-card {
    background: var(--card-bg);
    border: 1px solid var(--card-border);
    border-radius: 10px;
    padding: 14px 16px;
    font-size: 12px; color: var(--text-2);
}
.side-title {
    font-size: 11px; font-weight: 500; color: var(--text-3);
    text-transform: uppercase; letter-spacing: .06em;
    margin-bottom: 10px;
}
details.side-card > summary {
    list-style: none; cursor: pointer;
    display: flex; align-items: center; justify-content: space-between;
    margin: 0;
}
details.side-card > summary::-webkit-details-marker { display: none; }
details.side-card > summary .side-title { margin-bottom: 0; }
details.side-card > summary::after { content: '▾'; color: var(--text-3); font-size: 11px; }
details.side-card[open] > summary::after { content: '▴'; }
details.side-card[open] > summary { margin-bottom: 10px; }
.side-preview {
    margin-top: 6px; color: var(--text-3); font-size: 11px;
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
}
details.side-card[open] .side-preview { display: none; }

.side-options { display: flex; flex-direction: column; gap: 8px; }
.side-options .opt-check { font-size: 13px; color: var(--text-1); }
.side-divider { border-top: 1px solid var(--border); margin: 12px 0; }
.side-hint { font-size: 11px; color: var(--text-3); line-height: 1.5; margin-top: 4px; }
.side-actions { display: flex; flex-direction: column; gap: 8px; margin-top: 12px; }
.side-actions .btn { width: 100%; justify-content: center; text-align: center; padding: 8px 12px; font-size: 13px; }

.side-stats { display: flex; flex-direction: column; gap: 6px; }
.side-stats div { display: flex; justify-content: space-between; gap: 8px; }
.side-stats strong { color: var(--text-1); font-weight: 500; }
.side-stats .warn { color: var(--warning); }

/* Mittlere Bildschirme: schmalere Seitenleiste */
@media (max-width: 1280px) {
    .seo-layout { grid-template-columns: minmax(0, 1fr) 260px; gap: 20px; }
}
/* Schmale Bildschirme: Karten nebeneinander über der Liste */
@media (max-width: 1024px) {
    .seo-layout { grid-template-columns: minmax(0, 1fr); }
    .seo-sidebar {
        position: static; max-height: none; overflow: visible; order: -1;
        display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); align-items: start;
    }
}
</style>
