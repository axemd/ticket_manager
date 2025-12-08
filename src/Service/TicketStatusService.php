<?php
namespace App\Service;

use App\Entity\TicketStatus;
use App\Exception\ValidationException;
use App\Repository\TicketStatusRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class TicketStatusService
{
    public function __construct(
        private readonly TicketStatusRepository $statuses,
        private readonly EntityManagerInterface $em
    ) {
    }

    public function list(): array
    {
        return array_map(fn (TicketStatus $status) => $this->serializeStatus($status), $this->statuses->findAll());
    }

    public function show(int $id): array
    {
        return $this->serializeStatus($this->requireStatus($id));
    }

    public function create(array $payload): array
    {
        $name = $this->requireNonEmptyString($payload['name'] ?? null, 'name');
        $status = new TicketStatus();
        $status->setName($name);

        $this->em->persist($status);
        $this->em->flush();

        return $this->serializeStatus($status);
    }

    public function update(int $id, array $payload): array
    {
        $status = $this->requireStatus($id);
        if (array_key_exists('name', $payload)) {
            $status->setName($this->requireNonEmptyString($payload['name'], 'name'));
        }
        $this->em->flush();
        return $this->serializeStatus($status);
    }

    public function delete(int $id): void
    {
        $status = $this->requireStatus($id);
        if ($status->getTickets()->count() > 0) {
            throw new ValidationException('Impossible de supprimer un statut utilisé', ['id' => $id]);
        }
        $this->em->remove($status);
        $this->em->flush();
    }

    private function requireStatus(int $id): TicketStatus
    {
        $status = $this->statuses->find($id);
        if (!$status) {
            throw new NotFoundHttpException('Statut introuvable');
        }
        return $status;
    }

    private function requireNonEmptyString(mixed $value, string $field): string
    {
        $string = trim((string) $value);
        if ($string === '') {
            throw new ValidationException(sprintf('Le champ %s est obligatoire', $field), [$field => 'required']);
        }
        return $string;
    }

    private function serializeStatus(TicketStatus $status): array
    {
        return [
            'id' => $status->getId(),
            'name' => $status->getName(),
            'ticketCount' => $status->getTickets()->count(),
        ];
    }
}

