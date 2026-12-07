<?php

declare(strict_types=1);

namespace App\Core\Users\Http\Controllers;

use App\Core\Api\Support\Pagination;
use App\Core\Auth\Actions\DisableTwoFactor;
use App\Core\Users\Actions\CreateUser;
use App\Core\Users\Actions\DeleteUser;
use App\Core\Users\Actions\UpdateUser;
use App\Core\Users\Http\Requests\ListUsersRequest;
use App\Core\Users\Http\Requests\StoreUserRequest;
use App\Core\Users\Http\Requests\UpdateUserRequest;
use App\Core\Users\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

/**
 * Users API. Authorisation is by the `can:` middleware on each route (UserPolicy); the
 * rules about roles and the last Super Admin are in the Actions.
 */
final class UserController
{
    public function index(ListUsersRequest $request): AnonymousResourceCollection
    {
        $query = QueryBuilder::for(User::query()->with('roles'), $request)
            ->allowedFilters(
                AllowedFilter::callback('search', function (Builder $query, mixed $value): void {
                    // The query builder splits values on commas; a search is one string.
                    $text = is_array($value) ? implode(',', $value) : (string) $value;
                    $term = '%'.addcslashes($text, '%_\\').'%';
                    $query->where(fn (Builder $where) => $where
                        ->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('mobile', 'like', $term));
                }),
                AllowedFilter::callback('role', fn (Builder $query, mixed $value) => $query->whereHas(
                    'roles',
                    fn (Builder $roles) => $roles->where('roles.id', (int) $value),
                )),
                AllowedFilter::callback('is_active', fn (Builder $query, mixed $value) => $query->where(
                    'is_active',
                    filter_var($value, FILTER_VALIDATE_BOOLEAN),
                )),
            )
            ->allowedSorts('name', 'email', 'created_at', 'last_login_at')
            ->defaultSort('name')
            // Roles are always included; any `include` is unknown and rejected.
            ->allowedIncludes();

        // A stable order for equal values, so pages never overlap.
        $query->getEloquentBuilder()->orderBy('id');

        return UserResource::collection(Pagination::paginate($query, $request));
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

    /**
     * Turns off another user's two-factor authentication (lost phone and recovery codes).
     */
    public function resetTwoFactor(Request $request, User $user, DisableTwoFactor $disable): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $disable->handle($request, $actor, $user);

        return new Response(status: 204);
    }
}
