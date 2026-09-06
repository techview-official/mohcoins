<?php

namespace App\Exception;
 
use Exception;

class InsufficientBalanceException extends WalletException 
{
    public function __construct() {
        parent::__construct('Insufficient wallet balance.');
    }
}