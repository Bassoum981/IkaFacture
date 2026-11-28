<?php

namespace App\Enums;

enum StatutFacture: string
{
    case Brouillon = 'brouillon';
    case Generee = 'generee';
    case Payee = 'payee';

    public function libelle(): string
    {
        return match ($this) {
            self::Brouillon => 'Brouillon',
            self::Generee => 'En attente',
            self::Payee => 'Payée',
        };
    }

    public function estPayee(): bool
    {
        return $this === self::Payee;
    }
}
