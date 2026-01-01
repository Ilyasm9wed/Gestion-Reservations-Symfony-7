<?php

namespace App\Controller;

use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/my-bookings', name: 'client_bookings_')]
class ClientBookingsController extends AbstractController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(ReservationRepository $reservationRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_CLIENT');
        
        $reservations = $reservationRepository->findBy(['user' => $this->getUser()]);

        return $this->render('client/bookings/index.html.twig', [
            'reservations' => $reservations,
        ]);
    }

    #[Route('/{id}/cancel', name: 'cancel', methods: ['POST'])]
    public function cancel(int $id, ReservationRepository $reservationRepository, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_CLIENT');
        
        $reservation = $reservationRepository->find($id);
        
        if (!$reservation || $reservation->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException('You can only cancel your own bookings.');
        }
        
        if ($reservation->getStatus() === 'cancelled') {
            $this->addFlash('warning', 'This booking is already cancelled.');
        } else {
            $reservation->setStatus('cancelled');
            $em->flush();
            $this->addFlash('success', 'Booking cancelled successfully!');
        }

        return $this->redirectToRoute('client_bookings_index');
    }

    #[Route('/{id}/modify', name: 'modify', methods: ['GET', 'POST'])]
    public function modify(int $id, ReservationRepository $reservationRepository, Request $request, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_CLIENT');
        
        $reservation = $reservationRepository->find($id);
        
        if (!$reservation || $reservation->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException('You can only modify your own bookings.');
        }
        
        if ($reservation->getStatus() === 'cancelled') {
            throw $this->createAccessDeniedException('You cannot modify a cancelled booking.');
        }
        
        $event = $reservation->getEvent();
        
        if ($request->isMethod('POST')) {
            $newTickets = (int)$request->request->get('tickets', 1);
            $availableTickets = $event->getCapacity() - $event->getReservations()->count();
            
            // Add back the original tickets to available pool
            $availableTickets += $reservation->getNumberOfTickets();
            
            if ($newTickets > $availableTickets) {
                $this->addFlash('danger', 'Not enough tickets available.');
            } else if ($newTickets < 1) {
                $this->addFlash('danger', 'Must book at least 1 ticket.');
            } else {
                $oldTickets = $reservation->getNumberOfTickets();
                $reservation->setNumberOfTickets($newTickets);
                $reservation->setTotalAmount((string)($newTickets * $event->getPrice()));
                
                $em->flush();
                
                $this->addFlash('success', "Booking updated from {$oldTickets} to {$newTickets} ticket(s)!");
                return $this->redirectToRoute('client_bookings_index');
            }
        }

        return $this->render('client/bookings/modify.html.twig', [
            'reservation' => $reservation,
            'event' => $event,
        ]);
    }
}
