<?php

namespace App\Repository;

use App\Entity\Tag;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class TagRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Tag::class);
    }

    /**
     * Récupère tous les tags et nombre de tickets avec ce tag
     */
    public function findAllWithTicketCount(): array
    {
        return $this->createQueryBuilder('t')
            ->leftJoin('t.tickets', 'tickets')
            ->addSelect('COUNT(tickets.id) as HIDDEN ticketCount')
            ->groupBy('t.id')
            ->orderBy('t.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve un tag avec ses tickets
     */
    public function findOneWithTickets(int $id): ?Tag
    {
        return $this->createQueryBuilder('t')
            ->leftJoin('t.tickets', 'tickets')->addSelect('tickets')
            ->where('t.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }
}

