<?php
namespace App\Repository;

use App\Entity\Category;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class CategoryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Category::class);
    }

    /**
     * Récupère toutes les catégories avec les rôles
     */
    public function findAllWithRolesAndCounts(): array
    {
        return $this->createQueryBuilder('c')
            ->leftJoin('c.roles', 'r')->addSelect('r')
            ->leftJoin('c.tickets', 't')->addSelect('COUNT(t.id) as HIDDEN ticketCount')
            ->groupBy('c.id')
            ->orderBy('c.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve une catégorie avec ses relations
     */
    public function findOneWithRelations(int $id): ?Category
    {
        return $this->createQueryBuilder('c')
            ->leftJoin('c.roles', 'r')->addSelect('r')
            ->leftJoin('c.tickets', 't')->addSelect('t')
            ->where('c.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }
}

