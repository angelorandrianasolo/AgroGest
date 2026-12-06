<?php

namespace App\Enums;

enum StatutRecolte: string
{
    case EnAttente = 'en_attente';
    case Validee = 'validee';
    case Rejetee = 'rejetee';
    case Annulee = 'annulee';
}
