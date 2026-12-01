<?php

namespace App\Form;

use App\Validator\PasswordRules;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Security\Core\Validator\Constraints\UserPassword;

class ChangePasswordFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('currentPassword', PasswordType::class, [
                'label' => 'Current password',
                // Proves that the person at the keyboard is the owner of the account.
                'constraints' => [new UserPassword(message: 'This is not your current password.')],
                'attr' => ['autocomplete' => 'current-password'],
            ])
            ->add('newPassword', RepeatedType::class, [
                'type' => PasswordType::class,
                'invalid_message' => 'The two passwords are different.',
                'constraints' => PasswordRules::constraints(),
                'first_options' => [
                    'label' => 'New password',
                    'help' => PasswordRules::HELP,
                    'attr' => [
                        'autocomplete' => 'new-password',
                        'minlength' => PasswordRules::MIN_LENGTH,
                        'data-password-toggle' => true,
                    ],
                ],
                'second_options' => [
                    'label' => 'New password again',
                    'attr' => ['autocomplete' => 'new-password'],
                ],
            ])
        ;
    }
}
