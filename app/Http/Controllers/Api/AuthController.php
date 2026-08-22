<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
{
    $validated = $request->validate([
        'name' => ['nullable', 'string', 'max:255'],
        'nom' => ['required', 'string', 'max:255'],
        'postnom' => ['required', 'string', 'max:255'],
        'password' => ['required', 'string', 'min:4', 'confirmed'],
    ]);

    $nom = trim($validated['nom']);
    $postnom = trim($validated['postnom']);
    $name = trim($validated['name'] ?? "$nom $postnom");

    // Créer l'utilisateur
    $user = User::create([
        'name' => $name,
        'nom' => $nom,
        'postnom' => $postnom,
        'code' => '', // temporaire
        'email' => strtolower(Str::slug($name, '.').'@collect-demo.local'),
        'password' => Hash::make($validated['password']),
        'api_token' => hash('sha256', Str::random(60)),
    ]);

    // Générer un code unique (exemple USR0001, USR0002...)
    $user->code = 'USR'.str_pad($user->id, 6, '0', STR_PAD_LEFT);
    $user->save();

    return response()->json([
        'success' => true,
        'message' => 'Utilisateur enregistré avec succès.',
        'access_token' => $user->api_token,
        'token_type' => 'Bearer',
        'login_id' => $user->id,
        'user' => [
            'id' => $user->id,
            'name' => $user->name,
            'nom' => $user->nom,
            'postnom' => $user->postnom,
            'code' => $user->code,
            'email' => $user->email,
            'created_at' => $user->created_at->toISOString(),
            'updated_at' => $user->updated_at->toISOString(),
        ],
    ], 201);
}

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email'],
            'name' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $identifier = trim((string) ($validated['code'] ?? $validated['email'] ?? $validated['name'] ?? ''));

        if ($identifier === '') {
            throw ValidationException::withMessages([
                'code' => ['Le code, le nom ou l\'email est obligatoire.'],
            ]);
        }

        $user = User::query()
            ->where('code', $identifier)
            ->orWhere('email', $identifier)
            ->orWhere('name', $identifier)
            ->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Identifiants invalides.',
            ], 401);
        }

        $user->forceFill([
            'api_token' => hash('sha256', Str::random(60)),
        ])->save();

        return response()->json($this->buildPayload($user, 'Connexion réussie.'));
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $user = User::findOrFail($id);
        $token = $request->bearerToken();

        if ($token !== null && $user->api_token !== null && ! hash_equals($user->api_token, $token)) {
            return response()->json([
                'success' => false,
                'message' => 'Non autorisé.',
            ], 401);
        }

        return response()->json($this->buildPayload($user, 'Détails utilisateur récupérés.'));
    }

    private function buildPayload(User $user, string $message): array
    {
        return [
            'success' => true,
            'message' => $message,
            'access_token' => $user->api_token,
            'token_type' => 'Bearer',
            'login_id' => $user->id,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'nom' => $user->nom,
                'postnom' => $user->postnom,
                'code' => $user->code,
                'email' => $user->email,
                'created_at' => optional($user->created_at)?->toISOString(),
                'updated_at' => optional($user->updated_at)?->toISOString(),
            ],
        ];
    }

    private function buildEmail(?string $email, string $name, string $code): string
    {
        if (filled($email)) {
            return Str::lower(trim($email));
        }

        $base = $code !== '' ? $code : ($name !== '' ? $name : 'user');
        $slug = Str::of($base)->slug('.')->limit(40, '');

        return Str::lower($slug.'@collect-demo.local');
    }
}
