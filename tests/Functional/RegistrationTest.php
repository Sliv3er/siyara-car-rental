<?php

namespace App\Tests\Functional;

class RegistrationTest extends FunctionalTestCase
{
    /** @return array<string, mixed> */
    private function validForm(): array
    {
        return [
            'registration_form[firstName]' => 'Amira',
            'registration_form[lastName]' => 'Ben Salah',
            'registration_form[email]' => 'Amira@Example.tn',
            'registration_form[phone]' => '+216 20 123 456',
            'registration_form[plainPassword][first]' => self::PASSWORD,
            'registration_form[plainPassword][second]' => self::PASSWORD,
        ];
    }

    public function testAVisitorCreatesAnAccountAndIsLoggedIn(): void
    {
        $this->client->request('GET', '/register');
        $this->client->submitForm('Create my account', $this->validForm());

        self::assertResponseRedirects('/account');
        $this->client->followRedirect();
        self::assertSelectorTextContains('h1', 'Amira Ben Salah');

        $user = $this->findUser('amira@example.tn');
        self::assertNotNull($user, 'The e-mail address is stored in lower case.');
        self::assertSame('+21620123456', $user->getPhone());
        self::assertSame(['ROLE_USER'], $user->getRoles());
        self::assertNotSame(self::PASSWORD, $user->getPassword(), 'The password is stored hashed.');
        self::assertTrue(password_verify(self::PASSWORD, (string) $user->getPassword()));
    }

    /** @dataProvider weakPasswords */
    public function testAWeakPasswordIsRefused(string $password, string $message): void
    {
        $this->client->request('GET', '/register');
        $this->client->submitForm('Create my account', [
            'registration_form[plainPassword][first]' => $password,
            'registration_form[plainPassword][second]' => $password,
        ] + $this->validForm());

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('main form', $message);
        self::assertNull($this->findUser('amira@example.tn'));
    }

    /** @return iterable<string, array{string, string}> */
    public static function weakPasswords(): iterable
    {
        yield 'too short' => ['abc12', 'at least 8 characters'];
        yield 'no digit' => ['abcdefghij', 'at least one digit'];
        yield 'no letter' => ['1234567890', 'at least one letter'];
    }

    public function testTheTwoPasswordsMustBeTheSame(): void
    {
        $this->client->request('GET', '/register');
        $this->client->submitForm('Create my account', [
            'registration_form[plainPassword][second]' => self::PASSWORD.'x',
        ] + $this->validForm());

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('main form', 'The two passwords are different.');
    }

    public function testAnEmailCanBeUsedOnlyOnce(): void
    {
        $this->createUser('amira@example.tn');

        $this->client->request('GET', '/register');
        $this->client->submitForm('Create my account', $this->validForm());

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('main form', 'An account already uses this e-mail address.');
    }

    /** XSS: a script in a field is refused, and shown back as text, not as HTML. */
    public function testAScriptInTheNameIsRefusedAndEscaped(): void
    {
        $this->client->request('GET', '/register');
        $this->client->submitForm('Create my account', [
            'registration_form[firstName]' => '<script>alert(1)</script>',
        ] + $this->validForm());

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('main form', 'Use letters, spaces, hyphens and apostrophes only.');

        $html = (string) $this->client->getResponse()->getContent();
        self::assertStringNotContainsString('<script>alert(1)</script>', $html);
        self::assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
    }

    /** CSRF: the form is refused without its token. */
    public function testTheFormIsRefusedWithoutACsrfToken(): void
    {
        $this->client->request('POST', '/register', ['registration_form' => [
            'firstName' => 'Amira',
            'lastName' => 'Ben Salah',
            'email' => 'amira@example.tn',
            'phone' => '+21620123456',
            'plainPassword' => ['first' => self::PASSWORD, 'second' => self::PASSWORD],
        ]]);

        self::assertResponseStatusCodeSame(422);
        self::assertNull($this->findUser('amira@example.tn'));
    }

    /** Data tampering: a role added to the request by hand is not accepted. */
    public function testARoleCannotBeSentWithTheForm(): void
    {
        $crawler = $this->client->request('GET', '/register');
        $token = $crawler->filter('input[name="registration_form[_token]"]')->attr('value');

        $this->client->request('POST', '/register', ['registration_form' => [
            'firstName' => 'Amira',
            'lastName' => 'Ben Salah',
            'email' => 'amira@example.tn',
            'phone' => '+21620123456',
            'plainPassword' => ['first' => self::PASSWORD, 'second' => self::PASSWORD],
            'roles' => ['ROLE_ADMIN'],
            'isActive' => '1',
            '_token' => $token,
        ]]);

        self::assertResponseStatusCodeSame(422);
        self::assertNull($this->findUser('amira@example.tn'));
    }

    public function testALoggedInClientIsSentToTheAccount(): void
    {
        $this->client->loginUser($this->createUser());
        $this->client->request('GET', '/register');

        self::assertResponseRedirects('/account');
    }
}
