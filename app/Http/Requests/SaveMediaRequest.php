<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveMediaRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $genres = $this->input('genres');

        if (is_string($genres)) {
            $this->merge([
                'genres' => collect(explode(',', $genres))
                    ->map(fn (string $genre): string => trim($genre))
                    ->filter()
                    ->unique()
                    ->values()
                    ->all(),
            ]);
        }
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $required = $this->isMethod('PATCH') ? ['sometimes', 'required'] : ['required'];

        return [
            'title' => [...$required, 'string', 'max:180'],
            'category' => [...$required, Rule::in(['Anime', 'Drama', 'Manga', 'Light Novel'])],
            'release_year' => [...$required, 'integer', 'between:1900,2100'],
            'genres' => [...$required, 'array', 'min:1'],
            'genres.*' => ['required', 'string', 'max:40'],
            'description' => ['nullable', 'string', 'max:4000'],
            'rating' => ['nullable', 'numeric', 'between:0,10'],
            'episode_count' => ['nullable', 'integer', 'min:1'],
            'chapter_count' => ['nullable', 'integer', 'min:1'],
            'volume_count' => ['nullable', 'integer', 'min:1'],
            'origin_country' => ['nullable', 'string', 'max:80'],
            'creator_name' => ['nullable', 'string', 'max:120'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
}
