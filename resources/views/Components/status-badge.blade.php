@props(['status' => 'pending'])

@php
    $classes = match ($status) {
        'confirmed', 'published', 'attended' => 'badge badge-success',
        'waitlisted', 'draft' => 'badge badge-warning',
        'cancelled', 'no_show' => 'badge badge-danger',
        default => 'badge badge-secondary',
    };
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>
    {{ str_replace('_', ' ', $status) }}
</span>
