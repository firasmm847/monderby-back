<?php

namespace App\Controller;
use Symfony\Component\HttpFoundation\Request;
use App\Services\AppMailer;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Stripe\Stripe;

final class CheckoutCancelAction
{
    protected $mailer;
    protected $container;

    public function __construct(AppMailer $mailer, ContainerInterface $container)
    {
        $this->mailer      = $mailer;
        $this->container   = $container;
    }

    public function __invoke(Request $request)
    {

    }
}
