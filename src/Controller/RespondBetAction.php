<?php
// src/Controller/RespondBetAction.php
namespace App\Controller;

use App\Entity\Bet;
use App\Entity\Notification;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class RespondBetAction
{
    private EntityManagerInterface $em;
    private $user;

    public function __construct(EntityManagerInterface $em, TokenStorageInterface $tokenStorage)
    {
        $this->em = $em;
        $this->user = $tokenStorage->getToken()->getUser();
    }

    public function __invoke(Request $request, string $id): JsonResponse
    {
        $choice = $request->query->get('choice');
        $bet = $this->em->getRepository(Bet::class)->find($id);
        if (!$bet) {
            return new JsonResponse(['error' => 'Bet not found'], 404);
        }
        $data = json_decode($request->getContent(), true);
        if (!in_array($choice, ['1','X','2'], true)) {
            return new JsonResponse(['error' => 'Invalid choice'], 400);
        }

        //$user = $request->getUser();
        $user = $this->user;
        if ($bet->getInvitedUser()->getId() === $user->getId()) {
            $type = 'response';
            if ($bet->getInvitedChoice() !== null ) {
                $type = 'responseupd';
            }

            

            $bet->setInvitedChoice($choice);
            $bet->setAnswered('answered');
            $bet->setResponseDate(new \DateTime());

            // Création de la notif
            $notif = new Notification();
            $notif->setUser($bet->getInvitedUser()); // le créateur du bet est notifié
            $notif->setUsernotified($bet->getUser());
            $notif->setType($type);
            $notif->setBet($bet);
        } else {
            $type = 'update';
            $bet->setChoice($choice);
            $bet->setDateBet(new \DateTime());

            // Création de la notif
            $notif = new Notification();
            $notif->setUser($bet->getUser()); // le créateur du bet est notifié
            $notif->setUsernotified($bet->getInvitedUser());
            $notif->setType($type);
            $notif->setBet($bet);
        }

        

        $this->em->persist($bet);
        $this->em->persist($notif);
        $this->em->flush();

        return new JsonResponse(['success' => true, 'invitedChoice' => $choice]);
    }
}
