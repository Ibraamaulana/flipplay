<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Media;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CatalogController extends Controller
{
    private const CATEGORIES = ['Anime', 'Drama', 'Manga', 'Light Novel'];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', Rule::in(self::CATEGORIES)],
            'year' => ['nullable', 'integer', 'between:1900,2100'],
            'genre' => ['nullable', 'string', 'max:40'],
            'min_rating' => ['nullable', 'numeric', 'between:0,10'],
            'sort' => ['nullable', Rule::in(['latest', 'rating', 'year', 'title'])],
        ]);

        $sorts = [
            'latest' => ['created_at', 'desc'],
            'rating' => ['rating', 'desc'],
            'year' => ['release_year', 'desc'],
            'title' => ['title', 'asc'],
        ];
        [$column, $direction] = $sorts[$filters['sort'] ?? 'latest'];

        $media = Media::query()
            ->when($filters['q'] ?? null, fn ($query, $search) => $query->where('title', 'like', '%'.$search.'%'))
            ->when($filters['category'] ?? null, fn ($query, $category) => $query->where('category', $category))
            ->when($filters['year'] ?? null, fn ($query, $year) => $query->where('release_year', $year))
            ->when($filters['genre'] ?? null, fn ($query, $genre) => $query->whereJsonContains('genres', $genre))
            ->when($filters['min_rating'] ?? null, fn ($query, $rating) => $query->where('rating', '>=', $rating))
            ->orderBy($column, $direction)
            ->paginate(12)
            ->withQueryString();

        return view('catalog.index', [
            'media' => $media,
            'categories' => self::CATEGORIES,
            'filters' => $filters,
        ]);
    }

    public function show(Media $media): View
    {
        return view('catalog.show', ['media' => $media]);
    }
}
