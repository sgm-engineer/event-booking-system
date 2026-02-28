<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controllers\Api;

use App\Application\UseCase\CreateEvent\CreateEventInput;
use App\Application\UseCase\CreateEvent\CreateEventUseCase;
use App\Domain\Event\EventId;
use App\Domain\Event\EventRepositoryInterface;
use App\Domain\Exception\DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use InvalidArgumentException;
use Throwable;

final class EventController extends Controller
{
    public function __construct(
        private readonly CreateEventUseCase $createEventUseCase,
        private readonly EventRepositoryInterface $eventRepository
    ) {
    }

    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'title' => 'required|string|max:255',
                'price' => 'required|integer|min:0',
                'currency' => 'string|size:3',
                'capacity' => 'required|integer|min:1',
                'eventDate' => 'required|date|after:now',
            ]);

            $input = new CreateEventInput(
                title: $validated['title'],
                price: $validated['price'],
                currency: $validated['currency'] ?? 'JPY',
                capacity: $validated['capacity'],
                eventDate: $validated['eventDate']
            );

            $output = $this->createEventUseCase->execute($input);

            return response()->json([
                'eventId' => $output->eventId,
                'message' => 'Event created successfully',
            ], 201);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'error' => $e->getMessage(),
            ], 400);
        } catch (Throwable $e) {
            return response()->json([
                'error' => 'Internal server error',
            ], 500);
        }
    }

    public function show(string $id): JsonResponse
    {
        try {
            $eventId = EventId::fromString($id);
            $event = $this->eventRepository->findById($eventId);

            if ($event === null) {
                return response()->json([
                    'error' => 'Event not found',
                ], 404);
            }

            return response()->json([
                'id' => $event->id()->value(),
                'title' => $event->title(),
                'price' => [
                    'amount' => $event->price()->amount(),
                    'currency' => $event->price()->currency(),
                    'formatted' => $event->price()->format(),
                ],
                'capacity' => $event->capacity()->value(),
                'remainingCapacity' => $event->remainingCapacity(),
                'eventDate' => $event->eventDate()->format('Y-m-d H:i:s'),
                'status' => $event->status()->value,
                'registrations' => array_map(
                    fn($r) => [
                        'id' => $r->id()->value(),
                        'userId' => $r->userId()->value(),
                        'userName' => $r->userName()->value(),
                        'status' => $r->status()->value,
                        'registeredAt' => $r->registeredAt()->format('Y-m-d H:i:s'),
                    ],
                    $event->registrations()
                ),
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'error' => 'Invalid event ID format',
            ], 400);
        } catch (Throwable $e) {
            return response()->json([
                'error' => 'Internal server error',
            ], 500);
        }
    }

    public function index(): JsonResponse
    {
        try {
            $events = $this->eventRepository->findAll();

            return response()->json([
                'events' => array_map(
                    fn($event) => [
                        'id' => $event->id()->value(),
                        'title' => $event->title(),
                        'price' => $event->price()->format(),
                        'capacity' => $event->capacity()->value(),
                        'remainingCapacity' => $event->remainingCapacity(),
                        'eventDate' => $event->eventDate()->format('Y-m-d H:i:s'),
                        'status' => $event->status()->value,
                    ],
                    $events
                ),
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'error' => 'Internal server error',
            ], 500);
        }
    }
}
