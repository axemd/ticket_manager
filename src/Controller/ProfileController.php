<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\ProfileEditType;
use App\Repository\TicketRepository;
use App\Service\FileUploadService;
use App\Service\TicketReadService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/profile')]
class ProfileController extends AbstractController
{
    public function __construct(
        private readonly TicketRepository $ticketRepository,
        private readonly EntityManagerInterface $em,
        private readonly TicketReadService $ticketReadService
    ) {
    }

    #[Route('/{id}', name: 'profile_show', methods: ['GET'])]
    public function show(User $profileUser, Request $request): Response
    {
        $currentUser = $this->getUser();
        if (!$currentUser instanceof User) {
            throw $this->createAccessDeniedException('Vous devez être connecté pour accéder à cette page.');
        }

        $page = $request->query->getInt('page', 1);
        $perPage = 10;

        $paginator = $this->ticketRepository->findByCreatorForViewer($profileUser, $currentUser, $page, $perPage);
        $totalTickets = count($paginator);
        $totalPages = max(1, (int)ceil($totalTickets / $perPage));

        // Récupérer le statut de lecture pour chaque ticket
        $ticketsArray = iterator_to_array($paginator);
        $unreadStatus = $this->ticketReadService->getUnreadStatusForTickets($ticketsArray, $currentUser);

        return $this->render('profile/show.html.twig', [
            'profileUser' => $profileUser,
            'tickets' => $paginator,
            'ticketCount' => $totalTickets,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'unreadStatus' => $unreadStatus,
        ]);
    }

    #[Route('/{id}/edit', name: 'profile_edit', methods: ['GET', 'POST'])]
    public function edit(User $profileUser, Request $request, FileUploadService $fileUploadService): Response
    {
        $currentUser = $this->getUser();

        if ($currentUser->getId() !== $profileUser->getId()) {
            $this->addFlash('error', 'Vous ne pouvez modifier que votre propre profil.');
            return $this->redirectToRoute('profile_show', ['id' => $profileUser->getId()]);
        }

        $form = $this->createForm(ProfileEditType::class, $profileUser);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $profilePictureFile = $form->get('profilePicture')->getData();
            if ($profilePictureFile) {
                try {
                    $filename = $fileUploadService->upload(
                        $profilePictureFile,
                        'profiles',
                        $profileUser->getProfilePicture()
                    );
                    $profileUser->setProfilePicture($filename);
                } catch (\Exception $e) {
                    $this->addFlash('error', 'Erreur lors de l\'upload de la photo de profil.');
                }
            }

            $this->em->flush();
            $this->addFlash('success', 'Votre profil a été mis à jour avec succès.');
            return $this->redirectToRoute('profile_show', ['id' => $profileUser->getId()]);
        }

        return $this->render('profile/edit.html.twig', [
            'profileUser' => $profileUser,
            'form' => $form->createView(),
        ]);
    }
}

