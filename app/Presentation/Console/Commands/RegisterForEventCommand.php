<?php

declare(strict_types=1);

namespace App\Presentation\Console\Commands;

use App\Application\UseCase\RegisterForEvent\RegisterForEventInput;
use App\Application\UseCase\RegisterForEvent\RegisterForEventUseCase;
use App\Domain\Exception\AlreadyRegisteredException;
use App\Domain\Exception\CapacityExceededException;
use App\Domain\Exception\EventAlreadyStartedException;
use App\Domain\Exception\EventNotPublishedException;
use Illuminate\Console\Command;
use Throwable;

final class RegisterForEventCommand extends Command
{
    protected $signature = 'event:register
                            {eventId : The event ID}
                            {userId : The user ID}
                            {userName : The user name}';

    protected $description = 'Register a user for an event';

    public function __construct(
        private readonly RegisterForEventUseCase $registerForEventUseCase
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $input = new RegisterForEventInput(
                eventId: $this->argument('eventId'),
                userId: $this->argument('userId'),
                userName: $this->argument('userName')
            );

            $output = $this->registerForEventUseCase->execute($input);

            $this->info('Registration successful!');
            $this->line("Registration ID: {$output->registrationId}");

            return Command::SUCCESS;
        } catch (CapacityExceededException $e) {
            $this->error('Event is at full capacity');

            return Command::FAILURE;
        } catch (AlreadyRegisteredException $e) {
            $this->error('User is already registered for this event');

            return Command::FAILURE;
        } catch (EventNotPublishedException $e) {
            $this->error('Event is not accepting registrations');

            return Command::FAILURE;
        } catch (EventAlreadyStartedException $e) {
            $this->error('Event has already started');

            return Command::FAILURE;
        } catch (Throwable $e) {
            $this->error("Failed to register: {$e->getMessage()}");

            return Command::FAILURE;
        }
    }
}
