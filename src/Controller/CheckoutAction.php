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


final class CheckoutAction
{
    protected $mailer;
    protected $container;
    protected $router;
    protected $stripeService;
    protected $em;

    public function __construct(EntityManagerInterface $entityManager, StripeService $stripeService, RouterInterface $router, AppMailer $mailer, ContainerInterface $container)
    {
        $this->mailer        = $mailer;
        $this->container     = $container;
        $this->router        = $router;
        $this->stripeService = $stripeService;
        $this->em            = $entityManager;
    }

    public function __invoke(Request $request)
    {

        $user = $this->em->getRepository("App:User")->findOneBy(["email"=>"mimounfiras1994@gmail.com"]);
       // echo $this->stripeService->createOrGetCustomer($user);


        //$userCompany        = $user->getUserCompanies();
        $this->stripeService->createSubscription($user->getCompany());
        //die('ok');

        Stripe::setApiKey('pk_test_51R22CFFS8kUFVqJj4cE66DnsTM1xsCqvOPSU1mOCpySLeQRospuLJUmpPl1B0RZgtsYyOEdMJiwBC3BTvFWaqm5Y00OA1aOX3Z');

        $success_url = $this->router->generate('api_users_checkoutSuccess_collection', [], UrlGeneratorInterface::ABSOLUTE_URL);
        $cancel_url  = $this->router->generate('api_users_checkoutCancel_collection', [], UrlGeneratorInterface::ABSOLUTE_URL);
        $idSubscribe = uniqid();

        try {
            $prices = \Stripe\Price::all([
                // retrieve lookup_key from form data POST body
                'lookup_keys' => [$_POST['lookup_key']],
                'expand' => ['data.product']
            ]);


            $checkout_session = \Stripe\Checkout\Session::create([
                'line_items' => [[
                    'price' => $prices->data[0]->id,
                    'quantity' => 10,
                ]],
                'mode' => 'subscription',
                'success_url' => $success_url,
                'cancel_url' => $cancel_url,
            ]);

            header("HTTP/1.1 303 See Other");
            header("Location: " . $checkout_session->url);
        } catch (Error $e) {
            http_response_code(500);
            echo json_encode(['error' => $e->getMessage()]);
        }


        return new RedirectResponse($checkout_session->url);
       // return $this->redirect($session->url, 303);
        // return ["result"=>true];
    }
}
