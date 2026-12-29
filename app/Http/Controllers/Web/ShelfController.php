<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShelfController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('shelf.index', [
            'media' => $user->member->media()->latest('media.created_at')->paginate(12),
        ]);
    }

    public function store(Request $request, Media $media): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $member = $user->member()->firstOrFail();

        if ($member->media()->whereKey($media->id)->exists()) {
            return back()->with('status', 'Judul ini sudah ada di Rak Saya.');
        }

        $member->media()->attach($media->id);

        return back()->with('status', 'Judul ditambahkan ke Rak Saya.');
    }

    public function destroy(Request $request, Media $media): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->member()->firstOrFail()->media()->detach($media->id);

        return back()->with('status', 'Judul dihapus dari Rak Saya.');
    }
}
