<?php

namespace App\Http\Controllers\Web;

use App\Actions\MediaCatalogWriter;
use App\Http\Controllers\Controller;
use App\Http\Requests\SaveMediaRequest;
use App\Models\Media;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CreatorStudioController extends Controller
{
    public function index(): View
    {
        return view('creator.index', ['media' => Media::query()->latest()->paginate(15)]);
    }

    public function create(): View
    {
        return view('creator.form', ['mediaItem' => new Media]);
    }

    public function store(SaveMediaRequest $request, MediaCatalogWriter $writer): RedirectResponse
    {
        $writer->create($request->safe()->except('cover'), $request->file('cover'));

        return redirect()->route('creator.index')->with('status', 'Judul baru berhasil disimpan.');
    }

    public function edit(Media $media): View
    {
        return view('creator.form', ['mediaItem' => $media]);
    }

    public function update(SaveMediaRequest $request, Media $media, MediaCatalogWriter $writer): RedirectResponse
    {
        $writer->update($media, $request->safe()->except('cover'), $request->file('cover'));

        return redirect()->route('creator.index')->with('status', 'Perubahan berhasil disimpan.');
    }

    public function destroy(Media $media, MediaCatalogWriter $writer): RedirectResponse
    {
        $writer->delete($media);

        return redirect()->route('creator.index')->with('status', 'Judul berhasil dihapus.');
    }
}
