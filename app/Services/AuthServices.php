<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;



class AuthServices {
    public function login(array $credentials)
    {
        $user = User::where('username', $credentials['username'])->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'username' => ['Username atau password salah']
            ]);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return [
            'user' => $user,
            'token' => $token
        ];
    }

    public function logout(?User $user)
    {
        if (!$user) {
            throw new \InvalidArgumentException('User tidak ditemukan atau tidak valid');
        }

        $user->currentAccessToken()->delete();
    }

}

?>