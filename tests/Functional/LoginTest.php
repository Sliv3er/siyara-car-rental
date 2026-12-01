<?php

namespace App\Tests\Functional;

class LoginTest extends FunctionalTestCase
{
    public function testAClientLogsInAndLogsOut(): void
    {
        $this->createUser('client@example.tn');

        $this->submitLogin('client@example.tn', self::PASSWORD);
        self::assertResponseRedirects('/account');

        $crawler = $this->client->followRedirect();
        self::assertSelectorTextContains('h1', 'Amira Ben Salah');

        $this->client->submit($crawler->selectButton('Log out')->form());
        self::assertResponseRedirects('/');

        $this->client->request('GET', '/account');
        self::assertResponseRedirects('/login');
    }

    public function testAfterLoginTheClientReturnsToThePageAskedFor(): void
    {
        $this->createUser('client@example.tn');

        $this->client->request('GET', '/account/edit');
        self::assertResponseRedirects('/login');

        $this->client->followRedirect();
        $this->client->submitForm('Log in', ['_username' => 'client@example.tn', '_password' => self::PASSWORD]);

        self::assertResponseRedirects('/account/edit');
    }

    /** The answer must not tell whether an e-mail address has an account. */
    public function testAWrongPasswordAndAnUnknownEmailGiveTheSameMessage(): void
    {
        $this->createUser('client@example.tn');

        $this->submitLogin('client@example.tn', 'wrong-password-1');
        $this->client->followRedirect();
        $wrongPassword = $this->client->getCrawler()->filter('.flash--error')->text();

        $this->submitLogin('nobody@example.tn', 'wrong-password-1');
        $this->client->followRedirect();
        $unknownEmail = $this->client->getCrawler()->filter('.flash--error')->text();

        self::assertSame('Invalid credentials.', $wrongPassword);
        self::assertSame($wrongPassword, $unknownEmail);
    }

    /** CSRF: a login request without the token of the form is refused. */
    public function testLoginIsRefusedWithoutACsrfToken(): void
    {
        $this->createUser('client@example.tn');

        $this->client->request('POST', '/login', ['_username' => 'client@example.tn', '_password' => self::PASSWORD]);
        $this->client->followRedirect();

        self::assertSelectorTextContains('.flash--error', 'Invalid CSRF token.');
        $this->client->request('GET', '/account');
        self::assertResponseRedirects('/login');
    }

    /** Brute force: after 5 wrong attempts even the good password is refused. */
    public function testLoginIsBlockedAfterFiveWrongAttempts(): void
    {
        $this->createUser('client@example.tn');

        for ($i = 1; $i <= 5; ++$i) {
            $this->submitLogin('client@example.tn', 'wrong-password-'.$i);
        }

        $this->submitLogin('client@example.tn', self::PASSWORD);
        $this->client->followRedirect();

        self::assertSelectorTextContains('.flash--error', 'Too many failed login attempts');
        $this->client->request('GET', '/account');
        self::assertResponseRedirects('/login');
    }

    public function testADisabledAccountCannotLogIn(): void
    {
        $this->createUser('client@example.tn', active: false);

        $this->submitLogin('client@example.tn', self::PASSWORD);
        $this->client->followRedirect();

        self::assertSelectorTextContains('.flash--error', 'This account is disabled.');
    }

    /** A client who is disabled while logged in loses the session at once. */
    public function testASessionEndsWhenTheAccountIsDisabled(): void
    {
        $user = $this->createUser('client@example.tn');
        $this->client->loginUser($user);

        $this->client->request('GET', '/account');
        self::assertResponseIsSuccessful();

        $this->findUser('client@example.tn')->setIsActive(false);
        $this->entityManager()->flush();

        $this->client->request('GET', '/account');
        self::assertResponseRedirects('/login');
    }

    /** CSRF: another site cannot log a client out with a link or a hidden form. */
    public function testLogoutNeedsAPostRequestWithItsToken(): void
    {
        $this->client->loginUser($this->createUser());

        $this->client->request('GET', '/logout');
        self::assertResponseStatusCodeSame(405);

        $this->client->request('POST', '/logout');
        self::assertResponseStatusCodeSame(403);

        $this->client->request('GET', '/account');
        self::assertResponseIsSuccessful();
    }
}
