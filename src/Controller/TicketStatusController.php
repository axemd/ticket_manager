<?php

namespace App\Controller;

use App\Service\TicketStatusService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/statuses', name: 'statuses_')]
#[IsGranted('ROLE_ADMIN')]
class TicketStatusController extends AbstractPageController
{
    public function __construct(private readonly TicketStatusService $service)
    {
    }

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('status/index.html.twig', [
            'statuses' => $this->service->list()
        ]);
    }

    #[Route('/new', name: 'new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $data = $this->handleFormSubmission($request, ['name']);

        if ($data) {
            try {
                $this->service->create($data);
                return $this->successRedirect('Statut créé avec succès', 'statuses_index');
            } catch (\Exception $e) {
                $this->flashError($e->getMessage());
            }
        }

        return $this->render('status/new.html.twig');
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'])]
    public function edit(int $id, Request $request): Response
    {
        $status = $this->service->show($id);
        $data = $this->handleFormSubmission($request, ['name']);

        if ($data) {
            try {
                $this->service->update($id, $data);
                return $this->successRedirect('Statut modifié avec succès', 'statuses_index');
            } catch (\Exception $e) {
                $this->flashError($e->getMessage());
            }
        }

        return $this->render('status/edit.html.twig', ['status' => $status]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'])]
    public function delete(int $id): Response
    {
        try {
            $this->service->delete($id);
            return $this->successRedirect('Statut supprimé avec succès', 'statuses_index');
        } catch (\Exception $e) {
            $this->flashError($e->getMessage());
            return $this->redirectToRoute('statuses_index');
        }
    }
}

