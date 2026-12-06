<?php

namespace App\Enums;

enum TypeMouvementStock: string
{
    case Entree = 'entree';
    case Sortie = 'sortie';
    case Consommation = 'consommation';
    case AjustementPositif = 'ajustement_positif';
    case AjustementNegatif = 'ajustement_negatif';
}
