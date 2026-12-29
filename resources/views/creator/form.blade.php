@extends('layouts.app')

@section('title', $mediaItem->exists ? 'Ubah media' : 'Tambah media')

@section('content')
    <a class="back-link" href="{{ route('creator.index') }}">← Kembali ke Creator Studio</a>
    <section class="account-panel creator-form">
        <p class="eyebrow">Creator Studio</p>
        <h1>{{ $mediaItem->exists ? 'Perbarui judul.' : 'Tambah judul.' }}</h1>
        @if ($errors->any())
            <div class="form-errors" role="alert">{{ $errors->first() }}</div>
        @endif

        <form method="POST"
              action="{{ $mediaItem->exists ? route('creator.update', $mediaItem) : route('creator.store') }}"
              enctype="multipart/form-data"
              class="stack-form">
            @csrf
            @if ($mediaItem->exists)
                @method('PATCH')
            @endif
            <label>Judul<input type="text" name="title" value="{{ old('title', $mediaItem->title) }}" maxlength="180" required></label>
            <label>Format
                <select name="category" required>
                    <option value="">Pilih format</option>
                    @foreach (['Anime', 'Drama', 'Manga', 'Light Novel'] as $category)
                        <option value="{{ $category }}" @selected(old('category', $mediaItem->category) === $category)>{{ $category }}</option>
                    @endforeach
                </select>
            </label>
            <label>Tahun rilis<input type="number" name="release_year" min="1900" max="2100" value="{{ old('release_year', $mediaItem->release_year) }}" required></label>
            <label>Genre, pisahkan dengan koma<input type="text" name="genres" value="{{ old('genres', implode(', ', $mediaItem->genres ?? [])) }}" placeholder="Adventure, Mystery" required></label>
            <label>Deskripsi<textarea name="description" rows="4" maxlength="4000">{{ old('description', $mediaItem->description) }}</textarea></label>
            <label>Rating<input type="number" name="rating" min="0" max="10" step="0.1" value="{{ old('rating', $mediaItem->rating) }}"></label>
            <div class="split-fields">
                <label>Episode<input type="number" name="episode_count" min="1" value="{{ old('episode_count', $mediaItem->episode_count) }}"></label>
                <label>Chapter<input type="number" name="chapter_count" min="1" value="{{ old('chapter_count', $mediaItem->chapter_count) }}"></label>
                <label>Volume<input type="number" name="volume_count" min="1" value="{{ old('volume_count', $mediaItem->volume_count) }}"></label>
            </div>
            <label>Negara asal<input type="text" name="origin_country" value="{{ old('origin_country', $mediaItem->origin_country) }}" maxlength="80"></label>
            <label>Nama kreator<input type="text" name="creator_name" value="{{ old('creator_name', $mediaItem->creator_name) }}" maxlength="120"></label>
            <label>Sampul (JPG, PNG, atau WEBP; maksimal 5 MB)<input type="file" name="cover" accept=".jpg,.jpeg,.png,.webp"></label>
            <button class="button button-dark" type="submit">{{ $mediaItem->exists ? 'Simpan perubahan' : 'Buat entri' }}</button>
        </form>
    </section>
@endsection
