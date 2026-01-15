<?php

namespace App\Controller;

use App\Entity\Product;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/products')]
#[IsGranted('ROLE_ADMIN')]
class AdminProductController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $em,
        private ProductRepository $productRepository
    ) {}

    #[Route('', name: 'admin_product_index', methods: ['GET'])]
    public function index(): Response
    {
        $products = $this->productRepository->findBy([], ['id' => 'DESC']);

        return $this->render('admin_product/index.html.twig', [
            'products' => $products,
        ]);
    }

    #[Route('/create', name: 'admin_product_create', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        if ($request->isMethod('POST')) {
            $product = new Product();
            $product->setName($request->request->get('name'));
            $product->setDescription($request->request->get('description'));
            $product->setPrice((float) $request->request->get('price'));
            $product->setStock((int) $request->request->get('stock'));

            // Handle image upload
            $imageFile = $request->files->get('image');
            if ($imageFile) {
                $filename = $this->handleImageUpload($imageFile);
                $product->setImage($filename);
            }

            $this->em->persist($product);
            $this->em->flush();

            $this->addFlash('success', 'Product created successfully!');

            return $this->redirectToRoute('admin_product_show', ['id' => $product->getId()]);
        }

        return $this->render('admin_product/create.html.twig', [
            'product' => null,
        ]);
    }

    #[Route('/{id}', name: 'admin_product_show', methods: ['GET'])]
    public function show(int $id): Response
    {
        $product = $this->productRepository->find($id);

        if (!$product) {
            throw $this->createNotFoundException('Product not found');
        }

        return $this->render('admin_product/show.html.twig', [
            'product' => $product,
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_product_edit', methods: ['GET', 'POST'])]
    public function edit(int $id, Request $request): Response
    {
        $product = $this->productRepository->find($id);

        if (!$product) {
            throw $this->createNotFoundException('Product not found');
        }

        if ($request->isMethod('POST')) {
            $product->setName($request->request->get('name'));
            $product->setDescription($request->request->get('description'));
            $product->setPrice((float) $request->request->get('price'));
            $product->setStock((int) $request->request->get('stock'));

            // Handle image upload
            $imageFile = $request->files->get('image');
            if ($imageFile) {
                // Delete old image if it exists
                if ($product->getImage()) {
                    $oldImagePath = $this->getParameter('kernel.project_dir') . '/public/products/' . $product->getImage();
                    if (file_exists($oldImagePath)) {
                        unlink($oldImagePath);
                    }
                }
                
                $filename = $this->handleImageUpload($imageFile);
                $product->setImage($filename);
            }

            $this->em->flush();

            $this->addFlash('success', 'Product updated successfully!');

            return $this->redirectToRoute('admin_product_show', ['id' => $product->getId()]);
        }

        return $this->render('admin_product/edit.html.twig', [
            'product' => $product,
        ]);
    }
        
    #[Route('/{id}/delete', name: 'admin_product_delete', methods: ['POST'])]
    public function delete(int $id, Request $request): Response
    {   
        $product = $this->productRepository->find($id);

        if (!$product) {
            throw $this->createNotFoundException('Product not found');
        }

        try {
            // Delete image file if it exists
            if ($product->getImage()) {
                $imagePath = $this->getParameter('kernel.project_dir') . '/public/products/' . $product->getImage();
                if (file_exists($imagePath)) {
                    if (!unlink($imagePath)) {
                        $this->addFlash('warning', 'Product deleted, but image file could not be removed.');
                    }
                }
            }

            $this->em->remove($product);
            $this->em->flush();

            $this->addFlash('success', 'Product deleted successfully!');
        } catch (\Exception $e) {
            $this->addFlash('error', 'Error deleting product: ' . $e->getMessage());
        }

        return $this->redirectToRoute('admin_product_index');
    }

    private function handleImageUpload($imageFile): string
    {
        // Validate file type
        $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $mimeType = $imageFile->getMimeType();
        
        if (!in_array($mimeType, $allowedMimes)) {
            throw new \Exception('Invalid image format. Allowed: JPG, PNG, GIF, WebP');
        }

        // Validate file size (5MB max)
        if ($imageFile->getSize() > 5 * 1024 * 1024) {
            throw new \Exception('File size exceeds 5MB limit');
        }

        // Generate unique filename
        $originalName = pathinfo($imageFile->getClientOriginalName(), PATHINFO_FILENAME);
        $extension = $imageFile->guessExtension();
        $filename = uniqid('product_') . '_' . $originalName . '.' . $extension;

        // Move file to public/products
        $uploadDir = $this->getParameter('kernel.project_dir') . '/public/products';
        $imageFile->move($uploadDir, $filename);

        return $filename;
    }
}
