<?php

namespace App\EntityListener;

use Doctrine\ORM\Event\LifecycleEventArgs;
use Doctrine\ORM\Event\PreUpdateEventArgs;
use Doctrine\ORM\Event\PostFlushEventArgs;
use App\Entity\Bet;
use App\Entity\Notification;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use App\Event\BetRespondedEvent;

class BetCreationListener
{
    private EventDispatcherInterface $dispatcher;
    private array $pendingNotifs = [];

    public function __construct(EventDispatcherInterface $dispatcher)
    {
        $this->dispatcher = $dispatcher;
    }
    
    /**
     * This will be called on newly created entities.
     */
    public function prePersist(Bet $entity, LifecycleEventArgs $args)
    {
        if ($entity instanceof Bet) {
            $user = $entity->getUser();
        
            // Vérifier que l'utilisateur a assez de jetons
            if ($user->getTokens() < $entity->getTokenAmount()) {
                throw new BadRequestHttpException('Jetons insuffisants');
            }

            // Débiter les jetons
            $user->setTokens($user->getTokens() - $entity->getTokenAmount());
        }
    }

    public function postPersist(Bet $bet, LifecycleEventArgs $event)
    {
        $em = $event->getEntityManager();

        // Vérifier qu'il y a bien un invité
        /*if ($bet->getInvitedUser()) {
            $notif = new Notification();
            $notif->setUser($bet->getUser()); // le destinataire de la notif
            $notif->setUsernotified($bet->getInvitedUser());
            $notif->setType("create");
            $notif->setBet($bet);

            $em->persist($notif);
            $em->flush();
        }*/
    }

    
    /*public function preUpdate(Bet $bet, PreUpdateEventArgs $event)
    {
        $em = $event->getEntityManager();

        // Vérifie si invitedChoice est passé de null à une valeur
        if ($event->hasChangedField('invitedChoice') && $event->getOldValue('invitedChoice') === null) {
            $this->dispatcher->dispatch(new BetRespondedEvent($bet), BetRespondedEvent::NAME);
        }
    }*/

    



}
