<?php

namespace App\Dto\User;

use Symfony\Component\Validator\Constraints as Assert;

final class UserConfirmation
{
    /**
     * Identifiant d'un utilisateu.
     */
    private $id;

    /**
     * @var string
     * @Assert\NotBlank()
     */
    public $confirmationToken;
}
