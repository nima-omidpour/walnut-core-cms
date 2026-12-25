<?php

declare(strict_types=1);

namespace App\Core\Users\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * Someone tried to grant, change or remove access beyond their own (docs/07 "No privilege
 * escalation"). Answered with 403 and the machine code "privilege_escalation".
 */
final class PrivilegeEscalation extends RuntimeException
{
    /**
     * @param  list<string>  $names
     */
    public static function permissions(array $names): self
    {
        return new self(__('You cannot grant permissions you do not hold: :list.', ['list' => implode(', ', $names)]));
    }

    public static function role(string $role): self
    {
        return new self(__('You cannot assign the role ":role" because it is above your own access.', ['role' => $role]));
    }

    public static function higherUser(): self
    {
        return new self(__('You cannot manage a user with a higher role than yours.'));
    }

    /**
     * @param  list<string>  $names
     */
    public static function userWithMore(array $names): self
    {
        return new self(__('You cannot manage this user because they hold permissions you do not: :list.', ['list' => implode(', ', $names)]));
    }

    public static function higherRole(): self
    {
        return new self(__('You cannot manage a role above your own level.'));
    }

    public static function ownAccess(): self
    {
        return new self(__('You cannot change your own roles or status.'));
    }

    public static function protectedRole(): self
    {
        return new self(__('This role is protected and cannot be changed.'));
    }

    public function render(): JsonResponse
    {
        return new JsonResponse(['message' => $this->getMessage(), 'code' => 'privilege_escalation'], 403);
    }
}
