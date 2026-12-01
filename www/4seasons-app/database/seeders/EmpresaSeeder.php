<?php

namespace Database\Seeders;

use App\Models\AlternativaInversion;
use App\Models\Empresa;
use Illuminate\Database\Seeder;

class EmpresaSeeder extends Seeder
{
    public function run(): void
    {
        $empresas = Empresa::where('nombre', '4Seasons')->orderBy('id')->get();

        if ($empresas->isNotEmpty()) {
            /** @var Empresa $principal */
            $principal = $empresas->first();
            $principal->update([
                'giro' => 'Comercialización de prendas de vestir y accesorios',
                'propietario_contacto' => 'Cecilia Emely Alemán',
                'telefono' => '7952-2444',
                'tasa_impuesto' => 25.00,
            ]);

            if ($empresas->count() > 1) {
                $idsDuplicados = $empresas->slice(1)->pluck('id')->all();
                AlternativaInversion::whereIn('empresa_id', $idsDuplicados)
                    ->update(['empresa_id' => $principal->id]);
                Empresa::whereIn('id', $idsDuplicados)->delete();
            }

            return;
        }

        Empresa::updateOrCreate(
            ['nombre' => '4Seasons'],
            [
                'giro' => 'Comercialización de prendas de vestir y accesorios',
                'propietario_contacto' => 'Cecilia Emely Alemán',
                'telefono' => '7952-2444',
                'tasa_impuesto' => 25.00,
            ]
        );
    }
}
