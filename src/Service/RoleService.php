<?php
namespace App\Service;

use App\Entity\Role;
use App\Entity\Category;
use App\Exception\ValidationException;
use App\Repository\RoleRepository;
use App\Repository\CategoryRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class RoleService
{
    public function __construct(
        private readonly RoleRepository $roles,
        private readonly CategoryRepository $categories,
        private readonly UserRepository $users,
        private readonly EntityManagerInterface $em
    ) {
    }

    public function list(): array
    {
        $roles = $this->roles->findAllWithCategories();
        return array_map(fn (Role $role) => $this->serializeRole($role), $roles);
    }

    public function show(int $id): array
    {
        $role = $this->roles->findOneWithRelations($id);
        if (!$role) {
            throw new NotFoundHttpException('Rôle introuvable');
        }
        return $this->serializeRole($role, true);
    }

    public function create(array $payload): array
    {
        $name = $this->requireNonEmptyString($payload['name'] ?? null, 'name');

        $role = new Role();
        $role->setName($name);
        $role->setDescription($payload['description'] ?? null);

        // Ajouter les catégories si spécifiées
        if (isset($payload['categoryIds']) && is_array($payload['categoryIds'])) {
            foreach ($payload['categoryIds'] as $categoryId) {
                $category = $this->categories->find($categoryId);
                if ($category) {
                    $role->addCategory($category);
                }
            }
        }

        $this->em->persist($role);
        $this->em->flush();

        return $this->serializeRole($role, true);
    }

    public function update(int $id, array $payload): array
    {
        $role = $this->requireRole($id);

        if (array_key_exists('name', $payload)) {
            $role->setName($this->requireNonEmptyString($payload['name'], 'name'));
        }

        if (array_key_exists('description', $payload)) {
            $role->setDescription($payload['description'] ?? null);
        }

        $this->em->flush();

        return $this->serializeRole($role, true);
    }

    public function delete(int $id): void
    {
        $role = $this->requireRole($id);

        // Mettre à NULL le rôle des utilisateurs qui ont ce rôle (optimisé)
        $usersWithThisRole = $this->roles->findUsersWithRole($role);
        foreach ($usersWithThisRole as $user) {
            $user->setRole(null);
        }

        $this->em->remove($role);
        $this->em->flush();
    }

    public function updateCategories(int $roleId, array $categoryIds): array
    {
        $role = $this->requireRole($roleId);

        // Retirer toutes les catégories actuelles
        foreach ($role->getCategories() as $category) {
            $role->removeCategory($category);
        }

        // Ajouter les nouvelles catégories
        foreach ($categoryIds as $categoryId) {
            $category = $this->categories->find((int)$categoryId);
            if ($category) {
                $role->addCategory($category);
            }
        }

        $this->em->flush();

        return $this->serializeRole($role, true);
    }

    public function getAllCategories(): array
    {
        return array_map(
            fn (Category $category) => [
                'id' => $category->getId(),
                'name' => $category->getName(),
                'description' => $category->getDescription(),
            ],
            $this->categories->findAll()
        );
    }

    private function requireRole(int $id): Role
    {
        $role = $this->roles->find($id);
        if (!$role) {
            throw new NotFoundHttpException('Rôle introuvable');
        }
        return $role;
    }

    private function requireCategory(int $id): Category
    {
        $category = $this->categories->find($id);
        if (!$category) {
            throw new NotFoundHttpException('Catégorie introuvable');
        }
        return $category;
    }

    private function requireNonEmptyString(mixed $value, string $field): string
    {
        $string = trim((string) $value);
        if ($string === '') {
            throw new ValidationException(sprintf('Le champ %s est obligatoire', $field), [$field => 'required']);
        }
        return $string;
    }

    private function serializeRole(Role $role, bool $includeCategories = false): array
    {
        $data = [
            'id' => $role->getId(),
            'name' => $role->getName(),
            'description' => $role->getDescription(),
            'categoryCount' => $role->getCategories()->count(),
        ];

        if ($includeCategories) {
            $data['categories'] = array_map(
                fn (Category $category) => [
                    'id' => $category->getId(),
                    'name' => $category->getName(),
                ],
                $role->getCategories()->toArray()
            );
        }

        return $data;
    }
}

