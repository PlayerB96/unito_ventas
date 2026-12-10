<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalogo_usuario', function (Blueprint $table): void {
            $table->id();
            $table->string('usuario_infosap', 64);
            $table->string('usuario_ppto', 64);
            $table->string('usuario_global', 32);
            $table->timestamps();

            $table->unique('usuario_infosap');
            $table->index('usuario_ppto');
            $table->index('usuario_global');
        });

        Schema::create('sync_presupuesto_usuario', function (Blueprint $table): void {
            $table->id();
            $table->string('local_code', 32);
            $table->string('usuario_ppto', 64);
            $table->date('fecha');
            $table->decimal('monto', 14, 4)->default(0);
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->unique(['local_code', 'usuario_ppto', 'fecha'], 'sync_ppto_usuario_unique');
            $table->index(['local_code', 'fecha']);
        });

        Schema::create('sync_meta', function (Blueprint $table): void {
            $table->id();
            $table->string('clave', 64)->unique();
            $table->timestamp('last_success_at')->nullable();
            $table->text('last_error')->nullable();
            $table->unsignedInteger('rows_synced')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_meta');
        Schema::dropIfExists('sync_presupuesto_usuario');
        Schema::dropIfExists('catalogo_usuario');
    }
};
