<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreServiceRequest;
use App\Http\Requests\UpdateServiceRequest;
use App\Http\Resources\ServiceResource;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ServiceController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $services = Service::query()
            ->with(['images', 'subscriptions.prices', 'subscriptions.features'])
            ->get();

        return ServiceResource::collection($services);
    }

    public function store(StoreServiceRequest $request): JsonResponse
    {
        $this->ensureAdmin($request);

        $data = $request->validated();
        $illustrations = $request->file('illustrations', []);

        unset($data['logo'], $data['illustrations']);

        $service = Service::query()->create($data);

        if ($request->hasFile('logo')) {
            $this->storeLogo($service, $request->file('logo'));
        }

        foreach (is_array($illustrations) ? $illustrations : [] as $image) {
            $this->storeIllustration($service, $image);
        }

        $service->load(['images', 'subscriptions.prices', 'subscriptions.features']);

        return (new ServiceResource($service))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Service $service): ServiceResource
    {
        $service->load(['images', 'subscriptions.prices', 'subscriptions.features']);

        return new ServiceResource($service);
    }

    public function update(UpdateServiceRequest $request, Service $service): ServiceResource
    {
        $this->ensureAdmin($request);

        $data = $request->validated();
        $illustrations = $request->file('illustrations', []);

        unset($data['logo'], $data['illustrations']);

        $service->update($data);

        if ($request->hasFile('logo')) {
            Storage::disk('s3')->deleteDirectory("logo/{$service->id}");
            $this->storeLogo($service, $request->file('logo'));
        }

        foreach (is_array($illustrations) ? $illustrations : [] as $image) {
            $this->storeIllustration($service, $image);
        }

        $service->load(['images', 'subscriptions.prices', 'subscriptions.features']);

        return new ServiceResource($service);
    }

    public function destroy(Request $request, Service $service): Response
    {
        $this->ensureAdmin($request);

        Storage::disk('s3')->deleteDirectory("logo/{$service->id}");
        Storage::disk('s3')->deleteDirectory("illustrations/{$service->id}");
        $service->delete();

        return response()->noContent();
    }

    private function storeLogo(Service $service, UploadedFile $file): void
    {
        Storage::disk('s3')->putFileAs(
            "logo/{$service->id}",
            $file,
            'logo.'.$file->getClientOriginalExtension(),
        );
    }

    private function storeIllustration(Service $service, UploadedFile $image): void
    {
        $path = Storage::disk('s3')->putFile("illustrations/{$service->id}", $image);

        if (! is_string($path)) {
            throw ValidationException::withMessages([
                'illustrations' => 'The illustration could not be uploaded.',
            ]);
        }

        $service->images()->create([
            'image_name' => $path,
        ]);
    }

    private function ensureAdmin(Request $request): void
    {
        abort_unless($request->user()?->role === 'admin', 403);
    }
}
