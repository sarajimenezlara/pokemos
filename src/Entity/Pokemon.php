<?php

namespace App\Entity;

use App\Repository\PokemonRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PokemonRepository::class)]
class Pokemon
{
    public const CP_MIN = 10;
    public const CP_MAX = 100;
    public const VIDA_MIN = 20;
    public const VIDA_MAX = 150;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'pokemon')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $trainer = null;

    #[ORM\ManyToOne(inversedBy: 'pokemon')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Pokedex $pokedex = null;

    #[ORM\Column]
    private ?int $combat_points = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTrainer(): ?User
    {
        return $this->trainer;
    }

    public function setTrainer(?User $trainer): static
    {
        $this->trainer = $trainer;

        return $this;
    }

    public function getPokedex(): ?Pokedex
    {
        return $this->pokedex;
    }

    public function setPokedex(?Pokedex $pokedex): static
    {
        $this->pokedex = $pokedex;

        return $this;
    }

    public function getCombatPoints(): ?int
    {
        return $this->combat_points;
    }

    public function setCombatPoints(int $combat_points): static
    {
        $this->combat_points = $combat_points;

        return $this;
    }

    // Vida según el CP, siempre entre VIDA_MIN y VIDA_MAX (sirve también para el salvaje)
    public static function vidaParaCp(int $cp): int
    {
        $cp = max(self::CP_MIN, min(self::CP_MAX, $cp));

        return (int) round(
            self::VIDA_MIN + ($cp - self::CP_MIN) * (self::VIDA_MAX - self::VIDA_MIN) / (self::CP_MAX - self::CP_MIN)
        );
    }

    public function getVidaMaxima(): int
    {
        return self::vidaParaCp($this->combat_points);
    }

    // Fuerza de un golpe: entre el 20 % y el 40 % del CP, mínimo 1 (sirve también para el salvaje)
    public static function fuerzaParaCp(int $cp): int
    {
        return max(1, (int) round($cp * rand(20, 40) / 100));
    }

    public function getFuerza(): int
    {
        return self::fuerzaParaCp($this->combat_points);
    }
}
