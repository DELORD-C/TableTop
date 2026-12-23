<?php

namespace App\Form;

use App\DataClass\Rules;
use App\DataClass\WowIcons;
use App\Entity\Player;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;

class PlayerEditType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $rules = Rules::of($options['data']?->getGame());
        $level = $options['data']?->getGame()?->getLevel() ?? 1;
        $specs = array_unique(array_merge(...array_values($rules->specsByClass())));
        $builder
            ->add('username', TextType::class, [
                'label' => 'Prénom',
                'attr' => ['placeholder' => 'Prénom'],
                'row_attr' => [
                    'class' => 'form-floating',
                ]
            ])
            ->add('name', TextType::class, [
                'label' => 'Nom',
                'required' => false,
                'attr' => ['placeholder' => 'Nom'],
                'row_attr' => [
                    'class' => 'form-floating',
                ]
            ])
            // Selects filtered by race then class in the browser (assets/js/wow.js), checked on save (Player::validateWow), lists in data/rules/
            ->add('race', ChoiceType::class, [
                'label' => 'Race',
                'choices' => $rules->raceChoices(),
                'required' => false,
                'placeholder' => '—',
                'attr' => ['data-wow' => 'race'],
                'row_attr' => ['class' => 'form-floating'],
            ])
            ->add('class', ChoiceType::class, [
                'label' => 'Classe',
                'choices' => array_combine(array_keys($rules->specsByClass()), array_keys($rules->specsByClass())),
                'required' => false,
                'placeholder' => '—',
                'attr' => ['data-wow' => 'class', 'data-options' => json_encode($rules->classesByRace())],
                'row_attr' => ['class' => 'form-floating'],
            ])
            ->add('spec', ChoiceType::class, [
                'label' => 'Spécialisation',
                'choices' => array_combine($specs, $specs),
                'required' => false,
                'placeholder' => '—',
                'attr' => ['data-wow' => 'spec', 'data-options' => json_encode($rules->specsByClass())],
                // classes are played alone until then (Rules::SPEC_LEVEL)
                'disabled' => $level < Rules::SPEC_LEVEL,
                'help' => $level < Rules::SPEC_LEVEL ? 'À partir du niveau ' . Rules::SPEC_LEVEL : null,
                'row_attr' => ['class' => 'form-floating'],
            ])
            // the race icon, free for the player too; each option names its file for the preview (assets/js/wow.js)
            ->add('raceVariant', ChoiceType::class, [
                'label' => 'Variation',
                'choices' => ['Variation 1' => 1, 'Variation 2' => 2],
                'choice_attr' => fn ($v) => ['data-icon' => WowIcons::race($options['data']?->getRace(), (int) $v)],
                'attr' => ['data-icon-preview' => ''],
            ])
            // a player's choice waits for the MJ (ChangeRequest::FIELDS)
            ->add('jobId', ChoiceType::class, [
                'label' => 'Métier',
                'choices' => array_combine(array_keys(WowIcons::JOBS), range(1, \count(WowIcons::JOBS))),
                'required' => false,
                'placeholder' => '+ Métier',
                'choice_attr' => fn ($id) => ['data-icon' => WowIcons::job(WowIcons::jobName((int) $id))],
                'attr' => ['data-icon-preview' => ''],
            ])
            ->add('PVM', IntegerType::class, [
                'label' => 'PV Max',
                'attr' => ['placeholder' => 'PV Max'],
                'row_attr' => [
                    'class' => 'form-floating',
                ]
            ])
            ->add('PV', IntegerType::class, [
                'label' => 'PV',
                'attr' => ['placeholder' => 'PV'],
                'row_attr' => [
                    'class' => 'form-floating',
                ]
            ])
            ->add('PCM', IntegerType::class, [
                'label' => 'PC Max',
                'attr' => ['placeholder' => 'PC Max'],
                'row_attr' => [
                    'class' => 'form-floating',
                ]
            ])
            ->add('PC', IntegerType::class, [
                'label' => 'PC',
                'attr' => ['placeholder' => 'PC'],
                'row_attr' => [
                    'class' => 'form-floating',
                ]
            ])
            ->add('PMM', IntegerType::class, [
                'label' => 'PM Max',
                'attr' => ['placeholder' => 'PM Max'],
                'row_attr' => [
                    'class' => 'form-floating',
                ]
            ])
            ->add('PM', IntegerType::class, [
                'label' => 'PM',
                'attr' => ['placeholder' => 'PM'],
                'row_attr' => [
                    'class' => 'form-floating',
                ]
            ])
            ->add('lore', TextAreaType::class, [
                'label' => 'Lore',
                'attr' => ['placeholder' => 'Lore'],
                'row_attr' => [
                    'class' => 'form-floating',
                ]
            ])
            ->add('temp', TextareaType::class, [
                'label' => 'Effets temporaires',
                'attr' => ['placeholder' => 'Effets temporaires'],
                'row_attr' => [
                    'class' => 'form-floating',
                ]
            ])
            ->add('dmgDice', IntegerType::class, [
                'label' => 'Dégâts (D6)',
                'attr' => ['placeholder' => 'Dégâts (D6)'],
                'row_attr' => [
                    'class' => 'form-floating',
                ]
            ])
            ->add('dmgFixed', IntegerType::class, [
                'label' => 'Dégâts (fixes)',
                'attr' => ['placeholder' => 'Dégâts (fixes)'],
                'row_attr' => [
                    'class' => 'form-floating',
                ]
            ])
            ->add('strength', IntegerType::class, [
                'label' => 'Force',
                'attr' => [
                    'placeholder' => 'Force',
                    'min' => 0,
                    'max' => 100
                ],
                'row_attr' => [
                    'class' => 'form-floating',
                ]
            ])
            ->add('intel', IntegerType::class, [
                'label' => 'Intelligence',
                'attr' => [
                    'placeholder' => 'Intelligence',
                    'min' => 0,
                    'max' => 100
                ],
                'row_attr' => [
                    'class' => 'form-floating',
                ]
            ])
            ->add('social', IntegerType::class, [
                'label' => 'Social',
                'attr' => [
                    'placeholder' => 'Social',
                    'min' => 0,
                    'max' => 100
                ],
                'row_attr' => [
                    'class' => 'form-floating',
                ]
            ])
            ->add('perception', IntegerType::class, [
                'label' => 'Perception',
                'attr' => [
                    'placeholder' => 'Perception',
                    'min' => 0,
                    'max' => 100
                ],
                'row_attr' => [
                    'class' => 'form-floating',
                ]
            ])
            ->add('strengthMod', IntegerType::class, ['label' => '± Force', 'required' => false, 'empty_data' => '0', 'attr' => ['placeholder' => '± Force'], 'row_attr' => ['class' => 'form-floating']])
            ->add('intelMod', IntegerType::class, ['label' => '± Intel.', 'required' => false, 'empty_data' => '0', 'attr' => ['placeholder' => '± Intel.'], 'row_attr' => ['class' => 'form-floating']])
            ->add('socialMod', IntegerType::class, ['label' => '± Social', 'required' => false, 'empty_data' => '0', 'attr' => ['placeholder' => '± Social'], 'row_attr' => ['class' => 'form-floating']])
            ->add('perceptionMod', IntegerType::class, ['label' => '± Perception', 'required' => false, 'empty_data' => '0', 'attr' => ['placeholder' => '± Perception'], 'row_attr' => ['class' => 'form-floating']])
            ->add('speed', IntegerType::class, [
                'label' => 'Initiative',
                'attr' => [
                    'placeholder' => 'Initiative',
                    'min' => 0,
                    'max' => 100
                ],
                'row_attr' => [
                    'class' => 'form-floating',
                ]
            ])
            ;

        // maxima and stats follow level, race, class and spec (App\Service\Progression), nobody types them
        foreach (array_keys(Rules::STATS) as $field) {
            $builder->get($field)->setDisabled(true);
        }
        // race, class and spec are the MJ's choice
        if (!$options['mj']) {
            foreach (['race', 'class', 'spec'] as $field) {
                $builder->get($field)->setDisabled(true);
            }
        }

        // −/+ on the sheet or a typed value: the current points stay between 0 and their max
        $builder->addEventListener(FormEvents::POST_SUBMIT, function (FormEvent $event): void {
            $entity = $event->getData();
            foreach (['PV', 'PC', 'PM'] as $stat) {
                if (null !== $value = $entity->{'get' . $stat}()) {
                    $entity->{'set' . $stat}(max(0, min($value, $entity->{'get' . $stat . 'M'}() ?? $value)));
                }
            }
        });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Player::class,
            'mj' => false,
        ]);
        $resolver->setAllowedTypes('mj', 'bool');
    }
}