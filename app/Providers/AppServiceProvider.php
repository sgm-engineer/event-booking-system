<?php

namespace App\Providers;

use App\Application\Service\PaymentServiceInterface;
use App\Domain\Event\EventRepositoryInterface;
use App\Domain\Registration\RegistrationRepositoryInterface;
use App\Infrastructure\Payment\MockPaymentGateway;
use App\Infrastructure\Persistence\InMemory\InMemoryEventRepository;
use App\Infrastructure\Persistence\InMemory\InMemoryRegistrationRepository;
use App\Presentation\Console\Commands\CancelRegistrationCommand;
use App\Presentation\Console\Commands\CreateEventCommand;
use App\Presentation\Console\Commands\RegisterForEventCommand;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(
            EventRepositoryInterface::class,
            InMemoryEventRepository::class
        );

        $this->app->singleton(
            RegistrationRepositoryInterface::class,
            InMemoryRegistrationRepository::class
        );

        $this->app->singleton(
            PaymentServiceInterface::class,
            MockPaymentGateway::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->commands([
            CreateEventCommand::class,
            RegisterForEventCommand::class,
            CancelRegistrationCommand::class,
        ]);
    }
}
