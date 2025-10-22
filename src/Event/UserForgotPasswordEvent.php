<?php

namespace App\Event;

use Symfony\Contracts\EventDispatcher\Event;
use App\Entity\User;

/**
 * Class UserForgotPasswordEvent.
 */
class UserForgotPasswordEvent extends Event
{
    const NAME = 'user.forgot_password';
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
