<?php

namespace App\Parsers;

use App\Models\Bank;

/**
 * Knows which parser reads which bank. A new bank needs its class and one line here.
 */
class ParserRegistry
{
    /** @var array<string, class-string<BaseStatementParser>> */
    private const array PARSERS = [
        'sbi' => SbiParser::class,
        'indusind' => IndusIndParser::class,
        'airtel' => AirtelParser::class,
    ];

    public function for(Bank $bank): ?BaseStatementParser
    {
        $parser = self::PARSERS[$bank->parser_key] ?? null;

        return $parser === null ? null : new $parser;
    }
}
