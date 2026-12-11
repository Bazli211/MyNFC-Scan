<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->requireCurrentTables();

        $this->renameLegacyId('fines', 'fine_id');
        $this->renameLegacyId('fine_status', 'status_id');

        $this->addNullableColumns('users', [
            'student_status' => 'string',
        ]);
        foreach (['nama', 'kod_program', 'fakulti', 'kolej'] as $column) {
            $this->allowNull('users', $column, 'string');
        }

        $this->addNullableColumns('vehicles', [
            'motorcycle_model' => 'string',
            'car_model' => 'string',
        ]);

        $this->addNullableColumns('stickers', [
            'requested_date' => 'date',
            'accepted_date' => 'dateTime',
            'expired_date' => 'dateTime',
        ]);
        if (Schema::hasColumn('stickers', 'validity_date')) {
            $this->allowNull('stickers', 'validity_date', 'date');
            DB::table('stickers')->whereNull('expired_date')->whereNotNull('validity_date')->update([
                'expired_date' => DB::raw('validity_date'),
            ]);
        }

        $this->addNullableColumns('fines', [
            'vehiclePlateNum' => 'string',
            'student_status' => 'string',
        ]);
        foreach (['comment', 'vehicle_type', 'vehicle_brand', 'session', 'nama_pelajar', 'kod_program', 'fakulti', 'kolej'] as $column) {
            $this->allowNull('fines', $column, 'string');
        }
        $this->allowNull('fines', 'compounded_expiration', 'date');

        $this->addNullableColumns('fine_status', [
            'fine_time' => 'time',
            'kesalahan' => 'json',
            'nama_pelajar' => 'string',
            'kod_program' => 'string',
            'kolej' => 'string',
            'fakulti' => 'string',
        ]);
        $details = Schema::getColumn('fine_status', 'fine_details');
        if (in_array($details['type_name'], ['char', 'varchar'], true)) {
            Schema::table('fine_status', function (Blueprint $table) use ($details) {
                $table->text('fine_details')->nullable($details['nullable'])->change();
            });
        }
    }

    public function down(): void
    {
        // The upgrade may have adopted legacy columns. Keep application data on rollback.
    }

    private function requireCurrentTables(): void
    {
        $requiredColumns = [
            'users' => ['id', 'matric_number', 'staff_id'],
            'vehicles' => ['id', 'vehiclePlateNum', 'student_matricNumber'],
            'stickers' => ['id', 'unique_id', 'student_matricNumber'],
            'fines' => ['student_matricNum', 'sticker_id', 'kesalahan'],
            'fine_status' => ['student_matricNumber', 'fine_details'],
        ];

        foreach ($requiredColumns as $table => $columns) {
            if (! Schema::hasTable($table) || ! Schema::hasColumns($table, $columns)) {
                throw new RuntimeException(
                    "The database schema for {$table} does not match a supported installation. "
                    .'Back up the database and map its existing records to the current schema before upgrading.'
                );
            }
        }

        foreach (['fines' => 'fine_id', 'fine_status' => 'status_id'] as $table => $legacyId) {
            if (! Schema::hasColumn($table, 'id') && ! Schema::hasColumn($table, $legacyId)) {
                throw new RuntimeException("The primary key in {$table} could not be identified.");
            }
        }
    }

    private function renameLegacyId(string $tableName, string $legacyId): void
    {
        if (! Schema::hasColumn($tableName, 'id')) {
            Schema::table($tableName, function (Blueprint $table) use ($legacyId) {
                $table->renameColumn($legacyId, 'id');
            });
        }
    }

    private function addNullableColumns(string $tableName, array $columns): void
    {
        $existing = array_map('strtolower', Schema::getColumnListing($tableName));
        $missing = array_filter($columns, fn ($name) => ! in_array(strtolower($name), $existing, true), ARRAY_FILTER_USE_KEY);

        if ($missing !== []) {
            Schema::table($tableName, function (Blueprint $table) use ($missing) {
                foreach ($missing as $column => $type) {
                    $table->{$type}($column)->nullable();
                }
            });
        }
    }

    private function allowNull(string $tableName, string $column, string $type): void
    {
        $existing = Schema::getColumn($tableName, $column);
        if ($existing && ! $existing['nullable']) {
            Schema::table($tableName, function (Blueprint $table) use ($column, $type) {
                $table->{$type}($column)->nullable()->change();
            });
        }
    }
};
