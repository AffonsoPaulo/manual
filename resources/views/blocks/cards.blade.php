@include('manual::partials.cards', [
    'cards' => $cards,
    'columns' => (int) ($options['columns'] ?? 3),
    'icons' => ($options['icons'] ?? 'true') !== 'false',
    'descriptions' => ($options['descriptions'] ?? 'true') !== 'false',
])
