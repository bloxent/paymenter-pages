{{-- Every part has a view of its own. An unknown one, from a newer version perhaps, is left out. --}}
@foreach ($page->blocks ?? [] as $i => $part)
    @if (in_array($part['type'] ?? '', \Paymenter\Extensions\Others\BloxentPages\Parts::ALL, true))
        @include('bxpages::blocks.'.$part['type'], ['d' => $part['data'] ?? [], 'page' => $page, 'first' => $loop->first && $page->kind === 'page'])
    @endif
@endforeach
