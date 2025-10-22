<?php

namespace App\Event;

//use Symfony\Component\EventDispatcher\Event;
use Symfony\Contracts\EventDispatcher\Event;
use App\Entity\Bet;

/**
 * Class BetRespondedEvent.
 */
class BetRespondedEvent extends Event
{
    const NAME = 'bet.response';
    protected $bet;

    public function __construct(Bet $bet)
    {
        $this->bet = $bet;
    }

    public function getBet()
    {
        return $this->bet;
    }
}
