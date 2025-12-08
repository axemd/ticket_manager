<?php
namespace App\Service;

use App\Entity\Category;
use App\Entity\Role;
use App\Exception\ValidationException;
use App\Repository\CategoryRepository;
use App\Repository\RoleRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class CategoryService
{
    public function __construct(
        private readonly CategoryRepository $categories,
        private readonly RoleRepository $roles,
        private readonly EntityManagerInterface $em
    ) {
    }

    public function list(): array
    {
        $categories = $this->categories->findAllWithRolesAndCounts();
        return array_map(fn (Category $category) => $this->serializeCategory($category), $categories);
    }

    public function show(int $id): array
    {
        $category = $this->categories->findOneWithRelations($id);
        if (!$category) {
            throw new NotFoundHttpException('Catégorie introuvable');
        }
        return $this->serializeCategory($category, true);
    }

    public function create(array $payload): array
    {
        $name = $this->requireNonEmptyString($payload['name'] ?? null, 'name');

        $category = new Category();
        $category->setName($name);
        $category->setDescription($payload['description'] ?? null);

        $this->em->persist($category);
        $this->em->flush();

        return $this->serializeCategory($category);
    }

    public function update(int $id, array $payload): array
    {
        $category = $this->requireCategory($id);

        if (array_key_exists('name', $payload)) {
            $category->setName($this->requireNonEmptyString($payload['name'], 'name'));
        }

        if (array_key_exists('description', $payload)) {
            $category->setDescription($payload['description'] ?? null);
        }

        $this->em->flush();

        return $this->serializeCategory($category);
    }

    public function delete(int $id): void
    {
        $category = $this->requireCategory($id);
        if ($category->getTickets()->count() > 0) {
            throw new ValidationException('Impossible de supprimer une catégorie utilisée', ['id' => $id]);
        }
        $this->em->remove($category);
        $this->em->flush();
    }

    public function updateRoles(int $categoryId, array $roleIds): array
    {
        $category = $this->requireCategory($categoryId);

        // Retirer tous les rôles actuels
        foreach ($category->getRoles() as $role) {
            $role->removeCategory($category);
        }

        // Ajouter les nouveaux rôles
        foreach ($roleIds as $roleId) {
            $role = $this->roles->find((int)$roleId);
            if ($role) {
                $role->addCategory($category);
            }
        }

        $this->em->flush();

        return $this->serializeCategory($category, true);
    }

    public function getAllRoles(): array
    {
        return array_map(
            fn (Role $role) => [
                'id' => $role->getId(),
                'name' => $role->getName(),
                'description' => $role->getDescription(),
            ],
            $this->roles->findAll()
        );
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

    private function serializeCategory(Category $category, bool $includeRoles = false): array
    {
        $data = [
            'id' => $category->getId(),
            'name' => $category->getName(),
            'description' => $category->getDescription(),
            'ticketCount' => $category->getTickets()->count(),
            'roleCount' => $category->getRoles()->count(),
        ];

        if ($includeRoles) {
            $data['roles'] = array_map(
                fn (Role $role) => [
                    'id' => $role->getId(),
                    'name' => $role->getName(),
                ],
                $category->getRoles()->toArray()
            );
        }

        return $data;
    }
}

