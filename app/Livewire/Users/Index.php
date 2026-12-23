<?php

namespace App\Livewire\Users;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public string $search = '';

    public string $role = '';

    public string $active = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedRole(): void
    {
        $this->resetPage();
    }

    public function updatedActive(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->role = '';
        $this->active = '';
        $this->resetPage();
    }

    public function deactivate(int $userId): void
    {
        $user = User::query()->findOrFail($userId);

        if ($user->is(auth()->user())) {
            $this->addError('account', 'Vous ne pouvez pas désactiver votre propre compte.');

            return;
        }

        if ($user->role === UserRole::Admin && ! User::hasAnotherActiveAdmin($user)) {
            $this->addError('account', 'Le dernier administrateur actif doit rester en place.');

            return;
        }

        $user->update(['is_active' => false]);

        session()->flash('status', 'Le compte de '.$user->name.' est désactivé.');
    }

    public function render(): View
    {
        return view('livewire.users.index', [
            'users' => $this->users(),
            'roles' => UserRole::cases(),
        ]);
    }

    /**
     * @return LengthAwarePaginator<int, User>
     */
    private function users(): LengthAwarePaginator
    {
        return User::query()
            ->when($this->search !== '', function (Builder $query): void {
                $term = '%'.$this->search.'%';
                $query->where(function (Builder $query) use ($term): void {
                    $query->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term);
                });
            })
            ->when($this->role !== '', fn (Builder $query) => $query->where('role', $this->role))
            ->when($this->active === '1', fn (Builder $query) => $query->where('is_active', true))
            ->when($this->active === '0', fn (Builder $query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate(10);
    }
}
