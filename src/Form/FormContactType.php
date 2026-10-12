<?php
declare(strict_types=1);

namespace App\Form;

use App\Entity\FormContactEntity;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class FormContactType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label'          => 'Name',
                'required'       => true,
                'empty_data'     => '',
                'error_bubbling' => false,
                'attr'           => [
                    'autocomplete' => 'name',
                    'maxlength'    => 120,
                    'class'        => 'form-control',
                ],
                'label_attr' => ['class' => 'form-label'],
            ])
            ->add('email', EmailType::class, [
                'label'          => 'E‑Mail',
                'required'       => true,
                'empty_data'     => '',
                'property_path'  => 'emailAddress',
                'error_bubbling' => false,
                'attr'           => [
                    'autocomplete' => 'email',
                    'maxlength'    => 200,
                    'class'        => 'form-control',
                ],
                'label_attr' => ['class' => 'form-label'],
            ])
            ->add('phone', TextType::class, [
                'label'          => 'Telefon (optional)',
                'required'       => false,
                'empty_data'     => '',
                'error_bubbling' => false,
                'attr'           => [
                    'autocomplete' => 'tel',
                    'maxlength'    => 40,
                    'class'        => 'form-control',
                ],
                'label_attr' => ['class' => 'form-label'],
            ])
            ->add('message', TextareaType::class, [
                'label'          => 'Nachricht',
                'required'       => true,
                'empty_data'     => '',
                'error_bubbling' => false,
                'attr'           => [
                    'rows'        => 6,
                    'minlength'   => 10,
                    'maxlength'   => 5000,
                    'placeholder' => '',
                    'class'       => 'form-control',
                ],
                'label_attr' => ['class' => 'form-label'],
            ])
          // consent must be true
            ->add('consent', CheckboxType::class, [
                'label'          => 'Ich willige in die Verarbeitung meiner Angaben zum Zweck der Kontaktaufnahme ein.',
                'required'       => true,
                'mapped'         => true,
                'error_bubbling' => false,
                'attr'           => ['class' => 'form-check-input'],
                'label_attr'     => ['class' => 'form-check-label'],
            ])
            ->add('copy', CheckboxType::class, [
                'label'      => 'Kopie an mich senden',
                'required'   => false,
                'attr'       => ['class' => 'form-check-input'],
                'label_attr' => ['class' => 'form-check-label'],
            ])
          // spam traps: the markup must look like regular fields, they are hidden by the stylesheet only
            ->add('emailrep', TextType::class, [
                'label'      => 'E‑Mail wiederholen',
                'required'   => false,
                'empty_data' => '',
                'attr'       => [
                    'autocomplete' => 'off',
                    'class'        => 'form-control',
                ],
                'label_attr' => ['class' => 'form-label'],
            ])
            ->add('website', TextType::class, [
                'label'      => 'Webseite',
                'mapped'     => false,
                'required'   => false,
                'empty_data' => '',
                'attr'       => [
                    'autocomplete' => 'off',
                    'class'        => 'form-control',
                ],
                'label_attr' => ['class' => 'form-label'],
            ])
          // spam challenge: issued on render, solved by the browser before sending
            ->add('challenge', HiddenType::class, [
                'mapped'     => false,
                'required'   => false,
                'empty_data' => '',
                'data'       => $options['challenge'],
            ])
            ->add('solution', HiddenType::class, [
                'mapped'     => false,
                'required'   => false,
                'empty_data' => '',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class'      => FormContactEntity::class,
            'csrf_protection' => true,
            'csrf_field_name' => '_token',
            'csrf_token_id'   => 'form_contact',
            'challenge'       => '',
        ]);
        $resolver->setAllowedTypes('challenge', 'string');
    }
}
