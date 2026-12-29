<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class MediaResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'category' => $this->category,
            'release_year' => $this->release_year,
            'genres' => $this->genres,
            'description' => $this->description,
            'rating' => $this->rating,
            'episode_count' => $this->episode_count,
            'chapter_count' => $this->chapter_count,
            'volume_count' => $this->volume_count,
            'origin_country' => $this->origin_country,
            'creator_name' => $this->creator_name,
            'cover_url' => $this->cover_path ? Storage::disk('public')->url($this->cover_path) : null,
            'members' => MemberResource::collection($this->whenLoaded('members')),
        ];
    }
}
