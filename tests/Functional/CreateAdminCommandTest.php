<?php

namespace App\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

class CreateAdminCommandTest extends FunctionalTestCase
{
    protected function tearDown(): void
    {
        putenv('ADMIN_PASSWORD');

        parent::tearDown();
    }

    /**
     * The password comes from the ADMIN_PASSWORD variable: a hidden prompt
     * reads the real keyboard and cannot be filled by a test.
     */
    private function runCommand(string $password): CommandTester
    {
        putenv('ADMIN_PASSWORD='.$password);

        $application = new Application(static::$kernel);
        $tester = new CommandTester($application->find('app:create-admin'));
        $tester->setInputs(['admin@example.tn', 'Sami', 'Trabelsi', '+21671234567']);
        $tester->execute([]);

        return $tester;
    }

    public function testItCreatesAnAdministrator(): void
    {
        $tester = $this->runCommand(self::PASSWORD);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getDisplay());

        $admin = $this->findUser('admin@example.tn');
        self::assertNotNull($admin);
        self::assertContains('ROLE_ADMIN', $admin->getRoles());
        self::assertTrue(password_verify(self::PASSWORD, (string) $admin->getPassword()));
        self::assertStringNotContainsString(self::PASSWORD, $tester->getDisplay());
    }

    public function testItRefusesAWeakPassword(): void
    {
        $tester = $this->runCommand('short');

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertStringContainsString('at least 8 characters', $tester->getDisplay());
        self::assertNull($this->findUser('admin@example.tn'));
    }
}
