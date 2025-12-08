<?php

namespace App\Service;

use App\Entity\User;
use App\Entity\Role;
use App\Exception\ValidationException;
use App\Repository\UserRepository;
use App\Repository\RoleRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class UserService
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly RoleRepository $roles,
        private readonly EntityManagerInterface $em
    ) {
    }

    public function list(): array
    {
        $users = $this->users->findAllWithRole();
        return array_map(fn (User $user) => $this->serializeUser($user), $users);
    }

    public function show(int $id): array
    {
        $user = $this->users->findOneWithRole($id);
        if (!$user) {
            throw new NotFoundHttpException('Utilisateur introuvable');
        }
        return $this->serializeUser($user, true);
    }


    public function update(int $id, array $payload): array
    {
        $user = $this->requireUser($id);

        if (array_key_exists('email', $payload)) {
            $user->setEmail($this->requireNonEmptyString($payload['email'], 'email'));
        }

        if (array_key_exists('firstName', $payload)) {
            $user->setFirstName($this->requireNonEmptyString($payload['firstName'], 'firstName'));
        }

        if (array_key_exists('lastName', $payload)) {
            $user->setLastName($this->requireNonEmptyString($payload['lastName'], 'lastName'));
        }

        if (array_key_exists('password', $payload) && !empty($payload['password'])) {
            $user->setPassword(password_hash($payload['password'], PASSWORD_BCRYPT));
        }

        if (array_key_exists('roleId', $payload)) {
            if ($payload['roleId']) {
                $role = $this->roles->find($payload['roleId']);
                $user->setRole($role);
            } else {
                $user->setRole(null);
            }
        }

        if (array_key_exists('isAdmin', $payload)) {
            if ($payload['isAdmin']) {
                $user->setRoles(['ROLE_ADMIN']);
            } else {
                $user->setRoles([]);
            }
        }

        $this->em->flush();

        return $this->serializeUser($user, true);
    }

    public function delete(int $id): void
    {
        $user = $this->requireUser($id);
        $this->em->remove($user);
        $this->em->flush();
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

    private function requireUser(int $id): User
    {
        $user = $this->users->find($id);
        if (!$user) {
            throw new NotFoundHttpException('Utilisateur introuvable');
        }
        return $user;
    }

    private function requireNonEmptyString(mixed $value, string $field): string
    {
        $string = trim((string) $value);
        if ($string === '') {
            throw new ValidationException(sprintf('Le champ %s est obligatoire', $field), [$field => 'required']);
        }
        return $string;
    }

    private function serializeUser(User $user, bool $includeRole = false): array
    {
        $data = [
            'id' => $user->getId(),
            'email' => $user->getEmail(),
            'firstName' => $user->getFirstName(),
            'lastName' => $user->getLastName(),
            'roles' => $user->getRoles(),
            'profilePicture' => $user->getProfilePicture(),
        ];

        if ($includeRole && $user->getRole()) {
            $data['role'] = [
                'id' => $user->getRole()->getId(),
                'name' => $user->getRole()->getName(),
            ];
        } elseif ($includeRole) {
            $data['role'] = null;
        } else {
            $data['roleName'] = $user->getRole()?->getName();
        }

        return $data;
    }
}

