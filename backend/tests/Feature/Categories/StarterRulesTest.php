<?php

namespace Tests\Feature\Categories;

use App\Models\CategorizationRule;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StarterRulesTest extends TestCase
{
    /** @return array<string, array{string, ?string}> */
    public static function descriptions(): array
    {
        return [
            'brand inside a UPI ID' => ['UPI/DR/1/SWIGGY/YESB/upiswiggy@ok', 'Eating out'],
            'longer keyword wins' => ['PAID TO SWIGGY INSTAMART', 'Groceries'],
            'word cut by the bank' => ['PAID TO SWI GGY', 'Eating out'],
            'short word' => ['UPI/DR/1/UBER INDIA/HDFC', 'Cabs and autos'],
            'short word cut by the bank' => ['TRIP WITH UB ER', 'Cabs and autos'],
            'short word inside a name' => ['UPI/DR/1/KUBER TRADERS/HDFC', null],
            'short word across two words' => ['HUB ERODE', null],
            'recharge in Google Pay' => ['TO VPA gpayrecharge1@ok', 'Mobile recharge'],
            'cash machine' => ['ATM WDL 1234', 'Cash'],
            'unknown shop' => ['UPI/DR/1/SAMPLE CAFE/YESB', null],
        ];
    }

    #[DataProvider('descriptions')]
    public function test_which_category_a_description_gets(string $narration, ?string $category): void
    {
        $rules = $this->registeredUser()->categorizationRules()->with('ledgerAccount')->orderBy('priority')->get();
        $rule = $rules->first(fn (CategorizationRule $rule) => $rule->matches($narration));

        $this->assertSame($category, $rule?->ledgerAccount->name);
    }

    public function test_every_starter_keyword_has_a_category(): void
    {
        $user = $this->registeredUser();

        $this->assertSame(28, $user->categorizationRules()->distinct()->count('ledger_account_id'));
    }
}
