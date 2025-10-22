<?php

namespace App\EventSubscriber;

use App\Event\ActionCreatedEvent;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
//use Symfony\Component\HttpKernel\Event\FilterResponseEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use App\Event\UserActivatedEvent;
use App\Event\UserForgotPasswordEvent;
use App\Event\UserPasswordChangeEvent;
use App\Event\UserSignupEvent;
use App\Services\AppMailer;
use Symfony\Contracts\Translation\TranslatorInterface;
use App\Service\MailerService;

class MailSubscriber implements EventSubscriberInterface
{
    protected $mailer;
    protected $logger;
    protected $container;
    protected $translator;
    private $em;
    private MailerService $mailerService;

    public function __construct(EntityManagerInterface $em, MailerService $mailerService, AppMailer $mailer, TranslatorInterface $translator, LoggerInterface $logger, ContainerInterface $container)
    {
        $this->mailer = $mailer;
        $this->logger = $logger;
        $this->container = $container;
        $this->translator = $translator;
        $this->em = $em;
        $this->mailerService = $mailerService;

    }

    public static function getSubscribedEvents()
    {
        return [
            KernelEvents::RESPONSE => [
                ['onKernelResponsePre', 10],
                ['onKernelResponsePost', -10],
            ],
            UserSignupEvent::NAME => 'onUserSignup',
            UserPasswordChangeEvent::NAME => 'onPasswordChange',
            UserForgotPasswordEvent::NAME => 'onForgotPassword',

        ];
    }

    public function onKernelResponsePre(ResponseEvent $event)
    {
        // ...
    }

    public function onKernelResponsePost(ResponseEvent $event)
    {
        // ...
    }


    public function onActionCreated(ActionCreatedEvent $event){
        $action = $event->getAction();
        $this->mailer->send([
            'type'       => 'emails/action-created',
            'action'     => $action,
            'recipients' => [$action->getResource()->getEmail()],
            'subject'    => $this->translator->trans('email.actionreceive.title', [], 'email'),
            'urlaction'  => $this->container->getParameter('app_client_url').
                            $this->container->getParameter('uri_action_notif'),
        ]);
        $this->logger->info(sprintf('New action #%s signed up with email %s', $action->getId(), $action->getResource()->getEmail()));
    }

    /**
     * Send an Email Notification to the User to activate their email
     * And Log this event to our logging services.
     * @param \App\Event\User\UserSignupEvent $event
     */
    public function onUserSignup(UserSignupEvent $event)
    {
        $user = $event->getUser();
        $this->mailer->send([
            'type' => 'emails/user-activation',
            'user' => $user,
            'recipients' => [$user->getEmail()],
            'subject' => $this->translator->trans('email.registration.title', [], 'email'),
            'urlconfirmation' => $this->container->getParameter('app_client_url').
                                 $this->container->getParameter('uri_confirmation_registration').
                                 $user->getConfirmationToken(),
            'code' => $user->getConfirmationToken(),
        ]);
        $this->logger->info(sprintf(
            'New User #%s signed up with email %s', $user->getId(), $user->getEmail())
        );
    }

    /**
     * Send an Email Notification to the User to activate their email
     * And Log this event to our logging services.
     *
     * @param \App\Event\User\UserSignupEvent $event
     */
    public function onPasswordChange(UserPasswordChangeEvent $event)
    {
        $user = $event->getUser();
        $this->mailer->send([
            'type' => 'emails/user-password-changed',
            'user' => $user,
            'recipients' => [$user->getEmail()],
            'subject' => $this->translator->trans('email.passwordchanged.title', [], 'email'),
            'urlconfirmation' => $this->container->getParameter('app_client_url').
                                 $this->container->getParameter('uri_login'),
        ]);
        $this->logger->info(sprintf(
            'User %s changed their password', $user->__toString())
        );
    }

    /**
     * When a User has forgotten their password, send a link via email for them
     * to properly reset their password after clicking said link..
     *
     * @param \App\Event\User\UserForgotPasswordEvent $event
     */
    public function onForgotPassword(UserForgotPasswordEvent $event)
    {
        $this->logger->info('===> EVENT: UserForgotPasswordEvent triggered');
        $user = $event->getUser();
        $this->mailerService->send([
            'type' => 'user-forgot-password',
            'user' => $user,
            'recipients' => [$user->getEmail()],
            'subject' => $this->translator->trans('email.resetpwd.title', [], 'email'),
            'urlconfirmation' => $this->container->getParameter('app_client_url') .
                                $this->container->getParameter('uri_reset_password') .
                                $user->getPasswordResetToken(),
            'code' => $user->getPasswordResetToken(),
        ]);
        $this->logger->info(sprintf(
            'User %s requested a password change', $user->__toString())
        );
    }

    /**
     * User has activated, send an email with an update and confirmation.
     *
     * @param \App\Event\User\UserActivatedEvent $event
     */
    public function onUserActivation(UserActivatedEvent $event)
    {
        $user = $event->getUser();
        $this->mailer->send([
            'type' => 'emails/user-activated',
            'user' => $user,
            'recipients' => [$user->getEmail()],
            'subject' => $this->translator->trans('email.useractivated.title', [], 'email'),
            'urlconfirmation' => $this->container->getParameter('app_client_url').
                                 $this->container->getParameter('uri_login'),
        ]);
        $this->logger->info(sprintf(
            'User %s has been activated.', $user->__toString())
        );
    }
    

    
}
