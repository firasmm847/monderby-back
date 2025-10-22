<?php
// src/Controller/PaymentController.php
namespace App\Controller;

use Stripe\Stripe;
use Stripe\Charge;
use App\Entity\Payment;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

final class PaymentController
{
    private $em;
    private $user;
    private $authorizationChecker;
    private $stripeSecretKey;

    public function __construct(EntityManagerInterface $em, TokenStorageInterface $tokenStorage, AuthorizationCheckerInterface $authChecker, ParameterBagInterface $params)
    {
        $this->em = $em;
        $this->user = $tokenStorage->getToken()->getUser();
        $this->authorizationChecker = $authChecker;
        //$this->stripeSecretKey = $params->get('stripe_key_dev'); // Récupère la clé secrète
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
        $pack = $request->get('pack');
        // Vérifie les autorisations
        if (!$this->authorizationChecker->isGranted('ROLE_USER')) {
            throw new BadRequestHttpException('Access denied');
        }

        $data = json_decode($request->getContent(), true);
        $token = $data['token'] ?? null;
        $packType = $data['packType'] ?? null;
        $tokensToAdd = $this->getTokensForPack($packType);
        $amount = $this->getAmountForPack($packType);

        if (!$token) {
            throw new BadRequestHttpException('"token" is required');
        }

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
        }
    }
}
