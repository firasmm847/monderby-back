<?php

namespace App\Event;

//use Symfony\Component\EventDispatcher\Event;
use Symfony\Contracts\EventDispatcher\Event;
use App\Entity\User;

/**
 * Class UserPasswordChangeEvent.
 */
class UserPasswordChangeEvent extends Event
{
    const NAME = 'user.password_change';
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
