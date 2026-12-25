<div
    id="tm-confirm"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 px-4"
    hidden
    role="dialog"
    aria-modal="true"
    aria-labelledby="tm-confirm-title"
    aria-describedby="tm-confirm-message"
>
    <div class="w-full max-w-md overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-xl">
        <div class="bg-[#092849] px-5 py-3 text-center text-base font-semibold tracking-wide text-white" id="tm-confirm-title">
            Confirmation
        </div>
        <div class="space-y-5 p-5">
            <p class="text-sm leading-6 text-slate-700" id="tm-confirm-message"></p>
            <div class="flex flex-wrap justify-end gap-3">
                <button type="button" id="tm-confirm-cancel" class="rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Annuler
                </button>
                <button type="button" id="tm-confirm-accept" class="rounded-lg bg-[#163a6b] px-4 py-2.5 text-sm font-medium text-white hover:bg-[#123056]">
                    Confirmer
                </button>
            </div>
        </div>
    </div>
</div>

<div id="tm-toasts" class="pointer-events-none fixed inset-x-4 top-20 z-50 flex flex-col items-end gap-2 sm:left-auto sm:w-80" aria-live="polite">
    @if (session('status'))
        <div data-toast="success" class="pointer-events-auto w-full max-w-80 rounded-xl border border-[#B7E0C4] bg-[#E5F7E9] px-4 py-3 text-sm text-[#1F7A45] shadow-sm">
            {{ session('status') }}
        </div>
    @endif
    @if (session('error'))
        <div data-toast="error" class="pointer-events-auto w-full max-w-80 rounded-xl border border-[#F0C9C9] bg-[#FDECEC] px-4 py-3 text-sm text-[#9E1B1B] shadow-sm">
            {{ session('error') }}
        </div>
    @endif
</div>

<script>
(() => {
    if (window.__tmConfirmBound) {
        return;
    }

    window.__tmConfirmBound = true;

    let pendingAction = null;
    let deferredLivewireAction = null;
    let deferredForm = null;
    let awaitingResult = false;
    let errorCountBefore = 0;
    let livewireBound = false;
    const formLocks = new WeakMap();

    const dialog = () => document.getElementById('tm-confirm');
    const toastHost = () => document.getElementById('tm-toasts');

    const showToast = (type, message) => {
        const host = toastHost();

        if (!host || !message) {
            return;
        }

        const toast = document.createElement('div');
        toast.dataset.toast = type;
        toast.className = type === 'error'
            ? 'pointer-events-auto w-full max-w-80 rounded-xl border border-[#F0C9C9] bg-[#FDECEC] px-4 py-3 text-sm text-[#9E1B1B] shadow-sm'
            : 'pointer-events-auto w-full max-w-80 rounded-xl border border-[#B7E0C4] bg-[#E5F7E9] px-4 py-3 text-sm text-[#1F7A45] shadow-sm';
        toast.textContent = message;
        host.appendChild(toast);
        window.setTimeout(() => toast.remove(), 5000);
    };

    const closeConfirm = () => {
        const box = dialog();

        if (!box) {
            return;
        }

        box.hidden = true;
        box.classList.add('hidden');
        box.classList.remove('flex');
        pendingAction = null;

        if (deferredLivewireAction) {
            deferredLivewireAction.cancel();
            deferredLivewireAction = null;
            restoreFormLocks(deferredForm);
        }

        deferredForm = null;
    };

    const rememberFormLocks = (form) => {
        if (!(form instanceof HTMLFormElement) || formLocks.has(form)) {
            return;
        }

        formLocks.set(form, [...form.querySelectorAll('input, select, textarea, button')].map((field) => ({
            field,
            disabled: field.disabled,
            readOnly: 'readOnly' in field ? field.readOnly : false,
        })));
    };

    const restoreFormLocks = (form) => {
        const locks = form instanceof HTMLFormElement ? formLocks.get(form) : null;

        if (!locks) {
            return;
        }

        locks.forEach(({ field, disabled, readOnly }) => {
            if (!field.isConnected) {
                return;
            }

            field.disabled = disabled;

            if ('readOnly' in field) {
                field.readOnly = readOnly;
            }
        });

        formLocks.delete(form);
    };

    const openConfirm = (action) => {
        const box = dialog();
        const title = document.getElementById('tm-confirm-title');
        const message = document.getElementById('tm-confirm-message');
        const accept = document.getElementById('tm-confirm-accept');

        if (!box || !title || !message || !accept) {
            action.proceed();
            return;
        }

        pendingAction = action;
        title.textContent = action.title;
        message.textContent = action.message;
        accept.textContent = action.accept;
        accept.className = action.tone === 'danger'
            ? 'rounded-lg bg-[#9E1B1B] px-4 py-2.5 text-sm font-medium text-white hover:bg-[#7f1616]'
            : 'rounded-lg bg-[#163a6b] px-4 py-2.5 text-sm font-medium text-white hover:bg-[#123056]';
        box.hidden = false;
        box.classList.remove('hidden');
        box.classList.add('flex');
        accept.focus();
    };

    const validationErrorCount = () => document.querySelectorAll('p.text-red-600, p.text-red-700, [data-toast="error"]').length;

    const finishConfirmedAction = () => {
        if (!awaitingResult) {
            return;
        }

        awaitingResult = false;

        if (validationErrorCount() > errorCountBefore) {
            showToast('error', 'L\'opération a échoué. Vérifiez les informations saisies.');
            return;
        }

        const notice = document.querySelector('[data-notice]')?.textContent?.trim();
        showToast('success', notice || 'L\'opération a réussi.');
    };

    const syncPendingInputs = () => {
        if (document.activeElement instanceof HTMLElement) {
            document.activeElement.blur();
        }

        const daily = window.Livewire?.all?.().find((component) => component.name === 'finance.daily-receipts');

        if (!daily?.$wire) {
            return;
        }

        document.querySelectorAll('input[wire\\:model], input[wire\\:model\\.blur]').forEach((input) => {
            const model = input.getAttribute('wire:model') || input.getAttribute('wire:model.blur');

            if (!model || !model.startsWith('amounts.')) {
                return;
            }

            daily.$wire.set(model, input.value, false);
        });
    };

    const actionFrom = (element, proceed = null) => ({
        title: element.dataset.confirmTitle || 'Confirmation',
        message: element.dataset.confirm || 'Confirmer cette opération ?',
        accept: element.dataset.confirmAccept || 'Confirmer',
        tone: element.dataset.confirmTone || 'default',
        proceed: () => {
            syncPendingInputs();
            element.dataset.tmConfirmed = '1';
            awaitingResult = true;
            errorCountBefore = validationErrorCount();

            if (typeof proceed === 'function') {
                proceed();
                return;
            }

            if (element instanceof HTMLFormElement) {
                element.requestSubmit();
            } else {
                element.click();
            }
        },
    });

    const isLivewireAction = (element) => [...element.attributes].some((attribute) => (
        attribute.name.startsWith('wire:click') || attribute.name.startsWith('wire:submit')
    ));

    const confirmTarget = (event) => {
        const path = typeof event.composedPath === 'function' ? event.composedPath() : [];

        for (const node of path) {
            if (node instanceof Element && node.hasAttribute('data-confirm')) {
                return node;
            }
        }

        return event.target instanceof Element ? event.target.closest('[data-confirm]') : null;
    };

    document.addEventListener('click', (event) => {
        const target = confirmTarget(event);

        if (!target || target instanceof HTMLFormElement) {
            return;
        }

        if (target.dataset.tmConfirmed === '1') {
            delete target.dataset.tmConfirmed;
            return;
        }

        if (target.closest('#tm-confirm')) {
            return;
        }

        if (isLivewireAction(target) && window.Livewire) {
            return;
        }

        event.preventDefault();
        event.stopImmediatePropagation();
        syncPendingInputs();
        openConfirm(actionFrom(target));
    }, true);

    document.addEventListener('submit', (event) => {
        const form = event.target;

        if (!(form instanceof HTMLFormElement) || !form.dataset.confirm) {
            return;
        }

        if (form.dataset.tmConfirmed === '1') {
            delete form.dataset.tmConfirmed;
            formLocks.delete(form);
            return;
        }

        rememberFormLocks(form);

        if (isLivewireAction(form) && window.Livewire) {
            return;
        }

        event.preventDefault();
        event.stopImmediatePropagation();
        syncPendingInputs();
        openConfirm(actionFrom(form));
    }, true);

    document.getElementById('tm-confirm-cancel')?.addEventListener('click', closeConfirm);
    document.getElementById('tm-confirm-accept')?.addEventListener('click', () => {
        const action = pendingAction;
        deferredLivewireAction = null;

        if (deferredForm) {
            formLocks.delete(deferredForm);
            deferredForm = null;
        }

        closeConfirm();
        action?.proceed();
    });

    dialog()?.addEventListener('click', (event) => {
        if (event.target === dialog()) {
            closeConfirm();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeConfirm();
        }
    });

    toastHost()?.querySelectorAll('[data-toast]').forEach((toast) => {
        window.setTimeout(() => toast.remove(), 5000);
    });

    const bindLivewire = () => {
        if (livewireBound || !window.Livewire) {
            return;
        }

        livewireBound = true;

        window.Livewire.interceptAction(({ action }) => {
            const origin = action.origin?.el;
            const element = origin instanceof Element && origin.hasAttribute('data-confirm') ? origin : null;
            const eventName = action.origin?.directive?.value;

            if (!element || (eventName && eventName !== 'click' && eventName !== 'submit')) {
                return;
            }

            if (element.dataset.tmConfirmed === '1') {
                delete element.dataset.tmConfirmed;
                return;
            }

            action.defer();
            deferredLivewireAction = action;
            deferredForm = element instanceof HTMLFormElement ? element : null;
            syncPendingInputs();
            openConfirm(actionFrom(element, () => action.fire()));
        });

        window.Livewire.hook('morph.updated', () => {
            window.requestAnimationFrame(finishConfirmedAction);
        });

        window.Livewire.hook('commit', ({ fail }) => {
            fail(() => {
                if (!awaitingResult) {
                    return;
                }

                awaitingResult = false;
                showToast('error', 'L\'opération a échoué. Réessayez.');
            });
        });
    };

    document.addEventListener('livewire:initialized', bindLivewire);
    bindLivewire();
})();
</script>
