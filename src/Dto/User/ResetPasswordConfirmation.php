<?php

namespace App\Dto\User;

use Symfony\Component\Validator\Constraints as Assert;

final class ResetPasswordConfirmation
{
    /**
     * @var string
     * @Assert\NotBlank()
     */
    public $passwordResetToken;

    /**
     * @var string
     * @Assert\NotBlank(message="Password cannot be empty")
     * @Assert\Length(
     *      min = 6,
     *      max = 25,
     *      minMessage = "Votre mot de passe doit contenir au moins {{ limit }} caractères",
     *      maxMessage = "Votre mot de passe ne peut pas dépasser plus de {{ limit }} caractères"
     * )
     */
    public $plainPassword;
}
