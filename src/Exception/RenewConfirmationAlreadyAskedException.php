<?php

namespace App\Exception;

use Symfony\Component\HttpKernel\Exception\HttpException;

class RenewConfirmationAlreadyAskedException extends HttpException
{
    /**
     * Constructor.
     *
     * @param string     $message  The internal exception message
     * @param \Exception $previous The previous exception
     * @param int        $code     The internal exception code
     */
    public function __construct($message = null, \Exception $previous = null, $code = 403)
    {
        parent::__construct($code, $message, $previous, [], $code);
    }
}
