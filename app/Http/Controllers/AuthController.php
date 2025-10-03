<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use App\Http\Controllers\Concerns\ApiResponder;

class AuthController extends Controller
{
    use ApiResponder;

    public function login(Request $request)
    {
        // Validación
        $validator = Validator::make($request->all(), [
            'email'    => ['required','email'],
            'password' => ['required','string','min:8'],
        ], [], ['email' => 'correo electrónico', 'password' => 'contraseña']);

        if ($validator->fails()) {
            return $this->fail(
                "Errores de validación.",
                $validator->errors()->toArray(),
                422
            );
        }

        $data = $validator->validated();
        try {

            $key = 'login:'.mb_strtolower($data['email']).'|'.$request->ip();
            if (RateLimiter::tooManyAttempts($key, 6)) {
                $s = RateLimiter::availableIn($key);
                return $this->fail(
                    "Demasiados intentos. Intenta en {$s}s.",
                    [ 'ino' => ["Usuario bloqueado por {$s}s"] ],
                    429
                );
            }

            // Intento
            if (! Auth::attempt($data)) {
                RateLimiter::hit($key, 60);
                return $this->fail(
                    'Credenciales inválidas.',
                    ['info' => ['No coinciden email/contraseña']],
                    401
                );
            }

            RateLimiter::clear($key);

            $user = Auth::user() ?? User::where('email', $data['email'])->first();
            if (! $user) {
                return $this->fail(
                    'No existe ningún usuario con este correo.',
                    ['info' => ['Usuario no encontrado en nuestro sistema!']],
                    404
                );
            }

            // Regla de negocio: usuario activo
            if ($user->active !== 1) {
                Auth::logout();
                return $this->fail(
                    'Usuario inactivo.',
                    ['info' => ['Usuario Inactivo, por favor contactarse con soporte.']],
                    403
                );
            }

            // AuthController@login (donde creas el token)
            $abilities = $user->getAllPermissions()->pluck('name')->all(); // ['users.read', 'users.create', ...]
            // Si tu rol ‘admin’ debe tener todo:
            if ($user->hasRole('admin')) { $abilities = ['*']; }

            // Token Sanctum (Bearer) con expiración
            $expiresAt = now()->addDay();
            $token = $user->createToken('token', $abilities, $expiresAt)->plainTextToken;

            return $this->success('Inicio de sesión exitoso.', [
                'token'      => $token,
                'token_type' => 'Bearer',
                'expires_at' => $expiresAt->toISOString(),
                'user'       => [
                    'id'    => $user->id,
                    'name'  => $user->name,
                    'email' => $user->email,
                    'roles' => $user->getRoleNames(),
                    'permissions' => $user->getAllPermissions()->pluck('name'),
                ],
            ]);

        } catch (\Throwable $th) {
            return $this->fail(
                'Se presentó un problema en el proceso de login.',
                ['info' => [ $th->getMessage() ]],
                500
            );
        }
    }

    public function me(Request $request)
    {
        $u = $request->user();

        return $this->success('OK', [
            'id'    => $u->id,
            'name'  => $u->name,
            'email' => $u->email,
            'roles' => $u->getRoleNames(),
            'permissions' => $u->getAllPermissions()->pluck('name'),
        ]);
    }

    public function logout(Request $request)
    {
        // Si no hay usuario o no viene token Bearer válido
        $token = $request->user()?->currentAccessToken();
        if (! $token) {
            return $this->fail('No autenticado o token ausente.', [], 401);
        }

        // Revoca solo el token actual (idempotente)
        $token->delete();
        return $this->success('Sesión cerrada.', []);
    }

    public function logoutAll(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return $this->fail('No autenticado.', [], 401);
        }

        $user->tokens()->delete();
        return $this->success('Sesiones cerradas en todos los dispositivos.', []);
    }

    public function updateProfile(Request $request)
    {

    }
}
