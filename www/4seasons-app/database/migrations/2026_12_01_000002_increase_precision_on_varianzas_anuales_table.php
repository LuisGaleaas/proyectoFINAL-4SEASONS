<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('varianzas_anuales', function (Blueprint $table) {
            $table->decimal('varianza_ingreso_pct', 12, 6)->default(0.000000)->change();
            $table->decimal('varianza_costo_pct', 12, 6)->default(0.000000)->change();
        });
    }

    public function down(): void
    {
        Schema::table('varianzas_anuales', function (Blueprint $table) {
            $table->decimal('varianza_ingreso_pct', 8, 2)->default(0.00)->change();
            $table->decimal('varianza_costo_pct', 8, 2)->default(0.00)->change();
        });
    }
};
