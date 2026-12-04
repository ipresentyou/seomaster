{{-- Ersatz für einen Batch-Knopf im Starter-Tarif. Erwartet $label. --}}
<a href="{{ route('subscription.index') }}" class="btn btn-secondary"
   style="padding:7px 14px;font-size:13px;text-decoration:none;opacity:0.75;"
   title="Batch-Funktionen sind ab dem Tarif Professional verfügbar">
    🔒 {{ $label }} · ab Professional
</a>
