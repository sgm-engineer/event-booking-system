<?php

declare(strict_types=1);

namespace App\Presentation\Console\Commands;

use App\Application\UseCase\CancelRegistration\CancelRegistrationInput;
use App\Application\UseCase\CancelRegistration\CancelRegistrationUseCase;
use App\Domain\Exception\EventAlreadyStartedException;
use App\Domain\Exception\RegistrationCannotBeCancelledException;
use App\Domain\Exception\RegistrationNotFoundException;
use Illuminate\Console\Command;
use Throwable;

final class CancelRegistrationCommand extends Command
{
    protected $signature = 'event:cancel
                            {eventId : The event ID}
                            {registrationId : The registration ID}';

    protected $description = 'Cancel a registration';

    public function __construct(
        private readonly CancelRegistrationUseCase $cancelRegistrationUseCase
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $input = new CancelRegistrationInput(
                eventId: $this->argument('eventId'),
                registrationId: $this->argument('registrationId')
            );

            $this->cancelRegistrationUseCase->execute($input);

            $this->info('Registration cancelled successfully!');

            return Command::SUCCESS;
        } catch (RegistrationNotFoundException $e) {
            $this->error('Registration not found');

            return Command::FAILURE;
        } catch (RegistrationCannotBeCancelledException $e) {
            $this->error('Registration cannot be cancelled');

            return Command::FAILURE;
        } catch (EventAlreadyStartedException $e) {
            $this->error('Cannot cancel registration after event has started');

            return Command::FAILURE;
        } catch (Throwable $e) {
            $this->error("Failed to cancel registration: {$e->getMessage()}");

            return Command::FAILURE;
        }
    }
}
