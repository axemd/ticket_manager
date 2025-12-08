<?php
namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class UserRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    /**
     * Récupère tous les utilisateurs avec leur rôle
     */
    public function findAllWithRole(): array
    {
        return $this->createQueryBuilder('u')
            ->leftJoin('u.role', 'r')->addSelect('r')
            ->orderBy('u.lastName', 'ASC')
            ->addOrderBy('u.firstName', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve un utilisateur avec son rôle
     */
    public function findOneWithRole(int $id): ?User
    {
        return $this->createQueryBuilder('u')
            ->leftJoin('u.role', 'r')->addSelect('r')
            ->where('u.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }
}

