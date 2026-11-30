<?php

namespace Tests\Feature;

use App\Models\Inmueble;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrarGastoTest extends TestCase
{
    use RefreshDatabase;

    private function rutaGastos(Inmueble $inmueble): string
    {
        return "/api/inmuebles/{$inmueble->referencia_catastral}/gastos";
    }

    public function test_puede_registrar_un_gasto_en_un_inmueble(): void
    {
        $inmueble = Inmueble::factory()->create();

        $response = $this->postJson($this->rutaGastos($inmueble), [
            'categoria' => 'IBI',
            'importe' => 450.75,
            'fecha' => '2025-03-15',
            'descripcion' => 'IBI ejercicio 2025',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.inmueble_id', $inmueble->id)
            ->assertJsonPath('data.categoria', 'IBI')
            ->assertJsonStructure([
                'data' => ['id', 'inmueble_id', 'categoria', 'importe', 'fecha', 'descripcion', 'created_at'],
            ]);

        $this->assertDatabaseHas('gastos', [
            'inmueble_id' => $inmueble->id,
            'categoria' => 'IBI',
            'importe' => 450.75,
        ]);
    }

    public function test_devuelve_404_si_el_inmueble_no_existe(): void
    {
        $this->postJson('/api/inmuebles/00000000000000000000/gastos', [
            'categoria' => 'IBI',
            'importe' => 100,
            'fecha' => '2025-01-01',
        ])->assertNotFound();
    }

    public function test_rechaza_categoria_no_permitida(): void
    {
        $inmueble = Inmueble::factory()->create();

        $this->postJson($this->rutaGastos($inmueble), [
            'categoria' => 'netflix',
            'importe' => 10,
            'fecha' => '2025-01-01',
        ])->assertUnprocessable()
            ->assertJsonValidationErrorFor('categoria');
    }

    public function test_acepta_todas_las_categorias_del_enunciado(): void
    {
        $inmueble = Inmueble::factory()->create();

        foreach (['IBI', 'comunidad', 'seguro', 'reparaciones', 'suministros', 'intereses_hipoteca'] as $categoria) {
            $this->postJson($this->rutaGastos($inmueble), [
                'categoria' => $categoria,
                'importe' => 10,
                'fecha' => '2025-01-01',
            ])->assertCreated();
        }
    }

    public function test_rechaza_importe_cero_o_negativo(): void
    {
        $inmueble = Inmueble::factory()->create();

        foreach ([0, -50] as $importe) {
            $this->postJson($this->rutaGastos($inmueble), [
                'categoria' => 'seguro',
                'importe' => $importe,
                'fecha' => '2025-01-01',
            ])->assertUnprocessable()
                ->assertJsonValidationErrorFor('importe');
        }
    }

    public function test_rechaza_importe_con_mas_de_dos_decimales(): void
    {
        $inmueble = Inmueble::factory()->create();

        $this->postJson($this->rutaGastos($inmueble), [
            'categoria' => 'seguro',
            'importe' => 10.999,
            'fecha' => '2025-01-01',
        ])->assertUnprocessable()
            ->assertJsonValidationErrorFor('importe');
    }

    public function test_rechaza_fecha_futura(): void
    {
        $inmueble = Inmueble::factory()->create();

        $this->postJson($this->rutaGastos($inmueble), [
            'categoria' => 'seguro',
            'importe' => 10,
            'fecha' => now()->addDay()->toDateString(),
        ])->assertUnprocessable()
            ->assertJsonValidationErrorFor('fecha');
    }

    public function test_rechaza_peticion_sin_campos_obligatorios(): void
    {
        $inmueble = Inmueble::factory()->create();

        $this->postJson($this->rutaGastos($inmueble), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['categoria', 'importe', 'fecha']);
    }

    public function test_descripcion_es_opcional(): void
    {
        $inmueble = Inmueble::factory()->create();

        $this->postJson($this->rutaGastos($inmueble), [
            'categoria' => 'suministros',
            'importe' => 89.99,
            'fecha' => '2025-05-10',
        ])->assertCreated()
            ->assertJsonPath('data.descripcion', null);
    }
}