@extends('layouts.app')

@section('title', 'Jelajahi')

@section('content')
    <section class="intro">
        <p class="eyebrow">Satu ruang untuk empat format</p>
        <h1>Cerita berikutnya<br><span>ada di sini.</span></h1>
        <p class="intro-copy">Cari sesuatu yang baru untuk ditonton atau dibaca. Simpan judul pilihanmu di Rak Saya.</p>
    </section>

    <form class="filter-panel" method="GET" action="{{ route('catalog.index') }}">
        <label class="filter-search">
            <span>Cari judul</span>
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Contoh: Orbit">
        </label>
        <label>
            <span>Format</span>
            <select name="category">
                <option value="">Semua format</option>
                @foreach ($categories as $category)
                    <option value="{{ $category }}" @selected(($filters['category'] ?? '') === $category)>{{ $category }}</option>
                @endforeach
            </select>
        </label>
        <label>
            <span>Tahun</span>
            <input type="number" min="1900" max="2100" name="year" value="{{ $filters['year'] ?? '' }}" placeholder="2025">
        </label>
        <label>
            <span>Genre</span>
            <input type="text" name="genre" value="{{ $filters['genre'] ?? '' }}" placeholder="Fantasy">
        </label>
        <label>
            <span>Rating minimum</span>
            <select name="min_rating">
                <option value="">Semua rating</option>
                @foreach ([9, 8, 7, 6] as $rating)
                    <option value="{{ $rating }}" @selected((string) ($filters['min_rating'] ?? '') === (string) $rating)>{{ $rating }}+</option>
                @endforeach
            </select>
        </label>
        <label>
            <span>Urutkan</span>
            <select name="sort">
                @foreach (['latest' => 'Terbaru', 'rating' => 'Rating', 'year' => 'Tahun', 'title' => 'Judul A–Z'] as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['sort'] ?? 'latest') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <div class="filter-actions">
            <button class="button button-dark" type="submit">Terapkan filter</button>
            <a class="quiet-link" href="{{ route('catalog.index') }}">Atur ulang</a>
        </div>
    </form>

    <div class="section-heading">
        <div>
            <p class="eyebrow">Katalog</p>
            <h2>{{ $media->total() }} judul ditemukan</h2>
        </div>
        <span class="page-note">Halaman {{ $media->currentPage() }} / {{ max(1, $media->lastPage()) }}</span>
    </div>

    @if ($media->isEmpty())
        <div class="empty-state">
            <p class="eyebrow">Belum ada hasil</p>
            <h2>Coba kata kunci lain.</h2>
            <a href="{{ route('catalog.index') }}">Tampilkan seluruh katalog</a>
        </div>
    @else
        <div class="media-grid">
            @foreach ($media as $item)
                <article class="media-card">
                    <a class="cover-frame" href="{{ route('catalog.show', $item) }}">
                        @if ($item->cover_path)
                            <img src="{{ Storage::disk('public')->url($item->cover_path) }}" alt="Sampul {{ $item->title }}" loading="lazy">
                        @else
                            <span class="cover-placeholder">{{ mb_strtoupper(mb_substr($item->title, 0, 1)) }}</span>
                        @endif
                    </a>
                    <div class="card-copy">
                        <div class="card-meta"><span>{{ $item->category }}</span><span>{{ $item->release_year }}</span></div>
                        <h3><a href="{{ route('catalog.show', $item) }}">{{ $item->title }}</a></h3>
                        <p class="genre-line">{{ implode(' · ', $item->genres) }}</p>
                        <div class="card-bottom">
                            <span class="rating">★ {{ $item->rating ?? '—' }}</span>
                            @auth
                                <form method="POST" action="{{ route('shelf.store', $item) }}">
                                    @csrf
                                    <button class="save-button" type="submit">+ Rak</button>
                                </form>
                            @endauth
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
        <div class="pagination">{{ $media->links() }}</div>
    @endif
@endsection
