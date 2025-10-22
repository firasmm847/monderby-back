<?php

namespace App\Dto\Bet;

use Symfony\Component\Serializer\Annotation\Groups;

final class BetStatsOutput
{
    /**
     * @Groups({"betStats:read"})
     */
    private $totalBets;

    /**
     * @Groups({"betStats:read"})
     */
    public $averageBet;
}
