@extends('layouts.app')

@section('title', 'Rak Saya')

@section('content')
    <section class="section-heading shelf-heading">
        <div>
            <p class="eyebrow">Koleksi pribadi</p>
            <h1>Rak Saya</h1>
        </div>
        <p class="page-note">Judul yang ingin kamu lanjutkan nanti.</p>
    </section>

    @if ($media->isEmpty())
        <div class="empty-state">
            <p class="eyebrow">Rak masih kosong</p>
            <h2>Simpan cerita yang menarik perhatianmu.</h2>
            <a href="{{ route('catalog.index') }}">Jelajahi katalog</a>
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
                        <form method="POST" action="{{ route('shelf.destroy', $item) }}">
                            @csrf
                            @method('DELETE')
                            <button class="text-button" type="submit">Hapus dari rak</button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
        <div class="pagination">{{ $media->links() }}</div>
    @endif
@endsection
