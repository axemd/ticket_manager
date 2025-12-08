<?php

namespace App\Service;

use App\Entity\Ticket;
use App\Entity\TicketHistory;
use Doctrine\ORM\EntityManagerInterface;

class TicketChangeTrackerService
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    /**
     * Capture l'état actuel d'un ticket
     */
    public function captureState(Ticket $ticket): array
    {
        return [
            'title' => $ticket->getTitle(),
            'description' => $ticket->getDescription(),
            'priority' => $ticket->getPriority(),
            'category' => $ticket->getCategory()?->getName(),
            'status' => $ticket->getStatus()?->getName(),
            'tags' => $ticket->getTags()->map(fn($tag) => $tag->getName())->toArray(),
        ];
    }

    /**
     * Détecte les changements entre deux états et crée des entrées d'historique
     */
    public function trackChanges(Ticket $ticket, array $originalState): int
    {
        $changes = $this->detectChanges($ticket, $originalState);

        foreach ($changes as $change) {
            $history = new TicketHistory();
            $history->setTicket($ticket);
            $history->setFieldName($change['field']);
            $history->setOldValue($change['old']);
            $history->setNewValue($change['new']);
            $history->setChangedAt(new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris')));
            $this->em->persist($history);
        }

        return count($changes);
    }

    /**
     * Compare l'état original et le nouvel état
     */
    private function detectChanges(Ticket $ticket, array $originalState): array
    {
        $changes = [];

        if ($originalState['title'] !== $ticket->getTitle()) {
            $changes[] = [
                'field' => 'Titre',
                'old' => $originalState['title'],
                'new' => $ticket->getTitle(),
            ];
        }

        if ($originalState['description'] !== $ticket->getDescription()) {
            $changes[] = [
                'field' => 'Description',
                'old' => $originalState['description'] ?: '(vide)',
                'new' => $ticket->getDescription() ?: '(vide)',
            ];
        }

        if ($originalState['priority'] !== $ticket->getPriority()) {
            $changes[] = [
                'field' => 'Priorité',
                'old' => (string)$originalState['priority'],
                'new' => (string)$ticket->getPriority(),
            ];
        }

        if ($originalState['category'] !== $ticket->getCategory()?->getName()) {
            $changes[] = [
                'field' => 'Catégorie',
                'old' => $originalState['category'] ?: '(aucune)',
                'new' => $ticket->getCategory()?->getName() ?: '(aucune)',
            ];
        }

        if ($originalState['status'] !== $ticket->getStatus()?->getName()) {
            $changes[] = [
                'field' => 'Statut',
                'old' => $originalState['status'] ?: '(aucun)',
                'new' => $ticket->getStatus()?->getName() ?: '(aucun)',
            ];
        }

        // Vérifier les changements de tags
        $currentTags = $ticket->getTags()->map(fn($tag) => $tag->getName())->toArray();
        sort($originalState['tags']);
        sort($currentTags);
        if ($originalState['tags'] !== $currentTags) {
            $changes[] = [
                'field' => 'Étiquettes',
                'old' => empty($originalState['tags']) ? '(aucune)' : implode(', ', $originalState['tags']),
                'new' => empty($currentTags) ? '(aucune)' : implode(', ', $currentTags),
            ];
        }

        return $changes;
    }
}

