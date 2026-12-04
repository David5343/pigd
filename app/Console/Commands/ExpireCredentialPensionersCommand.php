<?php

namespace App\Console\Commands;

use App\Models\SocioeconomicBenefits\CredentialPensioner;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class ExpireCredentialPensionersCommand extends Command
{
    protected $signature = 'app:expire-credential-pensioners-command';

    protected $description = 'Marca como vencidas las credenciales de pensionados cuya vigencia terminó.';

    public function handle(): int
    {
        try {
            $affected = CredentialPensioner::query()
                ->where('credential_status', 'VIGENTE')
                ->whereDate('expires_at', '<=', now()->toDateString())
                ->update(['credential_status' => 'VENCIDA']);

            $this->info("Credenciales de pensionados actualizadas: {$affected}");
            Log::info('Proceso de vencimiento de credenciales de pensionados ejecutado.', [
                'affected' => $affected,
            ]);

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error('No se pudieron actualizar las credenciales vencidas de pensionados.');
            Log::error('Error al vencer credenciales de pensionados.', [
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return self::FAILURE;
        }
    }
}
