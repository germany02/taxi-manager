<?php

namespace App\Livewire\Finance;

use App\Models\Receipt;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class ReceiptShow extends Component
{
    public Receipt $receipt;

    public function mount(Receipt $receipt): void
    {
        $this->receipt = $receipt->load([
            'driver',
            'vehicle',
            'payments',
            'remittances' => fn ($query) => $query->orderByDesc('remitted_on'),
        ]);
        $this->receipt->remitted_amount = (string) $this->receipt->remittances->sum('amount');
    }

    public function render(): View
    {
        return view('livewire.finance.receipt-show');
    }
}
