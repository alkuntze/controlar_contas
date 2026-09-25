<?php

namespace App\Livewire\Reports;

use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app', ['breadcrumbs' => [['label' => 'Relatórios']]])]
class Index extends Component
{
    public function render()
    {
        return view('livewire.reports.index');
    }
}
