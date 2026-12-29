<?php

namespace Database\Factories;

use App\Models\Media;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Media>
 */
class MediaFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->unique()->sentence(3);

        return [
            'title' => $title,
            'slug' => Str::slug($title),
            'category' => fake()->randomElement(['Anime', 'Drama', 'Manga', 'Light Novel']),
            'release_year' => fake()->numberBetween(1990, 2026),
            'genres' => fake()->randomElements(['Adventure', 'Mystery', 'Comedy', 'Fantasy', 'Slice of Life'], 2),
            'description' => fake()->paragraph(),
            'rating' => fake()->randomFloat(1, 5, 10),
            'episode_count' => fake()->optional()->numberBetween(8, 36),
            'chapter_count' => null,
            'volume_count' => null,
            'origin_country' => fake()->country(),
            'creator_name' => fake()->name(),
            'cover_path' => null,
        ];
    }
}
