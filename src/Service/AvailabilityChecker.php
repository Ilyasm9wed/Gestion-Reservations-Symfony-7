<?php

namespace App\Service;

use App\Entity\Event;
use App\Repository\ReservationRepository;

class AvailabilityChecker
{
    public function __construct(private ReservationRepository $reservationRepository)
    {
    }

    public function getReservedTickets(Event $event): int
    {
        return $this->reservationRepository->countReservedTicketsByEvent($event);
    }

    public function getAvailableTickets(Event $event): int
    {
        $reserved = $this->getReservedTickets($event);
        return max(0, $event->getCapacity() - $reserved);
    }

    public function isAvailable(Event $event, int $requestedTickets): bool
    {
        return $this->getAvailableTickets($event) >= $requestedTickets;
    }
}
