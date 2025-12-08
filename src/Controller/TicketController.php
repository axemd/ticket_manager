<?php
namespace App\Controller;

use App\Entity\Category;
use App\Entity\Ticket;
use App\Entity\Comment;
use App\Entity\TicketHistory;
use App\Entity\TicketStatus;
use App\Form\CommentType;
use App\Form\TicketType;
use App\Repository\TicketRepository;
use App\Repository\TagRepository;
use App\Service\TicketChangeTrackerService;
use App\Service\TicketPermissionService;
use App\Service\TicketReadService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/tickets')]
#[IsGranted('ROLE_USER')]
class TicketController extends AbstractController
{
    public function __construct(
        private readonly TicketRepository $tickets,
        private readonly TagRepository $tags,
        private readonly EntityManagerInterface $em,
        private readonly TicketPermissionService $permissionService,
        private readonly TicketChangeTrackerService $changeTracker,
        private readonly TicketReadService $ticketReadService,
    ) {
    }

    #[Route('', name: 'tickets_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $user = $this->getUser();

        // Récupérer les filtres
        $filters = [
            'search' => $request->query->get('search'),
            'status' => $request->query->get('status'),
            'category' => $request->query->get('category'),
            'priority' => $request->query->get('priority'),
        ];

        $page = $request->query->getInt('page', 1);
        $perPage = 8;

        $paginator = $this->tickets->findByUserWithFilters($user, $filters, $page, $perPage);
        $totalTickets = count($paginator);
        $totalPages = max(1, (int)ceil($totalTickets / $perPage));

        $totalUserTickets = $this->tickets->countByUser($user);

        // Récupérer le statut de lecture pour chaque ticket
        $ticketsArray = iterator_to_array($paginator);
        $unreadStatus = $this->ticketReadService->getUnreadStatusForTickets($ticketsArray, $user);

        $statusRepo = $this->em->getRepository(TicketStatus::class);
        $categoryRepo = $this->em->getRepository(Category::class);

        return $this->render('ticket/index.html.twig', [
            'tickets' => $paginator,
            'statuses' => $statusRepo->findAll(),
            'categories' => $categoryRepo->findAll(),
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'totalTickets' => $totalTickets,
            'totalUserTickets' => $totalUserTickets,
            'unreadStatus' => $unreadStatus,
        ]);
    }

    #[Route('/new', name: 'tickets_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $ticket = new Ticket();
        $form = $this->createForm(TicketType::class, $ticket);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $ticket->setCreatedBy($this->getUser());
            $this->em->persist($ticket);
            $this->em->flush();
            $this->addFlash('success', 'Ticket créé avec succès.');
            return $this->redirectToRoute('tickets_show', ['id' => $ticket->getId()]);
        }

        return $this->render('ticket/new.html.twig', [
            'form' => $form->createView(),
            'allTags' => $this->tags->findAll(),
        ]);
    }

    #[Route('/{id}', name: 'tickets_show', methods: ['GET', 'POST'])]
    public function show(Ticket $ticket, Request $request): Response
    {
        if (!$this->permissionService->canViewTicket($ticket, $this->getUser())) {
            throw $this->createAccessDeniedException('Vous n\'avez pas accès à ce ticket.');
        }

        // Marquer le ticket comme lu
        $this->ticketReadService->markAsRead($ticket, $this->getUser());

        $commentForm = $this->createForm(CommentType::class);
        $commentForm->handleRequest($request);

        if ($commentForm->isSubmitted() && $commentForm->isValid()) {
            $comment = $commentForm->getData();
            $comment->setTicket($ticket);
            $comment->setAuthor($this->getUser());
            $comment->setCreatedAt(new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris')));
            $this->em->persist($comment);
            $this->em->flush();
            $this->addFlash('success', 'Commentaire ajouté.');
            return $this->redirectToRoute('tickets_show', ['id' => $ticket->getId()]);
        }

        return $this->render('ticket/show.html.twig', [
            'ticket' => $ticket,
            'comment_form' => $commentForm->createView(),
        ]);
    }

    #[Route('/{id}/edit', name: 'tickets_edit', methods: ['GET', 'POST'])]
    public function edit(Ticket $ticket, Request $request): Response
    {
        if (!$this->permissionService->canViewTicket($ticket, $this->getUser())) {
            throw $this->createAccessDeniedException('Vous n\'avez pas accès à ce ticket.');
        }

        // Capturer l'état avant modification
        $originalState = $this->changeTracker->captureState($ticket);

        $form = $this->createForm(TicketType::class, $ticket);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Détecter et enregistrer les changements
            $changeCount = $this->changeTracker->trackChanges($ticket, $originalState);
            $this->em->flush();

            if ($changeCount > 0) {
                $this->addFlash('success', "Ticket mis à jour ($changeCount modification(s) enregistrée(s)).");
            } else {
                $this->addFlash('info', 'Aucune modification détectée.');
            }

            return $this->redirectToRoute('tickets_show', ['id' => $ticket->getId()]);
        }

        return $this->render('ticket/edit.html.twig', [
            'ticket' => $ticket,
            'form' => $form->createView(),
            'allTags' => $this->tags->findAll(),
        ]);
    }

    #[Route('/{id}/delete', name: 'tickets_delete', methods: ['POST'])]
    public function delete(Ticket $ticket, Request $request): Response
    {
        // Seuls les admins peuvent supprimer définitivement un ticket
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        if (!$this->isCsrfTokenValid('delete_ticket_' . $ticket->getId(), $request->request->get('_token'))) {
            $this->addFlash('danger', 'Token CSRF invalide');
            return $this->redirectToRoute('tickets_show', ['id' => $ticket->getId()]);
        }

        $this->em->remove($ticket);
        $this->em->flush();
        $this->addFlash('success', 'Ticket supprimé.');

        return $this->redirectToRoute('tickets_index');
    }

    #[Route('/{id}/change-status/{statusName}', name: 'tickets_change_status', methods: ['POST'])]
    public function changeStatus(Ticket $ticket, string $statusName, Request $request): Response
    {
        if (!$this->permissionService->canViewTicket($ticket, $this->getUser())) {
            throw $this->createAccessDeniedException('Vous n\'avez pas accès à ce ticket.');
        }

        if (!$this->isCsrfTokenValid('change_status_' . $ticket->getId(), $request->request->get('_token'))) {
            $this->addFlash('danger', 'Token CSRF invalide');
            return $this->redirectToRoute('tickets_show', ['id' => $ticket->getId()]);
        }

        $statusRepo = $this->em->getRepository(TicketStatus::class);
        $newStatus = $statusRepo->findOneBy(['name' => $statusName]);

        if (!$newStatus) {
            $this->addFlash('error', 'Statut introuvable');
            return $this->redirectToRoute('tickets_show', ['id' => $ticket->getId()]);
        }

        $oldStatus = $ticket->getStatus();

        if ($oldStatus && $oldStatus->getId() === $newStatus->getId()) {
            return $this->redirectToRoute('tickets_show', ['id' => $ticket->getId()]);
        }

        $history = new TicketHistory();
        $history->setTicket($ticket);
        $history->setOldStatus($oldStatus);
        $history->setNewStatus($newStatus);
        $history->setChangedAt(new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris')));
        $history->setNote($request->request->get('note'));

        $ticket->setStatus($newStatus);

        $this->em->persist($history);
        $this->em->flush();

        $this->addFlash('success', 'Statut mis à jour.');
        return $this->redirectToRoute('tickets_show', ['id' => $ticket->getId()]);
    }

    #[Route('/{ticketId}/comments/{commentId}/delete', name: 'tickets_comment_delete', methods: ['POST'])]
    public function deleteComment(int $ticketId, int $commentId, Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        if (!$this->isCsrfTokenValid('delete_comment_' . $commentId, $request->request->get('_token'))) {
            $this->addFlash('danger', 'Token CSRF invalide');
            return $this->redirectToRoute('tickets_show', ['id' => $ticketId]);
        }

        $comment = $this->em->getRepository(Comment::class)->find($commentId);

        if ($comment && $comment->getTicket()?->getId() === $ticketId) {
            $this->em->remove($comment);
            $this->em->flush();
            $this->addFlash('success', 'Commentaire supprimé.');
        }

        return $this->redirectToRoute('tickets_show', ['id' => $ticketId]);
    }
}
