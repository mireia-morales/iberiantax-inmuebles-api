<?php

namespace Tests\Feature;

use App\Models\Gasto;
use App\Models\Inmueble;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResumenAnualTest extends TestCase
{
    use RefreshDatabase;

    private function rutaResumen(Inmueble $inmueble, string $query = ''): string
    {
        return "/api/inmuebles/{$inmueble->referencia_catastral}/gastos/resumen{$query}";
    }

    public function test_devuelve_gastos_del_anio_totales_por_categoria_y_total_general(): void
    {
        $inmueble = Inmueble::factory()->create();

        Gasto::factory()->create([
            'inmueble_id' => $inmueble->id,
            'categoria' => 'IBI',
            'importe' => 450.75,
            'fecha' => '2025-03-15',
        ]);
        Gasto::factory()->create([
            'inmueble_id' => $inmueble->id,
            'categoria' => 'comunidad',
            'importe' => 600,
            'fecha' => '2025-06-01',
        ]);
        Gasto::factory()->create([
            'inmueble_id' => $inmueble->id,
            'categoria' => 'IBI',
            'importe' => 460,
            'fecha' => '2024-03-15',
        ]);

        $response = $this->getJson($this->rutaResumen($inmueble, '?anio=2025'));

        $response->assertOk()
            ->assertJsonPath('anio', 2025)
            ->assertJsonPath('total', 1050.75)
            ->assertJsonPath('totales_por_categoria.IBI', 450.75)
            ->assertJsonPath('totales_por_categoria.comunidad', 600)
            ->assertJsonCount(2, 'gastos');
    }

    public function test_excluye_gastos_de_otros_inmuebles(): void
    {
        $inmueble = Inmueble::factory()->create();
        $otroInmueble = Inmueble::factory()->create();

        Gasto::factory()->create([
            'inmueble_id' => $inmueble->id,
            'importe' => 100,
            'fecha' => '2025-02-01',
        ]);
        Gasto::factory()->create([
            'inmueble_id' => $otroInmueble->id,
            'importe' => 999,
            'fecha' => '2025-02-01',
        ]);

        $response = $this->getJson($this->rutaResumen($inmueble, '?anio=2025'));

        $response->assertOk()
            ->assertJsonPath('total', 100)
            ->assertJsonCount(1, 'gastos');
    }

    public function test_devuelve_resumen_vacio_si_no_hay_gastos_ese_anio(): void
    {
        $inmueble = Inmueble::factory()->create();

        $response = $this->getJson($this->rutaResumen($inmueble, '?anio=2020'));

        $response->assertOk()
            ->assertJsonPath('total', 0)
            ->assertJsonCount(0, 'gastos')
            ->assertJsonCount(0, 'totales_por_categoria');
    }

    public function test_rechaza_peticion_sin_anio(): void
    {
        $inmueble = Inmueble::factory()->create();

        $this->getJson($this->rutaResumen($inmueble))
            ->assertUnprocessable()
            ->assertJsonValidationErrorFor('anio');
    }

    public function test_rechaza_anio_invalido(): void
    {
        $inmueble = Inmueble::factory()->create();

        $this->getJson($this->rutaResumen($inmueble, '?anio=abc'))
            ->assertUnprocessable()
            ->assertJsonValidationErrorFor('anio');
    }

    public function test_devuelve_404_si_el_inmueble_no_existe(): void
    {
        $this->getJson('/api/inmuebles/00000000000000000000/gastos/resumen?anio=2025')
            ->assertNotFound();
    }
}