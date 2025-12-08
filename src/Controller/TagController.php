<?php

namespace App\Controller;

use App\Service\TagService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/tags', name: 'tags_')]
#[IsGranted('ROLE_ADMIN')]
class TagController extends AbstractPageController
{
    public function __construct(private readonly TagService $service)
    {
    }

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('tag/index.html.twig', [
            'tags' => $this->service->list()
        ]);
    }

    #[Route('/new', name: 'new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $data = $this->handleFormSubmission($request, ['name', 'color']);

        if ($data) {
            try {
                $this->service->create($data);
                return $this->successRedirect('Étiquette créée avec succès', 'tags_index');
            } catch (\Exception $e) {
                $this->flashError($e->getMessage());
            }
        }

        return $this->render('tag/new.html.twig');
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'])]
    public function edit(int $id, Request $request): Response
    {
        $tag = $this->service->show($id);
        $data = $this->handleFormSubmission($request, ['name', 'color']);

        if ($data) {
            try {
                $this->service->update($id, $data);
                return $this->successRedirect('Étiquette modifiée avec succès', 'tags_index');
            } catch (\Exception $e) {
                $this->flashError($e->getMessage());
            }
        }

        return $this->render('tag/edit.html.twig', ['tag' => $tag]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'])]
    public function delete(int $id): Response
    {
        try {
            $this->service->delete($id);
            return $this->successRedirect('Étiquette supprimée avec succès', 'tags_index');
        } catch (\Exception $e) {
            $this->flashError($e->getMessage());
            return $this->redirectToRoute('tags_index');
        }
    }
}

