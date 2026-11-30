<?php

namespace App\Enums;

enum CategoriaGasto: string
{
    case Ibi = 'IBI';
    case Comunidad = 'comunidad';
    case Seguro = 'seguro';
    case Reparaciones = 'reparaciones';
    case Suministros = 'suministros';
    case InteresesHipoteca = 'intereses_hipoteca';
}