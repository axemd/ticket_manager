<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;

abstract class AbstractPageController extends AbstractController
{
    /**
     * Traite un formulaire de création/modification et retourne les données
     */
    protected function handleFormSubmission(Request $request, array $fields): ?array
    {
        if (!$request->isMethod('POST')) {
            return null;
        }

        $data = [];
        foreach ($fields as $field) {
            $value = $request->request->get($field);
            // Traiter les checkboxes
            if ($value === null && str_starts_with($field, 'is')) {
                $value = false;
            } elseif ($value === 'on') {
                $value = true;
            }
            $data[$field] = $value;
        }

        return $data;
    }

    /**
     * Ajoute un message flash de succès et redirige
     */
    protected function successRedirect(string $message, string $route, array $params = []): \Symfony\Component\HttpFoundation\RedirectResponse
    {
        $this->addFlash('success', $message);
        return $this->redirectToRoute($route, $params);
    }

    /**
     * Ajoute un message flash d'erreur
     */
    protected function flashError(string $message): void
    {
        $this->addFlash('error', $message);
    }
}

