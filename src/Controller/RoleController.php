<?php

namespace App\Controller;

use App\Service\RoleService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/roles', name: 'roles_')]
#[IsGranted('ROLE_ADMIN')]
class RoleController extends AbstractPageController
{
    public function __construct(private readonly RoleService $service)
    {
    }

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('role/index.html.twig', [
            'roles' => $this->service->list()
        ]);
    }

    #[Route('/new', name: 'new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $data = $this->handleFormSubmission($request, ['name', 'description']);

        if ($data) {
            try {
                $this->service->create($data);
                return $this->successRedirect('Rôle créé avec succès', 'roles_index');
            } catch (\Exception $e) {
                $this->flashError($e->getMessage());
            }
        }

        return $this->render('role/new.html.twig');
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'])]
    public function edit(int $id, Request $request): Response
    {
        $role = $this->service->show($id);
        $data = $this->handleFormSubmission($request, ['name', 'description']);

        if ($data) {
            try {
                $this->service->update($id, $data);
                return $this->successRedirect('Rôle modifié avec succès', 'roles_index');
            } catch (\Exception $e) {
                $this->flashError($e->getMessage());
            }
        }

        return $this->render('role/edit.html.twig', ['role' => $role]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'])]
    public function delete(int $id): Response
    {
        try {
            $this->service->delete($id);
            return $this->successRedirect('Rôle supprimé avec succès', 'roles_index');
        } catch (\Exception $e) {
            $this->flashError($e->getMessage());
            return $this->redirectToRoute('roles_index');
        }
    }

    #[Route('/{id}/categories', name: 'manage_categories', methods: ['GET', 'POST'])]
    public function manageCategories(int $id, Request $request): Response
    {
        $role = $this->service->show($id);

        if ($request->isMethod('POST')) {
            try {
                $categoryIds = $request->request->all('categories') ?? [];
                $this->service->updateCategories($id, $categoryIds);
                return $this->successRedirect('Catégories mises à jour avec succès', 'roles_index');
            } catch (\Exception $e) {
                $this->flashError($e->getMessage());
            }
        }

        return $this->render('role/manage_categories.html.twig', [
            'role' => $role,
            'allCategories' => $this->service->getAllCategories()
        ]);
    }
}

