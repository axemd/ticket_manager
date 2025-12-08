<?php

namespace App\Service;

use App\Entity\Ticket;
use App\Entity\User;

/**
 * Service qui gère les permissions des utilisateurs
 * Utilisé pour la sécurité et non les filtres de l'affichage (qui eux sont fait avec Doctrine)
 */
class TicketPermissionService
{
    public function canViewTicket(Ticket $ticket, User $user): bool
    {
        // Admin voit tout
        if (in_array('ROLE_ADMIN', $user->getRoles())) {
            return true;
        }

        // Créateur du ticket
        if ($ticket->getCreatedBy() && $ticket->getCreatedBy()->getId() === $user->getId()) {
            return true;
        }

        // Utilisateur avec le rôle de la catégorie
        $category = $ticket->getCategory();
        $userRole = $user->getRole();

        if ($category && $userRole) {
            foreach ($category->getRoles() as $categoryRole) {
                if ($categoryRole->getId() === $userRole->getId()) {
                    return true;
                }
            }
        }

        return false;
    }
}

