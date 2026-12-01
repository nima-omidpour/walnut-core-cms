<?php

declare(strict_types=1);

namespace App\Core\Users\Http\Controllers;

use App\Core\Users\Actions\CreateUser;
use App\Core\Users\Actions\DeleteUser;
use App\Core\Users\Actions\UpdateUser;
use App\Core\Users\Http\Requests\ListUsersRequest;
use App\Core\Users\Http\Requests\StoreUserRequest;
use App\Core\Users\Http\Requests\UpdateUserRequest;
use App\Core\Users\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * Users API. Authorisation is by the `can:` middleware on each route (UserPolicy); the
 * rules about roles and the last Super Admin are in the Actions.
 */
final class UserController
{
    public function index(ListUsersRequest $request): AnonymousResourceCollection
    {
        $filter = (array) $request->input('filter', []);
        $sort = (string) $request->input('sort', 'name');
        $descending = str_starts_with($sort, '-');

        $users = User::query()
            ->with('roles')
            ->when(isset($filter['search']) && $filter['search'] !== '', function ($query) use ($filter): void {
                $term = '%'.addcslashes((string) $filter['search'], '%_\\').'%';
                $query->where(fn ($where) => $where
                    ->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('mobile', 'like', $term));
            })
            ->when(isset($filter['role']), fn ($query) => $query->whereHas(
                'roles',
                fn ($roles) => $roles->where('roles.id', (int) $filter['role']),
            ))
            ->when(isset($filter['is_active']), fn ($query) => $query->where('is_active', filter_var($filter['is_active'], FILTER_VALIDATE_BOOLEAN)))
            ->orderBy(ltrim($sort, '-'), $descending ? 'desc' : 'asc')
            ->orderBy('id')
            ->paginate(
                perPage: (int) $request->input('page.size', 25),
                page: (int) $request->input('page.number', 1),
            );

        return UserResource::collection($users);
    }

    public function show(User $user): UserResource
    {
        return new UserResource($user);
    }

    public function store(StoreUserRequest $request, CreateUser $createUser): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $user = $createUser->handle($actor, $request->userData());

        return (new UserResource($user))->response()->setStatusCode(201);
    }

    public function update(UpdateUserRequest $request, User $user, UpdateUser $updateUser): UserResource
    {
        /** @var User $actor */
        $actor = $request->user();

        return new UserResource($updateUser->handle($actor, $user, $request->userData()));
    }

    public function destroy(Request $request, User $user, DeleteUser $deleteUser): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $deleteUser->handle($actor, $user);

        return new Response(status: 204);
    }
}
