<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MemberResource;
use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MemberController extends Controller
{
    // GET /api/members
    public function index(Request $request)
    {
        $query = Member::query();

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('search')) {
            $query->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('member_code', 'like', '%' . $request->search . '%');
        }

        return MemberResource::collection($query->orderBy('name')->get());
    }

    // GET /api/members/{id}
    public function show(string $id)
    {
        $member = Member::find($id);

        if (!$member) {
            return response()->json([
                'success' => false,
                'message' => 'Member tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => new MemberResource($member),
        ]);
    }

    // POST /api/members
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'member_code' => 'required|string|max:20|unique:members,member_code',
            'email' => 'required|email|unique:members,email',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'status' => 'nullable|in:active,inactive,suspended',
            'joined_at' => 'nullable|date',
        ]);

        $member = Member::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Member berhasil didaftarkan.',
            'data' => new MemberResource($member),
        ], 201);
    }

    // PUT /api/members/{id}
    public function update(Request $request, string $id)
    {
        $member = Member::find($id);

        if (!$member) {
            return response()->json([
                'success' => false,
                'message' => 'Member tidak ditemukan.',
            ], 404);
        }

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:150',
            'member_code' => [
                'sometimes',
                'required',
                'string',
                'max:20',
                Rule::unique('members', 'member_code')->ignore($member->id),
            ],
            'email' => [
                'sometimes',
                'required',
                'email',
                Rule::unique('members', 'email')->ignore($member->id),
            ],
            'phone' => 'sometimes|nullable|string|max:20',
            'address' => 'sometimes|nullable|string',
            'status' => 'sometimes|nullable|in:active,inactive,suspended',
            'joined_at' => 'sometimes|nullable|date',
        ]);

        $member->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Data member berhasil diperbarui.',
            'data' => new MemberResource($member),
        ], 200);
    }

    // DELETE /api/members/{id}
    public function destroy(string $id)
    {
        $member = Member::find($id);

        if (!$member) {
            return response()->json([
                'success' => false,
                'message' => 'Member tidak ditemukan.',
            ], 404);
        }

        if ($member->status === 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Member "' . $member->name . '" masih berstatus active dan tidak dapat dihapus.',
            ], 422);
        }

        $name = $member->name;
        $member->delete();

        return response()->json([
            'success' => true,
            'message' => 'Member "' . $name . '" berhasil dihapus.',
        ], 200);
    }
}
