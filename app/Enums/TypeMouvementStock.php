<?php

namespace App\Enums;

enum TypeMouvementStock: string
{
    case StockInitial = 'stock_initial';
    case Entree = 'entree';
    case Sortie = 'sortie';
    case Consommation = 'consommation';
    case AjustementPositif = 'ajustement_positif';
    case AjustementNegatif = 'ajustement_negatif';
}
