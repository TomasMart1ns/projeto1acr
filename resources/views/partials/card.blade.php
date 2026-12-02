@php
    $symbols = ['ouro' => '♦', 'copas' => '♥', 'espadas' => '♠', 'paus' => '♣'];
    $names = [1 => 'A', 11 => 'J', 12 => 'Q', 13 => 'K'];
    $rank = $names[$card['rank']] ?? $card['rank'];
    $red = in_array($card['suit'], ['ouro', 'copas']);
@endphp
<div class="playing-card {{ $red ? 'red' : 'black' }}">
    <div class="corner"><strong>{{ $rank }}</strong><span>{{ $symbols[$card['suit']] }}</span></div>
    <div class="suit-center">{{ $symbols[$card['suit']] }}</div>
</div>
