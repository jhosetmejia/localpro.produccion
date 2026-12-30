<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'telefono',
        'password',
        'tienda_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    // Rol propio del negocio (Caja, Mesero, Cocina…)
    public function negocioRol()
    {
        return $this->belongsTo(NegocioRol::class, 'negocio_rol_id');
    }

    public function tienda()
    {
        return $this->belongsTo(Tienda::class);
    }

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'es_superadmin' => 'boolean',
        'terminos_aceptados_at' => 'datetime',
        'retirado_en' => 'datetime',
    ];

    // Al cambiar la clave, los equipos donde quedó "Mantener sesión iniciada" tienen que volver a entrar
    protected static function booted(): void
    {
        static::updating(function (User $u) {
            if ($u->isDirty('password') && !$u->isDirty('remember_token')) $u->remember_token = \Illuminate\Support\Str::random(60);
        });
    }

    // Quién lo retiró del negocio (si es ex empleado)
    public function retiradoPor()
    {
        return $this->belongsTo(User::class, 'retirado_por');
    }

    public function ventas(){
        return $this->hasMany(Venta::class);
    }

    // Si pertenece a la red comercial (asesor o líder)
    public function asesor()
    {
        return $this->hasOne(Asesor::class);
    }
}
