<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('permissions', function (Blueprint $table) {
            $table->string('module_owner')->nullable()->index();
        });
    }

    public function down(): void
    {
        // Do not remove ownership protection while managed permissions exist.
        if (\Illuminate\Support\Facades\DB::table('permissions')->whereNotNull('module_owner')->exists()) {
            throw new \RuntimeException('Managed module permissions exist; ownership cannot be removed safely.');
        }
        Schema::table('permissions', function (Blueprint $table) {
            $table->dropIndex(['module_owner']);
            $table->dropColumn('module_owner');
        });
    }
};
