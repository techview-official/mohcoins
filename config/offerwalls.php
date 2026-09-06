<?php 

return [
    'adgem' => [
        'secret'        => env('ADGEM_SECRET_KEY'),
        'sub_id'        => 'subId',
        'payout'        => 'payout',
        'signature'     => 'signature',
        'transaction_id'=> 'transaction_id',
        'offer_id'      => 'offer_id',
        'signature_algo'=> 'sha256',
        'ips'           => explode(',', env('ADGEM_IPS', '')),
    ],
    'cpalead' => [
        'secret'        => env('CPALEAD_SECRET_KEY'),
        'sub_id'        => 'subid',
        'payout'        => 'rate',
        'signature'     => 'sig',
        'transaction_id'=> 'trans_id',
        'offer_id'      => 'oid',
        'signature_algo'=> 'sha256',
        'ips'           => explode(',', env('CPALEAD_IPS', '')),
    ],
    'test' => [
        'secret' => 'testsecret',
        'sub_id' => 'subId',  
        'payout' => 'payout',
        'signature' => 'signature',
        'transaction_id' => 'transaction_id',
        'offer_id' => 'offer_id',
        'signature_algo' => 'sha256',
        'ips' => ['127.0.0.1', '::1'],
    ],
];