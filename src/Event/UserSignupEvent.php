<?php

namespace App\Event;

//use Symfony\Component\EventDispatcher\Event;
use Symfony\Contracts\EventDispatcher\Event;
use App\Entity\User;

/**
 * Class UserSignupEvent.
 */
class UserSignupEvent extends Event
{
    const NAME = 'user.signup';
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
