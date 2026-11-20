<?php

namespace App\Models\Concerns;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * @property CarbonInterface|null $archived_at
 */
trait Archivable
{
    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    #[Scope]
    protected function activos(Builder $query): Builder
    {
        return $query->whereNull($query->qualifyColumn('archived_at'));
    }

    public function estaArchivado(): bool
    {
        return $this->archived_at !== null;
    }

    public function archivar(): void
    {
        if ($this->archived_at !== null) {
            return;
        }

        $this->forceFill(['archived_at' => now()])->save();
    }
}
