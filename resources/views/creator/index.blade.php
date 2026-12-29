@extends('layouts.app')

@section('title', 'Creator Studio')

@section('content')
    <section class="section-heading shelf-heading">
        <div>
            <p class="eyebrow">Ruang pengelola</p>
            <h1>Creator Studio</h1>
        </div>
        <a class="button button-dark" href="{{ route('creator.create') }}">Tambah judul</a>
    </section>

    @if ($media->isEmpty())
        <div class="empty-state">
            <p class="eyebrow">Belum ada judul</p>
            <h2>Tambahkan media pertama ke katalog.</h2>
            <a href="{{ route('creator.create') }}">Buat entri media</a>
        </div>
    @else
        <div class="studio-list">
            @foreach ($media as $item)
                <article class="studio-row">
                    <div>
                        <p class="eyebrow">{{ $item->category }} · {{ $item->release_year }}</p>
                        <h2>{{ $item->title }}</h2>
                    </div>
                    <div class="studio-actions">
                        <a class="text-button" href="{{ route('creator.edit', $item) }}">Ubah</a>
                        <form method="POST" action="{{ route('creator.destroy', $item) }}" onsubmit="return confirm('Hapus judul ini dari katalog?')">
                            @csrf
                            @method('DELETE')
                            <button class="text-button danger" type="submit">Hapus</button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
        <div class="pagination">{{ $media->links() }}</div>
    @endif
@endsection
