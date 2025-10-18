<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/userpage')]
#[IsGranted('ROLE_USER')]
final class UserPageController extends AbstractController
{
    #[Route('/', name: 'app_user_page')]
    public function index(): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        return $this->render('user_page/index.html.twig', [
            'controller_name' => 'UserPageController',
            'user' => $this->getUser(),
        ]);
    }
}
