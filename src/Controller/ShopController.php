<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ShopController extends AbstractController
{
#[Route('/shop', name: 'app_shop')]
public function index(\App\Repository\ProductRepository $productRepository): Response
{
    $products = $productRepository->findAll();

    return $this->render('shop/index.html.twig', [
        'products' => $products,
    ]);
}
}
