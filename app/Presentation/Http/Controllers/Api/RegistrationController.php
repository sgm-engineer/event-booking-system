<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controllers\Api;

use App\Application\UseCase\CancelRegistration\CancelRegistrationInput;
use App\Application\UseCase\CancelRegistration\CancelRegistrationUseCase;
use App\Application\UseCase\RegisterForEvent\RegisterForEventInput;
use App\Application\UseCase\RegisterForEvent\RegisterForEventUseCase;
use App\Domain\Exception\AlreadyRegisteredException;
use App\Domain\Exception\CapacityExceededException;
use App\Domain\Exception\DomainException;
use App\Domain\Exception\EventAlreadyStartedException;
use App\Domain\Exception\EventNotPublishedException;
use App\Domain\Exception\RegistrationCannotBeCancelledException;
use App\Domain\Exception\RegistrationNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class RegistrationController extends Controller
{
    public function __construct(
        private readonly RegisterForEventUseCase $registerForEventUseCase,
        private readonly CancelRegistrationUseCase $cancelRegistrationUseCase
    ) {
    }

    public function store(Request $request, string $eventId): JsonResponse
    {
        try {
            $validated = $request->validate([
                'userId' => 'required|string',
                'userName' => 'required|string|max:100',
            ]);

            $input = new RegisterForEventInput(
                eventId: $eventId,
                userId: $validated['userId'],
                userName: $validated['userName']
            );

            $output = $this->registerForEventUseCase->execute($input);

            return response()->json([
                'registrationId' => $output->registrationId,
                'message' => 'Registration successful',
            ], 201);
        } catch (CapacityExceededException $e) {
            return response()->json([
                'error' => 'Event is at full capacity',
            ], 409);
        } catch (AlreadyRegisteredException $e) {
            return response()->json([
                'error' => 'User is already registered for this event',
            ], 409);
        } catch (EventNotPublishedException $e) {
            return response()->json([
                'error' => 'Event is not accepting registrations',
            ], 400);
        } catch (EventAlreadyStartedException $e) {
            return response()->json([
                'error' => 'Event has already started',
            ], 400);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'error' => $e->getMessage(),
            ], 400);
        } catch (RuntimeException $e) {
            return response()->json([
                'error' => $e->getMessage(),
            ], 404);
        } catch (Throwable $e) {
            return response()->json([
                'error' => 'Internal server error',
            ], 500);
        }
    }

    public function destroy(string $eventId, string $registrationId): JsonResponse
    {
        try {
            $input = new CancelRegistrationInput(
                eventId: $eventId,
                registrationId: $registrationId
            );

            $this->cancelRegistrationUseCase->execute($input);

            return response()->json([
                'message' => 'Registration cancelled successfully',
            ]);
        } catch (RegistrationNotFoundException $e) {
            return response()->json([
                'error' => 'Registration not found',
            ], 404);
        } catch (RegistrationCannotBeCancelledException $e) {
            return response()->json([
                'error' => 'Registration cannot be cancelled',
            ], 400);
        } catch (EventAlreadyStartedException $e) {
            return response()->json([
                'error' => 'Cannot cancel registration after event has started',
            ], 400);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'error' => $e->getMessage(),
            ], 400);
        } catch (RuntimeException $e) {
            return response()->json([
                'error' => $e->getMessage(),
            ], 404);
        } catch (Throwable $e) {
            return response()->json([
                'error' => 'Internal server error',
            ], 500);
        }
    }
}
