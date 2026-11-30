<?php

namespace Tests\Feature;

use App\Models\Inmueble;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrearInmuebleTest extends TestCase
{
    use RefreshDatabase;

    public function test_puede_dar_de_alta_un_inmueble(): void
    {
        $response = $this->postJson('/api/inmuebles', [
            'referencia_catastral' => '7304028NH7303S0001WX',
            'direccion' => 'Calle Mayor 12, 3B, Palma de Mallorca',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.referencia_catastral', '7304028NH7303S0001WX')
            ->assertJsonPath('data.direccion', 'Calle Mayor 12, 3B, Palma de Mallorca')
            ->assertJsonStructure([
                'data' => ['id', 'referencia_catastral', 'direccion', 'created_at'],
            ]);

        $this->assertDatabaseHas('inmuebles', [
            'referencia_catastral' => '7304028NH7303S0001WX',
        ]);
    }

    public function test_rechaza_referencia_catastral_duplicada(): void
    {
        Inmueble::factory()->create([
            'referencia_catastral' => '7304028NH7303S0001WX',
        ]);

        $response = $this->postJson('/api/inmuebles', [
            'referencia_catastral' => '7304028NH7303S0001WX',
            'direccion' => 'Otra dirección',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrorFor('referencia_catastral');
    }

    public function test_rechaza_referencia_con_longitud_incorrecta(): void
    {
        foreach (['ABC123', '7304028NH7303S0001WXX'] as $referencia) {
            $this->postJson('/api/inmuebles', [
                'referencia_catastral' => $referencia,
                'direccion' => 'Calle Mayor 12',
            ])->assertUnprocessable()
                ->assertJsonValidationErrorFor('referencia_catastral');
        }
    }

    public function test_rechaza_referencia_no_alfanumerica(): void
    {
        $this->postJson('/api/inmuebles', [
            'referencia_catastral' => '7304028NH7303S00-!WX',
            'direccion' => 'Calle Mayor 12',
        ])->assertUnprocessable()
            ->assertJsonValidationErrorFor('referencia_catastral');
    }

    public function test_rechaza_inmueble_sin_direccion(): void
    {
        $this->postJson('/api/inmuebles', [
            'referencia_catastral' => '7304028NH7303S0001WX',
        ])->assertUnprocessable()
            ->assertJsonValidationErrorFor('direccion');
    }

    public function test_rechaza_direccion_de_mas_de_255_caracteres(): void
    {
        $this->postJson('/api/inmuebles', [
            'referencia_catastral' => '7304028NH7303S0001WX',
            'direccion' => str_repeat('a', 256),
        ])->assertUnprocessable()
            ->assertJsonValidationErrorFor('direccion');
    }
}