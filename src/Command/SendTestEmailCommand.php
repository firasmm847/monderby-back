<?php

namespace App\Command;

use App\Service\MailerService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;


class SendTestEmailCommand extends Command
{
    private MailerService $mailerService;
    protected static $defaultName = 'app:test-mail';
    protected static $defaultDescription = 'Envoie un email de test.';

    public function __construct(MailerService $mailerService)
    {
        parent::__construct();
        $this->mailerService = $mailerService;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $to = 'firas6@yopmail.com'; // Mets ici une adresse que tu contrôles
        $subject = 'Test Email';
        $content = 'Ceci est un email de test depuis Symfony Mailer6 .';

        $this->mailerService->sendEmail($to, $subject, $content);
        $output->writeln("Email envoyé à $to");

        return 0;
    }
}
