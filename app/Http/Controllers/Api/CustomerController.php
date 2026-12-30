<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\CustomerRequest;
use App\Http\Requests\DebtPaymentRequest;
use App\Http\Requests\DebtRequest;
use App\Http\Requests\ListRequest;
use App\Http\Resources\CustomerResource;
use App\Http\Resources\DebtPaymentResource;
use App\Http\Resources\DebtResource;
use App\Http\Resources\SaleResource;
use App\Models\Customer;
use App\Models\Debt;
use App\Models\DebtPayment;
use App\Services\DebtService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CustomerController extends Controller
{
    public function __construct(
        private readonly DebtService $debts,
    ) {
    }

    public function index(ListRequest $request): AnonymousResourceCollection
    {
        $customers = Customer::query()
            ->withBalance()
            ->search($request->search())
            ->when($request->boolean('only_debtors'), fn ($query) => $query->onlyDebtors())
            ->orderByRaw('coalesce(debts_sum_amount, 0) - coalesce(payments_sum_amount, 0) desc')
            ->orderBy('search_name')
            ->paginate(50);

        $response = CustomerResource::collection($customers);

        // Общая сумма долгов нужна только в разделе «Долги клиентов».
        if ($request->user()->role === UserRole::Seller) {
            return $response;
        }

        return $response->additional([
            'remaining_total' => (int) Debt::sum('amount') - (int) DebtPayment::sum('amount'),
        ]);
    }

    public function show(Customer $customer): CustomerResource
    {
        $customer->loadSum('debts', 'amount');
        $customer->loadSum('payments', 'amount');

        $sales = $customer->sales()
            ->with(['items', 'customer'])
            ->latest('id')
            ->get();

        return (new CustomerResource($customer))->additional([
            'sales' => SaleResource::collection($sales),
            'debts' => DebtResource::collection($this->debts->withPaidAmounts($customer)),
            'payments' => DebtPaymentResource::collection($customer->payments()->latest('id')->get()),
        ]);
    }

    public function store(CustomerRequest $request): CustomerResource
    {
        return new CustomerResource(Customer::create($request->validated()));
    }

    public function addDebt(DebtRequest $request, Customer $customer): DebtResource
    {
        return new DebtResource($this->debts->addDebt($customer, $request->validated()));
    }

    public function acceptPayment(DebtPaymentRequest $request, Customer $customer): DebtPaymentResource
    {
        return new DebtPaymentResource($this->debts->acceptPayment($customer, $request->validated()));
    }
}
