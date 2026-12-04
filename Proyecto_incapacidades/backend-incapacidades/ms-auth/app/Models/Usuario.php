<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Usuario extends Model
{
    // Tabla relacionada con este modelo
    protected $table = 'usuarios';

    // Campos que se pueden registrar o actualizar
    protected $fillable = [
        'nombre',
        'correo',
        'usuario',
        'contrasena',
        'rol',
        'token',
        'sesion_activa',
        'estado'
    ];

    // Datos que no deben mostrarse directamente
    protected $hidden = [
        'contrasena',
        'token'
    ];

    // La tabla utiliza created_at y updated_at
    public $timestamps = true;
}
