<?php

namespace App\Http\Controllers\Api;

use App\Actions\MediaCatalogWriter;
use App\Http\Controllers\Controller;
use App\Http\Requests\SaveMediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\JsonResponse;

class CreatorMediaController extends Controller
{
    public function index()
    {
        return MediaResource::collection(Media::query()->latest()->paginate(12));
    }

    public function store(SaveMediaRequest $request, MediaCatalogWriter $writer): JsonResponse
    {
        $media = $writer->create(
            $request->safe()->except('cover'),
            $request->file('cover'),
        );

        return (new MediaResource($media))->response()->setStatusCode(201);
    }

    public function show(Media $media): MediaResource
    {
        return new MediaResource($media->load('members'));
    }

    public function update(SaveMediaRequest $request, Media $media, MediaCatalogWriter $writer): MediaResource
    {
        $updatedMedia = $writer->update(
            $media,
            $request->safe()->except('cover'),
            $request->file('cover'),
        );

        return new MediaResource($updatedMedia);
    }

    public function destroy(Media $media, MediaCatalogWriter $writer): JsonResponse
    {
        $writer->delete($media);

        return response()->json(['message' => 'Media berhasil dihapus.']);
    }
}
