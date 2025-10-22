<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use App\Entity\Bet;

final class GetnotifiedAction
{
    private $user;
    private $authorizationChecker;
    private $em;

    public function __construct(EntityManagerInterface $em, TokenStorageInterface $tokenStorage, AuthorizationCheckerInterface $authorizationChecker)
    {
        $this->user = $tokenStorage->getToken()->getUser();
        $this->authorizationChecker = $authorizationChecker;
        $this->em = $em;

    }

    public function __invoke(Request $request)
    {
        $user = $request->query->get('user');
        $betRepository = $this->em->getRepository(Bet::class);
        $bets = $betRepository->getNotifiedBets($user);
        return $bets;
    }
}
