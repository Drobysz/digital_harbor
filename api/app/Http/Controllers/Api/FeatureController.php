<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFeatureRequest;
use App\Http\Requests\UpdateFeatureRequest;
use App\Http\Resources\FeatureResource;
use App\Models\Feature;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class FeatureController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return FeatureResource::collection(
            Feature::query()->with('subscription.service')->get(),
        );
    }

    public function store(StoreFeatureRequest $request): JsonResponse
    {
        $this->ensureAdmin($request);

        $feature = Feature::query()->create($request->validated());
        $feature->load('subscription.service');

        return (new FeatureResource($feature))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Feature $feature): FeatureResource
    {
        $feature->load('subscription.service');

        return new FeatureResource($feature);
    }

    public function update(UpdateFeatureRequest $request, Feature $feature): FeatureResource
    {
        $this->ensureAdmin($request);

        $feature->update($request->validated());
        $feature->load('subscription.service');

        return new FeatureResource($feature);
    }

    public function destroy(Request $request, Feature $feature): Response
    {
        $this->ensureAdmin($request);
        $feature->delete();

        return response()->noContent();
    }

    private function ensureAdmin(Request $request): void
    {
        abort_unless($request->user()?->role === 'admin', 403);
    }
}
