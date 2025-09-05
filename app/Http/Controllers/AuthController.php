<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Token;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            return response()->json(['message' => 'Credenciais inválidas'], 401);
        }

        $accessToken = Str::random(64);
        $refreshToken = Str::random(64);

        $token = $user->tokens()->create([
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken,
            'access_token_expires_at' => now()->addHour(),
            'refresh_token_expires_at' => now()->addDays(14),
        ]);

        return response()->json([
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken,
            'expires_in' => 3600,
        ]);
    }

    public function refresh(Request $request)
    {
        $refreshToken = $request->input('refresh_token');

        $token = Token::where('refresh_token', $refreshToken)->first();

        if (!$token || $token->refresh_token_expires_at < now()) {
            return response()->json(['message' => 'Refresh token inválido ou expirado'], 401);
        }

        // Gera novo access token
        $token->update([
            'access_token' => $newAccess = Str::random(64),
            'access_token_expires_at' => now()->addHour(),
        ]);

        return response()->json([
            'access_token' => $newAccess,
            'refresh_token' => $refreshToken,
            'expires_in' => 3600,
        ]);
    }

    public function logout(Request $request)
    {
        $header = $request->header('Authorization');
        $accessToken = Str::after($header, 'Bearer ');

        $token = Token::where('access_token', $accessToken)->first();

        if ($token) {
            $token->delete();
        }

        return response()->json(['message' => 'Logout realizado com sucesso']);
    }
}
