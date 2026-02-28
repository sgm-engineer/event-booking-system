<?php

declare(strict_types=1);

namespace App\Presentation\Console\Commands;

use App\Application\UseCase\CreateEvent\CreateEventInput;
use App\Application\UseCase\CreateEvent\CreateEventUseCase;
use Illuminate\Console\Command;
use Throwable;

final class CreateEventCommand extends Command
{
    protected $signature = 'event:create
                            {title : The event title}
                            {price : The event price in JPY}
                            {capacity : The maximum number of participants}
                            {date : The event date (YYYY-MM-DD)}';

    protected $description = 'Create a new event';

    public function __construct(
        private readonly CreateEventUseCase $createEventUseCase
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $input = new CreateEventInput(
                title: $this->argument('title'),
                price: (int) $this->argument('price'),
                currency: 'JPY',
                capacity: (int) $this->argument('capacity'),
                eventDate: $this->argument('date')
            );

            $output = $this->createEventUseCase->execute($input);

            $this->info('Event created successfully!');
            $this->line("Event ID: {$output->eventId}");

            return Command::SUCCESS;
        } catch (Throwable $e) {
            $this->error("Failed to create event: {$e->getMessage()}");

            return Command::FAILURE;
        }
    }
}
