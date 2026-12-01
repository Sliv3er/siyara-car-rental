<?php

namespace App\Tests\Functional;

class AccountTest extends FunctionalTestCase
{
    /** @dataProvider accountPages */
    public function testTheAccountPagesNeedALogin(string $path): void
    {
        $this->client->request('GET', $path);

        self::assertResponseRedirects('/login');
    }

    /** @return iterable<array{string}> */
    public static function accountPages(): iterable
    {
        yield ['/account'];
        yield ['/account/edit'];
        yield ['/account/password'];
    }

    public function testAClientEditsTheirInformation(): void
    {
        $this->client->loginUser($this->createUser('client@example.tn'));

        $this->client->request('GET', '/account/edit');
        $this->client->submitForm('Save changes', [
            'profile_form[firstName]' => 'Yasmine',
            'profile_form[lastName]' => "M'Barek",
            'profile_form[phone]' => '71 234 567',
        ]);

        self::assertResponseRedirects('/account');
        $this->client->followRedirect();
        self::assertSelectorTextContains('h1', "Yasmine M'Barek");

        $user = $this->findUser('client@example.tn');
        self::assertSame('71234567', $user->getPhone());
    }

    public function testAWrongPhoneNumberIsRefused(): void
    {
        $this->client->loginUser($this->createUser('client@example.tn'));

        $this->client->request('GET', '/account/edit');
        $this->client->submitForm('Save changes', ['profile_form[phone]' => 'call me']);

        self::assertResponseStatusCodeSame(422);
        self::assertSame('+21620123456', $this->findUser('client@example.tn')->getPhone());
    }

    /** Data tampering: the e-mail address and the roles are not editable here. */
    public function testEmailAndRolesCannotBeChangedFromTheProfileForm(): void
    {
        $this->client->loginUser($this->createUser('client@example.tn'));

        $crawler = $this->client->request('GET', '/account/edit');
        $token = $crawler->filter('input[name="profile_form[_token]"]')->attr('value');

        $this->client->request('POST', '/account/edit', ['profile_form' => [
            'firstName' => 'Amira',
            'lastName' => 'Ben Salah',
            'phone' => '+21620123456',
            'email' => 'other@example.tn',
            'roles' => ['ROLE_ADMIN'],
            '_token' => $token,
        ]]);

        self::assertResponseStatusCodeSame(422);
        $user = $this->findUser('client@example.tn');
        self::assertNotNull($user);
        self::assertSame(['ROLE_USER'], $user->getRoles());
    }

    public function testTheCurrentPasswordIsNeededToChangeThePassword(): void
    {
        $this->client->loginUser($this->createUser('client@example.tn'));

        $this->client->request('GET', '/account/password');
        $this->client->submitForm('Change password', [
            'change_password_form[currentPassword]' => 'not-my-password-1',
            'change_password_form[newPassword][first]' => 'New-password-77',
            'change_password_form[newPassword][second]' => 'New-password-77',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('main form', 'This is not your current password.');
        self::assertTrue(password_verify(self::PASSWORD, (string) $this->findUser('client@example.tn')->getPassword()));
    }

    public function testAClientChangesTheirPasswordAndStaysLoggedIn(): void
    {
        $this->client->loginUser($this->createUser('client@example.tn'));

        $this->client->request('GET', '/account/password');
        $this->client->submitForm('Change password', [
            'change_password_form[currentPassword]' => self::PASSWORD,
            'change_password_form[newPassword][first]' => 'New-password-77',
            'change_password_form[newPassword][second]' => 'New-password-77',
        ]);

        self::assertResponseRedirects('/account');
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.flash', 'Your password is changed.');
        self::assertTrue(password_verify('New-password-77', (string) $this->findUser('client@example.tn')->getPassword()));
    }
}
