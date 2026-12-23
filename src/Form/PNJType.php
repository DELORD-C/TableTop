<?php

namespace App\Form;

use App\Entity\PNJ;
use App\DataClass\WowIcons;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;

class PNJType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom',
                'empty_data' => '',
                'attr' => ['placeholder' => 'Nom'],
                'row_attr' => [
                    'class' => 'form-floating mb-3',
                ]
            ])
            ->add('PVM', IntegerType::class, [
                'label' => 'PVM',
                'attr' => ['placeholder' => 'PVM'],
                'row_attr' => [
                    'class' => 'form-floating mb-3',
                ]
            ])
            ->add('PV', IntegerType::class, [
                'label' => 'PV',
                'attr' => ['placeholder' => 'PV'],
                'row_attr' => [
                    'class' => 'form-floating mb-3',
                ]
            ])
            ->add('dmgDice', IntegerType::class, [
                'label' => 'Dégâts (D6)',
                'attr' => ['placeholder' => 'Dégâts (D6)'],
                'row_attr' => [
                    'class' => 'form-floating mb-3',
                ]
            ])
            ->add('dmgFixed', IntegerType::class, [
                'label' => 'Dégâts (fixes)',
                'attr' => ['placeholder' => 'Dégâts (fixes)'],
                'row_attr' => [
                    'class' => 'form-floating mb-3',
                ]
            ])
            ->add('speed', IntegerType::class, [
                'label' => 'Initiative',
                'attr' => ['placeholder' => 'Initiative'],
                'row_attr' => [
                    'class' => 'form-floating mb-3',
                ]
            ])
            ->add('strength', IntegerType::class, [
                'label' => 'Force',
                'attr' => ['placeholder' => 'Force'],
                'row_attr' => ['class' => 'form-floating mb-3'],
            ])
            ->add('intel', IntegerType::class, [
                'label' => 'Intelligence',
                'attr' => ['placeholder' => 'Intelligence'],
                'row_attr' => ['class' => 'form-floating mb-3'],
            ])
            ->add('social', IntegerType::class, [
                'label' => 'Social',
                'attr' => ['placeholder' => 'Social'],
                'row_attr' => ['class' => 'form-floating mb-3'],
            ])
            ->add('perception', IntegerType::class, [
                'label' => 'Perception',
                'attr' => ['placeholder' => 'Perception'],
                'row_attr' => ['class' => 'form-floating mb-3'],
            ])
            ->add('note', TextareaType::class, [
                'label' => 'Note',
                'attr' => ['placeholder' => 'Note'],
                'row_attr' => [
                    'class' => 'form-floating mb-3',
                ],
                'required' => false
            ])
            // WoW icons by family, previewed next to the select (assets/js/wow.js)
            ->add('icon', ChoiceType::class, [
                'label' => 'Image',
                'choices' => WowIcons::PNJS,
                'attr' => ['data-icon-preview' => ''],
                'row_attr' => ['class' => 'form-floating mb-3'],
            ])
            ;

        // −/+ on the sheet or a typed value: the current points stay between 0 and their max
        $builder->addEventListener(FormEvents::POST_SUBMIT, function (FormEvent $event): void {
            $entity = $event->getData();
            foreach (['PV'] as $stat) {
                if (null !== $value = $entity->{'get' . $stat}()) {
                    $entity->{'set' . $stat}(max(0, min($value, $entity->{'get' . $stat . 'M'}() ?? $value)));
                }
            }
        });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => PNJ::class
        ]);
    }
}