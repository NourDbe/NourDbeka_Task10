@props([
    'title' => 'لا توجد بيانات',
    'description' => '',
])

<div {{ $attributes->merge(['class' => 'empty-state']) }}>
    <h3>{{ $title }}</h3>

    @if($description)
        <p>{{ $description }}</p>
    @endif

    {{ $slot }}
</div>
