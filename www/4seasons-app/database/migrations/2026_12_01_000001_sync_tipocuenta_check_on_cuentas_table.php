<?php

use App\Enums\TipoCuenta;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE cuentas DROP CONSTRAINT IF EXISTS cuentas_tipocuenta_check');
            DB::table('cuentas')->where('tipocuenta', 'Ingresos')->update(['tipocuenta' => 'Ventas']);

            $valoresPermitidos = implode(
                ', ',
                array_map(fn (string $v) => "'" . str_replace("'", "''", $v) . "'", TipoCuenta::valores())
            );

            DB::statement("ALTER TABLE cuentas ADD CONSTRAINT cuentas_tipocuenta_check CHECK (tipocuenta::text = ANY (ARRAY[{$valoresPermitidos}]::text[]))");
        }
    }

    public function down(): void
    {
        // Constraint remains aligned with TipoCuenta::valores()
    }
};
