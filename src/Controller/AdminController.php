<?php

namespace App\Controller;

use App\Repository\ProductRepository;
use App\Repository\UserRepository;
use App\Repository\StockRepository;
use App\Entity\User;
use App\Entity\Product;
use App\Entity\Stock;
use App\Form\ProductType;
use App\Form\StockType;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Doctrine\ORM\EntityManagerInterface;

#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
final class AdminController extends AbstractController
{
    #[Route('/', name: 'app_admin_dashboard')]
    public function dashboard(ProductRepository $productRepository, UserRepository $userRepository, StockRepository $stockRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        // Get dashboard statistics
        $totalUsers = $userRepository->count([]);
        $totalProducts = $productRepository->count([]);
        $recentProducts = $productRepository->findBy([], ['id' => 'DESC'], 6);
        
        // Calculate revenue (mock data for now - you can implement real revenue calculation)
        $totalRevenue = 45200; // Mock revenue in PHP pesos
        
        // Get active gardens/projects (mock data - you can implement real garden tracking)
        $activeGardens = 89;

        return $this->render('admin/dashboard.html.twig', [
            'total_users' => $totalUsers,
            'total_products' => $totalProducts,
            'recent_products' => $recentProducts,
            'total_revenue' => $totalRevenue,
            'active_gardens' => $activeGardens,
            'user' => $this->getUser(),
        ]);
    }

    #[Route('/users', name: 'app_admin_users')]
    public function users(UserRepository $userRepository): Response
    {
        $users = $userRepository->findAll();
        
        return $this->render('admin/users.html.twig', [
            'users' => $users,
            'user' => $this->getUser(),
        ]);
    }

    #[Route('/settings', name: 'app_admin_settings')]
    public function settings(): Response
    {
        return $this->render('admin/settings.html.twig', [
            'controller_name' => 'AdminController',
        ]);
    }

    #[Route('/products', name: 'app_admin_products')]
    public function products(ProductRepository $productRepository): Response
    {
        $products = $productRepository->findAll();
        
        return $this->render('admin/products.html.twig', [
            'products' => $products,
            'user' => $this->getUser(),
        ]);
    }

    #[Route('/stocks', name: 'app_admin_stocks')]
    public function stocks(StockRepository $stockRepository): Response
    {
        $stocks = $stockRepository->findAll();
        
        return $this->render('admin/stocks.html.twig', [
            'stocks' => $stocks,
            'user' => $this->getUser(),
        ]);
    }

    #[Route('/users/create', name: 'app_admin_users_create', methods: ['POST'])]
    public function createUser(Request $request, UserPasswordHasherInterface $passwordHasher, EntityManagerInterface $entityManager): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        
        try {
            $user = new User();
            $user->setFirstName($data['firstName']);
            $user->setLastName($data['lastName']);
            $user->setEmail($data['email']);
            $user->setPhone($data['phone'] ?? null);
            $user->setIsActive($data['isActive'] ?? true);
            
            // Set role
            $roles = ['ROLE_USER'];
            if ($data['role'] === 'ROLE_ADMIN') {
                $roles[] = 'ROLE_ADMIN';
            }
            $user->setRoles($roles);
            
            // Hash password
            if (!empty($data['password'])) {
                $hashedPassword = $passwordHasher->hashPassword($user, $data['password']);
                $user->setPassword($hashedPassword);
            }
            
            $entityManager->persist($user);
            $entityManager->flush();
            
            return new JsonResponse([
                'success' => true,
                'message' => 'User created successfully',
                'user' => [
                    'id' => $user->getId(),
                    'firstName' => $user->getFirstName(),
                    'lastName' => $user->getLastName(),
                    'email' => $user->getEmail(),
                    'phone' => $user->getPhone(),
                    'roles' => $user->getRoles(),
                    'isActive' => $user->isActive(),
                ]
            ]);
        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Error creating user: ' . $e->getMessage()
            ], 400);
        }
    }

    #[Route('/users/{id}/update', name: 'app_admin_users_update', methods: ['PUT'])]
    public function updateUser(int $id, Request $request, UserRepository $userRepository, UserPasswordHasherInterface $passwordHasher, EntityManagerInterface $entityManager): JsonResponse
    {
        $user = $userRepository->find($id);
        
        if (!$user) {
            return new JsonResponse([
                'success' => false,
                'message' => 'User not found'
            ], 404);
        }
        
        try {
            $data = json_decode($request->getContent(), true);
            
            $user->setFirstName($data['firstName']);
            $user->setLastName($data['lastName']);
            $user->setEmail($data['email']);
            $user->setPhone($data['phone'] ?? null);
            $user->setIsActive($data['isActive'] ?? true);
            $user->setUpdatedAt(new \DateTimeImmutable());
            
            // Set role
            $roles = ['ROLE_USER'];
            if ($data['role'] === 'ROLE_ADMIN') {
                $roles[] = 'ROLE_ADMIN';
            }
            $user->setRoles($roles);
            
            // Update password if provided
            if (!empty($data['password'])) {
                $hashedPassword = $passwordHasher->hashPassword($user, $data['password']);
                $user->setPassword($hashedPassword);
            }
            
            $entityManager->flush();
            
            return new JsonResponse([
                'success' => true,
                'message' => 'User updated successfully',
                'user' => [
                    'id' => $user->getId(),
                    'firstName' => $user->getFirstName(),
                    'lastName' => $user->getLastName(),
                    'email' => $user->getEmail(),
                    'phone' => $user->getPhone(),
                    'roles' => $user->getRoles(),
                    'isActive' => $user->isActive(),
                ]
            ]);
        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Error updating user: ' . $e->getMessage()
            ], 400);
        }
    }

    #[Route('/users/{id}/toggle-status', name: 'app_admin_users_toggle_status', methods: ['PATCH'])]
    public function toggleUserStatus(int $id, Request $request, UserRepository $userRepository, EntityManagerInterface $entityManager): JsonResponse
    {
        $user = $userRepository->find($id);
        
        if (!$user) {
            return new JsonResponse([
                'success' => false,
                'message' => 'User not found'
            ], 404);
        }
        
        try {
            $data = json_decode($request->getContent(), true);
            $user->setIsActive($data['isActive']);
            $user->setUpdatedAt(new \DateTimeImmutable());
            
            $entityManager->flush();
            
            return new JsonResponse([
                'success' => true,
                'message' => 'User status updated successfully',
                'isActive' => $user->isActive()
            ]);
        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Error updating user status: ' . $e->getMessage()
            ], 400);
        }
    }

    #[Route('/users/{id}/delete', name: 'app_admin_users_delete', methods: ['DELETE'])]
    public function deleteUser(int $id, UserRepository $userRepository, EntityManagerInterface $entityManager): JsonResponse
    {
        $user = $userRepository->find($id);
        
        if (!$user) {
            return new JsonResponse([
                'success' => false,
                'message' => 'User not found'
            ], 404);
        }
        
        try {
            $entityManager->remove($user);
            $entityManager->flush();
            
            return new JsonResponse([
                'success' => true,
                'message' => 'User deleted successfully'
            ]);
        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Error deleting user: ' . $e->getMessage()
            ], 400);
        }
    }

    #[Route('/users/{id}', name: 'app_admin_users_get', methods: ['GET'])]
    public function getUserData(int $id, UserRepository $userRepository): JsonResponse
    {
        $user = $userRepository->find($id);
        
        if (!$user) {
            return new JsonResponse([
                'success' => false,
                'message' => 'User not found'
            ], 404);
        }
        
        return new JsonResponse([
            'success' => true,
            'user' => [
                'id' => $user->getId(),
                'firstName' => $user->getFirstName(),
                'lastName' => $user->getLastName(),
                'email' => $user->getEmail(),
                'phone' => $user->getPhone(),
                'roles' => $user->getRoles(),
                'isActive' => $user->isActive(),
                'createdAt' => $user->getCreatedAt()?->format('Y-m-d H:i:s'),
                'lastLoginAt' => $user->getLastLoginAt()?->format('Y-m-d H:i:s'),
            ]
        ]);
    }

    // Admin Product CRUD Routes
    #[Route('/products/new', name: 'app_admin_product_new', methods: ['GET', 'POST'])]
    public function newProduct(Request $request, EntityManagerInterface $entityManager): Response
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
            $entityManager->persist($product);
            $entityManager->flush();

            return $this->redirectToRoute('app_admin_products', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/product_new.html.twig', [
            'product' => $product,
            'form' => $form,
            'user' => $this->getUser(),
        ]);
    }

    #[Route('/products/{id}', name: 'app_admin_product_show', methods: ['GET'])]
    public function showProduct(Product $product): Response
    {
        return $this->render('product/show.html.twig', [
            'product' => $product,
        ]);
    }

    #[Route('/products/{id}/edit', name: 'app_admin_product_edit', methods: ['GET', 'POST'])]
    public function editProduct(Request $request, Product $product, EntityManagerInterface $entityManager): Response
    {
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
            $entityManager->flush();

            return $this->redirectToRoute('app_admin_products', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/product_edit.html.twig', [
            'product' => $product,
            'form' => $form,
            'user' => $this->getUser(),
        ]);
    }

    #[Route('/products/{id}', name: 'app_admin_product_delete', methods: ['POST'])]
    public function deleteProduct(Request $request, Product $product, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$product->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($product);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_admin_products', [], Response::HTTP_SEE_OTHER);
    }

    // Admin Stock CRUD Routes
    #[Route('/stocks/new', name: 'app_admin_stock_new', methods: ['GET', 'POST'])]
    public function newStock(Request $request, EntityManagerInterface $entityManager): Response
    {
        $stock = new Stock();
        $form = $this->createForm(StockType::class, $stock);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Set timestamps
            $stock->setCreatedAt(new \DateTime());
            $stock->setUpdatedAt(new \DateTime());
            
            $entityManager->persist($stock);
            $entityManager->flush();

            return $this->redirectToRoute('app_admin_stocks', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/stock_new.html.twig', [
            'stock' => $stock,
            'form' => $form,
            'user' => $this->getUser(),
        ]);
    }

    #[Route('/stocks/{id}', name: 'app_admin_stock_show', methods: ['GET'])]
    public function showStock(Stock $stock): Response
    {
        return $this->render('stock/show.html.twig', [
            'stock' => $stock,
        ]);
    }

    #[Route('/stocks/{id}/edit', name: 'app_admin_stock_edit', methods: ['GET', 'POST'])]
    public function editStock(Request $request, Stock $stock, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(StockType::class, $stock);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Update timestamp
            $stock->setUpdatedAt(new \DateTime());
            
            $entityManager->flush();

            return $this->redirectToRoute('app_admin_stocks', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/stock_edit.html.twig', [
            'stock' => $stock,
            'form' => $form,
            'user' => $this->getUser(),
        ]);
    }

    #[Route('/stocks/{id}', name: 'app_admin_stock_delete', methods: ['POST'])]
    public function deleteStock(Request $request, Stock $stock, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$stock->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($stock);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_admin_stocks', [], Response::HTTP_SEE_OTHER);
    }
}
