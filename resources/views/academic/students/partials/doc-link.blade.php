@php
    $link = $url ?? ($documentUrls[$student->id][$field] ?? null);
@endphp
@if($link)
    <a class="doc-link" href="{{ $link }}" target="_blank" rel="noopener">Lihat</a>
@else
    <span class="muted">—</span>
@endif
