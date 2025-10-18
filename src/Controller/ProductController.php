<?php

namespace App\Controller;

use App\Entity\Product;
use App\Entity\Stock;
use App\Form\ProductType;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Filesystem\Filesystem;

#[Route('/product')]
final class ProductController extends AbstractController
{
    #[Route(name: 'app_product_index', methods: ['GET'])]
    public function index(ProductRepository $productRepository): Response
    {
        return $this->render('product/index.html.twig', [
            'products' => $productRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_product_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $product = new Product();
        $form = $this->createForm(ProductType::class, $product);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile|null $imageFile */
            $imageFile = $form->get('image')->getData();
            if ($imageFile instanceof UploadedFile) {
                $uploadsDir = $this->getParameter('images_directory');
                $originalFilename = pathinfo($imageFile->getClientOriginalName(), PATHINFO_FILENAME);
                $safeFilename = preg_replace('/[^a-zA-Z0-9-_]/', '_', $originalFilename);
                $newFilename = $safeFilename.'-'.uniqid().'.'.$imageFile->guessExtension();

                // Move the file to the directory where images are stored
                $imageFile->move($uploadsDir, $newFilename);

                // updates the 'image' property to store the image file name
                $product->setImage($newFilename);
            }

            // Handle stock management
            $this->handleStockManagement($form, $product, $entityManager);

            $entityManager->persist($product);
            $entityManager->flush();

            return $this->redirectToRoute('app_product_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('product/new.html.twig', [
            'product' => $product,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_product_show', methods: ['GET'])]
    public function show(Product $product): Response
    {
        return $this->render('product/show.html.twig', [
            'product' => $product,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_product_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Product $product, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(ProductType::class, $product);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile|null $imageFile */
            $imageFile = $form->get('image')->getData();
            if ($imageFile instanceof UploadedFile) {
                $uploadsDir = $this->getParameter('images_directory');

                // delete old image if exists
                $filesystem = new Filesystem();
                if ($product->getImage()) {
                    $old = rtrim($uploadsDir, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.$product->getImage();
                    if ($filesystem->exists($old)) {
                        $filesystem->remove($old);
                    }
                }

                $originalFilename = pathinfo($imageFile->getClientOriginalName(), PATHINFO_FILENAME);
                $safeFilename = preg_replace('/[^a-zA-Z0-9-_]/', '_', $originalFilename);
                $newFilename = $safeFilename.'-'.uniqid().'.'.$imageFile->guessExtension();
                $imageFile->move($uploadsDir, $newFilename);
                $product->setImage($newFilename);
            }

            // Handle stock management
            $this->handleStockManagement($form, $product, $entityManager);

            $entityManager->flush();

            return $this->redirectToRoute('app_product_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('product/edit.html.twig', [
            'product' => $product,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_product_delete', methods: ['POST'])]
    public function delete(Request $request, Product $product, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$product->getId(), $request->request->get('_token'))) {
            $entityManager->remove($product);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_product_index', [], Response::HTTP_SEE_OTHER);
    }

    /**
     * Handle stock management for product creation/editing
     */
    private function handleStockManagement($form, Product $product, EntityManagerInterface $entityManager): void
    {
        $createNewStock = $form->get('createNewStock')->getData();
        
        if ($createNewStock) {
            // Create new stock
            $stock = new Stock();
            $stock->setQuantity($form->get('stockQuantity')->getData() ?? 0);
            $stock->setStockType($form->get('stockType')->getData());
            $stock->setMinimumQuantity($form->get('minimumQuantity')->getData());
            $stock->setMaximumQuantity($form->get('maximumQuantity')->getData());
            $stock->setLocation($form->get('location')->getData());
            $stock->setCreatedAt(new \DateTime());
            $stock->setUpdatedAt(new \DateTime());
            
            $entityManager->persist($stock);
            $product->setStock($stock);
        } else {
            // Use existing stock
            $selectedStock = $form->get('stock')->getData();
            if ($selectedStock instanceof Stock) {
                $product->setStock($selectedStock);
            }
        }
    }
}
