<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class LandinpageController extends AbstractController
{
    #[Route('/', name: 'app_landinpage')]
    public function index(Request $request): Response
    {
        // Always render the main index template with all content sections
        return $this->render('landinpage/index.html.twig', [
            'controller_name' => 'LandinpageController',
        ]);
    }
}
