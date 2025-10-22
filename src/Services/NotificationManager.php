<?php
// src/Service/NotificationManager.php

namespace App\Services;

use App\Entity\Notification;
use App\Entity\User;
use App\Entity\Bet;
use App\Entity\Match;
use Doctrine\ORM\EntityManagerInterface;

class NotificationManager
{
    private $em;

    public function __construct(EntityManagerInterface $em)
    {
        $this->em = $em;
    }

    /**
     * Créer une notification d'invitation à un pari
     */
    public function createBetInvitationNotification(User $recipient, User $sender, Bet $bet): Notification
    {
        $matchInfo = '';
        if ($bet->getMatch()) {
            $matchInfo = $bet->getMatch()->getHomeTeam()->getName() . ' vs ' . $bet->getMatch()->getAwayTeam()->getName();
        } else {
            $matchInfo = 'Pari personnalisé';
        }

        $notification = new Notification();
        $notification->setRecipient($recipient);
        $notification->setSender($sender);
        $notification->setType('bet_invitation');
        $notification->setTitle('Nouvelle invitation à un pari');
        $notification->setMessage($sender->getName() . ' vous invite à parier sur ' . $matchInfo);
        $notification->setBet($bet);
        $notification->setIcon('👥');
        $notification->setMetadata([
            'betId' => $bet->getId(),
            'matchInfo' => $matchInfo,
            'entryFee' => $bet->getEntryFee()
        ]);

        $this->em->persist($notification);
        $this->em->flush();

        return $notification;
    }

    /**
     * Créer une notification d'acceptation de pari
     */
    public function createBetAcceptedNotification(User $recipient, User $sender, Bet $bet): Notification
    {
        $matchInfo = $bet->getMatch() 
            ? $bet->getMatch()->getHomeTeam()->getName() . ' vs ' . $bet->getMatch()->getAwayTeam()->getName()
            : 'Pari personnalisé';

        $notification = new Notification();
        $notification->setRecipient($recipient);
        $notification->setSender($sender);
        $notification->setType('bet_accepted');
        $notification->setTitle('Pari accepté');
        $notification->setMessage($sender->getName() . ' a accepté votre pari sur ' . $matchInfo);
        $notification->setBet($bet);
        $notification->setIcon('✅');
        $notification->setMetadata([
            'betId' => $bet->getId(),
            'matchInfo' => $matchInfo,
            'totalPot' => $bet->getTotalPot()
        ]);

        $this->em->persist($notification);
        $this->em->flush();

        return $notification;
    }

    /**
     * Créer une notification de refus de pari
     */
    public function createBetRefusedNotification(User $recipient, User $sender, Bet $bet): Notification
    {
        $matchInfo = $bet->getMatch() 
            ? $bet->getMatch()->getHomeTeam()->getName() . ' vs ' . $bet->getMatch()->getAwayTeam()->getName()
            : 'Pari personnalisé';

        $notification = new Notification();
        $notification->setRecipient($recipient);
        $notification->setSender($sender);
        $notification->setType('bet_refused');
        $notification->setTitle('Pari refusé');
        $notification->setMessage($sender->getName() . ' a refusé votre pari sur ' . $matchInfo);
        $notification->setBet($bet);
        $notification->setIcon('❌');
        $notification->setMetadata([
            'betId' => $bet->getId(),
            'matchInfo' => $matchInfo
        ]);

        $this->em->persist($notification);
        $this->em->flush();

        return $notification;
    }

    /**
     * Créer une notification de modification de pari
     */
    public function createBetModifiedNotification(User $recipient, Bet $bet, string $modifications): Notification
    {
        $matchInfo = $bet->getMatch() 
            ? $bet->getMatch()->getHomeTeam()->getName() . ' vs ' . $bet->getMatch()->getAwayTeam()->getName()
            : 'Pari personnalisé';

        $notification = new Notification();
        $notification->setRecipient($recipient);
        $notification->setSender($bet->getUser());
        $notification->setType('bet_modified');
        $notification->setTitle('Pari modifié');
        $notification->setMessage('Le pari sur ' . $matchInfo . ' a été modifié : ' . $modifications);
        $notification->setBet($bet);
        $notification->setIcon('✏️');
        $notification->setMetadata([
            'betId' => $bet->getId(),
            'matchInfo' => $matchInfo,
            'modifications' => $modifications
        ]);

        $this->em->persist($notification);
        $this->em->flush();

        return $notification;
    }

    /**
     * Créer une notification d'annulation de pari
     */
    public function createBetCancelledNotification(User $recipient, Bet $bet): Notification
    {
        $matchInfo = $bet->getMatch() 
            ? $bet->getMatch()->getHomeTeam()->getName() . ' vs ' . $bet->getMatch()->getAwayTeam()->getName()
            : 'Pari personnalisé';

        $notification = new Notification();
        $notification->setRecipient($recipient);
        $notification->setSender($bet->getUser());
        $notification->setType('bet_cancelled');
        $notification->setTitle('Pari annulé');
        $notification->setMessage('Le pari sur ' . $matchInfo . ' a été annulé');
        $notification->setBet($bet);
        $notification->setIcon('🚫');
        $notification->setMetadata([
            'betId' => $bet->getId(),
            'matchInfo' => $matchInfo
        ]);

        $this->em->persist($notification);
        $this->em->flush();

        return $notification;
    }

    /**
     * Créer une notification de résultat de match
     */
    public function createMatchResultNotification(User $recipient, Bet $bet, bool $isWinner, int $tokensWon = 0): Notification
    {
        $match = $bet->getMatch();
        $matchInfo = $match->getHomeTeam()->getName() . ' vs ' . $match->getAwayTeam()->getName();
        
        $title = $isWinner ? 'Vous avez gagné ! 🎉' : 'Match terminé';
        $message = $isWinner 
            ? 'Vous avez gagné votre pari sur ' . $matchInfo . ' ! +' . $tokensWon . ' jetons'
            : 'Votre pari sur ' . $matchInfo . ' est perdu';

        $notification = new Notification();
        $notification->setRecipient($recipient);
        $notification->setType('match_result');
        $notification->setTitle($title);
        $notification->setMessage($message);
        $notification->setBet($bet);
        $notification->setMatch($match);
        $notification->setIcon($isWinner ? '🏆' : '😞');
        $notification->setMetadata([
            'betId' => $bet->getId(),
            'matchInfo' => $matchInfo,
            'isWinner' => $isWinner,
            'tokensWon' => $tokensWon
        ]);

        $this->em->persist($notification);
        $this->em->flush();

        return $notification;
    }

    /**
     * Envoyer des notifications à plusieurs utilisateurs
     */
    public function notifyMultipleUsers(array $recipients, callable $notificationCreator): array
    {
        $notifications = [];
        
        foreach ($recipients as $recipient) {
            $notification = $notificationCreator($recipient);
            $notifications[] = $notification;
        }

        return $notifications;
    }
}