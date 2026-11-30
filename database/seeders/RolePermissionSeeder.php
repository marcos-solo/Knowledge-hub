<?php

namespace Database\Seeders;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Seeder;
use InvalidArgumentException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissionSeeder extends Seeder
{
    private const PERMISSIONS = [
        'organizations.view',
        'members.manage',
        'roles.manage',
        'documents.view',
        'documents.create',
        'documents.update',
        'documents.delete',
        'categories.manage',
        'audit-logs.view',
    ];

    public function run(): void
    {
        $permissions = collect(self::PERMISSIONS)
            ->map(fn (string $name): Permission => Permission::findOrCreate($name, 'web'));

        $currentTeamId = getPermissionsTeamId();

        try {
            setPermissionsTeamId(null);
            $superAdminRole = Role::findOrCreate('Super Admin', 'web');
            $superAdminRole->syncPermissions($permissions);

            $this->seedConfiguredSuperAdmin($superAdminRole);

            foreach (Organization::query()->pluck('id') as $organizationId) {
                setPermissionsTeamId((int) $organizationId);

                $organizationAdmin = Role::findOrCreate('Organization Admin', 'web');
                $organizationAdmin->syncPermissions($permissions);

                $editor = Role::findOrCreate('Editor', 'web');
                $editor->syncPermissions($permissions->filter(
                    fn (Permission $permission): bool => in_array($permission->name, [
                        'organizations.view',
                        'documents.view',
                        'documents.create',
                        'documents.update',
                        'categories.manage',
                    ], true)
                ));

                $member = Role::findOrCreate('Member', 'web');
                $member->syncPermissions($permissions->filter(
                    fn (Permission $permission): bool => in_array($permission->name, [
                        'organizations.view',
                        'documents.view',
                    ], true)
                ));
            }
        } finally {
            setPermissionsTeamId($currentTeamId);
        }
    }

    private function seedConfiguredSuperAdmin(Role $role): void
    {
        $configuration = config('authorization.super_admin');
        $email = $configuration['email'] ?? null;
        $password = $configuration['password'] ?? null;

        if (! filled($email) && ! filled($password)) {
            return;
        }

        if (! filled($email) || ! filled($password)) {
            throw new InvalidArgumentException(
                'Both SUPER_ADMIN_EMAIL and SUPER_ADMIN_PASSWORD must be configured to seed a super-admin account.'
            );
        }

        $email = mb_strtolower(trim($email));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('SUPER_ADMIN_EMAIL must be a valid email address.');
        }

        if (mb_strlen($password) < 12) {
            throw new InvalidArgumentException('SUPER_ADMIN_PASSWORD must be at least 12 characters long.');
        }

        $user = User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => $configuration['name'] ?: 'Super Admin',
                'password' => $password,
            ]
        );

        $teamId = getPermissionsTeamId();
        setPermissionsTeamId(User::SUPER_ADMIN_TEAM_ID);

        try {
            $user->assignRole($role);
        } finally {
            setPermissionsTeamId($teamId);
        }
    }
}
