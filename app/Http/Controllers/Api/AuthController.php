<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\GoogleAuthRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function config(): JsonResponse
    {
        $clientId = config('services.google.client_id');
        $trimmed = is_string($clientId) ? trim($clientId) : '';

        return response()->json([
            'google_client_id' => $trimmed !== '' ? $trimmed : null,
        ]);
    }

    public function register(RegisterRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $user = User::create([
            'name' => $validated['name'],
            'email' => Str::lower($validated['email']),
            'password' => $validated['password'],
            'consent_accepted_at' => now(),
        ]);

        $token = $user->createToken('mobile-app')->plainTextToken;

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => new UserResource($user),
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $user = User::where('email', Str::lower($validated['email']))->first();

        if (! $user || ! $user->password || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'Credenciales inválidas.',
            ], 401);
        }

        $token = $user->createToken('mobile-app')->plainTextToken;

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => new UserResource($user),
        ]);
    }

    public function google(GoogleAuthRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $response = Http::timeout(10)->get('https://oauth2.googleapis.com/tokeninfo', [
            'id_token' => $validated['id_token'],
        ]);

        if (! $response->successful()) {
            return response()->json([
                'message' => 'Token de Google inválido o expirado.',
            ], 401);
        }

        $payload = $response->json();
        $googleId = $payload['sub'] ?? null;
        $email = isset($payload['email']) ? Str::lower((string) $payload['email']) : null;

        if (! $googleId || ! $email) {
            return response()->json([
                'message' => 'El token de Google no contiene información válida de cuenta.',
            ], 401);
        }

        $configuredClientId = config('services.google.client_id');
        if (is_string($configuredClientId) && trim($configuredClientId) !== '') {
            if (($payload['aud'] ?? null) !== trim($configuredClientId)) {
                return response()->json([
                    'message' => 'El token de Google no corresponde a esta aplicación.',
                ], 401);
            }
        }

        $user = User::where('google_id', $googleId)
            ->orWhere('email', $email)
            ->first();

        $consentAccepted = $request->has('consent_accepted')
            ? $request->boolean('consent_accepted')
            : true;

        if (! $user) {
            $fallbackName = Str::title(Str::before($email, '@'));

            $user = User::create([
                'name' => ! empty($payload['name']) ? (string) $payload['name'] : $fallbackName,
                'email' => $email,
                'password' => null,
                'google_id' => $googleId,
                'avatar_url' => $payload['picture'] ?? null,
                'consent_accepted_at' => now(),
            ]);
        } else {
            $updates = [];

            if (! $user->google_id) {
                $updates['google_id'] = $googleId;
            }

            if (! empty($payload['picture']) && $user->avatar_url !== $payload['picture']) {
                $updates['avatar_url'] = $payload['picture'];
            }

            if (! $user->consent_accepted_at && $consentAccepted) {
                $updates['consent_accepted_at'] = now();
            }

            if ($updates !== []) {
                $user->update($updates);
            }
        }

        $token = $user->createToken('mobile-app')->plainTextToken;

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => new UserResource($user->fresh()),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Sesión cerrada correctamente.',
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(new UserResource($request->user()));
    }

    public function uploadAvatar(Request $request): JsonResponse
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'avatar.required' => 'Selecciona una imagen de perfil.',
            'avatar.image' => 'El archivo seleccionado debe ser una imagen válida.',
            'avatar.max' => 'La imagen no debe superar los 4 MB.',
        ]);

        $user = $request->user();
        $previousUrl = $user->avatar_url;

        $path = $request->file('avatar')->store('avatars', 'public');
        $avatarUrl = $request->getSchemeAndHttpHost().'/storage/'.$path;

        $user->update([
            'avatar_url' => $avatarUrl,
        ]);

        // Clean up previous locally uploaded avatar if any (never touches external Google URLs)
        if (is_string($previousUrl) && str_contains($previousUrl, '/storage/avatars/')) {
            $oldRelative = 'avatars/'.Str::after($previousUrl, '/storage/avatars/');
            if ($oldRelative !== $path) {
                Storage::disk('public')->delete($oldRelative);
            }
        }

        return response()->json(new UserResource($user->fresh()));
    }

    public function destroyAccount(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->tokens()->delete();
        $user->delete();

        return response()->json([
            'message' => 'Cuenta eliminada definitivamente.',
        ]);
    }
}
