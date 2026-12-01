<?php

declare(strict_types=1);

namespace App\Core\Users\Http\Controllers;

use App\Core\Users\Actions\CreateRole;
use App\Core\Users\Actions\DeleteRole;
use App\Core\Users\Actions\UpdateRole;
use App\Core\Users\Http\Requests\ListRolesRequest;
use App\Core\Users\Http\Requests\StoreRoleRequest;
use App\Core\Users\Http\Requests\UpdateRoleRequest;
use App\Core\Users\Http\Resources\RoleResource;
use App\Core\Users\Models\Role;
use App\Core\Users\Support\RoleUserCounts;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * Roles API. Authorisation is by the `can:` middleware on each route (RolePolicy); the
 * privilege-escalation rules are in the Actions.
 */
final class RoleController
{
    public function index(ListRolesRequest $request): AnonymousResourceCollection
    {
        $filter = (array) $request->input('filter', []);
        $sort = (string) $request->input('sort', '-level');
        $descending = str_starts_with($sort, '-');

        $roles = Role::query()
            ->with('permissions')
            ->when(isset($filter['search']) && $filter['search'] !== '', function ($query) use ($filter): void {
                $query->where('name', 'like', '%'.addcslashes((string) $filter['search'], '%_\\').'%');
            })
            ->orderBy(ltrim($sort, '-'), $descending ? 'desc' : 'asc')
            ->orderBy('id')
            ->paginate(
                perPage: (int) $request->input('page.size', 25),
                page: (int) $request->input('page.number', 1),
            );

        $counts = RoleUserCounts::for(array_map(fn (Role $role): int => (int) $role->id, $roles->items()));
        foreach ($roles->items() as $role) {
            $role->setAttribute('users_count', $counts[$role->id] ?? 0);
        }

        return RoleResource::collection($roles);
    }

    public function show(Role $role): RoleResource
    {
        return new RoleResource($role);
    }

    public function store(StoreRoleRequest $request, CreateRole $createRole): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $role = $createRole->handle($actor, $request->roleData());

        return (new RoleResource($role))->response()->setStatusCode(201);
    }

    public function update(UpdateRoleRequest $request, Role $role, UpdateRole $updateRole): RoleResource
    {
        /** @var User $actor */
        $actor = $request->user();

        return new RoleResource($updateRole->handle($actor, $role, $request->roleData()));
    }

    public function destroy(Request $request, Role $role, DeleteRole $deleteRole): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $deleteRole->handle($actor, $role);

        return new Response(status: 204);
    }
}
