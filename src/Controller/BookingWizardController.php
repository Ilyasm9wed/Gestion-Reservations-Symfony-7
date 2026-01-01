<?php

namespace App\Controller;

use App\Entity\Event;
use App\Entity\Reservation;
use App\Form\ReservationType;
use App\Repository\EventRepository;
use App\Repository\ReservationRepository;
use App\Service\AvailabilityChecker;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/book')]
class BookingWizardController extends AbstractController
{
    #[Route('/select', name: 'book_select', methods: ['GET'])]
    public function select(EventRepository $events): Response
    {
        $events = $events->findBy(['isPublished' => true]);
        return $this->render('booking/select.html.twig', ['events' => $events]);
    }

    #[Route('/tickets/{id}', name: 'book_tickets', methods: ['GET','POST'])]
    public function tickets(Event $event, Request $request, AvailabilityChecker $checker): Response
    {
        $session = $request->getSession();

        if ($request->isMethod('POST')) {
            $tickets = (int) $request->request->get('tickets', 1);
            if (!$checker->isAvailable($event, $tickets)) {
                $this->addFlash('error', 'Not enough tickets available.');
                return $this->redirectToRoute('book_tickets', ['id' => $event->getId()]);
            }

            $session->set('booking', [
                'event_id' => $event->getId(),
                'tickets' => $tickets,
            ]);

            return $this->redirectToRoute('book_confirm');
        }

        $available = $checker->getAvailableTickets($event);

        return $this->render('booking/tickets.html.twig', ['event' => $event, 'available' => $available]);
    }

    #[Route('/confirm', name: 'book_confirm', methods: ['GET','POST'])]
    public function confirm(Request $request, ReservationRepository $reservationRepo, EventRepository $events, AvailabilityChecker $checker, EntityManagerInterface $em): Response
    {
        $session = $request->getSession();
        $data = $session->get('booking');

        if (!$data) {
            $this->addFlash('error', 'No booking in progress.');
            return $this->redirectToRoute('book_select');
        }

        $event = $events->find($data['event_id']);
        if (!$event) {
            $this->addFlash('error', 'Event not found.');
            return $this->redirectToRoute('book_select');
        }

        $tickets = (int) $data['tickets'];
        if (!$checker->isAvailable($event, $tickets)) {
            $this->addFlash('error', 'Tickets are no longer available.');
            return $this->redirectToRoute('book_tickets', ['id' => $event->getId()]);
        }

        // require login to confirm
        $user = $this->getUser();
        if (!$user) {
            // store intended route and redirect to login
            $session->set('booking_return', $this->generateUrl('book_confirm'));
            $this->addFlash('info', 'Please login to complete your booking.');
            return $this->redirectToRoute('login');
        }

        if ($request->isMethod('POST')) {
            $reservation = new Reservation();
            $reservation->setEvent($event);
            $reservation->setNumberOfTickets($tickets);
            $reservation->setTotalAmount((string)($event->getPrice() * $tickets));
            $reservation->setStatus('confirmed');
            $reservation->setConfirmationCode(strtoupper(bin2hex(random_bytes(5))));
            $reservation->setUser($user);

            $em->persist($reservation);
            $em->flush();

            $session->remove('booking');

            return $this->render('booking/success.html.twig', ['reservation' => $reservation]);
        }

        return $this->render('booking/confirm.html.twig', ['event' => $event, 'tickets' => $tickets]);
    }
}
