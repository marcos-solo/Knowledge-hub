<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $teamsKey = config('permission.column_names.team_foreign_key', 'team_id');
        $modelMorphKey = config('permission.column_names.model_morph_key', 'model_id');
        $tableNames = config('permission.table_names');

        throw_if(! config('permission.teams'), 'Permission Teams must be enabled before this migration runs.');
        throw_if(empty($tableNames), 'Permission table names are not configured.');

        $rolesTable = $tableNames['roles'];
        $modelHasRolesTable = $tableNames['model_has_roles'];
        $modelHasPermissionsTable = $tableNames['model_has_permissions'];

        foreach ([$rolesTable, $modelHasRolesTable, $modelHasPermissionsTable] as $table) {
            throw_if(! Schema::hasTable($table), "Permission table [{$table}] does not exist.");

            if (! Schema::hasColumn($table, $teamsKey) && DB::table($table)->exists()) {
                throw new RuntimeException(
                    "Cannot add organization Teams to [{$table}] because it contains records without a team. "
                    .'Map those records to organizations before rerunning this migration.'
                );
            }
        }

        $this->addRoleTeamColumn($rolesTable, $teamsKey);
        $this->replaceRoleUniqueIndex($rolesTable, $teamsKey);
        $this->addModelTeamColumn(
            $modelHasRolesTable,
            $teamsKey,
            config('permission.column_names.role_pivot_key') ?: 'role_id',
            $modelMorphKey,
            'model_has_roles_role_model_type_primary'
        );
        $this->addModelTeamColumn(
            $modelHasPermissionsTable,
            $teamsKey,
            config('permission.column_names.permission_pivot_key') ?: 'permission_id',
            $modelMorphKey,
            'model_has_permissions_permission_model_type_primary'
        );

        app('cache')
            ->store(config('permission.cache.store') != 'default' ? config('permission.cache.store') : null)
            ->forget(config('permission.cache.key'));
    }

    public function down(): void
    {
        throw new RuntimeException(
            'This Teams schema repair is forward-only. Removing these columns would break the active permission configuration.'
        );
    }

    private function addRoleTeamColumn(string $table, string $teamsKey): void
    {
        if (! Schema::hasColumn($table, $teamsKey)) {
            Schema::table($table, function (Blueprint $blueprint) use ($teamsKey): void {
                $blueprint->unsignedBigInteger($teamsKey)->nullable();
            });
        }

        if (! $this->hasIndex($table, [$teamsKey])) {
            Schema::table($table, function (Blueprint $blueprint) use ($teamsKey, $table): void {
                $blueprint->index($teamsKey, "{$table}_team_foreign_key_index");
            });
        }
    }

    private function replaceRoleUniqueIndex(string $table, string $teamsKey): void
    {
        foreach (Schema::getIndexes($table) as $index) {
            if ($index['unique'] && ! $index['primary'] && $index['columns'] === ['name', 'guard_name']) {
                Schema::table($table, function (Blueprint $blueprint) use ($index): void {
                    $blueprint->dropUnique($index['name']);
                });
            }
        }

        $columns = [$teamsKey, 'name', 'guard_name'];
        if (! $this->hasIndex($table, $columns, unique: true)) {
            Schema::table($table, function (Blueprint $blueprint) use ($columns): void {
                $blueprint->unique($columns);
            });
        }
    }

    private function addModelTeamColumn(
        string $table,
        string $teamsKey,
        string $relatedKey,
        string $modelMorphKey,
        string $primaryName
    ): void {
        if (! Schema::hasColumn($table, $teamsKey)) {
            Schema::table($table, function (Blueprint $blueprint) use ($teamsKey): void {
                $blueprint->unsignedBigInteger($teamsKey);
            });
        }

        if (! $this->hasIndex($table, [$teamsKey])) {
            Schema::table($table, function (Blueprint $blueprint) use ($teamsKey, $table): void {
                $blueprint->index($teamsKey, "{$table}_team_foreign_key_index");
            });
        }

        $primaryColumns = [$teamsKey, $relatedKey, $modelMorphKey, 'model_type'];
        if (! $this->hasIndex($table, $primaryColumns, unique: true, primary: true)) {
            if (! $this->hasIndex($table, [$relatedKey])) {
                Schema::table($table, function (Blueprint $blueprint) use ($relatedKey, $table): void {
                    $blueprint->index($relatedKey, "{$table}_{$relatedKey}_index");
                });
            }

            foreach (Schema::getIndexes($table) as $index) {
                if ($index['primary']) {
                    Schema::table($table, function (Blueprint $blueprint) use ($index): void {
                        $blueprint->dropPrimary($index['name']);
                    });
                    break;
                }
            }

            Schema::table($table, function (Blueprint $blueprint) use ($primaryColumns, $primaryName): void {
                $blueprint->primary($primaryColumns, $primaryName);
            });
        }
    }

    private function hasIndex(
        string $table,
        array $columns,
        bool $unique = false,
        bool $primary = false
    ): bool {
        foreach (Schema::getIndexes($table) as $index) {
            if (
                $index['columns'] === $columns
                && $index['unique'] === $unique
                && $index['primary'] === $primary
            ) {
                return true;
            }
        }

        return false;
    }
};
