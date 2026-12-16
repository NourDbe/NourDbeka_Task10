@props([
    'title',
    'description' => '',
])

<header {{ $attributes->merge(['class' => 'page-header']) }}>
    <div>
        <h1>{{ $title }}</h1>

        @if($description)
            <p>{{ $description }}</p>
        @endif
    </div>

    <div class="page-header-actions">
        {{ $slot }}
    </div>
</header>
