<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveMemberRequest;
use App\Http\Resources\MediaResource;
use App\Http\Resources\MemberResource;
use App\Models\Media;
use App\Models\Member;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MemberController extends Controller
{
    public function index()
    {
        return MemberResource::collection(Member::query()->latest()->paginate(15));
    }

    public function store(SaveMemberRequest $request): JsonResponse
    {
        $member = Member::create($request->validated());

        return (new MemberResource($member))->response()->setStatusCode(201);
    }

    public function show(Member $member): MemberResource
    {
        return new MemberResource($member->load('media'));
    }

    public function shelf(Request $request, Member $member)
    {
        $this->authorizeOwner($request, $member);

        return MediaResource::collection($member->media()->latest('media.created_at')->paginate(12));
    }

    public function addToShelf(Request $request, Member $member): JsonResponse
    {
        $this->authorizeOwner($request, $member);

        $validated = $request->validate([
            'media_id' => ['required', 'integer', 'exists:media,id'],
        ]);

        if ($member->media()->whereKey($validated['media_id'])->exists()) {
            return response()->json(['message' => 'Judul ini sudah ada di rak.'], 409);
        }

        $member->media()->attach($validated['media_id']);

        return response()->json([
            'message' => 'Judul ditambahkan ke rak.',
            'data' => new MemberResource($member->load('media')),
        ], 201);
    }

    public function removeFromShelf(Request $request, Member $member, Media $media): JsonResponse
    {
        $this->authorizeOwner($request, $member);

        if (! $member->media()->whereKey($media->id)->exists()) {
            return response()->json(['message' => 'Judul tidak ditemukan di rak.'], 404);
        }

        $member->media()->detach($media->id);

        return response()->json(['message' => 'Judul dihapus dari rak.']);
    }

    private function authorizeOwner(Request $request, Member $member): void
    {
        abort_unless((int) $member->user_id === (int) $request->user()->getAuthIdentifier(), 403);
    }
}
