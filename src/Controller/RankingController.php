<?php
// src/Controller/PaymentController.php
namespace App\Controller;

use App\Entity\User;
use App\Entity\Bet;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

final class RankingController
{
    private $em;
    private $user;
    private $authorizationChecker;
    private $stripeSecretKey;

    public function __construct(EntityManagerInterface $em, TokenStorageInterface $tokenStorage, AuthorizationCheckerInterface $authChecker, ParameterBagInterface $params)
    {
        $this->em = $em;
        $this->user = $tokenStorage->getToken()->getUser();
        $this->authorizationChecker = $authChecker;
        //$this->stripeSecretKey = $params->get('stripe_key_dev'); // Récupère la clé secrète
    }

    public function __invoke(Request $request)
    {
        try {
            $betRepository = $this->em->getRepository(Bet::class);
            $ranking = $betRepository->getPlayersRanking();

            return new JsonResponse([
                'success' => true,
                'data' => $ranking
            ]);

        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur lors de la récupération du classement',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
