<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $column = config('smart-timezone.user_column', 'timezone');

        if (! $column || Schema::hasColumn('users', $column)) {
            return;
        }

        Schema::table('users', function (Blueprint $table) use ($column) {
            $definition = $table->string($column)->nullable();

            if (Schema::hasColumn('users', 'remember_token')) {
                $definition->after('remember_token');
            }
        });
    }

    public function down(): void
    {
        $column = config('smart-timezone.user_column', 'timezone');

        if ($column && Schema::hasColumn('users', $column)) {
            Schema::table('users', function (Blueprint $table) use ($column) {
                $table->dropColumn($column);
            });
        }
    }
};
