<?php

namespace App\Enum;

enum EventCategory: string
{
    case FESTIVAL = 'Festival';
    case GASTRONOMIE = 'Gastronomie';
    case CULTURE = 'Culture';
    /** Offres gratuites « palier 1 » (bonus achat, tirage dédié). */
    case T1 = 'T1';

    public static function choices(): array
    {
        return array_combine(
            array_map(static fn (self $category) => $category->value, self::cases()),
            self::cases(),
        );
    }

    /** @return list<string> */
    public static function validationChoices(): array
    {
        return array_map(static fn (self $c) => $c->value, self::cases());
    }

    /**
     * Libellés et valeurs pour ChoiceType (entité {@see Evenement} stocke la chaîne, pas l’enum).
     *
     * @return array<string, string>
     */
    public static function formStringChoices(): array
    {
        $out = [];
        foreach (self::cases() as $c) {
            $out[$c->value] = $c->value;
        }

        return $out;
    }

}
