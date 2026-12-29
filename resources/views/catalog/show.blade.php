@extends('layouts.app')

@section('title', $media->title)

@section('content')
    <a class="back-link" href="{{ route('catalog.index') }}">← Kembali ke katalog</a>
    <article class="detail-layout">
        <div class="detail-cover">
            @if ($media->cover_path)
                <img src="{{ Storage::disk('public')->url($media->cover_path) }}" alt="Sampul {{ $media->title }}">
            @else
                <span class="cover-placeholder">{{ mb_strtoupper(mb_substr($media->title, 0, 1)) }}</span>
            @endif
        </div>
        <div class="detail-copy">
            <p class="eyebrow">{{ $media->category }} · {{ $media->release_year }}</p>
            <h1>{{ $media->title }}</h1>
            <div class="genre-pills">
                @foreach ($media->genres as $genre)
                    <span>{{ $genre }}</span>
                @endforeach
            </div>
            @if ($media->description)
                <p class="detail-description">{{ $media->description }}</p>
            @endif
            <dl class="facts">
                <div><dt>Rating</dt><dd>{{ $media->rating ?? 'Belum dinilai' }}</dd></div>
                @if ($media->episode_count)<div><dt>Episode</dt><dd>{{ $media->episode_count }}</dd></div>@endif
                @if ($media->chapter_count)<div><dt>Chapter</dt><dd>{{ $media->chapter_count }}</dd></div>@endif
                @if ($media->volume_count)<div><dt>Volume</dt><dd>{{ $media->volume_count }}</dd></div>@endif
                @if ($media->origin_country)<div><dt>Asal</dt><dd>{{ $media->origin_country }}</dd></div>@endif
                @if ($media->creator_name)<div><dt>Kreator</dt><dd>{{ $media->creator_name }}</dd></div>@endif
            </dl>
            @auth
                <form method="POST" action="{{ route('shelf.store', $media) }}">
                    @csrf
                    <button class="button button-dark" type="submit">Simpan ke Rak Saya</button>
                </form>
            @else
                <a class="button button-dark" href="{{ route('account.login') }}">Masuk untuk menyimpan</a>
            @endauth
        </div>
    </article>
@endsection
