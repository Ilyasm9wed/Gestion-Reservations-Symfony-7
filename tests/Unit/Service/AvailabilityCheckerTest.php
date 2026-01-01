<?php

namespace App\Tests\Unit\Service;

use App\Entity\Event;
use App\Repository\ReservationRepository;
use App\Service\AvailabilityChecker;
use PHPUnit\Framework\TestCase;

class AvailabilityCheckerTest extends TestCase
{
    private AvailabilityChecker $checker;
    private ReservationRepository $mockReservationRepository;

    protected function setUp(): void
    {
        $this->mockReservationRepository = $this->createMock(ReservationRepository::class);
        $this->checker = new AvailabilityChecker($this->mockReservationRepository);
    }

    private function createEvent(int $capacity = 100, string $price = '50.00'): Event
    {
        $event = new Event();
        $event->setTitle('Test Event');
        $event->setCapacity($capacity);
        $event->setPrice($price);
        $event->setStartDate(new \DateTime('+1 week'));
        $event->setEndDate(new \DateTime('+1 week +2 hours'));
        $event->setIsPublished(true);
        return $event;
    }

    public function testGetReservedTickets(): void
    {
        $event = $this->createEvent();
        $this->mockReservationRepository
            ->method('countReservedTicketsByEvent')
            ->with($event)
            ->willReturn(30);

        $reserved = $this->checker->getReservedTickets($event);
        $this->assertSame(30, $reserved);
    }

    public function testGetAvailableTicketsWhenCapacityAvailable(): void
    {
        $event = $this->createEvent(capacity: 100);
        $this->mockReservationRepository
            ->method('countReservedTicketsByEvent')
            ->with($event)
            ->willReturn(30);

        $available = $this->checker->getAvailableTickets($event);
        $this->assertSame(70, $available);
    }

    public function testGetAvailableTicketsWhenCapacityFull(): void
    {
        $event = $this->createEvent(capacity: 50);
        $this->mockReservationRepository
            ->method('countReservedTicketsByEvent')
            ->with($event)
            ->willReturn(50);

        $available = $this->checker->getAvailableTickets($event);
        $this->assertSame(0, $available);
    }

    public function testGetAvailableTicketsNeverNegative(): void
    {
        $event = $this->createEvent(capacity: 50);
        $this->mockReservationRepository
            ->method('countReservedTicketsByEvent')
            ->with($event)
            ->willReturn(100);

        $available = $this->checker->getAvailableTickets($event);
        $this->assertSame(0, $available);
    }

    public function testIsAvailableWithSufficientTickets(): void
    {
        $event = $this->createEvent(capacity: 100);
        $this->mockReservationRepository
            ->method('countReservedTicketsByEvent')
            ->with($event)
            ->willReturn(20);

        $this->assertTrue($this->checker->isAvailable($event, 50));
    }

    public function testIsAvailableWithExactlyEnoughTickets(): void
    {
        $event = $this->createEvent(capacity: 100);
        $this->mockReservationRepository
            ->method('countReservedTicketsByEvent')
            ->with($event)
            ->willReturn(50);

        $this->assertTrue($this->checker->isAvailable($event, 50));
    }

    public function testIsNotAvailableWithInsufficientTickets(): void
    {
        $event = $this->createEvent(capacity: 100);
        $this->mockReservationRepository
            ->method('countReservedTicketsByEvent')
            ->with($event)
            ->willReturn(80);

        $this->assertFalse($this->checker->isAvailable($event, 50));
    }

    public function testIsNotAvailableWhenCapacityFull(): void
    {
        $event = $this->createEvent(capacity: 100);
        $this->mockReservationRepository
            ->method('countReservedTicketsByEvent')
            ->with($event)
            ->willReturn(100);

        $this->assertFalse($this->checker->isAvailable($event, 1));
    }

    public function testIsAvailableWithZeroTicketsRequested(): void
    {
        $event = $this->createEvent();
        $this->mockReservationRepository
            ->method('countReservedTicketsByEvent')
            ->with($event)
            ->willReturn(100);

        // Requesting 0 tickets should be available (edge case)
        $this->assertTrue($this->checker->isAvailable($event, 0));
    }
}
