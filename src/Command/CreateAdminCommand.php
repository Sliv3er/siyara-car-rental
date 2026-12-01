<?php

namespace App\Command;

use App\Entity\User;
use App\Validator\PasswordRules;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Administrators are never created from the website. This command is run on
 * the server by someone who already has access to it:
 *
 *   php bin/console app:create-admin
 */
#[AsCommand(name: 'app:create-admin', description: 'Creates an administrator account')]
class CreateAdminCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly ValidatorInterface $validator,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('New administrator');

        $user = (new User())
            ->setEmail((string) $io->ask('E-mail address'))
            ->setFirstName((string) $io->ask('First name'))
            ->setLastName((string) $io->ask('Last name'))
            ->setPhone((string) $io->ask('Phone'))
            ->setRoles(['ROLE_ADMIN']);

        // The password is typed hidden and is never passed as an argument,
        // so it does not stay in the history of the terminal. On a host
        // without an interactive terminal, set the ADMIN_PASSWORD variable.
        $password = getenv('ADMIN_PASSWORD')
            ?: (string) $io->askHidden('Password ('.PasswordRules::HELP.')');

        // Same rules as the registration form of the website.
        $violations = $this->validator->validate($user);
        $violations->addAll($this->validator->validate($password, PasswordRules::constraints()));

        if (\count($violations) > 0) {
            foreach ($violations as $violation) {
                $field = $violation->getPropertyPath() ?: 'password';
                $io->error($field.': '.$violation->getMessage());
            }

            return Command::FAILURE;
        }

        $user->setPassword($this->passwordHasher->hashPassword($user, $password));
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $io->success('Administrator created: '.$user->getEmail());

        return Command::SUCCESS;
    }
}
