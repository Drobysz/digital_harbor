<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSubscriptionRequest;
use App\Http\Requests\UpdateSubscriptionRequest;
use App\Http\Resources\SubscriptionResource;
use App\Models\Subscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class SubscriptionController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return SubscriptionResource::collection(
            Subscription::query()->with(['service', 'prices', 'features'])->get(),
        );
    }

    public function store(StoreSubscriptionRequest $request): JsonResponse
    {
        $this->ensureAdmin($request);

        $subscription = Subscription::query()->create($request->validated());
        $subscription->load(['service', 'prices', 'features']);

        return (new SubscriptionResource($subscription))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Subscription $subscription): SubscriptionResource
    {
        $subscription->load(['service', 'prices', 'features']);

        return new SubscriptionResource($subscription);
    }

    public function update(UpdateSubscriptionRequest $request, Subscription $subscription): SubscriptionResource
    {
        $this->ensureAdmin($request);

        $subscription->update($request->validated());
        $subscription->load(['service', 'prices', 'features']);

        return new SubscriptionResource($subscription);
    }

    public function destroy(Request $request, Subscription $subscription): Response
    {
        $this->ensureAdmin($request);
        $subscription->delete();

        return response()->noContent();
    }

    private function ensureAdmin(Request $request): void
    {
        abort_unless($request->user()?->role === 'admin', 403);
    }
}
