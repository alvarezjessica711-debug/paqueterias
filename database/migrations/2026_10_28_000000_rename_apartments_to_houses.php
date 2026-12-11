<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('apartamentos', 'casas');
        Schema::rename('apartamento_residente', 'casa_residente');

        Schema::table('casa_residente', function (Blueprint $table): void {
            $table->renameColumn('apartamento_id', 'casa_id');
        });

        Schema::table('paquetes', function (Blueprint $table): void {
            $table->renameColumn('apartamento_id', 'casa_id');
        });
    }

    public function down(): void
    {
        Schema::table('paquetes', function (Blueprint $table): void {
            $table->renameColumn('casa_id', 'apartamento_id');
        });

        Schema::table('casa_residente', function (Blueprint $table): void {
            $table->renameColumn('casa_id', 'apartamento_id');
        });

        Schema::rename('casa_residente', 'apartamento_residente');
        Schema::rename('casas', 'apartamentos');
    }
};
