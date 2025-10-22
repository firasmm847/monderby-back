<?php

namespace App\Services;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\ContainerAwareTrait;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Twig\Environment;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Address;

class AppMailer
{
    use ContainerAwareTrait;
    private MailerInterface $mailer;
    protected $twig;
    protected $logger;
    protected $container;

    /**
     * Define the specifics of an email.
     */
    const EMAIL_MIME_TYPE = 'text/html';

    public function __construct(MailerInterface $mailer, LoggerInterface $logger, ContainerInterface $container, Environment $twig)
    {
        $this->mailer = $mailer;
        $this->logger = $logger;
        $this->container = $container;
        $this->twig = $twig;
    }

    /**
     * Sets the container.
     *
     * @param ContainerInterface|null $container A ContainerInterface instance or null
     */
    public function setContainer(ContainerInterface $container = null)
    {
        $this->container = $container;
    }

    /**
     * @return mixed
     */
    public function getAppEmail()
    {
        return $this->container->getParameter('app_email');
    }

    /**
     * @return mixed
     */
    public function getAppEmailName()
    {
        return $this->container->getParameter('app_email_name');
    }

    /**
     * Prepare an Email message to be sent.
     *
     * @param array $parameters
     *
     * @return \Swift_Mime_MimePart $message
     *
     * @throws \Exception
     */
    public function prepare(array $parameters = [])
    {
        try {
            $recipients = $this->prepareRecipients($parameters['recipients']);
            $message = $this->mailer->createMessage();
            $message->setSubject($this->prepareSubject($parameters))
                    ->setFrom($this->prepareFrom())
                    ->setTo($recipients)
                    ->setBody($this->prepareBody($parameters), self::EMAIL_MIME_TYPE);


            if(isset($parameters["files"]) && count($parameters["files"])>0){
                $files = $parameters["files"];
                foreach ($files as $originalname=>$file)
                {
                    if(file_exists($file)){
                        $message->attach(\Swift_Attachment::fromPath($file)->setFilename($originalname));
                    }
                }
            }

            // die($this->prepareBody($parameters));
            return $message;
        } catch (\Exception $e) {
            $this->logger->error(sprintf('Failed preparing email: %s', $e->getMessage()));
            throw $e;
        }
    }


    /**
     * Prepare an Email message to be sent.
     *
     * @param array $parameters
     *
     * @return \Swift_Mime_MimePart $message
     *
     * @throws \Exception
     */
    public function prepareTransfer(array $parameters = [], $email)
    {
        try {
            $recipients = $this->prepareRecipients($parameters['recipients']);
            $message = $this->mailer->createMessage();
            $message->setSubject($this->prepareSubject($parameters))
                    ->setFrom($email)
                    ->setTo($recipients)
                    ->setBody($this->prepareBody($parameters), self::EMAIL_MIME_TYPE);


            if(isset($parameters["files"]) && count($parameters["files"])>0){
                $files = $parameters["files"];
                foreach ($files as $originalname=>$file)
                {
                    if(file_exists($file)){
                        $message->attach(\Swift_Attachment::fromPath($file)->setFilename($originalname));
                    }
                }
            }

            // die($this->prepareBody($parameters));
            return $message;
        } catch (\Exception $e) {
            $this->logger->error(sprintf('Failed preparing email: %s', $e->getMessage()));
            throw $e;
        }
    }

    /**
     * Send the email.
     *  Placeholder intended to be overriden by more advanced child methods.
     *
     * @param array $parameters are the items parsed in the content of the email
     *
     * @throws \Exception
     */
    public function send(array $parameters = [])
    {
        try {
            $email = (new Email())
                ->from($this->prepareFrom())
                ->to(...$this->prepareRecipients($parameters['recipients']))
                ->subject($this->prepareSubject($parameters))
                ->text($this->prepareBody($parameters));

            if (isset($parameters["files"]) && count($parameters["files"]) > 0) {
                foreach ($parameters["files"] as $originalname => $file) {
                    if (file_exists($file)) {
                        $email->attachFromPath($file, $originalname);
                    }
                }
            }

            $this->mailer->send($email);
            $this->logger->info('Email sent successfully.');

        } catch (\Exception $e) {
            $this->logger->error('Failed sending email: ' . $e->getMessage());
            throw $e;
        }
    }


    /**
     * Send the email.
     *  Placeholder intended to be overriden by more advanced child methods.
     *
     * @param array $parameters are the items parsed in the content of the email
     *
     * @throws \Exception
     */
    public function sendTransfer(array $parameters = [], $email)
    {
        /*
        try {
            $message = $this->prepareTransfer($parameters, $email);
            $this->mailer->send($message);
            $log = sprintf('Email "%s" sent to "%s" ...',
                $message->getHeaders()->get('Subject'),
                (count($parameters['recipients']) > 5) ? sprintf('%s recipients', count($parameters['recipients'])) : implode('', $parameters['recipients'])
            );
            $this->logger->info($log);
        } catch (\Exception $e) {
            $this->logger->error(sprintf('Failed sending email: %s', $e->getMessage()));
            throw $e;
        }
        */
    }

    /**
     * Prepare the email subject.
     *
     * @param array $parameters
     *
     * @return string
     */
    public function prepareSubject(array $parameters = [])
    {
        if (isset($parameters['subject'])) {
            $subject = sprintf('%s', $parameters['subject']);
        } else {
            $subject = $this->container->getParameter('app_email_name');
        }

        return $subject;
    }

    /**
     * Prepare the Email body content.
     *
     * @param array $parameters
     *
     * @return string
     *
     * @throws \Exception
     */
    public function prepareBody(array $parameters = [])
    {
        try {
            // echo $this->twig->render($this->prepareTemplate($parameters), $parameters);
            // die();
            return $this->twig->render($this->prepareTemplate($parameters), $parameters);
        } catch (\Exception $e) {
            $this->logger->error($e->getMessage());
            throw new \Exception($e->getMessage());
        }
    }

    /**
     * Fetch the email template.
     *
     * @param array $parameters
     *
     * @return string
     *
     * @throws \Exception
     */
    public function prepareTemplate(array $parameters = [])
    {

        $type = (isset($parameters['type'])) ? $parameters['type'] : 'default';
        $template = sprintf('%s.html.twig', $type);
        return $template;
    }

    /**
     * Make sure the recipients is always an array.
     *
     * @param $recipients
     *
     * @return array
     */
    public function prepareRecipients($recipients)
    {
        return is_array($recipients) ? $recipients : [$recipients];
    }

    public function prepareFrom()
    {
        return [$this->container->getParameter('app_email') => $this->container->getParameter('app_email_name')];
    }
}
