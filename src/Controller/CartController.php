<?php

namespace App\Controller;

use App\Repository\ProductRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Attribute\Route;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Order;
use App\Entity\OrderItem;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class CartController extends AbstractController
{
    #[Route('/cart/add/{id}', name: 'app_cart_add')]
    public function add(int $id, SessionInterface $session, ProductRepository $productRepository): Response
    {
        $cart = $session->get('cart', []);

        $product = $productRepository->find($id);
        if (!$product) {
            throw $this->createNotFoundException('Produit introuvable');
        }

        if (isset($cart[$id])) {
            $cart[$id]++;
        } else {
            $cart[$id] = 1;
        }

        $session->set('cart', $cart);

        return $this->redirectToRoute('app_cart_show');
    }

    #[Route('/cart', name: 'app_cart_show')]
    public function show(SessionInterface $session, ProductRepository $productRepository): Response
    {
        $cart = $session->get('cart', []);

        $items = [];
        $total = 0;

        foreach ($cart as $id => $quantity) {
            $product = $productRepository->find($id);
            if (!$product) {
                continue;
            }

            $items[] = [
                'product' => $product,
                'quantity' => $quantity,
                'subtotal' => $product->getPrice() * $quantity,
            ];

            $total += $product->getPrice() * $quantity;
        }

        return $this->render('cart/index.html.twig', [
            'items' => $items,
            'total' => $total,
        ]);
    }
    #[Route('/cart/remove/{id}', name: 'app_cart_remove')]
public function remove(int $id, SessionInterface $session): Response
{
    $cart = $session->get('cart', []);

    if (isset($cart[$id])) {
        $cart[$id]--;

        if ($cart[$id] <= 0) {
            unset($cart[$id]);
        }
    }

    $session->set('cart', $cart);

    return $this->redirectToRoute('app_cart_show');
}

#[Route('/cart/clear', name: 'app_cart_clear')]
public function clear(SessionInterface $session): Response
{
    $session->remove('cart');

    return $this->redirectToRoute('app_cart_show');
}
#[Route('/cart/checkout', name: 'app_cart_checkout')]
#[IsGranted('ROLE_USER')]
public function checkout(SessionInterface $session, ProductRepository $productRepository, EntityManagerInterface $em): Response
{
    $cart = $session->get('cart', []);
    if (empty($cart)) {
        return $this->redirectToRoute('app_cart_show');
    }

    $order = new Order();
    $order->setCreatedAt(new \DateTimeImmutable());
    $order->setTotal(0);
    if ($this->getUser()) {
        $order->setUser($this->getUser());
    }

    $total = 0;

    foreach ($cart as $id => $quantity) {
        $product = $productRepository->find($id);
        if (!$product) {
            continue;
        }
        $item = new OrderItem();
        $item->setOrderRef($order);
        $item->setProduct($product);
        $item->setQuantity($quantity);
        $item->setPrice($product->getPrice());





        $em->persist($item);

        $total += $product->getPrice() * $quantity;
    }

    $order->setTotal($total);
    $em->persist($order);
    $em->flush();

    $session->remove('cart');

    return $this->render('order/confirm.html.twig', [
        'order' => $order,
    ]);
}

}
