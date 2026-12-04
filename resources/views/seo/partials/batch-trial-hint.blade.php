{{-- Hinweis, dass Batch-Funktionen nur in der Testphase freigeschaltet sind. --}}
@if(auth()->user()?->batchAccess() === 'trial')
<span style="font-size:11px;color:var(--text-3);align-self:center;"
      title="In der Testphase freigeschaltet. Nach dem Test im Tarif Professional oder Agency enthalten.">
    Batch in der Testphase frei · ab Professional
</span>
@endif
