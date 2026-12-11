<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('snapshot_venta_diaria', function (Blueprint $table): void {
            $table->id();
            $table->date('fecha');
            $table->string('usuario_infosap', 64);
            $table->decimal('monto', 14, 4)->default(0);
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->unique(['fecha', 'usuario_infosap'], 'snapshot_venta_diaria_unique');
            $table->index('fecha');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('snapshot_venta_diaria');
    }
};
