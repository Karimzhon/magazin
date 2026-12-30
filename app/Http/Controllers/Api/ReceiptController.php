<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListRequest;
use App\Http\Requests\ReceiptRequest;
use App\Http\Resources\ReceiptResource;
use App\Models\Receipt;
use App\Models\ReceiptItem;
use App\Services\ReceiptService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ReceiptController extends Controller
{
    public function index(ListRequest $request): AnonymousResourceCollection
    {
        $query = Receipt::query()->with('items');
        $request->applyPeriod($query, 'created_at');

        return ReceiptResource::collection($query->latest('id')->paginate(50));
    }

    public function store(ReceiptRequest $request, ReceiptService $receipts): ReceiptResource
    {
        $receipt = $receipts->create($request->validated());

        return new ReceiptResource($receipt);
    }

    public function show(Receipt $receipt): ReceiptResource
    {
        return new ReceiptResource($receipt);
    }

    public function removeItem(Receipt $receipt, ReceiptItem $item, ReceiptService $receipts): ReceiptResource
    {
        return new ReceiptResource($receipts->setItemRemoved($item, true));
    }

    public function restoreItem(Receipt $receipt, ReceiptItem $item, ReceiptService $receipts): ReceiptResource
    {
        return new ReceiptResource($receipts->setItemRemoved($item, false));
    }
}
