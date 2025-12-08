<?php
namespace App\Repository;

use App\Entity\Ticket;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

class TicketRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Ticket::class);
    }

    private function createBaseQueryBuilder(User $user = null): QueryBuilder
    {
        $qb = $this->createQueryBuilder('t')
            ->leftJoin('t.category', 'c')->addSelect('c')
            ->leftJoin('t.status', 's')->addSelect('s')
            ->leftJoin('t.tags', 'tags')->addSelect('tags')
            ->leftJoin('t.createdBy', 'u')->addSelect('u')
            ->leftJoin('c.roles', 'r')->addSelect('r')
            ->leftJoin('t.comments', 'comments')->addSelect('comments');

        if ($user) {
            $qb->leftJoin('App\Entity\TicketRead', 'tr', 'WITH', 'tr.ticket = t AND tr.user = :currentUser')
                ->setParameter('currentUser', $user);
        }

        return $qb;
    }

    /**
     * Trouve les tickets selon les permissions de l'utilisateur
     */
    public function findByUserWithFilters(User $user, array $filters = [], int $page = 1, int $perPage = 8): Paginator
    {
        $qb = $this->createBaseQueryBuilder($user);

        // Filtrer selon les permissions
        if (!in_array('ROLE_ADMIN', $user->getRoles())) {
            $qb->where('t.createdBy = :user OR r.id = :roleId')
                ->setParameter('user', $user)
                ->setParameter('roleId', $user->getRole()?->getId());
        }

        $this->applyFilters($qb, $filters);

        $qb->setFirstResult(($page - 1) * $perPage)
            ->setMaxResults($perPage)
            ->orderBy('t.createdAt', 'DESC');

        return new Paginator($qb->getQuery());
    }

    /**
     * Trouve les tickets créés par un utilisateur
     */
    public function findByCreatorForViewer(User $creator, User $viewer, int $page = 1, int $perPage = 8): Paginator
    {
        $qb = $this->createBaseQueryBuilder($viewer);

        // Filtrer par créateur
        $qb->where('t.createdBy = :creator')
            ->setParameter('creator', $creator);

        // Filtrer selon les permissions de l'utilisateur
        if (!in_array('ROLE_ADMIN', $viewer->getRoles())) {
            $qb->andWhere('(t.createdBy = :viewer OR r.id = :roleId)')
                ->setParameter('viewer', $viewer)
                ->setParameter('roleId', $viewer->getRole()?->getId());
        }

        $qb->setFirstResult(($page - 1) * $perPage)
            ->setMaxResults($perPage)
            ->orderBy('t.createdAt', 'DESC');

        return new Paginator($qb->getQuery());
    }

    /**
     * Applique les filtres de recherche au QueryBuilder
     */
    private function applyFilters(QueryBuilder $qb, array $filters): void
    {
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            if (is_numeric($search)) {
                $qb->andWhere('t.id = :searchId OR t.title LIKE :search OR t.description LIKE :search')
                    ->setParameter('searchId', (int)$search)
                    ->setParameter('search', '%' . $search . '%');
            } else {
                $qb->andWhere('t.title LIKE :search OR t.description LIKE :search')
                    ->setParameter('search', '%' . $search . '%');
            }
        }

        if (!empty($filters['status'])) {
            $qb->andWhere('s.id = :statusId')
                ->setParameter('statusId', $filters['status']);
        }

        if (!empty($filters['category'])) {
            $qb->andWhere('c.id = :categoryId')
                ->setParameter('categoryId', $filters['category']);
        }

        if (isset($filters['priority']) && $filters['priority'] !== '') {
            $qb->andWhere('t.priority = :priority')
                ->setParameter('priority', $filters['priority']);
        }
    }

    /**
     * Compte le nombre de tickets accessibles par un utilisateur
     */
    public function countByUser(User $user): int
    {
        $qb = $this->createQueryBuilder('t')
            ->select('COUNT(t.id)')
            ->leftJoin('t.category', 'c')
            ->leftJoin('c.roles', 'r');

        if (!in_array('ROLE_ADMIN', $user->getRoles())) {
            $qb->where('t.createdBy = :user OR r.id = :roleId')
                ->setParameter('user', $user)
                ->setParameter('roleId', $user->getRole()?->getId());
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }
}

