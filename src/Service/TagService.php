<?php

namespace App\Service;

use App\Entity\Tag;
use App\Exception\ValidationException;
use App\Repository\TagRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class TagService
{
    public function __construct(
        private readonly TagRepository $tags,
        private readonly EntityManagerInterface $em
    ) {
    }

    public function list(): array
    {
        $tags = $this->tags->findAllWithTicketCount();
        return array_map(fn (Tag $tag) => $this->serializeTag($tag), $tags);
    }

    public function show(int $id): array
    {
        $tag = $this->tags->findOneWithTickets($id);
        if (!$tag) {
            throw new NotFoundHttpException('Étiquette introuvable');
        }
        return $this->serializeTag($tag);
    }

    public function create(array $payload): array
    {
        $name = $this->requireNonEmptyString($payload['name'] ?? null, 'name');
        $tag = new Tag();
        $tag->setName($name);
        $tag->setColor($payload['color'] ?? null);

        $this->em->persist($tag);
        $this->em->flush();

        return $this->serializeTag($tag);
    }

    public function update(int $id, array $payload): array
    {
        $tag = $this->requireTag($id);
        if (array_key_exists('name', $payload)) {
            $tag->setName($this->requireNonEmptyString($payload['name'], 'name'));
        }
        if (array_key_exists('color', $payload)) {
            $tag->setColor($payload['color'] ?? null);
        }
        $this->em->flush();
        return $this->serializeTag($tag);
    }

    public function delete(int $id): void
    {
        $tag = $this->requireTag($id);

        // Retirer l'étiquette de tous les tickets associés
        foreach ($tag->getTickets() as $ticket) {
            $ticket->removeTag($tag);
        }

        $this->em->remove($tag);
        $this->em->flush();
    }

    private function requireTag(int $id): Tag
    {
        $tag = $this->tags->find($id);
        if (!$tag) {
            throw new NotFoundHttpException('Étiquette introuvable');
        }
        return $tag;
    }

    private function requireNonEmptyString(mixed $value, string $field): string
    {
        $string = trim((string) $value);
        if ($string === '') {
            throw new ValidationException(sprintf('Le champ %s est obligatoire', $field), [$field => 'required']);
        }
        return $string;
    }

    private function serializeTag(Tag $tag): array
    {
        return [
            'id' => $tag->getId(),
            'name' => $tag->getName(),
            'color' => $tag->getColor(),
            'ticketCount' => $tag->getTickets()->count(),
        ];
    }
}

