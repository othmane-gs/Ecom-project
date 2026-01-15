<?php

namespace App\Controller;

use App\Repository\OrderRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * @Route("/admin/orders")
 */
class AdminOrderController extends AbstractController
{
    /**
     * @Route("", name="app_admin_orders")
     */
    public function index(OrderRepository $orderRepository): Response
    {
        $orders = $orderRepository->findBy([], ['created_at' => 'DESC']);

        return $this->render('admin_order/index.html.twig', [
            'orders' => $orders,
        ]);
    }

    /**
     * @Route("/{id}", name="app_admin_order_show")
     */
    public function show($id, OrderRepository $orderRepository): Response
    {
        $order = $orderRepository->find($id);

        if (!$order) {
            throw $this->createNotFoundException('Order not found');
        }

        return $this->render('admin_order/show.html.twig', [
            'order' => $order,
        ]);
    }

    /**
     * @Route("/{id}/status", name="app_admin_order_status", methods={"POST"})
     */
    public function updateStatus($id, \Symfony\Component\HttpFoundation\Request $request, OrderRepository $orderRepository, \Doctrine\ORM\EntityManagerInterface $em): Response
    {
        $order = $orderRepository->find($id);
        if (!$order) {
            throw $this->createNotFoundException('Order not found');
        }

        $status = $request->request->get('status');
        if ($status) {
            $order->setStatus($status);
            $em->flush();
        }

        return $this->redirectToRoute('app_admin_order_show', ['id' => $id]);
    }
}
