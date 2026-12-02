{{-- $itens: lista de ['marketplace' => tiktok|mercadolivre|shopee, 'texto' => 'Zenilton · Shopee'] --}}
@forelse ($itens as $item)
    <span class="selo-mk selo-{{ $item['marketplace'] ?: 'outro' }}">{{ $item['texto'] }}</span>
@empty
    <span class="small text-muted">—</span>
@endforelse
