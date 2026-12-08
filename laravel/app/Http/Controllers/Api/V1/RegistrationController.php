<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRegistrationRequest;
use App\Http\Resources\RegistrationResource;
use App\Models\Event;
use App\Models\Registration;
use App\Services\RegistrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * Registrations in /api/v1. Rule breaks (full, closed, duplicate) are thrown by
 * RegistrationService as RegistrationRejected and become 409 in bootstrap/app.php.
 */
class RegistrationController extends Controller
{
    public function __construct(private readonly RegistrationService $registrations) {}

    public function store(StoreRegistrationRequest $request, Event $event): JsonResponse
    {
        $registration = $this->registrations->register($event->id, $request->user(), $request->validated());

        return (new RegistrationResource($registration->load('event')))
            ->additional(['message' => 'Registration confirmed for '.$registration->event->title.'.'])
            ->response()
            ->setStatusCode(201);
    }

    public function mine(Request $request): AnonymousResourceCollection
    {
        return RegistrationResource::collection(
            $request->user()->registrations()->with('event')->latest()->paginate(20)
        );
    }

    public function show(Registration $registration): RegistrationResource
    {
        return new RegistrationResource($registration->load('event'));
    }

    public function destroy(Request $request, Registration $registration): Response
    {
        $this->registrations->cancel($registration, $request->user());

        return response()->noContent();
    }
}
