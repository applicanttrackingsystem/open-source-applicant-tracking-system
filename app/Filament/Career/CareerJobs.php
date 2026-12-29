<?php

namespace App\Filament\Career;

use App\Services\CareerApplications;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class CareerJobs extends Component
{
    #[Locked]
    public string $slug;

    public string $search = '';

    /** Set before anything renders, or the form picks the default colour first. */
    public function boot(): void
    {
        CareerTheme::apply($this->slug ?? request()->route('slug'));
    }

    public function mount(string $slug): void
    {
        $this->slug = $slug;
        app(CareerApplications::class)->page($slug);
    }

    public function render(CareerApplications $careers): View
    {
        $page = $careers->page($this->slug);
        $jobs = $careers->jobs($page)
            ->when($this->search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('position_name', 'like', "%{$this->search}%")
                ->orWhere('location', 'like', "%{$this->search}%")))
            ->latest()
            ->get();

        $theme = CareerApplications::theme($page);

        return view('filament.career.jobs', ['jobs' => $jobs, 'theme' => $theme])
            ->layout('filament.career.layout', ['company' => $page->account->name, 'theme' => $theme]);
    }
}
