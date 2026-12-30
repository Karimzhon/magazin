<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListRequest;
use App\Http\Requests\WriteOffRequest;
use App\Http\Resources\WriteOffResource;
use App\Models\WriteOff;
use App\Models\WriteOffItem;
use App\Services\WriteOffService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class WriteOffController extends Controller
{
    public function index(ListRequest $request): AnonymousResourceCollection
    {
        $query = WriteOff::query()->with('items');
        $request->applyPeriod($query, 'created_at');

        return WriteOffResource::collection($query->latest('id')->paginate(50));
    }

    public function store(WriteOffRequest $request, WriteOffService $writeOffs): WriteOffResource
    {
        $writeOff = $writeOffs->create($request->validated());

        return new WriteOffResource($writeOff);
    }

    public function show(WriteOff $writeOff): WriteOffResource
    {
        return new WriteOffResource($writeOff);
    }

    public function removeItem(WriteOff $writeOff, WriteOffItem $item, WriteOffService $writeOffs): WriteOffResource
    {
        return new WriteOffResource($writeOffs->setItemRemoved($item, true));
    }

    public function restoreItem(WriteOff $writeOff, WriteOffItem $item, WriteOffService $writeOffs): WriteOffResource
    {
        return new WriteOffResource($writeOffs->setItemRemoved($item, false));
    }
}
