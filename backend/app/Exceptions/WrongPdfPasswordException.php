<?php

namespace App\Exceptions;

class WrongPdfPasswordException extends StatementException
{
    public function __construct()
    {
        parent::__construct('This PDF needs its password, or the password is wrong.');
    }
}
