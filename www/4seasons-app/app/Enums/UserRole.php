<?php

namespace App\Enums;

//Tipos de roles para los usuarios
enum UserRole: string
{
    case ADMIN = 'admin';
    case CONTADOR = 'contador';
    case ECONOMISTA = 'economista';

    public function label(): string
    {
        return match($this) {
            self::ADMIN => 'Administrador Superior',
            self::CONTADOR => 'Contador (Sistemas Contables)',
            self::ECONOMISTA => 'Analista Económico (Ingeniería Económica)',
        };
    }

    public function puedeVerContabilidad(): bool
    {
        return in_array($this, [self::ADMIN, self::CONTADOR]);
    }

    public function puedeVerEvaluacion(): bool
    {
        return in_array($this, [self::ADMIN, self::ECONOMISTA]);
    }
}