<?php

namespace App\Enums;

enum WorkspaceRole: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Member = 'member';
    case Viewer = 'viewer';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Owner',
            self::Admin => 'Admin',
            self::Member => 'Member',
            self::Viewer => 'Viewer',
        };
    }

    public function rank(): int
    {
        return match ($this) {
            self::Owner => 4,
            self::Admin => 3,
            self::Member => 2,
            self::Viewer => 1,
        };
    }

    public function atLeast(self $role): bool
    {
        return $this->rank() >= $role->rank();
    }

    public function canManageWorkspace(): bool
    {
        return $this->atLeast(self::Admin);
    }

    public function canManageMembers(): bool
    {
        return $this->atLeast(self::Admin);
    }

    public function canManageMonitors(): bool
    {
        return $this->atLeast(self::Member);
    }

    public function canView(): bool
    {
        return true;
    }

    /**
     * Roles this role may assign to another member.
     *
     * @return array<int, self>
     */
    public function assignableRoles(): array
    {
        return match ($this) {
            self::Owner => [self::Admin, self::Member, self::Viewer],
            self::Admin => [self::Member, self::Viewer],
            default => [],
        };
    }
}
