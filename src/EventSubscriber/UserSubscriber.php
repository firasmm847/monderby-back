<?php

namespace App\EventSubscriber;

use App\Event\UserForgotPasswordEvent;
use App\Event\UserPasswordChangeEvent;
use App\Event\UserActivatedEvent;
use App\Event\UserSignupEvent;
use App\Event\UserAddedCompanyEvent;
use App\Event\CompanyCreatedEvent;
use App\Event\BetRespondedEvent;
use App\Entity\User;
use App\Entity\Notification;
use App\Services\AppHelper;
use App\Exception\JWTExpiredTokenException;
use App\Exception\UserNotFoundException;
use App\Exception\UserAlreadyActivatedException;
use App\Exception\ResetPasswordAlreadyAskedException;
use App\Exception\RenewConfirmationAlreadyAskedException;
use ApiPlatform\Core\EventListener\EventPriorities;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ViewEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Security\Core\Encoder\UserPasswordEncoderInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\DependencyInjection\ContainerInterface;
use App\Exception\PasswordNotValidException;
use App\Exception\OldAndNewPasswordSameException;
use Lexik\Bundle\JWTAuthenticationBundle\Events;
use Lexik\Bundle\JWTAuthenticationBundle\Event\AuthenticationSuccessEvent;
use App\Exception\UserNotActivatedException;
use App\Exception\UserBannedException;
use App\Services\UserService;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Contracts\Translation\TranslatorInterface;
use App\Service\MailerService;



final class UserSubscriber implements EventSubscriberInterface
{
    private $em;
    private $dispatcher;
    private $apphelpers;
    private $passwordEncoder;
    private $container;
    private $userService;
    private $translator;
    private MailerService $mailerService;

    public function __construct(EntityManagerInterface $em,
                                EventDispatcherInterface $dispatcher,
                                AppHelper $apphelpers,
                                UserPasswordEncoderInterface $passwordEncoder,
                                ContainerInterface $container,
                                UserService $userService,
                                MailerService $mailerService,
                                TranslatorInterface $translator)
    {
        $this->em = $em;
        $this->dispatcher = $dispatcher;
        $this->apphelpers = $apphelpers;
        $this->passwordEncoder = $passwordEncoder;
        $this->container = $container;
        $this->userService = $userService;
        $this->translator = $translator;
        $this->mailerService = $mailerService;
    }

    public static function getSubscribedEvents()
    {
        return [
            KernelEvents::VIEW => [
                ['onForgotPasswordRequest',         EventPriorities::POST_VALIDATE],
                ['onResetPasswordConfirmation',     EventPriorities::POST_VALIDATE],
                ['onUserConfirmation',              EventPriorities::POST_VALIDATE],
                ['onRenewUserConfirmation',         EventPriorities::POST_VALIDATE],
                ['onRegistrationUser',              EventPriorities::PRE_WRITE],
                ['onUserUpdate',                    EventPriorities::PRE_WRITE],
            ],
            //BetRespondedEvent::NAME => 'onBetResponded',
            KernelEvents::REQUEST => ['getMyOwnContact', EventPriorities::PRE_READ],
            Events::AUTHENTICATION_SUCCESS => 'onAuthenticationSuccessResponse',
        ];
    }

    
    /*public function onBetResponded(BetRespondedEvent $event){
        $bet = $event->getBet();
        $notif = new Notification();
        $notif->setUser($bet->getInvitedUser());
        $notif->setUsernotified($bet->getUser());
        $notif->setType('response');
        $notif->setBet($bet);

        $this->em->persist($notif);
        $this->em->flush();
    }*/

    public function onForgotPasswordRequest(ViewEvent $event)
    {
        $request = $event->getRequest();

        if ('api_forgot_password_requests_post_collection' !== $request->attributes->get('_route')) {
            return;
        }

        $forgotPasswordRequest = $event->getControllerResult();
        $user = $this->em->getRepository(User::class)->findOneByEmail($forgotPasswordRequest->email);
        if ($user) {
            if (null != $user->getPasswordResetExpiresAt()) {
                $datelastreset = $this->apphelpers->retrieveMinuteToDate(
                                        $user->getPasswordResetExpiresAt(),
                                        $this->container->getParameter('app_pwd_reset_confirmation_ttl')
                                    );
                $dateresetreinit = $this->apphelpers->addMinuteToDate(
                                        $datelastreset,
                                        $this->container->getParameter('app_pwd_reset_renew_ask_ttl')
                                   );
                if ($this->apphelpers->isDateSup($dateresetreinit, 'now')) {
                    throw new ResetPasswordAlreadyAskedException(sprintf($this->translator->trans('user.resetpwd.already_requested', array(), 'validators')));
                }
            }

            $six_digit_random_number = random_int(100000, 999999);
            $user->setPasswordResetToken($six_digit_random_number);
            $user->setPasswordResetExpiresAt(new \DateTime('+ '.$this->container->getParameter('app_pwd_reset_confirmation_ttl').' minutes'));
            $this->em->flush();
            //$this->dispatcher->dispatch(new UserForgotPasswordEvent($user), UserForgotPasswordEvent::NAME);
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
            //$this->dispatcher->dispatch(new UserForgotPasswordEvent($user));
            
        } else throw new UserBannedException(sprintf('The user account does not exist, it is not registered.'));

        $event->setResponse(new JsonResponse(null, Response::HTTP_NO_CONTENT));
    }

    public function onResetPasswordConfirmation(ViewEvent $event)
    {
        $request = $event->getRequest();
        if ('api_reset_password_confirmations_post_collection' !== $request->attributes->get('_route')) {
            return;
        }
        $data = $event->getControllerResult();
        $user = $this->em->getRepository(User::class)->findOneByPasswordResetToken($data->passwordResetToken);

        if ($user) {
            if ($this->apphelpers->isDateInf($user->getPasswordResetExpiresAt(), 'now')) {
                throw new JWTExpiredTokenException(sprintf($this->translator->trans('user.resetpwd.token_expired', array(), 'validators')));
            }

            $password = $this->passwordEncoder->encodePassword($user, $data->plainPassword);
            $user->setPassword($password);
            $user->setPasswordResetToken(null);
            $user->setPasswordResetExpiresAt(null);
            $this->em->flush();
            //$this->dispatcher->dispatch(new UserPasswordChangeEvent($user));
            //$this->dispatcher->dispatch(UserPasswordChangeEvent::NAME, new UserPasswordChangeEvent($user));
        } else {
            throw new UserNotFoundException(sprintf($this->translator->trans('user.confirmation.user_token_not_found', array(), 'validators')));
        }
        $event->setResponse(new JsonResponse(null, Response::HTTP_NO_CONTENT));
    }

    public function onUserConfirmation(ViewEvent $event)
    {
        $request = $event->getRequest();
        if ('api_user_confirmations_post_collection' !== $request->attributes->get('_route')) {
            return;
        }

        $data = $event->getControllerResult();
        $user = $this->em->getRepository(User::class)->findOneByConfirmationToken($data->confirmationToken);
        if ($user) {
            if ($user->getIsEnabled()) {
                throw new UserAlreadyActivatedException(sprintf($this->translator->trans('user.confirmation.user_already_activated', array(), 'validators')));
            }

            $user->setIsEnabled(true);
            $this->em->flush();
            //$this->dispatcher->dispatch(new UserActivatedEvent($user));
            //$this->dispatcher->dispatch(UserActivatedEvent::NAME, new UserActivatedEvent($user));
        } else {
            throw new UserNotFoundException(sprintf($this->translator->trans('user.confirmation.user_token_not_found', array(), 'validators')));
        }
        $event->setResponse(new JsonResponse(null, Response::HTTP_NO_CONTENT));
    }

    public function onRenewUserConfirmation(ViewEvent $event)
    {
        $request = $event->getRequest();
        if ('api_renew_user_confirmations_post_collection' !== $request->attributes->get('_route')) {
            return;
        }

        $data = $event->getControllerResult();
        $user = $this->em->getRepository(User::class)->findOneByEmail($data->email);
        if ($user) {
            if ($user->getIsEnabled()) {
                throw new UserAlreadyActivatedException(sprintf($this->translator->trans('user.activation.already_activated', array(), 'validators')));
            }

            if (null != $user->getConfirmationRequestEmail()) {
                $dateresetreinit = $this->apphelpers->addMinuteToDate(
                                            $user->getConfirmationRequestEmail(),
                                            $this->container->getParameter('app_confirmation_request_ttl')
                                       );

                if ($this->apphelpers->isDateSup($dateresetreinit, 'now')) {
                    throw new RenewConfirmationAlreadyAskedException($this->translator->trans('user.resetpwd.already_requested_pwd', array(), 'validators'));
                }
            }

            $user->setConfirmationRequestEmail(new \DateTime('now'));
            $this->em->flush();
            //$this->dispatcher->dispatch(new UserSignupEvent($user));

            //$this->dispatcher->dispatch(UserSignupEvent::NAME, new UserSignupEvent($user));
        } else {
            throw new UserNotFoundException(sprintf($this->translator->trans('user.email.user_email_not_found', array(), 'validators')));
        }
        $event->setResponse(new JsonResponse(null, Response::HTTP_NO_CONTENT));
    }

    public function onRegistrationUser(ViewEvent $event)
    {
        $user = $event->getControllerResult();
        $request = $event->getRequest();
        if (
            'api_users_post_collection' !== $request->attributes->get('_route') &&
            'api_users_register_collection' !== $request->attributes->get('_route')
        ) {
            return;
        }
        $referralCode = $user->getReferralCode();
        $password = $this->passwordEncoder->encodePassword($user, $user->getPlainPassword());
        $user->setFullName($user->getGivenName().' '.$user->getFamilyName());
        $user->setPassword($password);
        $user->setTokens(10);
        $user->setConfirmationToken(bin2hex(random_bytes(20)));
        $user->setReferralCode(strtoupper(substr(uniqid(), -8)));
        if ($referralCode) {
            $referrer = $this->em->getRepository(User::class)->findOneBy(['referralCode' => $referralCode]);
            if ($referrer) {
                $user->setUsedReferralCode($referrer->getReferralCode());

                // Optionnel : récompenser le parrain
                $referrer->setTokens($referrer->getTokens() + 5); // Par exemple
                $this->em->persist($referrer);
            }
        }
        $this->em->persist($user);
        $this->em->flush();
        /*$this->mailerService->sendEmail(
            $user->getEmail(),
            'Bienvenue sur notre plateforme !',
            '<p>Bonjour ' . $user->getFullName() . ',</p><p>Merci pour votre inscription.</p>'
        );*/
        $this->mailerService->send([
            'type' => 'user-activation',
            'user' => $user,
            'recipients' => [$user->getEmail()],
            'subject' => $this->translator->trans('email.registration.title', [], 'email'),
            'urlconfirmation' => $this->container->getParameter('app_client_url') .
                                $this->container->getParameter('uri_confirmation_registration') .
                                $user->getConfirmationToken(),
            'code' => $user->getConfirmationToken(),
        ]);
    }

    public function onUserUpdate(ViewEvent $event)
    {
        $user = $event->getControllerResult();
        $request = $event->getRequest();
        if ('api_users_put_item' !== $request->attributes->get('_route')) {
            return;
        }
        if (null != $user->getPlainPassword() || null != $user->getOldPassword()) {
            if (null != $user->getOldPassword() &&
                !$this->passwordEncoder->isPasswordValid($user, $user->getOldPassword())) {

                throw new PasswordNotValidException($this->translator->trans('user.login.old_password_not_valid', array(), 'validators'));
            }

            if (null != $user->getOldPassword() && $user->getPlainPassword() &&
                $this->passwordEncoder->isPasswordValid($user, $user->getPlainPassword())) {

                throw new OldAndNewPasswordSameException($this->translator->trans('user.login.old_password_not_ok', array(), 'validators'));
            }

            //Change password
            if (null != $user->getPlainPassword() && null != $user->getOldPassword()) {
                $password = $this->passwordEncoder->encodePassword($user, $user->getPlainPassword());
                $user->setPassword($password);
            }
        }

        //Change GivenName or FamilyName
        $fullname = $user->getGivenName().' '.$user->getFamilyName();
        $user->setFullName($fullname);
        $this->em->persist($user);
        $this->em->flush();
        
    }

    /**
     * Add public data to the authentication response.
     *
     * @param AuthenticationSuccessEvent $event
     */
    public function onAuthenticationSuccessResponse(AuthenticationSuccessEvent $event)
    {
        $data = $event->getData();
        $user = $event->getUser();
        if (!$user instanceof User) {
            return;
        }

        if (!$user->getIsEnabled()) {
            throw new UserNotActivatedException(sprintf($this->translator->trans('user.login.account_not_enabled', array(), 'validators')));
        }

        if ($user->getIsBanned()) {
            throw new UserBannedException(sprintf('The account user is disabled.'));
        }

        $data['id'] = $user->getId();
        $data['email'] = $user->getEmail();
        $data['gender'] = $user->getGender();
        $data['givenName'] = $user->getGivenName();
        $data['familyName'] = $user->getFamilyName();
        $data['fullName'] = $user->getFullName();
        $data['country'] = $user->getCountry();
        $data['imageUrl'] = $user->getImageUrl();
        $data['dateCreated'] = $user->getDateCreated();
        $data['tokens'] = $user->getTokens();
        $data['roles'] = $user->getRoles();
        $event->setData($data);
    }

    public function getMyOwnContact(RequestEvent $event)
    {
        $request = $event->getRequest();
        if ('api_users_get_collection' !== $request->attributes->get('_route')) {
            return;
        }
    }
}
