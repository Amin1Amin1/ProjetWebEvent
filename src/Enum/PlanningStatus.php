<?php

namespace App\Enum;

enum PlanningStatus: string
{
    case PLANIFIE = 'Planifie';
    case EN_COURS = 'En cours';
    case TERMINE = 'Termine';
    case ANNULE = 'Annule';

    public static function choices(): array
    {
        return array_combine(
            array_map(static fn (self $status) => $status->value, self::cases()),
            self::cases(),
        );
    }

    /** @return list<string> */
    public static function validationChoices(): array
    {
        return array_map(static fn (self $s) => $s->value, self::cases());
    }

    /**
     * Pour ChoiceType : l’entité stocke la chaîne, pas l’enum.
     *
     * @return array<string, string>
     */
    public static function formStringChoices(): array
    {
        $out = [];
        foreach (self::cases() as $s) {
            $out[$s->value] = $s->value;
        }

        return $out;
    }
}
