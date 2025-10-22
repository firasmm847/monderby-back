<?php

namespace App\Event;

use App\Entity\Action;
//use Symfony\Component\EventDispatcher\Event;
use Symfony\Contracts\EventDispatcher\Event;
use App\Entity\Message;

/**
 * Class MessageReceivedEvent.
 */
class ActionCreatedEvent extends Event
{
    const NAME = 'user.action_created';
    protected $action;

    public function __construct(Action $action)
    {
        $this->action = $action;
    }

    public function getAction()
    {
        return $this->action;
    }
}
