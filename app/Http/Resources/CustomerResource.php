<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $debtTotal = (int) $this->debts_sum_amount;
        $paidTotal = (int) $this->payments_sum_amount;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'debt_total' => $debtTotal,
            'paid_total' => $paidTotal,
            'remaining_debt' => $debtTotal - $paidTotal,
        ];
    }
}
