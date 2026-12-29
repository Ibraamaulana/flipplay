<?php

namespace Database\Seeders;

use App\Models\Media;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaSeeder extends Seeder
{
    public function run(): void
    {
        $titles = [
            [
                'title' => 'Sousou no Frieren',
                'category' => 'Anime',
                'release_year' => 2023,
                'genres' => ['Fantasy', 'Adventure', 'Drama'],
                'rating' => 9.3,
                'episode_count' => 28,
                'cover_path' => 'thumbnails/uRzLWQIw3JHyxgT4CwM8soKvtclZx43As17rPlR8.jpg',
            ],
            [
                'title' => 'Cowboy Bebop',
                'category' => 'Anime',
                'release_year' => 1998,
                'genres' => ['Action', 'Sci-Fi'],
                'rating' => 8.8,
                'episode_count' => 26,
                'cover_path' => 'thumbnails/grqLeW1eUAaUdr3PNuXYIt4LG1jY6HmYwW0t32MK.webp',
            ],
            [
                'title' => 'Crash Landing on You',
                'category' => 'Drama',
                'release_year' => 2019,
                'genres' => ['Romance', 'Comedy'],
                'rating' => 8.7,
                'episode_count' => 16,
                'origin_country' => 'Korea Selatan',
                'cover_path' => 'thumbnails/aeXVYpQ86BTGK4kvuwmtzL0paSsQxrD9jlZQIaeQ.jpg',
            ],
            [
                'title' => 'Reply 1988',
                'category' => 'Drama',
                'release_year' => 2015,
                'genres' => ['Family', 'Slice of Life'],
                'rating' => 9.0,
                'episode_count' => 20,
                'origin_country' => 'Korea Selatan',
                'cover_path' => 'thumbnails/RjlakcX1NQZDXmkA0Su4PDq5DTjB0u3e2sNtjkL4.jpg',
            ],
            [
                'title' => 'Monster',
                'category' => 'Manga',
                'release_year' => 1994,
                'genres' => ['Thriller', 'Mystery'],
                'rating' => 9.1,
                'chapter_count' => 162,
                'creator_name' => 'Naoki Urasawa',
                'cover_path' => 'thumbnails/nT52vUgoogmvYkOQKOfPNVD8qLoHkmc1SNP3h6h9.jpg',
            ],
            [
                'title' => 'Vagabond',
                'category' => 'Manga',
                'release_year' => 1998,
                'genres' => ['Action', 'Historical'],
                'rating' => 9.2,
                'chapter_count' => 327,
                'creator_name' => 'Takehiko Inoue',
                'cover_path' => 'thumbnails/sNUqFkjg104FaFpyNRiWkENEcncHSab74qEgfe3j.webp',
            ],
            [
                'title' => 'The Melancholy of Haruhi Suzumiya',
                'category' => 'Light Novel',
                'release_year' => 2003,
                'genres' => ['Comedy', 'Sci-Fi'],
                'rating' => 7.9,
                'volume_count' => 11,
                'creator_name' => 'Nagaru Tanigawa',
                'cover_path' => 'thumbnails/6FwAvFl43YJ3GyCRaH3YThuL38tU668dvG3DTBMh.jpg',
            ],
            [
                'title' => 'Jujutsu Kaisen',
                'category' => 'Anime',
                'release_year' => 2020,
                'genres' => ['Action'],
                'rating' => 10.0,
                'creator_name' => 'Gege',
                'cover_path' => 'thumbnails/FLYSgOGZnQdzQ1CqgE8Av4uftaqoKsExaGTcISBd.jpg',
            ],
        ];

        foreach ($titles as $item) {
            $slug = Str::slug($item['title']);
            $coverPath = $item['cover_path'];
            $item['cover_path'] = Storage::disk('public')->exists($coverPath) ? $coverPath : null;

            $media = Media::query()->firstOrCreate(['slug' => $slug], ['slug' => $slug, ...$item]);

            if ($media->cover_path === null && $item['cover_path'] !== null) {
                $media->update(['cover_path' => $item['cover_path']]);
            }
        }
    }
}
