<?php

namespace Database\Seeders;

use App\Models\Bairro;
use App\Models\Distrito;
use App\Models\Marca;
use App\Models\Modelo;
use App\Models\Municipio;
use Illuminate\Database\Seeder;

/**
 * Catálogos base (localização de Luanda e marcas/modelos de viaturas).
 * É um ponto de partida: o admin pode acrescentar mais pela API.
 * Pode ser corrido várias vezes sem duplicar (firstOrCreate).
 */
class CatalogoSeeder extends Seeder
{
    /** município => [distrito => [bairros]] */
    private const LOCALIZACAO = [
        'Luanda' => [
            'Ingombota' => ['Kinaxixi', 'Bairro Azul', 'Coqueiros', 'Maculusso'],
            'Maianga' => ['Alvalade', 'Cassequel', 'Prenda', 'Maianga'],
            'Rangel' => ['Rangel', 'Terra Nova', 'Precol'],
            'Samba' => ['Samba', 'Corimba', 'Rocha Pinto'],
            'Sambizanga' => ['Sambizanga', 'São Paulo', 'Bairro Operário'],
        ],
        'Belas' => [
            'Kilamba' => ['Centralidade do Kilamba'],
            'Benfica' => ['Benfica', 'Morro Bento'],
        ],
        'Talatona' => [
            'Talatona' => ['Talatona', 'Camama'],
        ],
        'Kilamba Kiaxi' => [
            'Golfe' => ['Golfe 1', 'Golfe 2'],
            'Palanca' => ['Palanca'],
            'Nova Vida' => ['Projecto Nova Vida'],
        ],
        'Viana' => [
            'Viana' => ['Viana Sede', 'Zango', 'Vila de Viana'],
        ],
        'Cazenga' => [
            'Cazenga' => ['Hoji-ya-Henda', 'Tala Hady'],
        ],
        'Cacuaco' => [
            'Cacuaco' => ['Cacuaco Sede', 'Kikolo'],
        ],
    ];

    /** marca => [modelos] — viaturas comuns no transporte escolar */
    private const VIATURAS = [
        'Toyota' => ['Hiace', 'Coaster', 'Quantum'],
        'Hyundai' => ['H-1', 'County'],
        'Mercedes-Benz' => ['Sprinter', 'Vito'],
        'Nissan' => ['Urvan', 'Civilian'],
        'Mitsubishi' => ['Rosa', 'L300'],
        'Iveco' => ['Daily'],
        'Ford' => ['Transit'],
    ];

    public function run(): void
    {
        foreach (self::LOCALIZACAO as $municipio => $distritos) {
            $m = Municipio::firstOrCreate(['nome' => $municipio]);
            foreach ($distritos as $distrito => $bairros) {
                $d = Distrito::firstOrCreate(['municipio_id' => $m->id, 'nome' => $distrito]);
                foreach ($bairros as $bairro) {
                    Bairro::firstOrCreate(['distrito_id' => $d->id, 'nome' => $bairro]);
                }
            }
        }

        foreach (self::VIATURAS as $marca => $modelos) {
            $ma = Marca::firstOrCreate(['nome' => $marca]);
            foreach ($modelos as $modelo) {
                Modelo::firstOrCreate(['marca_id' => $ma->id, 'nome' => $modelo]);
            }
        }
    }
}
