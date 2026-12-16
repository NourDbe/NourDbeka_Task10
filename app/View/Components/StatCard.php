<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class StatCard extends Component
{
    public function __construct(
        public string $title,
        public int|string $value,
        public string $description = ''
    ) {}

    public function render(): View
    {
        return view('components.stat-card');
    }
}
