<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('module_settings', function (Blueprint $table) {
            $table->string('module_id', 100);
            $table->string('setting_key', 64);
            $table->longText('encrypted_value');
            $table->timestamps();
            $table->primary(['module_id', 'setting_key']);
        });
    }

    public function down(): void
    {
        if (DB::table('module_settings')->exists()) {
            throw new RuntimeException('Module settings exist; refusing destructive rollback.');
        }
        Schema::dropIfExists('module_settings');
    }
};
