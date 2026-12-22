<?php

namespace App\Form;

use App\Entity\LibraryEntry;
use App\Service\Draws;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/** Loot or encounter of the library: fields follow the entry's kind */
class LibraryEntryType extends AbstractType
{
    public function __construct(private readonly Draws $draws) {}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var LibraryEntry $entry */
        $entry = $options['data'];
        $floating = ['row_attr' => ['class' => 'form-floating mb-3']];

        $builder
            ->add('name', TextType::class, ['label' => 'Nom', 'attr' => ['placeholder' => 'Nom'], 'constraints' => [new NotBlank()]] + $floating)
            ->add('description', TextareaType::class, ['label' => 'Description', 'required' => false, 'attr' => ['placeholder' => 'Description', 'style' => 'height: 8rem']] + $floating)
            ->add('rarity', ChoiceType::class, [
                'label' => 'Rareté',
                'choices' => array_flip(array_map(fn ($r) => $r[0], LibraryEntry::RARITIES)),
            ] + $floating)
            ->add('unique', CheckboxType::class, [
                'label' => $entry->isLoot() ? 'Unique : ne sort qu\'une fois' : 'Unique : n\'arrive qu\'une fois',
                'required' => false,
                'row_attr' => ['class' => 'form-check mb-3'],
            ])
            ->add('tags', TextType::class, [
                'label' => 'Tags (séparés par des virgules)',
                'required' => false,
                'help' => 'Lieux, moments, régions… Sans tag, peut arriver partout.',
                'attr' => ['placeholder' => 'forêt, nuit'],
            ] + $floating);
        $builder->get('tags')->addModelTransformer(new CallbackTransformer(
            fn (array $tags) => implode(', ', $tags),
            fn (?string $text) => explode(',', (string) $text),
        ));

        if ($entry->isLoot()) {
            $builder
                ->add('gold', CheckboxType::class, [
                    'label' => 'Pièces d\'or : la quantité est le nombre de pièces, ajouté à l\'or du sac',
                    'required' => false,
                    'row_attr' => ['class' => 'form-check mb-3'],
                ])
                ->add('quantity', TextType::class, [
                    'label' => 'Quantité (nombre ou dés)',
                    'help' => 'Ex. 1d4, 2d6+1, ou 3d6x10 pour de l\'or.',
                    'attr' => ['placeholder' => '1d4'],
                    'constraints' => [new Callback(function (?string $value, ExecutionContextInterface $context) {
                        try {
                            $this->draws->rollFormula($value ?: '1');
                        } catch (\InvalidArgumentException) {
                            $context->addViolation('Formule invalide : un nombre ou des dés, comme 1d4, 2d6+1 ou 3d6x10.');
                        }
                    })],
                ] + $floating)
                ->add('category', TextType::class, [
                    'label' => 'Catégorie de l\'inventaire (objets)',
                    'attr' => ['placeholder' => 'Butin'],
                    'constraints' => [new NotBlank()],
                ] + $floating);
        } else {
            $builder
                ->add('disposition', ChoiceType::class, ['label' => 'Type', 'choices' => array_flip(LibraryEntry::DISPOSITIONS)] + $floating)
                ->add('composition', TextareaType::class, [
                    'label' => 'Qui (une ligne par groupe)',
                    'required' => false,
                    'help' => 'Nom du PNJ de la partie, précédé d\'un nombre ou de dés : « 1d4 Loup ». Un PNJ absent est créé vide au lancement du combat.',
                    'attr' => ['placeholder' => "1d4 Loup\n1 Chef bandit", 'style' => 'height: 8rem'],
                    'constraints' => [new Callback(function (?string $value, ExecutionContextInterface $context) {
                        try {
                            $this->draws->checkComposition($value);
                        } catch (\InvalidArgumentException) {
                            $context->addViolation('Une ligne a une formule de dés invalide.');
                        }
                    })],
                ] + $floating);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => LibraryEntry::class]);
    }
}
