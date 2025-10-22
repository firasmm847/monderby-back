<?php

namespace App\Dto\User;

use Symfony\Component\Validator\Constraints as Assert;

final class RenewUserConfirmation
{
    /**
     * @var string
     * @Assert\Email
     * @Assert\NotBlank()
     */
    public $email;
}
