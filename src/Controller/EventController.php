<?php

namespace App\Controller;

use App\Repository\EventRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/events')]
class EventController extends AbstractController
{
    #[Route('/', name: 'event_list', methods: ['GET'])]
    public function list(EventRepository $repo): Response
    {
        $events = $repo->findBy(['isPublished' => true], ['startDate' => 'ASC']);

        return $this->render('event/list.html.twig', ['events' => $events]);
    }

    #[Route('/{id}', name: 'event_show', methods: ['GET'])]
    public function show(int $id, EventRepository $repo): Response
    {
        $event = $repo->find($id);
        if (!$event) {
            throw $this->createNotFoundException('Event not found');
        }

        return $this->render('event/show.html.twig', ['event' => $event]);
    }
}
