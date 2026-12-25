<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Alertes</h1>
            <p class="mt-1 text-sm text-slate-500">Suivi des échéances, des pannes et des chauffeurs indisponibles. Les mêmes alertes peuvent partir par e-mail.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="button" wire:click="markAllRead" data-confirm="Marquer toutes les alertes comme lues ?" data-confirm-title="Alertes" data-confirm-accept="Tout marquer comme lu" class="rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Tout marquer comme lu</button>
            <button type="button" wire:click="refreshAlerts" data-confirm="Vérifier maintenant les alertes de votre espace ?" data-confirm-title="Alertes" data-confirm-accept="Vérifier" class="rounded-lg bg-[#163a6b] px-4 py-2.5 text-sm font-medium text-white hover:bg-[#123056]">Vérifier maintenant</button>
        </div>
    </div>

    @if (session('status'))
        <p class="rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</p>
    @endif

    <div class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
        <div class="bg-[#092849] px-4 py-3 text-center text-base font-semibold tracking-wide text-white">
            ALERTES DE L'ESPACE
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] border-collapse text-sm">
                <thead>
                    <tr class="bg-[#14538C] text-xs font-semibold uppercase tracking-wide text-white">
                        <th class="border border-[#B7B7B7] px-2.5 py-3 text-left">Alerte</th>
                        <th class="border border-[#B7B7B7] px-2.5 py-3 text-left">Détail</th>
                        <th class="border border-[#B7B7B7] px-2.5 py-3 text-left">État</th>
                        <th class="border border-[#B7B7B7] px-2.5 py-3"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($alerts as $alert)
                        <tr class="bg-white">
                            <td class="border border-[#B7B7B7] px-2.5 py-2.5 font-medium text-slate-800">{{ $alert->title }}</td>
                            <td class="border border-[#B7B7B7] px-2.5 py-2.5 text-slate-700">{{ $alert->message }}</td>
                            <td class="border border-[#B7B7B7] px-2.5 py-2.5">
                                @if ($alert->read_at)
                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">Lue</span>
                                @else
                                    <span class="rounded-full bg-[#FFF2CC] px-2 py-0.5 text-xs font-medium text-[#7A5B00]">Non lue</span>
                                @endif
                            </td>
                            <td class="border border-[#B7B7B7] px-2.5 py-2.5 text-right">
                                <div class="flex flex-wrap justify-end gap-3">
                                    @if ($alert->url)
                                        <a href="{{ $alert->url }}" class="font-medium text-[#14538C] hover:underline">Ouvrir</a>
                                    @endif
                                    @unless ($alert->read_at)
                                        <button type="button" wire:click="markRead({{ $alert->id }})" data-confirm="Marquer cette alerte comme lue ?" data-confirm-title="Alertes" data-confirm-accept="Marquer comme lue" class="font-medium text-[#14538C] hover:underline">Marquer comme lue</button>
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="border border-[#B7B7B7] px-4 py-10 text-center text-slate-500">Aucune alerte ouverte pour le moment.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
