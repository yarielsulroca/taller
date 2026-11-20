<?php

namespace App\Models\Concerns;

use App\Domain\Busqueda\Buscador;
use App\Domain\Texto\Normalizador;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $busqueda
 *
 * @mixin Model
 *
 * @phpstan-require-extends Model
 */
trait ConBusqueda
{
    abstract public function textoBusqueda(): string;

    protected static function bootConBusqueda(): void
    {
        static::saving(function (self $modelo): void {
            $modelo->rellenarColumnaBusqueda();
        });
    }

    protected function rellenarColumnaBusqueda(): void
    {
        $this->setAttribute('busqueda', Normalizador::sinAcentos($this->textoBusqueda()));
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    #[Scope]
    protected function coinciden(Builder $query, string $q): Builder
    {
        $termino = Buscador::termino($q);

        if ($termino === null) {
            return $query;
        }

        return $query->where($query->qualifyColumn('busqueda'), 'like', '%'.$termino.'%');
    }
}
