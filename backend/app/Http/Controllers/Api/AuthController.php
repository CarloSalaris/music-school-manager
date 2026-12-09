<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Session login for the SPA (Sanctum stateful mode): the browser keeps an
 * httpOnly session cookie, the frontend never holds a secret.
 */
class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::guard('web')->attempt($credentials)) {
            // Same message for an unknown email and a wrong password
            throw ValidationException::withMessages(['email' => 'Credenziali non valide.']);
        }

        // New session id after login: a session fixed before it is worthless
        $request->session()->regenerate();

        return $this->user($request);
    }

    public function logout(Request $request): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }

    /** Every user changes their own password, e.g. the one an admin gave them */
    public function updatePassword(Request $request): Response
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ]);

        $request->user()->update(['password' => $data['password']]);

        return response()->noContent();
    }

    /** The signed-in user and their permissions, which the frontend uses to hide what the role can't use */
    public function user(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'data' => [
                ...$user->only(['id', 'name', 'email', 'role']),
                'permissions' => $user->role->permissions(),
            ],
        ]);
    }
}
