<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Core\Security;
use Symfony\Component\Security\Core\User\UserInterface;
//use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTManager;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;

class AuthenticationController
{
    private JWTTokenManagerInterface $jwtManager;
    private $security;

    public function __construct(JWTTokenManagerInterface $jwtManager, Security $security)
    {
        $this->jwtManager = $jwtManager;
        $this->security = $security;
    }

    /*
     * @Route("/api/pub/login", name="login_check", methods={"POST"})
     *
    public function login()
    {
        //die("ok");
        $user = $this->security->getUser();

        return new JsonResponse(['token' => $this->jwtManager->create($user)]);
    }*/
}
