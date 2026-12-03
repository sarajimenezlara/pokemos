<?php

namespace App\Form;

use App\Entity\Pokedex;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\NotNull;

class PokedexType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $constraints = [
            new File(
                maxSize: '2M',
                mimeTypes: ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],
                mimeTypesMessage: 'Sube una imagen válida (JPG, PNG, GIF o WEBP).',
            ),
        ];

        // Al crear es obligatoria; al editar se puede dejar vacía para conservar la actual
        if ($options['image_required']) {
            $constraints[] = new NotNull(message: 'Elige una imagen para el pokémon.');
        }

        $builder
            ->add('number', IntegerType::class, [
                'label' => 'Nº Pokédex',
                'attr' => ['min' => 1],
            ])
            ->add('name', null, [
                'label' => 'Nombre',
            ])
            ->add('image', FileType::class, [
                'label' => 'Imagen',
                'mapped' => false,
                'required' => $options['image_required'],
                'attr' => ['accept' => 'image/*'],
                'constraints' => $constraints,
            ])
            
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Pokedex::class,
            'image_required' => true,
        ]);
        $resolver->setAllowedTypes('image_required', 'bool');
    }
}
