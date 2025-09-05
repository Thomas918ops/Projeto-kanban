<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\User;

class AuthToken
{
    public function handle(Request $request, Closure $next)
    {
        $header = $request->header('Authorization');

        if (!$header || !preg_match('/Bearer\s(\S+)/', $header, $matches)) {
            return response()->json(['message' => 'Token não fornecido'], 401);
        }

        $token = $matches[1];

        // Exemplo simples: busca usuário pelo token na coluna api_token
        $user = User::where('api_token', $token)->first();

        if (!$user) {
            return response()->json(['message' => 'Token inválido'], 401);
        }

        // Define o usuário logado na request (para Auth::user() funcionar)
        auth()->setUser($user);

        return $next($request);
    }
}
