<?php

namespace App\Http\Controllers\AdminApi;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index(): JsonResponse
    {
        $currentUser = auth()->user();

        if ($currentUser->isSuperAdmin()) {
            $users = User::all();
        } elseif ($currentUser->isTenant()) {
            $users = User::where('id', $currentUser->id)->get();
        } else {
            $users = User::where('role', '!=', 'super_admin')->get();
        }

        return response()->json(['data' => $users]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'role' => 'required|string|in:admin,tenant',
            'is_active' => 'nullable|boolean',
        ]);

        $currentUser = auth()->user();

        if ($currentUser->isTenant()) {
            return response()->json(['message' => 'Accès refusé.'], 403);
        }

        if ($currentUser->isAdmin() && $data['role'] === 'super_admin') {
            return response()->json(['message' => 'Accès refusé.'], 403);
        }

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => $data['role'],
            'is_active' => $data['is_active'] ?? true,
        ]);

        return response()->json(['data' => $user], 201);
    }

    public function show(int $id): JsonResponse
    {
        $user = User::findOrFail($id);

        $currentUser = auth()->user();
        if ($currentUser->isTenant() && $currentUser->id !== $id) {
            return response()->json(['message' => 'Accès refusé.'], 403);
        }

        return response()->json(['data' => $user]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $user = User::findOrFail($id);

        $currentUser = auth()->user();
        if ($currentUser->isTenant() && $currentUser->id !== $id) {
            return response()->json(['message' => 'Accès refusé.'], 403);
        }

        $data = $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|string|email|max:255|unique:users,email,'.$id,
            'password' => 'sometimes|string|min:8',
            'role' => 'sometimes|string|in:admin,tenant,super_admin',
            'is_active' => 'sometimes|boolean',
        ]);

        if (isset($data['role']) && $currentUser->isAdmin() && $data['role'] === 'super_admin') {
            return response()->json(['message' => 'Accès refusé.'], 403);
        }

        if (isset($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        }

        $user->update($data);

        return response()->json(['data' => $user]);
    }

    public function destroy(int $id): JsonResponse
    {
        $user = User::findOrFail($id);

        $currentUser = auth()->user();

        if ($currentUser->isTenant()) {
            return response()->json(['message' => 'Accès refusé.'], 403);
        }

        if ($user->isSuperAdmin() && ! $currentUser->isSuperAdmin()) {
            return response()->json(['message' => 'Accès refusé.'], 403);
        }

        $user->delete();

        return response()->json(['message' => 'Utilisateur supprimé.']);
    }
}
