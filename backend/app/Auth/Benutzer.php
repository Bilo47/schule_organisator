<?php

namespace App\Auth;

use App\Models\Schule;
use App\Models\Zugang;
use Illuminate\Support\Collection;

/** Die angemeldete Person, wie Keycloak sie bestätigt hat, mit ihren Rollen pro Schule. */
class Benutzer
{
    /** @var Collection<int,Zugang>|null */
    private ?Collection $zugaenge = null;

    /** @param string[] $realmRollen */
    public function __construct(
        public readonly string $sub,
        public readonly string $benutzername,
        public readonly ?string $name,
        public readonly array $realmRollen,
    ) {}

    public function istBetreiber(): bool
    {
        return in_array(config('keycloak.betreiber_rolle'), $this->realmRollen, true);
    }

    /** @return Collection<int,Zugang> */
    public function zugaenge(): Collection
    {
        return $this->zugaenge ??= Zugang::where('benutzername', $this->benutzername)->get();
    }

    /** @return Collection<int,string> */
    public function rollenAn(Schule|int $schule): Collection
    {
        $id = $schule instanceof Schule ? $schule->id : $schule;

        return $this->zugaenge()->where('schule_id', $id)->pluck('rolle')->unique()->values();
    }

    public function hatRolle(Schule|int $schule, string ...$rollen): bool
    {
        return $this->rollenAn($schule)->intersect($rollen)->isNotEmpty();
    }

    /** Nur Lehrkraft, ohne Verwaltungsrolle an dieser Schule: dann gelten die "eigene"-Einschränkungen. */
    public function istNurLehrkraft(Schule $schule): bool
    {
        $rollen = $this->rollenAn($schule);

        return $rollen->contains('lehrkraft') && $rollen->count() === 1;
    }

    public function lehrkraftIdAn(Schule $schule): ?int
    {
        return $this->zugaenge()->where('schule_id', $schule->id)->whereNotNull('lehrkraft_id')->value('lehrkraft_id');
    }

    /** Der Schülerzugang der Person (erster, falls es mehrere gibt), sonst null. */
    public function schuelerZugang(): ?Zugang
    {
        return $this->zugaenge()->where('rolle', 'schueler')->whereNotNull('schueler_id')->first();
    }

    /** @return Collection<int,int> */
    public function schulIds(): Collection
    {
        return $this->zugaenge()->pluck('schule_id')->unique()->values();
    }
}
