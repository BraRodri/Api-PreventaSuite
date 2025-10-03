<?php

namespace App\Http\Controllers;

use App\Helper\Helper;
use App\Http\Controllers\Concerns\ApiResponder;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{

    use ApiResponder;

    public function save(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'nombre'             => ['required','string','max:150'],
                'correo'             => ['required','string','email','max:150', Rule::unique('users','email')],
                'password' => [
                    'required',
                    'string',
                    'confirmed',                           // requiere password_confirmation
                    Password::min(8)
                        ->letters()                        // al menos 1 letra
                        ->mixedCase()                      // mayúsculas y minúsculas (opcional pero recomendable)
                        ->numbers()                        // al menos 1 número
                        ->symbols()                        // al menos 1 símbolo (opcional pero recomendable)
                        //->uncompromised(),                 // rechaza contraseñas filtradas (HIBP)
                ],
                'estado'             => ['required','in:Activo,Inactivo'],         // o boolean
                'rol'                => ['required','string',Rule::exists('roles','name')],
            ],
            [], // mensajes por defecto o tus traducciones en lang/es
            [
                'nombre'   => 'nombre',
                'correo'   => 'correo electrónico',
                'password' => 'contraseña',
                'estado'   => 'estado',
                'rol'      => 'rol',
            ]
        );

        if ($validator->fails()) {
            return $this->fail(
                "Errores de validación.",
                $validator->errors()->toArray(),
                422
            );
        }

        try {
            $email  = Str::lower($request->correo);
            $active = $request->estado === 'Activo' ? 1 : 0;

            $user = User::create([
                'name'     => $request->nombre,
                'email'    => $email,
                'password' => Hash::make($request->password),
                'active'   => $active,
            ])->assignRole($request->rol);

            return $this->success('Usuario creado correctamente.', [
                'id'            => $user->id,
                'rol'           => $user->roles->pluck('name')->implode(', '),
                'nombre'        => $user->name,
                'correo'        => $user->email,
                'fecha'         => date("Y-m-d h:i:s a", strtotime($user->updated_at)),
                'estado'        => Helper::getEstadoNormal($user->active),
                'estado_numero' => $user->active,
            ], 201);

        } catch (\Throwable $th) {
            return $this->fail(
                'Se presentó un problema creando el usuario.',
                ['info' => [$th->getMessage()]],
                500
            );
        }
    }

    public function all()
    {
        $stats = DB::table('users')->selectRaw('
            COUNT(*) as total,
            SUM(CASE WHEN active = 1 THEN 1 ELSE 0 END) as activos,
            SUM(CASE WHEN active = 0 THEN 1 ELSE 0 END) as inactivos
        ')->first();

        $users = User::select('id','name','email','active','updated_at')
            ->with(['roles:id,name'])
            ->orderByDesc('id')
            ->get()
            ->map(function ($u) {
                return [
                    'id'            => $u->id,
                    'rol'           => $u->roles->pluck('name')->implode(', '),
                    'nombre'        => $u->name,
                    'correo'        => $u->email,
                    'fecha'         => date("Y-m-d h:i:s a", strtotime($u->updated_at)),
                    'estado'        => Helper::getEstadoNormal($u->active),
                    'estado_numero' => (int) $u->active,
                ];
            });

        return $this->success(
            'Información obtenida.', [
                'items' => $users->all(),
                'stats' => [
                    'total'     => (int) $stats->total,
                    'activos'   => (int) $stats->activos,
                    'inactivos' => (int) $stats->inactivos,
                ],
            ], 200);
    }

    public function getData($id)
    {
        // Validación rápida del ID
        if (!ctype_digit((string) $id)) {
            return $this->fail(
                'Parámetro inválido.',
                ['info' => ['El identificador proporcionado no es válido.']],
                422
            );
        }

        try {
            // Trae usuario con sus roles (solo lo necesario)
            $user = User::select('id','name','email','active','updated_at')
                ->with(['roles:id,name'])
                ->find($id);

            if (!$user) {
                return $this->fail(
                    'Usuario no encontrado.',
                    ['info' => ['No existe un usuario con el ID indicado.']],
                    404
                );
            }

            $rol = $user->roles()->select('id as value', 'name as label')->first(); // primer rol del usuario

            return $this->success('Información obtenida.', [
                'id'            => $user->id,
                'rol'           => $rol,
                'nombre'        => $user->name,
                'correo'        => $user->email,
                'estado'        => Helper::getEstadoNormal($user->active),
                'estado_numero' => (int) ($user->active == 1) ? 0 : 1,
            ], 200);

        } catch (\Throwable $th) {
            return $this->fail(
                'Se presentó un problema al obtener la información.',
                ['info' => [$th->getMessage()]],
                500
            );
        }
    }

    public function update(Request $request)
    {
        // 1) Validación
        $validator = Validator::make(
            $request->all(),
            [
                'id'       => ['required','integer','exists:users,id'],
                'nombre'   => ['required','string','max:150'],
                'correo'   => [
                    'required','string','email','max:150',
                    Rule::unique('users','email')->ignore($request->id, 'id'), // único excepto el propio
                ],
                'password' => [
                    'nullable',
                    'string',
                    'confirmed',
                    Password::min(8)
                        ->letters()
                        ->mixedCase()
                        ->numbers()
                        ->symbols(),
                ],
                'estado'   => ['required'],
                'rol'      => ['required','string', Rule::exists('roles','name')],
            ],
            [], // mensajes por defecto o tus traducciones en lang/es
            [
                'id'       => 'usuario',
                'nombre'   => 'nombre',
                'correo'   => 'correo electrónico',
                'password' => 'contraseña',
                'estado'   => 'estado',
                'rol'      => 'rol',
            ]
        );

        if ($validator->fails()) {
            return $this->fail(
                'Errores de validación.',
                $validator->errors()->toArray(),
                422
            );
        }

        try {
            $user   = User::findOrFail($request->id);
            $email  = Str::lower($request->correo);
            $active = $request->estado === 'Activo' ? 1 : 0;

            // 2) Actualización de campos
            $user->name   = $request->nombre;
            $user->email  = $email;
            $user->active = $active;

            // Solo actualiza contraseña si se envió
            if ($request->filled('password')) {
                $user->password = Hash::make($request->password);
            }

            $user->save();

            // 3) Actualiza rol (reemplaza los existentes por el nuevo)
            $user->syncRoles([$request->rol]); // si envías id, usa: Role::find($request->rol)->name

            // 4) Respuesta uniforme
            return $this->success('Usuario actualizado correctamente.', [], 200);

        } catch (\Throwable $th) {
            return $this->fail(
                'Se presentó un problema actualizando el usuario.',
                ['info' => [$th->getMessage()]],
                500
            );
        }
    }

    public function delete($id)
    {
        try {
            $user = User::find($id);
            if (!$user) {
                return $this->fail('Usuario no encontrado.', ['info' => ['El usuario indicado no existe.']], 404);
            }

            // no permitir eliminarse a sí mismo
            if (auth()->check() && auth()->id() === $user->id) {
                return $this->fail('Operación no permitida.', ['info' => ['No puedes eliminar tu propio usuario.']], 403);
            }

            $guard = 'web'; // <-- clave

            // proteger que no se elimine el ÚLTIMO administrador
            if ($user->hasRole('ADMINISTRADOR', $guard)) {
                $adminsCount = User::role('ADMINISTRADOR', $guard)  // <-- guard explícito
                    ->where('id', '!=', $user->id)
                    ->count();

                if ($adminsCount === 0) {
                    return $this->fail(
                        'Operación no permitida.',
                        ['info' => ['No se puede eliminar el último usuario con rol ADMINISTRADOR.']],
                        422
                    );
                }
            }

            DB::transaction(function () use ($user) {
                if (method_exists($user, 'tokens')) {
                    $user->tokens()->delete(); // si usas Sanctum
                }
                // Evita Spatie aquí para no depender del guard
                $user->roles()->detach();
                $user->permissions()->detach();

                $user->delete();
            });

            return $this->success('Usuario eliminado correctamente.', [], 200);

        } catch (\Throwable $th) {
            return $this->fail('Se presentó un problema eliminando el usuario.', ['info' => [$th->getMessage()]], 500);
        }
    }

}
