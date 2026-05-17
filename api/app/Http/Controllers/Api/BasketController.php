<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBasketRequest;
use App\Http\Requests\UpdateBasketRequest;
use App\Http\Resources\BasketResource;
use App\Models\Basket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class BasketController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $baskets = $request->user()
            ->baskets()
            ->with(['user', 'price.subscription.service'])
            ->get();

        return BasketResource::collection($baskets);
    }

    public function store(StoreBasketRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();

        $basket = Basket::query()
            ->where('user_id', $user->id)
            ->where('price_id', $data['price_id'])
            ->first();

        if ($basket) {
            $quantity = $basket->quantity + $data['quantity'];

            if ($quantity > 5) {
                throw ValidationException::withMessages([
                    'quantity' => 'The basket quantity may not be greater than 5 for this price.',
                ]);
            }

            $basket->update(['quantity' => $quantity]);
            $basket->load(['user', 'price.subscription.service']);

            return (new BasketResource($basket))
                ->response()
                ->setStatusCode(200);
        }

        $basket = Basket::query()->create([
            'user_id' => $user->id,
            'price_id' => $data['price_id'],
            'quantity' => $data['quantity'],
        ]);

        $basket->load(['user', 'price.subscription.service']);

        return (new BasketResource($basket))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateBasketRequest $request, Basket $basket): BasketResource
    {
        $this->ensureBasketOwnerOrAdmin($request, $basket);

        $basket->update($request->validated());
        $basket->load(['user', 'price.subscription.service']);

        return new BasketResource($basket);
    }

    public function destroy(Request $request, Basket $basket): Response
    {
        $this->ensureBasketOwnerOrAdmin($request, $basket);
        $basket->delete();

        return response()->noContent();
    }

    private function ensureBasketOwnerOrAdmin(Request $request, Basket $basket): void
    {
        abort_unless($request->user()?->role === 'admin' || $basket->user_id === $request->user()?->id, 403);
    }
}
