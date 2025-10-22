<?php

namespace App\Controller;

use Stripe\Stripe;
use Stripe\Webhook;
use App\Entity\User;
use App\Entity\Payment;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class StripeWebhookController extends AbstractController
{
    private $em;

    public function __construct(EntityManagerInterface $em)
    {
        $this->em = $em;
    }

    private function getTokensForPack($packType): int
    {
        switch ($packType) {
            case 'free':
                return 10;
            case 'premium':
                return 25;
            case 'gold':
                return 50;
            default:
                return 0;
        }
    }

    /**
     * @Route("/api/webhook/stripe", name="stripe_webhook", methods={"POST"})
     */
    public function handleStripeWebhook(Request $request): JsonResponse
    {
        $stripeSecretKey = $_ENV['STRIPE_SECRET_KEY'];
        Stripe::setApiKey($stripeSecretKey); // Remplace par ta clé secrète Stripe
        
        $endpointSecret = 'whsec_hMkXBShRCWElB77a2bOzHrEgYawiKIbs';
        $payload = $request->getContent();
        $sigHeader = $request->headers->get('stripe-signature');

        try {
            $event = Webhook::constructEvent($payload, $sigHeader, $endpointSecret);
        } catch (\Exception $e) {
            return new JsonResponse(['error' => 'Signature invalide'], 400);
        }

        if ($event->type === 'checkout.session.completed') {
            $session = $event->data->object;

            if ($session->payment_status === 'paid') {
                $userId = $session->metadata->userId ?? null;
                $packType = $session->metadata->packType ?? 'free';
                $amountPaid = $session->metadata->amount ?? ($session->amount_total / 100);

                if ($userId) {
                    $user = $this->em->getRepository(User::class)->find($userId);

                    if ($user) {
                        $tokensToAdd = $this->getTokensForPack($packType);
                        $user->setTokens($user->getTokens() + $tokensToAdd);

                        // Facultatif : enregistrer l'historique du paiement
                        $payment = new Payment();
                        $payment->setAmount($amountPaid);
                        $payment->setPaymentDate(new \DateTime());
                        $payment->setStatus('success');
                        $payment->setUser($user);
                        $payment->setPaymentMethod('Stripe');
                        $payment->setStripePaymentId($session->id);
                        $this->em->persist($payment);

                        $this->em->persist($user);
                        $this->em->flush();
                    }
                }
            }
        }

        return new JsonResponse(['message' => 'Webhook Stripe traité avec succès']);
    }
}


/* TO DOOOOOOOOOOOOOOOOOO après 
changer l'url du webhook sur stripe https://dashboard.stripe.com/test/workbench/webhooks/we_1R6LvKFLfoFgeSiXGjYgVbtw/edit
quand on deploi le projet en https il doit etre public on peut pas le faire avec localhost:8000" 
et ici on continu le traietement
voir image envoyé à moi sur whatsapp le 28-07
*/
