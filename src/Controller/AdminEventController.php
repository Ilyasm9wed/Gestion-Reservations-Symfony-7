<?php

namespace App\Controller;

use App\Entity\Event;
use App\Repository\EventRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/admin/events', name: 'admin_')]
class AdminEventController extends AbstractController
{
    #[Route('', name: 'events', methods: ['GET'])]
    public function index(EventRepository $eventRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        $events = $eventRepository->findBy(['createdBy' => $this->getUser()]);

        return $this->render('admin/events/index.html.twig', [
            'events' => $events,
        ]);
    }

    #[Route('/create', name: 'event_create', methods: ['GET', 'POST'])]
    public function create(Request $request, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        $event = new Event();
        
        if ($request->isMethod('POST')) {
            $data = $request->request->all();
            
            $event->setTitle($data['title']);
            $event->setSlug($this->generateSlug($data['title']));
            $event->setDescription($data['description']);
            $event->setStartDate(new \DateTime($data['startDate']));
            $event->setEndDate(new \DateTime($data['endDate']));
            $event->setLocation($data['location']);
            $event->setPrice((float)$data['price']);
            $event->setCapacity((int)$data['capacity']);
            $event->setIsPublished(true);
            $event->setCreatedBy($this->getUser());
            $event->setCreatedAt(new \DateTime());
            
            $em->persist($event);
            $em->flush();
            
            $this->addFlash('success', 'Event created successfully!');
            return $this->redirectToRoute('admin_events');
        }

        return $this->render('admin/events/create.html.twig', [
            'event' => $event,
        ]);
    }

    #[Route('/{id}/edit', name: 'event_edit', methods: ['GET', 'POST'])]
    public function edit(Event $event, Request $request, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        // Check if user owns the event
        if ($event->getCreatedBy() !== $this->getUser()) {
            throw $this->createAccessDeniedException('You can only edit your own events.');
        }
        
        if ($request->isMethod('POST')) {
            $data = $request->request->all();
            
            $event->setTitle($data['title']);
            $event->setSlug($this->generateSlug($data['title']));
            $event->setDescription($data['description']);
            $event->setStartDate(new \DateTime($data['startDate']));
            $event->setEndDate(new \DateTime($data['endDate']));
            $event->setLocation($data['location']);
            $event->setPrice((float)$data['price']);
            $event->setCapacity((int)$data['capacity']);
            $event->setIsPublished(true);
            
            $em->flush();
            
            $this->addFlash('success', 'Event updated successfully!');
            return $this->redirectToRoute('admin_events');
        }

        return $this->render('admin/events/edit.html.twig', [
            'event' => $event,
        ]);
    }

    #[Route('/{id}/delete', name: 'event_delete', methods: ['POST'])]
    public function delete(Event $event, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        // Check if user owns the event
        if ($event->getCreatedBy() !== $this->getUser()) {
            throw $this->createAccessDeniedException('You can only delete your own events.');
        }
        
        $em->remove($event);
        $em->flush();
        
        $this->addFlash('success', 'Event deleted successfully!');
        return $this->redirectToRoute('admin_events');
    }

    #[Route('/{id}/bookings', name: 'event_bookings', methods: ['GET'])]
    public function viewBookings(Event $event): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        // Check if user owns the event
        if ($event->getCreatedBy() !== $this->getUser()) {
            throw $this->createAccessDeniedException('You can only view bookings for your own events.');
        }
        
        $reservations = $event->getReservations();

        return $this->render('admin/events/bookings.html.twig', [
            'event' => $event,
            'reservations' => $reservations,
        ]);
    }

    private function generateSlug(string $title): string
    {
        // Convert to lowercase, replace spaces and special chars with hyphens, remove extra hyphens
        return strtolower(
            trim(
                preg_replace('/[^a-z0-9]+/', '-', preg_replace('/[^a-z0-9 -]/i', '', $title)),
                '-'
            )
        );
    }
}
