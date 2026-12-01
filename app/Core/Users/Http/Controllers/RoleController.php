<?php

declare(strict_types=1);

namespace App\Core\Users\Http\Controllers;

use App\Core\Api\Support\Pagination;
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
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

/**
 * Roles API. Authorisation is by the `can:` middleware on each route (RolePolicy); the
 * privilege-escalation rules are in the Actions.
 */
final class RoleController
{
    public function index(ListRolesRequest $request): AnonymousResourceCollection
    {
        $query = QueryBuilder::for(Role::query()->with('permissions'), $request)
            ->allowedFilters(
                AllowedFilter::callback('search', function (Builder $query, mixed $value): void {
                    $text = is_array($value) ? implode(',', $value) : (string) $value;
                    $query->where('name', 'like', '%'.addcslashes($text, '%_\\').'%');
                }),
            )
            ->allowedSorts('name', 'level', 'created_at')
            ->defaultSort('-level')
            // Permissions are always included; any `include` is unknown and rejected.
            ->allowedIncludes();

        $query->getEloquentBuilder()->orderBy('id');

        $roles = Pagination::paginate($query, $request);

        /** @var list<Role> $items */
        $items = $roles->items();
        $counts = RoleUserCounts::for(array_map(fn (Role $role): int => (int) $role->id, $items));
        foreach ($items as $role) {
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
