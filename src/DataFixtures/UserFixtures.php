<?php

namespace App\DataFixtures;

use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Comptes de test : un administrateur (peut distribuer des infractions) et un utilisateur simple.
 */
class UserFixtures extends Fixture
{
    // Le hasheur est injecté par Symfony (injection de dépendances)
    public function __construct(private UserPasswordHasherInterface $passwordHasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $accounts = [
            ['admin@f1.test', 'admin123', ['ROLE_ADMIN']],
            ['user@f1.test', 'user123', []],
        ];

        foreach ($accounts as [$email, $plainPassword, $roles]) {
            $user = new User();
            $user->setEmail($email);
            $user->setRoles($roles);
            // On ne stocke jamais un mot de passe en clair : on enregistre son hash
            $user->setPassword($this->passwordHasher->hashPassword($user, $plainPassword));
            $manager->persist($user);
        }

        $manager->flush();
    }
}
