<?php

namespace App\Livewire\Contribute;

use App\Services\Institution\InstitutionServiceInterface;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Searching first keeps people from sending what already exists.
 */
#[Layout('components.layouts.contribute')]
class Find extends Component
{
    #[Url(as: 'q')]
    public string $search = '';

    public function render(InstitutionServiceInterface $institutions)
    {
        $term = Str::limit(trim($this->search), 100, '');

        return view('livewire.contribute.find', [
            'term' => $term,
            'institutions' => mb_strlen($term) < 2 ? null : $institutions->index([
                'search_term' => $term, 'sort' => 'name', 'page_size' => 10,
            ])->data,
        ])->title(__('Add or correct an institution'));
    }
}
