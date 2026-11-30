<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ubicacion', function (Blueprint $table): void {
            $table->unsignedInteger('id_ubicacion')->primary();
            $table->string('cod_ubi', 20)->unique();
            $table->unsignedInteger('id_sede');
            $table->string('lugar', 120)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ubicacion');
    }
};
