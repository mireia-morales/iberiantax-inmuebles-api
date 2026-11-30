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
        Schema::create('gastos', function (Blueprint $table) {
    $table->id();
    $table->foreignId('inmueble_id')->constrained('inmuebles')->cascadeOnDelete();
    $table->string('categoria', 30);
    $table->decimal('importe', 10, 2);
    $table->date('fecha');
    $table->string('descripcion')->nullable();
    $table->timestamps();

    $table->index(['inmueble_id', 'fecha']);
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gastos');
    }
};
