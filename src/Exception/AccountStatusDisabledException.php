<?php

namespace App\Exception;

use Symfony\Component\HttpKernel\Exception\HttpException;

class AccountStatusDisabledException extends HttpException
{
    /**
     * Constructor.
     *
     * @param string     $message  The internal exception message
     * @param \Exception $previous The previous exception
     * @param int        $code     The internal exception code
     */
    public function __construct($message = null, \Exception $previous = null, $code = 400)
    {
        parent::__construct(403, $message, $previous, [], $code);
    }
}
