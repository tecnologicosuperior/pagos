<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Activitylog\Support\LogOptions;

#[Guarded([])]
#[Table('users')]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('model event')
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role_id' => 'integer',
        ];
    }

    public static function separarNombreCompleto($nombre)
    {
        $partes = explode(' ', trim($nombre));

        $cantidad = count($partes);

        if ($cantidad == 2) {
            $nombres = $partes[0];
            $apellidos = $partes[1];
        } elseif ($cantidad > 2) {
            $nombres = implode(' ', array_slice($partes, 0, $cantidad - 2));
            $apellidos = implode(' ', array_slice($partes, $cantidad - 2));
        } else {
            $nombres = $partes[0];
            $apellidos = '';
        }

        return [
            'nombres' => $nombres,
            'apellidos' => $apellidos,
        ];
    }

    /**
     * Confirma que el usuario tiene el rol Administrador (2), el único rol con acceso al software.
     */
    public function isAdministrador(): bool
    {
        return $this->role_id === 2;
    }
}