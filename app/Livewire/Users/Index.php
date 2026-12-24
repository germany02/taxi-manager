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

    public function filterRole(string $role): void
    {
        $allowed = array_map(fn (UserRole $userRole): string => $userRole->value, UserRole::cases());
        $this->role = $this->role === $role || ! in_array($role, $allowed, true) ? '' : $role;
        $this->resetPage();
    }

    public function filterActive(string $active): void
    {
        $this->active = $this->active === $active || ! in_array($active, ['1', '0'], true) ? '' : $active;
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
            'totalCount' => User::query()->count(),
            'activeCount' => User::query()->where('is_active', true)->count(),
            'inactiveCount' => User::query()->where('is_active', false)->count(),
            'adminCount' => User::query()->where('role', UserRole::Admin)->count(),
            'managerCount' => User::query()->where('role', UserRole::Manager)->count(),
            'accountantCount' => User::query()->where('role', UserRole::Accountant)->count(),
            'filtersActive' => $this->search !== '' || $this->role !== '' || $this->active !== '',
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
