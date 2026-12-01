<?php

namespace App\Tests\Functional;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Base of the functional tests: a browser, an empty user table and a helper
 * that creates accounts. The tests run on the database "siyara_test".
 */
abstract class FunctionalTestCase extends WebTestCase
{
    protected const PASSWORD = 'Correct-horse-42';

    protected KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();

        $this->entityManager()->createQuery('DELETE FROM '.User::class)->execute();
        // Forget the failed logins counted by the previous tests.
        static::getContainer()->get('cache.rate_limiter')->clear();
    }

    protected function entityManager(): EntityManagerInterface
    {
        return static::getContainer()->get(EntityManagerInterface::class);
    }

    /** @param list<string> $roles */
    protected function createUser(string $email = 'client@example.tn', array $roles = [], bool $active = true): User
    {
        $user = (new User())
            ->setEmail($email)
            ->setFirstName('Amira')
            ->setLastName('Ben Salah')
            ->setPhone('+21620123456')
            ->setRoles($roles)
            ->setIsActive($active);

        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $user->setPassword($hasher->hashPassword($user, self::PASSWORD));

        $this->entityManager()->persist($user);
        $this->entityManager()->flush();

        return $user;
    }

    protected function findUser(string $email): ?User
    {
        $this->entityManager()->clear();

        return $this->entityManager()->getRepository(User::class)->findOneBy(['email' => $email]);
    }

    protected function submitLogin(string $email, string $password): void
    {
        $this->client->request('GET', '/login');
        $this->client->submitForm('Log in', ['_username' => $email, '_password' => $password]);
    }
}
