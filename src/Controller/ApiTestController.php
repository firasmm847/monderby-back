<?php

namespace App\Controller;

use App\Services\SportApiService;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Request;

final class ApiTestController
{
    private SportApiService $sportApiService;

    public function __construct(SportApiService $sportApiService)
    {
        $this->sportApiService = $sportApiService;
    }

    public function __invoke(Request $request)
    {
        $leagues = $this->sportApiService->fetchLeagues();
        return $leagues;
    }
}
