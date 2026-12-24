<div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <a href="{{ route('vehicles') }}" class="text-sm font-medium text-[#2f6bff]">Retour à la liste</a>
            <div class="mt-2 flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-semibold text-slate-900">{{ $vehicle->plate }}</h1>
                <x-vehicle-status :status="$vehicle->status" />
            </div>
            <p class="mt-1 text-sm text-slate-500">{{ $vehicle->name() }} · {{ $vehicle->year }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('finance.expenses', ['vehicule' => $vehicle->id]) }}" class="rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700">Dépenses</a>
            @if (auth()->user()?->canWriteFleet())
            <a href="{{ route('assignments.create', ['vehicule' => $vehicle->id]) }}" class="rounded-lg bg-[#2f6bff] px-4 py-2.5 text-sm font-semibold text-white">Affecter</a>
            <a href="{{ route('vehicles.edit', $vehicle) }}" class="rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700">Modifier</a>
            @endif
        </div>
    </div>

    @if (session('status'))
        <p class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</p>
    @endif

    <section class="grid gap-4 lg:grid-cols-3">
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-400">Identité</h2>
            <dl class="mt-4 space-y-3 text-sm">
                <div>
                    <dt class="text-slate-500">Marque</dt>
                    <dd class="font-medium text-slate-900">{{ $vehicle->brand }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Modèle</dt>
                    <dd class="font-medium text-slate-900">{{ $vehicle->model }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Année</dt>
                    <dd class="font-medium text-slate-900">{{ $vehicle->year }}</dd>
                </div>
            </dl>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-400">Assurance</h2>
            <p class="mt-4 text-sm text-slate-500">Valable jusqu'au</p>
            <p class="text-sm font-medium text-slate-900">{{ $vehicle->insurance_expires_on?->locale('fr')->isoFormat('D MMM YYYY') }}</p>
            @if ($vehicle->insuranceExpired())
                <p class="mt-3 text-sm font-medium text-red-600">Cette assurance est échue.</p>
            @endif
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-400">Visite technique</h2>
            <p class="mt-4 text-sm text-slate-500">Valable jusqu'au</p>
            <p class="text-sm font-medium text-slate-900">{{ $vehicle->inspection_expires_on?->locale('fr')->isoFormat('D MMM YYYY') }}</p>
            @if ($vehicle->inspectionExpired())
                <p class="mt-3 text-sm font-medium text-red-600">Cette visite technique est échue.</p>
            @endif
        </article>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-400">Historique des affectations</h2>
            <a href="{{ route('assignments') }}" class="text-sm font-medium text-[#2f6bff]">Tout l'historique</a>
        </div>
        @if ($vehicle->assignments->isEmpty())
            <p class="mt-4 text-sm text-slate-500">Aucune affectation enregistrée.</p>
        @else
            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="py-2 pr-4 font-medium">Chauffeur</th>
                            <th class="py-2 pr-4 font-medium">Début</th>
                            <th class="py-2 pr-4 font-medium">Fin</th>
                            <th class="py-2 font-medium">Situation</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($vehicle->assignments as $assignment)
                            <tr>
                                <td class="py-3 pr-4 text-slate-900">{{ $assignment->driver->fullName() }}</td>
                                <td class="py-3 pr-4 text-slate-600">{{ $assignment->started_on->locale('fr')->isoFormat('D MMM YYYY') }}</td>
                                <td class="py-3 pr-4 text-slate-600">{{ $assignment->ended_on?->locale('fr')->isoFormat('D MMM YYYY') ?? '—' }}</td>
                                <td class="py-3 text-slate-600">{{ $assignment->situation() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
