<?php
namespace App\Repository;

use App\Entity\Role;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class RoleRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Role::class);
    }

    /**
     * Récupère tous les rôles avec eager loading des catégories
     */
    public function findAllWithCategories(): array
    {
        return $this->createQueryBuilder('r')
            ->leftJoin('r.categories', 'c')->addSelect('c')
            ->orderBy('r.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve un rôle avec toutes ses relations chargées
     */
    public function findOneWithRelations(int $id): ?Role
    {
        return $this->createQueryBuilder('r')
            ->leftJoin('r.categories', 'c')->addSelect('c')
            ->where('r.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Trouve les utilisateurs ayant un rôle spécifique
     */
    public function findUsersWithRole(Role $role): array
    {
        return $this->getEntityManager()
            ->createQueryBuilder()
            ->select('u')
            ->from('App\Entity\User', 'u')
            ->where('u.role = :role')
            ->setParameter('role', $role)
            ->getQuery()
            ->getResult();
    }
}

