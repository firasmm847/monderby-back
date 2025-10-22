<?php

namespace App\Event;

use Symfony\Contracts\EventDispatcher\Event;
use App\Entity\User;

/**
 * Class UserSignupEvent.
 */
class UserActivatedEvent extends Event
{
    const NAME = 'user.activated';
    protected $user;

    public function __construct(User $user)
    {
        $this->user = $user;
    }

    public function getUser()
    {
        return $this->user;
    }
}
