<?php

namespace App\Livewire\Users;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\StaffAccess;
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

    public function mount(): void
    {
        $actor = auth()->user();

        if (! $actor instanceof User || ! $actor->canManageUsers()) {
            abort(403);
        }
    }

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
        $user = $this->managedUsers()->whereKey($userId)->firstOrFail();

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

    public function reactivate(int $userId): void
    {
        $user = $this->managedUsers()->whereKey($userId)->firstOrFail();
        $user->update(['is_active' => true]);

        session()->flash('status', 'Le compte de '.$user->name.' est réactivé.');
    }

    public function resetAccessCode(int $userId): void
    {
        $user = $this->managedUsers()->whereKey($userId)->firstOrFail();

        abort_unless($user->usesAccessCode() && auth()->user()?->hasOwnSpace(), 403);

        $code = StaffAccess::reset($user);

        session()->flash('status', 'Un nouveau code d\'accès a été généré pour '.$user->name.'.');
        session()->flash('access_code', $code);
        session()->flash('access_email', $user->email);
    }

    public function render(): View
    {
        $base = $this->managedUsers();

        return view('livewire.users.index', [
            'users' => $this->users(),
            'roles' => UserRole::cases(),
            'totalCount' => (clone $base)->count(),
            'activeCount' => (clone $base)->where('is_active', true)->count(),
            'inactiveCount' => (clone $base)->where('is_active', false)->count(),
            'adminCount' => (clone $base)->where('role', UserRole::Admin)->count(),
            'ownerCount' => (clone $base)->where('role', UserRole::Owner)->count(),
            'managerCount' => (clone $base)->where('role', UserRole::Manager)->count(),
            'accountantCount' => (clone $base)->where('role', UserRole::Accountant)->count(),
            'driverCount' => (clone $base)->where('role', UserRole::Driver)->count(),
            'filtersActive' => $this->search !== '' || $this->role !== '' || $this->active !== '',
            'isAdmin' => auth()->user() instanceof User && auth()->user()->isAdmin(),
        ]);
    }

    /**
     * @return Builder<User>
     */
    private function managedUsers(): Builder
    {
        $actor = auth()->user();
        $query = User::query();

        if ($actor instanceof User && $actor->isAdmin()) {
            $query->where(function (Builder $query) use ($actor): void {
                $query->whereIn('role', [UserRole::Admin, UserRole::Owner])
                    ->orWhere(function (Builder $query) use ($actor): void {
                        $query->where('owner_id', $actor->id)
                            ->whereNotIn('role', [UserRole::Admin, UserRole::Owner]);
                    });
            });
        }

        if ($actor instanceof User && $actor->isOwner()) {
            $query->where('owner_id', $actor->id)->where('role', '!=', UserRole::Owner);
        }

        return $query;
    }

    /**
     * @return LengthAwarePaginator<int, User>
     */
    private function users(): LengthAwarePaginator
    {
        return $this->managedUsers()
            ->with('accessRole')
            ->when($this->search !== '', function (Builder $query): void {
                $term = '%'.$this->search.'%';
                $query->where(function (Builder $query) use ($term): void {
                    $query->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('username', 'like', $term);
                });
            })
            ->when($this->role !== '', fn (Builder $query) => $query->where('role', $this->role))
            ->when($this->active === '1', fn (Builder $query) => $query->where('is_active', true))
            ->when($this->active === '0', fn (Builder $query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate(10);
    }
}
