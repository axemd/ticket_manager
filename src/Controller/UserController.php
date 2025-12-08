<?php

namespace App\Controller;

use App\Service\UserService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/users', name: 'users_')]
#[IsGranted('ROLE_ADMIN')]
class UserController extends AbstractPageController
{
    public function __construct(private readonly UserService $service)
    {
    }

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('user/index.html.twig', [
            'users' => $this->service->list()
        ]);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'])]
    public function edit(int $id, Request $request): Response
    {
        $user = $this->service->show($id);
        $data = $this->handleFormSubmission($request, ['email', 'firstName', 'lastName', 'password', 'roleId', 'isAdmin']);

        if ($data) {
            try {
                $this->service->update($id, $data);
                return $this->successRedirect('Utilisateur modifié avec succès', 'users_index');
            } catch (\Exception $e) {
                $this->flashError($e->getMessage());
            }
        }

        return $this->render('user/edit.html.twig', [
            'user' => $user,
            'roles' => $this->service->getAllRoles()
        ]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'])]
    public function delete(int $id): Response
    {
        try {
            $this->service->delete($id);
            return $this->successRedirect('Utilisateur supprimé avec succès', 'users_index');
        } catch (\Exception $e) {
            $this->flashError($e->getMessage());
            return $this->redirectToRoute('users_index');
        }
    }
}

