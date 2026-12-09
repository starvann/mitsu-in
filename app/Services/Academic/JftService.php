<?php

namespace App\Services\Academic;

class JftService
{
    /**
     * @return array{label:string,class:string,level:string}|null
     */
    public function category(?int $points): ?array
    {
        if ($points === null) {
            return null;
        }

        return match (true) {
            $points >= 200 => ['label' => 'A2 (Lolos)', 'class' => 'badge-ok', 'level' => 'A2'],
            $points >= 175 => ['label' => 'A2.1', 'class' => 'badge-warn', 'level' => 'A2.1'],
            $points >= 145 => ['label' => 'A1', 'class' => 'badge-warn', 'level' => 'A1'],
            default => ['label' => 'Di bawah A1', 'class' => 'badge-danger', 'level' => 'Bawah A1'],
        };
    }
}
