<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ServiceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'tag' => $this->tag,
            'logo_url' => $this->logoUrl(),
            'illustrations' => ImageResource::collection($this->whenLoaded('images')),
            'subscriptions' => SubscriptionResource::collection($this->whenLoaded('subscriptions')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

    private function logoUrl(): ?string
    {
        try {
            $logoPath = collect(Storage::disk('s3')->files("logo/{$this->id}"))
                ->first(fn (string $path): bool => str_starts_with(basename($path), 'logo.'));

            return $logoPath ? Storage::disk('s3')->url($logoPath) : null;
        } catch (Throwable) {
            return null;
        }
    }
}
