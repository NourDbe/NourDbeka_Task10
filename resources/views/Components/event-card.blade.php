@props([
    'title',
    'city',
    'date',
    'type' => 'in_person',
    'url' => '#',
])

<article {{ $attributes->merge(['class' => 'event-card']) }}>
    <h3>
        <a href="{{ $url }}">{{ $title }}</a>
    </h3>

    <p>{{ $city }}</p>
    <p>{{ $date }}</p>
    <span>{{ str_replace('_', ' ', $type) }}</span>

    {{ $slot }}
</article>
