<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ApiResponder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesController extends Controller
{

    use ApiResponder;

    public function loadSelect()
    {
        try {
            $roles = Role::query()
                ->select('id AS value', 'name AS label')
                ->orderBy('name')
                ->get()->toArray();

            return $this->success('Roles disponibles.', $roles);
        } catch (\Throwable $th) {
            return $this->fail(
                'Se presentó un problema al obtener los roles.',
                ['info' => [$th->getMessage()]],
                500
            );
        }
    }

    public function all()
    {
        // Listado con permisos (eager load)
        $roles = Role::query()
            ->with(['permissions:id,name'])     // <- para no N+1
            ->orderByDesc('id')
            ->get()
            ->map(function ($r) {
                return [
                    'id'        => $r->id,
                    'rol'       => $r->name,
                    'permisos_arr' => $r->permissions->pluck('name')->all(),
                    'permisos_txt' => $r->permissions->pluck('name')->implode(', '),
                    'fecha'     => date('Y-m-d h:i:s a', strtotime($r->updated_at)),
                ];
            });

        // Stats (solo dos)
        $stats = [
            'total_roles'     => (int) Role::count(),
            'total_permisos'  => (int) Permission::count(),
        ];

        return $this->success('Información obtenida.', [
            'items' => $roles->all(),
            'stats' => $stats,
        ], 200);
    }

    public function permissionsList()
    {
        try {
            $source = Permission::orderBy('id')
                ->get(['id','name'])
                ->map(fn($p) => ['id' => $p->id, 'name' => $p->name])
                ->all();

            return $this->success('Permisos disponibles.', $source);
        } catch (\Throwable $th) {
            return $this->fail(
                'Se presentó un problema al obtener los permisos.',
                ['info' => [$th->getMessage()]],
                500
            );
        }
    }

    public function save(Request $request)
    {
        $validator = Validator::make($request->all(),
            [
                'nombre'                 => ['required', 'string', 'max:150', Rule::unique('roles', 'name')],
                'permisos'               => ['nullable', 'array'],
            ],
            [], // usa tus lang/es
            [
                'nombre'   => 'nombre del rol',
                'permisos' => 'permisos',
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
            $permIds = collect($request->input('permisos', []))
                ->map(function ($p) {
                    if (is_array($p))   return $p['id'] ?? null;
                    if (is_numeric($p)) return (int) $p;
                    return null;
                })
                ->filter()
                ->values()
                ->all();

            $role = Role::create([
                'name'       => $request->nombre,
                'guard_name' => 'web',
            ]);

            //Asignar permisos si llegaron
            if (!empty($permIds)) {
                $perms = Permission::whereIn('id', $permIds)->get();
                $role->syncPermissions($perms);
            }

            return $this->success('Rol creado correctamente.', [], 201);

        } catch (\Throwable $th) {
            return $this->fail(
                'Se presentó un problema creando el rol.',
                ['info' => [$th->getMessage()]],
                500
            );
        }
    }

    public function getData(int $id)
    {
        try {
            $role = Role::with('permissions:id,name')->findOrFail($id);

            $target = $role->permissions
                ->map(fn($p) => ['id' => $p->id, 'name' => $p->name])
                ->all();
            $assignedIds = $role->permissions->pluck('id');
            $source = Permission::whereNotIn('id', $assignedIds)
                ->orderBy('id')
                ->get(['id','name'])
                ->map(fn($p) => ['id' => $p->id, 'name' => $p->name])
                ->all();

            return $this->success('Información del rol.', [
                'role'   => $role->name,
                'source' => $source,   // disponibles
                'target' => $target,   // asignados
            ], 200);

        } catch (\Throwable $th) {
            return $this->fail(
                'Se presentó un problema al obtener los permisos.',
                ['info' => [$th->getMessage()]],
                500
            );
        }
    }

    public function update(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'id'                      => ['required', 'integer', Rule::exists('roles', 'id')],
                'nombre'                  => [
                    'required', 'string', 'max:150',
                    Rule::unique('roles', 'name')->ignore($request->id) // único excepto este rol
                ],
                'permisos'                => ['nullable', 'array'],
            ],
            [], // usa tus lang/es
            [
                'id'       => 'rol',
                'nombre'   => 'nombre del rol',
                'permisos' => 'permisos',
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
            $role = Role::find($request->id);
            if (!$role) {
                return $this->fail(
                    'Rol no encontrado.',
                    ['info' => ['El rol indicado no existe.']],
                    404
                );
            }

            $permIds = collect($request->input('permisos', []))
                ->map(function ($p) {
                    if (is_array($p))   return $p['id'] ?? null;
                    if (is_numeric($p)) return (int) $p;
                    return null;
                })->filter()->values()->all();

            $role->name = $request->nombre;
            $role->save();

            if (!empty($permIds)) {
                // Asegurar mismo guard que el rol (Spatie lo requiere)
                $perms = Permission::whereIn('id', $permIds)
                    ->where('guard_name', $role->guard_name)
                    ->get();
                $role->syncPermissions($perms);
            } else {
                $role->syncPermissions([]); // limpia todos si no enviaron nada
            }

            return $this->success('Rol actualizado correctamente.', [], 200);

        } catch (\Throwable $th) {
            return $this->fail(
                'Se presentó un problema actualizando el rol.',
                ['info' => [$th->getMessage()]],
                500
            );
        }
    }

    public function delete(int $id)
    {
        try {
            // 1) Buscar rol
            /** @var \Spatie\Permission\Models\Role|null $role */
            $role = Role::find($id);
            if (!$role) {
                return $this->fail(
                    'Rol no encontrado.',
                    ['info' => ['El rol indicado no existe.']],
                    404
                );
            }

            // 2) (Opcional) Proteger rol crítico por nombre
            if (mb_strtoupper($role->name) === 'ADMINISTRADOR') {
                return $this->fail(
                    'Operación no permitida.',
                    ['info' => ['No se puede eliminar el rol ADMINISTRADOR.']],
                    422
                );
            }

            // 3) Evitar eliminar si tiene usuarios asignados
            $usersCount = $role->users()->count();
            if ($usersCount > 0) {
                return $this->fail(
                    'Operación no permitida.',
                    ['info' => ["No se puede eliminar el rol porque tiene {$usersCount} usuario(s) asignado(s)."]],
                    422
                );
            }

            DB::transaction(function () use ($role) {
                $role->syncPermissions([]);
                // (Si tienes FKs sin cascade, puedes asegurar) $role->users()->detach();
                $role->delete();
            });

            return $this->success('Rol eliminado correctamente.', [], 200);

        } catch (\Throwable $th) {
            return $this->fail(
                'Se presentó un problema eliminando el rol.',
                ['info' => [$th->getMessage()]],
                500
            );
        }
    }

}
