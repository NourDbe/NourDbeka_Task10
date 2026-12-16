<div {{ $attributes->merge(['class' => 'stat-card']) }}>
    <h3>{{ $title }}</h3>
    <p>{{ $value }}</p>
    @if($description)
        <small>{{ $description }}</small>
    @endif
</div>
