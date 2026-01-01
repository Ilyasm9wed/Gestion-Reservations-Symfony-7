<?php

namespace App\Repository;

use App\Entity\Reservation;
use App\Entity\Event;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ReservationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Reservation::class);
    }

    public function countReservedTicketsByEvent(Event $event): int
    {
        $qb = $this->createQueryBuilder('r')
            ->select('SUM(r.numberOfTickets) as tickets')
            ->andWhere('r.event = :event')
            ->andWhere('r.status IN (:statuses)')
            ->setParameter('event', $event)
            ->setParameter('statuses', ['pending', 'confirmed']);

        $result = $qb->getQuery()->getSingleScalarResult();

        return (int) $result;
    }
}
