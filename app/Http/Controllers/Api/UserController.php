<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Requests\UpdateSelfRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

class UserController extends Controller
{
    /**
     * Handle face picture upload.
     *
     * @param \Illuminate\UploadedFile|null $facePicture
     * @param string|null $oldPath
     * @return string|null
     */
    private function handleFacePictureUpload($facePicture, $oldPath = null): ?string
    {
        if (!$facePicture || !$facePicture->isValid()) {
            return $oldPath ?? null;
        }

        // Delete old face picture if exists
        if ($oldPath && Storage::exists('private/faces/' . basename($oldPath))) {
            Storage::delete('private/faces/' . basename($oldPath));
        }

        // Generate unique filename
        $filename = 'face_' . time() . '_' . uniqid() . '.' . $facePicture->getClientOriginalExtension();

        // Store file in private/faces directory
        $path = $facePicture->storeAs('private/faces', $filename);

        // Return the path without 'private/' prefix for database storage
        return 'storage/app/private/faces/' . $filename;
    }

    /**
     * Display a listing of users with role 'karyawan'.
     *
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
        try {
            $karyawan = User::where('role', 'karyawan')
                ->select(['id', 'username', 'name', 'role', 'face_picture_path', 'created_at', 'updated_at'])
                ->get();

            return response()->json([
                'success' => true,
                'message' => 'Berhasil mendapatkan data karyawan',
                'data' => $karyawan
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mendapatkan data karyawan',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified user with role 'karyawan'.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function show(int $id): JsonResponse
    {
        try {
            $karyawan = User::where('role', 'karyawan')
                ->where('id', $id)
                ->select(['id', 'username', 'name', 'role', 'face_picture_path', 'created_at', 'updated_at'])
                ->first();

            if (!$karyawan) {
                return response()->json([
                    'success' => false,
                    'message' => 'Karyawan tidak ditemukan'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Berhasil mendapatkan data karyawan',
                'data' => $karyawan
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mendapatkan data karyawan',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a newly created user in storage.
     *
     * @param StoreUserRequest $request
     * @return JsonResponse
     */
    public function store(StoreUserRequest $request): JsonResponse
    {
        try {
            $validatedData = $request->validated();

            // Set default role to 'karyawan' if not provided
            $validatedData['role'] = $validatedData['role'] ?? 'karyawan';

            // Hash the password
            $validatedData['password'] = bcrypt($validatedData['password']);

            // Handle face picture upload
            if (isset($validatedData['face_picture'])) {
                $validatedData['face_picture_path'] = $this->handleFacePictureUpload($validatedData['face_picture']);
                unset($validatedData['face_picture']);
            }

            // Handle face embedding
            if (isset($validatedData['face_embedding']) && is_string($validatedData['face_embedding'])) {
                $validatedData['face_embedding'] = json_decode($validatedData['face_embedding'], true);
            }

            // Create user
            $user = User::create($validatedData);

            return response()->json([
                'success' => true,
                'message' => 'User berhasil dibuat',
                'data' => [
                    'id' => $user->id,
                    'username' => $user->username,
                    'name' => $user->name,
                    'role' => $user->role,
                    'face_picture_path' => $user->face_picture_path,
                    'created_at' => $user->created_at,
                ]
            ], 201);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membuat user',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the specified user in storage.
     *
     * @param UpdateUserRequest $request
     * @param int $id
     * @return JsonResponse
     */
    public function update(UpdateUserRequest $request, int $id): JsonResponse
    {
        try {
            $user = User::find($id);

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User tidak ditemukan'
                ], 404);
            }

            $validatedData = $request->validated();

            // Handle face picture upload
            if ($request->hasFile('face_picture')) {
                $validatedData['face_picture_path'] = $this->handleFacePictureUpload(
                    $validatedData['face_picture'],
                    $user->face_picture_path
                );
                unset($validatedData['face_picture']);
            }

            if ($request->has('face_embedding')) {
                $validatedData['face_embedding'] = $validatedData['face_embedding'];
            }

            // Hash password if provided
            if (isset($validatedData['password'])) {
                $validatedData['password'] = bcrypt($validatedData['password']);
            }

            // Remove null values to keep existing data
            // $validatedData = array_filter($validatedData, function ($value) {
            //     return $value !== null;
            // });

            // Update user
            $user->update($validatedData);

            return response()->json([
                'success' => true,
                'message' => 'User berhasil diupdate',
                'data' => [
                    'id' => $user->id,
                    'username' => $user->username,
                    'name' => $user->name,
                    'role' => $user->role,
                    'face_picture_path' => $user->face_picture_path,
                    'updated_at' => $user->updated_at,
                ]
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengupdate user',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the authenticated user's own data.
     *
     * @param UpdateSelfRequest $request
     * @return JsonResponse
     */
    public function updateSelf(UpdateSelfRequest $request): JsonResponse
    {
        try {
            $user = auth()->user();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User tidak terautentikasi'
                ], 401);
            }

            $validatedData = $request->validated();

            // Handle face picture upload
            if ($request->hasFile('face_picture')) {
                $validatedData['face_picture_path'] = $this->handleFacePictureUpload(
                    $validatedData['face_picture'],
                    $user->face_picture_path
                );
                unset($validatedData['face_picture']);
            }

            if ($request->has('face_embedding') && is_string($validatedData['face_embedding'])) {
                $decoded = json_decode($validatedData['face_embedding'], true);
                if (is_array($decoded)) {
                    $validatedData['face_embedding'] = $decoded;
                }
            }


            // Hash password if provided
            if (isset($validatedData['password'])) {
                $validatedData['password'] = bcrypt($validatedData['password']);
            }

            // // Remove null values to keep existing data
            // $validatedData = array_filter($validatedData, function ($value) {
            //     return $value !== null;
            // });

            // Update user
            $user->update($validatedData);

            return response()->json([
                'success' => true,
                'message' => 'Data diri berhasil diperbarui',
                'data' => [
                    'id' => $user->id,
                    'username' => $user->username,
                    'name' => $user->name,
                    'role' => $user->role,
                    'face_picture_path' => $user->face_picture_path,
                    'updated_at' => $user->updated_at,
                ]
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memperbarui data diri',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified user from storage.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $user = User::find($id);

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User tidak ditemukan'
                ], 404);
            }

            $user->delete();

            return response()->json([
                'success' => true,
                'message' => 'User berhasil dihapus'
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus user',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
