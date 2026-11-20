<?php

namespace App\Console\Commands;

use App\Actions\Notificaciones\ChequearCumplimiento;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('taller:chequear-cumplimiento')]
#[Description('Marca cuotas vencidas y avisa comprobantes o adelantos pendientes')]
class ChequearCumplimientoCommand extends Command
{
    public function handle(ChequearCumplimiento $chequear): int
    {
        $revisados = $chequear->handle();
        $this->info('Avisos revisados: '.$revisados);

        return self::SUCCESS;
    }
}
