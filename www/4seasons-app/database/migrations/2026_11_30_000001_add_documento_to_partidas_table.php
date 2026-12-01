<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('partidas', function (Blueprint $table) {
            $table->string('documento_archivo')->nullable()->after('numerodocumento');
            $table->string('documento_nombre_original')->nullable()->after('documento_archivo');
            $table->string('documento_mime', 100)->nullable()->after('documento_nombre_original');
            $table->unsignedBigInteger('documento_tamano')->nullable()->after('documento_mime');

            $table->index('numerodocumento');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('partidas', function (Blueprint $table) {
            $table->dropIndex(['numerodocumento']);
            $table->dropColumn([
                'documento_archivo',
                'documento_nombre_original',
                'documento_mime',
                'documento_tamano',
            ]);
        });
    }
};
