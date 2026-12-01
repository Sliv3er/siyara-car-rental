<?php

namespace App\Form;

use App\Entity\User;
use App\Validator\PasswordRules;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Only the fields listed here can be filled from the request. The roles and
 * the active flag are not in the form, so a visitor cannot set them.
 */
class RegistrationFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('firstName', TextType::class, [
                'label' => 'First name',
                'attr' => ['autocomplete' => 'given-name', 'maxlength' => 60],
            ])
            ->add('lastName', TextType::class, [
                'label' => 'Last name',
                'attr' => ['autocomplete' => 'family-name', 'maxlength' => 60],
            ])
            ->add('email', EmailType::class, [
                'label' => 'E-mail address',
                'help' => 'You log in with this address.',
                'attr' => ['autocomplete' => 'email', 'maxlength' => 180],
            ])
            ->add('phone', TelType::class, [
                'label' => 'Phone',
                'help' => 'The agency calls this number about your bookings.',
                'attr' => ['autocomplete' => 'tel', 'maxlength' => 20, 'placeholder' => '+216 20 123 456'],
            ])
            ->add('plainPassword', RepeatedType::class, [
                'type' => PasswordType::class,
                // Not a field of the entity: the controller hashes it first.
                'mapped' => false,
                'invalid_message' => 'The two passwords are different.',
                'constraints' => PasswordRules::constraints(),
                'first_options' => [
                    'label' => 'Password',
                    'help' => PasswordRules::HELP,
                    'attr' => [
                        'autocomplete' => 'new-password',
                        'minlength' => PasswordRules::MIN_LENGTH,
                        'data-password-toggle' => true,
                    ],
                ],
                'second_options' => [
                    'label' => 'Password again',
                    'attr' => ['autocomplete' => 'new-password'],
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
        ]);
    }
}
