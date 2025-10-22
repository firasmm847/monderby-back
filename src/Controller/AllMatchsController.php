<?php
// src/Controller/PaymentController.php
namespace App\Controller;

use Stripe\Stripe;
use Stripe\Charge;
use App\Entity\Match;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use App\Services\SportApiService;

final class AllMatchsController
{
    private $em;
    private $user;
    private $authorizationChecker;
    private $stripeSecretKey;
    private $sportService;

    public function __construct(EntityManagerInterface $em, SportApiService $sportService, TokenStorageInterface $tokenStorage, AuthorizationCheckerInterface $authChecker, ParameterBagInterface $params)
    {
        $this->em = $em;
        $this->user = $tokenStorage->getToken()->getUser();
        $this->authorizationChecker = $authChecker;
        $this->sportService = $sportService;
        //$this->stripeSecretKey = $params->get('stripe_key_dev'); // Récupère la clé secrète
    }

    public function __invoke(Request $request)
    {
        $allmatches = $this->sportService->getMatchesToday();
        return $allmatches;
    }
}
