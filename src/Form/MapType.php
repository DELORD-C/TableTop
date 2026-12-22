<?php

namespace App\Form;

use App\Entity\Game;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class MapType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', \Symfony\Component\Form\Extension\Core\Type\TextType::class, ['label' => 'Nom', 'required' => false])
            ->add('map', FileType::class, ['label' => 'Image', 'constraints' => [new \Symfony\Component\Validator\Constraints\Image(maxSize: '20M')]])
            ->add('submit', SubmitType::class, [
                'label' => 'Uploader',
                'row_attr' => [
                    'class' => 'd-grid gap-2'
                ]
            ])
        ;
    }
}
