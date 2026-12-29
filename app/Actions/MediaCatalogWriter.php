<?php

namespace App\Actions;

use App\Models\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class MediaCatalogWriter
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes, ?UploadedFile $cover = null): Media
    {
        $attributes['slug'] = $this->uniqueSlug($attributes['title']);
        $coverPath = $cover?->store('covers', 'public');

        if ($cover && ! $coverPath) {
            throw new RuntimeException('Sampul gagal disimpan ke disk publik.');
        }

        if ($coverPath) {
            $attributes['cover_path'] = $coverPath;
        }

        try {
            return Media::create($attributes);
        } catch (Throwable $exception) {
            if ($coverPath) {
                Storage::disk('public')->delete($coverPath);
            }

            throw $exception;
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Media $media, array $attributes, ?UploadedFile $cover = null): Media
    {
        $oldCover = $media->cover_path;
        $newCover = $cover?->store('covers', 'public');

        if ($cover && ! $newCover) {
            throw new RuntimeException('Sampul baru gagal disimpan ke disk publik.');
        }

        if ($newCover) {
            $attributes['cover_path'] = $newCover;
        }

        if (isset($attributes['title']) && $attributes['title'] !== $media->title) {
            $attributes['slug'] = $this->uniqueSlug($attributes['title']);
        }

        try {
            $media->update($attributes);
        } catch (Throwable $exception) {
            if ($newCover) {
                Storage::disk('public')->delete($newCover);
            }

            throw $exception;
        }

        if ($newCover && $oldCover) {
            Storage::disk('public')->delete($oldCover);
        }

        return $media->refresh();
    }

    public function delete(Media $media): void
    {
        $coverPath = $media->cover_path;
        $media->delete();

        if ($coverPath) {
            Storage::disk('public')->delete($coverPath);
        }
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'story';
        $slug = $base;
        $suffix = 2;

        while (Media::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
