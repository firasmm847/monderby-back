<?php

namespace App\Controller;
use App\Services\StripeService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use App\Services\AppMailer;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouterInterface;
use Stripe\Stripe;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;


final class Checkout2Action
{
    protected $mailer;
    protected $container;
    protected $router;
    protected $stripeService;
    protected $em;
    private $user;

    public function __construct(EntityManagerInterface $entityManager, TokenStorageInterface $tokenStorage, StripeService $stripeService, RouterInterface $router, AppMailer $mailer, ContainerInterface $container)
    {
        $this->mailer        = $mailer;
        $this->container     = $container;
        $this->router        = $router;
        $this->stripeService = $stripeService;
        $this->em            = $entityManager;
        $this->user = $tokenStorage->getToken()->getUser();
    }

    public function getTokensForPack($packType)
    {
        switch ($packType) {
             case 'pack_500' : return 500;
             case 'pack_1500' : return 1500;
             case 'pack_5000' : return 5000;
             case 'pack_10000' : return 10000;
            default : 0;
        };
    }

    public function getAmountForPack($packType)
    {
        switch ($packType) {
             case 'pack_500' : return 299;     // 2.99€
             case 'pack_1500' : return 599;    // 5.99€
             case 'pack_5000' : return 1499;   // 14.99€
             case 'pack_10000' : return 2499;  // 24.99€
            default : throw new \InvalidArgumentException('Invalid pack type');
        };
    }

    public function __invoke(Request $request)
    {
        $customerEmail = $this->user->getEmail();
        $userId = $this->user->getId();
        $data = json_decode($request->getContent(), true);
        $token = $data['token'] ?? null;
        $packType = $data['packType'] ?? null;
        $storageAdded = $this->getTokensForPack($packType);
        $amount = $this->getAmountForPack($packType);
        //$price = $data['price']; // Récupérer le prix envoyé depuis Angular

        try {
            $session = $this->stripeService->createPaymentSession($amount, $packType, $customerEmail, $userId);
            return new JsonResponse(['id' => $session->id]);
        } catch (\Exception $e) {
            return new JsonResponse(['error' => $e->getMessage()], 500);
        }
        /*
        $pack = $request->get('pack');

        $data = json_decode($request->getContent(), true);
        $token = $data['token'] ?? null;
        $packType = $data['packType'] ?? null;
        $tokensToAdd = $this->getTokensForPack($packType);
        $amount = $this->getAmountForPack($packType);

        $stripeSecretKey = $_ENV['STRIPE_SECRET_KEY'];
        Stripe::setApiKey($stripeSecretKey); // Remplace par ta clé secrète Stripe
        
        try {
            $charge = Charge::create([
                'amount' => $amount, // Montant en cents
                'currency' => 'usd',
                'description' => 'Achat test',
                'source' => $token,
            ]);
            $payment = new Payment();
            $payment->setAmount($charge->amount / 100); // Montant en dollars
            $payment->setStatus('success'); 
            $payment->setUser($this->user); 
            $payment->setStripeId($charge->id); // ID du paiement Stripe
            
            $user = $this->em->getRepository(User::class)->findOneBy(['id' => $this->user->getId()]);
            $user->setTokens($user->getTokens() + $tokensToAdd);
            $this->em->persist($payment);
            $this->em->persist($user);
            $this->em->flush();

            return new JsonResponse(['status' => 'success', 'charge' => $charge]);
        } catch (\Exception $e) {
            return new JsonResponse(['status' => 'error', 'message' => $e->getMessage()], 500);
        }*/
    }
}
