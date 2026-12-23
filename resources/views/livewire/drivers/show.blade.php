@php
    $current = $driver->assignments->first(fn ($assignment) => $assignment->ended_on === null);
@endphp

<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <a href="{{ route('drivers') }}" class="text-sm font-medium text-[#14538C] hover:underline">Retour aux chauffeurs</a>
            <div class="mt-2 flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-semibold text-slate-900">{{ $driver->fullName() }}</h1>
                <x-driver-status :status="$driver->status" />
            </div>
            <p class="mt-1 text-sm text-slate-500">{{ $driver->phone }} · {{ $driver->city }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('finance.remittances', ['chauffeur' => $driver->id]) }}" class="rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Versements</a>
            <a href="{{ route('assignments.create', ['chauffeur' => $driver->id]) }}" class="rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Affecter un véhicule</a>
            <a href="{{ route('drivers.edit', $driver) }}" class="rounded-lg bg-[#163a6b] px-4 py-2.5 text-sm font-medium text-white hover:bg-[#123056]">Modifier</a>
            @if ($driver->status !== \App\Enums\DriverStatus::Unavailable)
                <button type="button" wire:click="deactivate" wire:confirm="Désactiver la fiche de {{ $driver->fullName() }} ?" class="rounded-lg border border-[#F0C9C9] bg-[#FDECEC] px-4 py-2.5 text-sm font-medium text-[#9E1B1B] hover:bg-[#f8dede]">
                    Désactiver
                </button>
            @endif
        </div>
    </div>

    @if (session('status'))
        <p class="rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</p>
    @endif

    <div class="grid gap-3 md:grid-cols-3">
        <article class="rounded-2xl border border-[#B7D4F0] bg-[#E7F3FF] p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-[#14538C]">Véhicule en cours</p>
            <p class="mt-2 text-lg font-semibold text-[#14538C]">{{ $current?->vehicle?->name() ?? 'Aucun' }}</p>
            <p class="mt-1 text-sm text-[#14538C]/80">{{ $current?->vehicle?->plate ?? 'Pas d’affectation ouverte' }}</p>
        </article>
        <article @class([
            'rounded-2xl border p-4 shadow-sm',
            'border-[#F0C9C9] bg-[#FDECEC]' => $driver->licenseExpired(),
            'border-[#B7B7B7] bg-white' => ! $driver->licenseExpired(),
        ])>
            <p @class([
                'text-xs font-semibold uppercase tracking-wide',
                'text-[#9E1B1B]' => $driver->licenseExpired(),
                'text-slate-500' => ! $driver->licenseExpired(),
            ])>Permis</p>
            <p @class([
                'mt-2 text-lg font-semibold',
                'text-[#9E1B1B]' => $driver->licenseExpired(),
                'text-[#092849]' => ! $driver->licenseExpired(),
            ])>{{ $driver->license_number }}</p>
            <p @class([
                'mt-1 text-sm',
                'text-[#9E1B1B]/80' => $driver->licenseExpired(),
                'text-slate-500' => ! $driver->licenseExpired(),
            ])>
                Catégorie {{ $driver->license_category }}
                · expire le {{ $driver->license_expires_on?->format('d/m/Y') ?? '—' }}
            </p>
        </article>
        <article class="rounded-2xl border border-[#B7B7B7] bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Adresse</p>
            <p class="mt-2 text-lg font-semibold text-[#092849]">{{ $driver->city }}</p>
            <p class="mt-1 text-sm text-slate-500">{{ $driver->address }}</p>
        </article>
    </div>

    @if ($driver->licenseExpired())
        <p class="rounded-xl bg-[#FDECEC] px-4 py-3 text-sm text-[#9E1B1B]">Ce permis est expiré.</p>
    @endif

    <section class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
        <div class="bg-[#092849] px-4 py-3 text-center text-base font-semibold tracking-wide text-white">FICHE CHAUFFEUR</div>
        <dl class="grid gap-4 p-5 text-sm sm:grid-cols-2">
            <div>
                <dt class="text-slate-500">Téléphone</dt>
                <dd class="mt-1 font-medium text-slate-900">{{ $driver->phone }}</dd>
            </div>
            <div>
                <dt class="text-slate-500">E-mail</dt>
                <dd class="mt-1 font-medium text-slate-900">{{ $driver->email ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-slate-500">Adresse</dt>
                <dd class="mt-1 font-medium text-slate-900">{{ $driver->address }}</dd>
            </div>
            <div>
                <dt class="text-slate-500">Validité du permis</dt>
                <dd class="mt-1 font-medium text-slate-900">
                    {{ $driver->license_issued_on?->format('d/m/Y') ?? '—' }}
                    —
                    {{ $driver->license_expires_on?->format('d/m/Y') ?? '—' }}
                </dd>
            </div>
        </dl>
    </section>

    <section class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
        <div class="flex items-center justify-between gap-3 bg-[#092849] px-4 py-3 text-white">
            <span class="text-base font-semibold tracking-wide">HISTORIQUE DES AFFECTATIONS</span>
            <a href="{{ route('assignments') }}" class="text-sm font-medium text-white underline">Tout l’historique</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] border-collapse text-sm">
                <thead>
                    <tr class="bg-[#14538C] text-xs font-semibold uppercase tracking-wide text-white">
                        <th class="border border-[#B7B7B7] px-3 py-3 text-left">Véhicule</th>
                        <th class="border border-[#B7B7B7] px-3 py-3 text-left">Début</th>
                        <th class="border border-[#B7B7B7] px-3 py-3 text-left">Fin</th>
                        <th class="border border-[#B7B7B7] px-3 py-3 text-left">Situation</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($driver->assignments as $assignment)
                        @php($situation = $assignment->situation())
                        <tr class="bg-white">
                            <td class="border border-[#B7B7B7] px-3 py-2.5 text-slate-800">
                                {{ $assignment->vehicle->name() }}
                                <span class="block text-xs text-slate-500">{{ $assignment->vehicle->plate }}</span>
                            </td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-3 py-2.5 text-slate-700">{{ $assignment->started_on->format('d/m/Y') }}</td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-3 py-2.5 text-slate-700">{{ $assignment->ended_on?->format('d/m/Y') ?? '—' }}</td>
                            <td class="border border-[#B7B7B7] px-3 py-2.5">
                                <span @class([
                                    'inline-flex rounded-full px-2.5 py-1 text-xs font-semibold',
                                    'bg-[#E5F7E9] text-[#1F7A45]' => $situation === 'En cours',
                                    'bg-[#E7F3FF] text-[#14538C]' => $situation === 'À venir',
                                    'bg-slate-100 text-slate-600' => $situation === 'Terminée',
                                ])>{{ $situation }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="border border-[#B7B7B7] px-4 py-10 text-center text-slate-500">Aucune affectation enregistrée.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
        <div class="bg-[#092849] px-4 py-3 text-center text-base font-semibold tracking-wide text-white">HISTORIQUE DES ACTIVITÉS</div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[480px] border-collapse text-sm">
                <thead>
                    <tr class="bg-[#14538C] text-xs font-semibold uppercase tracking-wide text-white">
                        <th class="border border-[#B7B7B7] px-3 py-3 text-left">Date</th>
                        <th class="border border-[#B7B7B7] px-3 py-3 text-left">Véhicule</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($driver->trips as $trip)
                        <tr class="bg-white">
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-3 py-2.5 text-slate-800">{{ $trip->occurred_on->format('d/m/Y') }}</td>
                            <td class="border border-[#B7B7B7] px-3 py-2.5 text-slate-700">{{ $trip->vehicle ? $trip->vehicle->name().' · '.$trip->vehicle->plate : 'Non précisé' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2" class="border border-[#B7B7B7] px-4 py-10 text-center text-slate-500">Aucune course enregistrée.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
