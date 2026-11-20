<?php

namespace App\Providers;

use App\Domain\Fiscal\ConsultarPadron;
use App\Domain\Ocr\ExtractorTexto;
use App\Models\Compra;
use App\Models\Comprobante;
use App\Models\ItemOT;
use App\Models\Movimiento;
use App\Models\Notificacion;
use App\Models\OrdenTrabajo;
use App\Policies\AccesoTallerPolicy;
use App\Support\Ocr\ExtractorTextoComprobante;
use App\Support\Padron\PadronArca;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(ExtractorTexto::class, ExtractorTextoComprobante::class);
        $this->app->bind(ConsultarPadron::class, PadronArca::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureGates();
        Route::model('orden', OrdenTrabajo::class);
        Route::model('item', ItemOT::class);
        Route::model('compra', Compra::class);
        Route::model('comprobante', Comprobante::class);
        Route::model('movimiento', Movimiento::class);
        Route::model('notificacion', Notificacion::class);
    }

    protected function configureGates(): void
    {
        Gate::define('ver-importes', [AccesoTallerPolicy::class, 'verImportes']);
        Gate::define('acceder-contabilidad', [AccesoTallerPolicy::class, 'accederContabilidad']);
        Gate::define('acceder-administracion', [AccesoTallerPolicy::class, 'accederAdministracion']);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
