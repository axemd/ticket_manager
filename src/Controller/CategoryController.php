<?php

namespace App\Controller;

use App\Service\CategoryService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/categories', name: 'categories_')]
#[IsGranted('ROLE_ADMIN')]
class CategoryController extends AbstractPageController
{
    public function __construct(private readonly CategoryService $service)
    {
    }

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('category/index.html.twig', [
            'categories' => $this->service->list()
        ]);
    }

    #[Route('/new', name: 'new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $data = $this->handleFormSubmission($request, ['name', 'description']);

        if ($data) {
            try {
                $this->service->create($data);
                return $this->successRedirect('Catégorie créée avec succès', 'categories_index');
            } catch (\Exception $e) {
                $this->flashError($e->getMessage());
            }
        }

        return $this->render('category/new.html.twig');
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'])]
    public function edit(int $id, Request $request): Response
    {
        $category = $this->service->show($id);
        $data = $this->handleFormSubmission($request, ['name', 'description']);

        if ($data) {
            try {
                $this->service->update($id, $data);
                return $this->successRedirect('Catégorie modifiée avec succès', 'categories_index');
            } catch (\Exception $e) {
                $this->flashError($e->getMessage());
            }
        }

        return $this->render('category/edit.html.twig', ['category' => $category]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'])]
    public function delete(int $id): Response
    {
        try {
            $this->service->delete($id);
            return $this->successRedirect('Catégorie supprimée avec succès', 'categories_index');
        } catch (\Exception $e) {
            $this->flashError($e->getMessage());
            return $this->redirectToRoute('categories_index');
        }
    }

    #[Route('/{id}/roles', name: 'manage_roles', methods: ['GET', 'POST'])]
    public function manageRoles(int $id, Request $request): Response
    {
        $category = $this->service->show($id);

        if ($request->isMethod('POST')) {
            try {
                $roleIds = $request->request->all('roles') ?? [];
                $this->service->updateRoles($id, $roleIds);
                return $this->successRedirect('Rôles mis à jour avec succès', 'categories_index');
            } catch (\Exception $e) {
                $this->flashError($e->getMessage());
            }
        }

        return $this->render('category/manage_roles.html.twig', [
            'category' => $category,
            'allRoles' => $this->service->getAllRoles()
        ]);
    }
}

