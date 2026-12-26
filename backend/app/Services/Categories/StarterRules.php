<?php

namespace App\Services\Categories;

use App\Enums\RuleOperator;
use App\Models\User;

/**
 * Copies well-known Indian shops and bank phrases into a new user's own rules.
 */
class StarterRules
{
    /** Category code => keywords. Longer or more exact keywords come before those they contain. */
    private const array KEYWORDS = [
        '5010' => ['instamart', 'blinkit', 'zepto', 'bigbasket', 'jiomart', 'dmart', 'kirana', 'grocery'],
        '5020' => ['swiggy', 'zomato', 'dominos', 'mcdonald', 'burgerking', 'restaurant'],
        '5030' => ['mess@', '/mess', 'tiffin'],
        '5120' => ['electricity', 'mahavitaran', 'msedcl', 'bescom', 'tatapower', 'adanielec'],
        '5130' => ['indanegas', 'bharatgas', 'hpgas', 'mahanagargas'],
        '5210' => ['indianoil', 'hindustanpetroleum', 'bharatpetroleum', 'hpcl', 'bpcl', 'petrol'],
        '5220' => ['uber', 'olacabs', 'rapido'],
        '5230' => ['irctc', 'pmpml', 'bmtc', 'metrorail', 'dmrc', 'msrtc', 'ksrtc'],
        '5310' => ['jioprepaid', 'airtelprepaid', 'airtelrecharge', 'jiorecharge', 'mobilerecharge', 'gpayrecharge', 'vodafoneidea'],
        '5320' => ['actfibernet', 'jiofiber', 'airtelfiber', 'broadband', 'hathway'],
        '5350' => ['netflix', 'spotify', 'hotstar', 'youtube', 'googleplay', 'primevideo', 'playstore', 'appleservices'],
        '5410' => ['myntra', 'ajio'],
        '5420' => ['croma', 'reliancedigital'],
        '5400' => ['amazon', 'flipkart', 'meesho'],
        '5460' => ['pharmacy', 'pharmeasy', 'netmeds', 'medplus', 'tata1mg', 'medicalstore'],
        '5470' => ['hospital', 'clinic', 'practo', 'diagnostic'],
        '5500' => ['makemytrip', 'goibibo', 'redbus', 'cleartrip', 'oyorooms'],
        '5550' => ['bookmyshow', 'pvrinox'],
        '5600' => ['udemy', 'coursera', 'unacademy'],
        '5750' => ['licofindia', 'insurance', 'policybazaar'],
        '5900' => ['smscharge', 'annualfee', 'debitcardamc', 'minbalcharge', 'nachreturn'],
        '1310' => ['indianclearingcorp', 'mutualfund', 'kuvera'],
        '1320' => ['zerodha', 'upstox'],
        '1100' => ['atmwdl', 'atmcash', 'cashwithdrawal'],
        '4000' => ['salary'],
        '4100' => ['int.pd', 'interestpaid', 'interestcredit', 'creditinterest'],
        '4200' => ['dividend'],
        '4300' => ['cashback'],
    ];

    public function createFor(User $user): void
    {
        $accounts = $user->ledgerAccounts()->whereNotNull('code')->pluck('id', 'code');
        $priority = 0;
        $rules = [];

        foreach (self::KEYWORDS as $code => $keywords) {
            foreach ($keywords as $keyword) {
                $priority += 10;

                if (isset($accounts[$code])) {
                    $rules[] = [
                        'priority' => $priority,
                        'operator' => strlen($keyword) <= 5 && ctype_alpha($keyword) ? RuleOperator::StartsWord : RuleOperator::Contains,
                        'value' => $keyword,
                        'ledger_account_id' => $accounts[$code],
                    ];
                }
            }
        }

        $user->categorizationRules()->createMany($rules);
    }
}
