<?php

namespace App\Service;

use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\DependencyInjection\ContainerAwareTrait;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Twig\Environment;

class MailerService
{
    private MailerInterface $mailer;
    private Environment $twig;

    public function __construct(MailerInterface $mailer, Environment $twig)
    {
        $this->mailer = $mailer;
        $this->twig = $twig;
    }

    public function send(array $options): void
    {
        $email = (new TemplatedEmail())
            ->from('contact@vetasource.com')
            ->to(...$options['recipients'])
            ->subject($options['subject'])
            ->htmlTemplate(sprintf('emails/%s.html.twig', $options['type']))
            ->context($options);

        $this->mailer->send($email);
    }
}
