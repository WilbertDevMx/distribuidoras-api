<?php

namespace App\Console\Commands;

use App\Jobs\ProcesarCorte;
use Illuminate\Console\Command;

class ProcesarCorteManual extends Command
{
    protected $signature   = 'corte:procesar {--corte_id= : ID del corte a procesar}';
    protected $description = 'Procesa un corte manualmente';

    public function handle(): void
    {
        $corteId = $this->option('corte_id');
        $this->info('Procesando corte...');

        dispatch_sync(new ProcesarCorte($corteId ? (int) $corteId : null));

        $this->info('Corte procesado correctamente.');
    }
}