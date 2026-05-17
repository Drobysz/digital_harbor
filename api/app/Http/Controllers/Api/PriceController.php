<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePriceRequest;
use App\Http\Requests\UpdatePriceRequest;
use App\Http\Resources\PriceResource;
use App\Models\Price;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class PriceController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return PriceResource::collection(
            Price::query()->with('subscription.service')->get(),
        );
    }

    public function store(StorePriceRequest $request): JsonResponse
    {
        $this->ensureAdmin($request);

        $price = Price::query()->create($request->validated());
        $price->load('subscription.service');

        return (new PriceResource($price))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Price $price): PriceResource
    {
        $price->load('subscription.service');

        return new PriceResource($price);
    }

    public function update(UpdatePriceRequest $request, Price $price): PriceResource
    {
        $this->ensureAdmin($request);

        $price->update($request->validated());
        $price->load('subscription.service');

        return new PriceResource($price);
    }

    public function destroy(Request $request, Price $price): Response
    {
        $this->ensureAdmin($request);
        $price->delete();

        return response()->noContent();
    }

    private function ensureAdmin(Request $request): void
    {
        abort_unless($request->user()?->role === 'admin', 403);
    }
}
