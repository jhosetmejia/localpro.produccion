<?php

namespace App\Models;

use App\Models\Concerns\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;

// Correo donde un banco avisa los pagos del negocio (ver App\Support\PagosVoz). La clave es una contraseña de aplicación, nunca la del banco.
class CorreoPago extends Model
{
    use PerteneceATienda;

    protected $table = 'correos_pagos';

    protected $fillable = ['tienda_id', 'email', 'nombre', 'proveedor', 'clave', 'leido', 'error'];

    protected $casts = ['clave' => 'encrypted'];

    protected $hidden = ['clave'];
}
