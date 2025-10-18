<?php

namespace App\Form;

use App\Entity\Product;
use App\Entity\Stock;
use App\Repository\StockRepository;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Validator\Constraints\Image;

class ProductType extends AbstractType
{
    public function __construct(
        private StockRepository $stockRepository
    ) {}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('image', FileType::class, [
                'label' => 'Product Image',
                // unmapped means that this field is not associated to any entity property
                'mapped' => false,
                // allow empty uploads when editing existing products
                'required' => false,
                'constraints' => [
                    new Image([
                        'maxSize' => '10M',
                        'mimeTypes' => ['image/jpeg', 'image/png', 'image/webp', 'image/gif'],
                        'mimeTypesMessage' => 'Please upload a valid image (jpeg, png, webp, gif).',
                    ]),
                ],
            ])
            ->add('name')
            ->add('description')
            ->add('price', null, ['label' => 'Price (₱)'])
            ->add('isAvailable')
            ->add('stock', ChoiceType::class, [
                'label' => 'Stock Management',
                'choices' => $this->getStockChoices(),
                'placeholder' => 'Select existing stock or create new',
                'required' => false,
                'mapped' => true,
            ])
            // Stock creation fields (unmapped)
            ->add('createNewStock', ChoiceType::class, [
                'label' => 'Create New Stock',
                'choices' => [
                    'Yes' => true,
                    'No' => false,
                ],
                'mapped' => false,
                'required' => false,
                'data' => false,
            ])
            ->add('stockQuantity', IntegerType::class, [
                'label' => 'Initial Stock Quantity',
                'mapped' => false,
                'required' => false,
                'attr' => [
                    'min' => 0,
                    'placeholder' => 'Enter initial quantity'
                ]
            ])
            ->add('stockType', ChoiceType::class, [
                'label' => 'Stock Type',
                'choices' => [
                    'Seedling' => 'seedling',
                    'Plant' => 'plant',
                    'Seed' => 'seed',
                    'Tool' => 'tool',
                    'Fertilizer' => 'fertilizer',
                    'Other' => 'other'
                ],
                'mapped' => false,
                'required' => false,
                'placeholder' => 'Select stock type'
            ])
            ->add('minimumQuantity', IntegerType::class, [
                'label' => 'Minimum Stock Level',
                'mapped' => false,
                'required' => false,
                'attr' => [
                    'min' => 0,
                    'placeholder' => 'Enter minimum quantity'
                ]
            ])
            ->add('maximumQuantity', IntegerType::class, [
                'label' => 'Maximum Stock Level',
                'mapped' => false,
                'required' => false,
                'attr' => [
                    'min' => 0,
                    'placeholder' => 'Enter maximum quantity'
                ]
            ])
            ->add('location', TextType::class, [
                'label' => 'Storage Location',
                'mapped' => false,
                'required' => false,
                'attr' => [
                    'placeholder' => 'Enter storage location'
                ]
            ])
        ;
    }

    private function getStockChoices(): array
    {
        $stocks = $this->stockRepository->findAll();
        $choices = [];
        
        foreach ($stocks as $stock) {
            $label = sprintf(
                'ID: %d - Qty: %d - Type: %s - Location: %s',
                $stock->getId(),
                $stock->getQuantity(),
                $stock->getStockType() ?? 'Not specified',
                $stock->getLocation() ?? 'Not specified'
            );
            $choices[$label] = $stock;
        }
        
        return $choices;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Product::class,
        ]);
    }
}
