@props(['status'])

@php
    $statuses = [
        'planned' => ['label' => 'Direncanakan', 'variant' => 'info'],
        'ongoing' => ['label' => 'Sedang Berlangsung', 'variant' => 'warning'],
        'completed' => ['label' => 'Selesai', 'variant' => 'success'],
        'cancelled' => ['label' => 'Dibatalkan', 'variant' => 'danger'],
    ];

    $current = $statuses[$status] ?? ['label' => ucfirst((string) $status), 'variant' => 'neutral'];
@endphp

<x-badge :variant="$current['variant']" dot>{{ $current['label'] }}</x-badge>
