<?php

namespace App\Service;

use App\Entity\Ticket;
use App\Entity\TicketRead;
use App\Entity\User;
use App\Repository\TicketReadRepository;
use Doctrine\ORM\EntityManagerInterface;

class TicketReadService
{
    public function __construct(
        private readonly TicketReadRepository $ticketReadRepository,
        private readonly EntityManagerInterface $em
    ) {
    }

    /**
     * Marque un ticket comme lu par un utilisateur
     */
    public function markAsRead(Ticket $ticket, User $user): void
    {
        $ticketRead = $this->ticketReadRepository->findOneBy([
            'ticket' => $ticket,
            'user' => $user
        ]);

        if (!$ticketRead) {
            $ticketRead = new TicketRead();
            $ticketRead->setTicket($ticket);
            $ticketRead->setUser($user);
            $this->em->persist($ticketRead);
        }

        $ticketRead->setReadAt(new \DateTime('now', new \DateTimeZone('Europe/Paris')));
        $this->em->flush();
    }

    /**
     * Vérifie si un ticket est non lu pour un utilisateur
     */
    public function isUnread(Ticket $ticket, User $user): bool
    {
        $ticketRead = $this->ticketReadRepository->findOneBy([
            'ticket' => $ticket,
            'user' => $user
        ]);

        // Pas d'entrée = non lu
        if (!$ticketRead) {
            return true;
        }

        // Comparer la date de lecture avec la dernière interaction
        $lastInteraction = $ticket->getLastInteractionDate();
        if (!$lastInteraction) {
            return false;
        }

        return $lastInteraction > $ticketRead->getReadAt();
    }

    /**
     * Retourne un tableau [ticketId => isUnread] pour optimisation
     */
    public function getUnreadStatusForTickets(array $tickets, User $user): array
    {
        // Filtrer les valeurs nulles
        $tickets = array_filter($tickets, fn($t) => $t !== null);

        if (empty($tickets)) {
            return [];
        }

        $ticketIds = array_map(fn($t) => $t->getId(), $tickets);

        $reads = $this->ticketReadRepository->createQueryBuilder('tr')
            ->where('tr.user = :user')
            ->andWhere('tr.ticket IN (:tickets)')
            ->setParameter('user', $user)
            ->setParameter('tickets', $ticketIds)
            ->getQuery()
            ->getResult();

        $readMap = [];
        foreach ($reads as $read) {
            $readMap[$read->getTicket()->getId()] = $read->getReadAt();
        }

        $result = [];
        foreach ($tickets as $ticket) {
            $ticketId = $ticket->getId();
            if (!isset($readMap[$ticketId])) {
                $result[$ticketId] = true; // Non lu
            } else {
                $lastInteraction = $ticket->getLastInteractionDate();
                $result[$ticketId] = $lastInteraction && $lastInteraction > $readMap[$ticketId];
            }
        }

        return $result;
    }
}

