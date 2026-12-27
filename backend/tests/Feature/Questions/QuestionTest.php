<?php

namespace Tests\Feature\Questions;

use App\Enums\EntrySource;
use App\Enums\MerchantKind;
use App\Models\BankAccount;
use App\Models\JournalEntry;
use App\Models\Merchant;
use App\Models\Tag;
use App\Models\User;
use App\Services\Ledger\LedgerService;
use Brick\Math\BigDecimal;
use Tests\Support\ImportsStatements;
use Tests\Support\MakesPayments;
use Tests\TestCase;

class QuestionTest extends TestCase
{
    use ImportsStatements, MakesPayments;

    private User $user;

    private BankAccount $account;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-06-15 12:00:00');
        $this->user = $this->registeredUser();
        $this->account = $this->sbiAccount($this->user);
        $this->actingAs($this->user);
    }

    /** @return array<string, mixed> */
    private function ask(string $question): array
    {
        return $this->getJson('/api/questions?'.http_build_query(['ask' => $question]))->assertOk()->json('data');
    }

    private function idOf(string $category): string
    {
        return (string) $this->user->ledgerAccounts()->where('name', $category)->sole()->id;
    }

    /** Money that came in, by hand. */
    private function receive(string $category, string $amount, string $date): JournalEntry
    {
        $from = $this->user->ledgerAccounts()->where('name', $category)->sole();

        $entry = app(LedgerService::class)->move($this->user, $date, $category, EntrySource::Manual, $this->account->ledgerAccount, $from, BigDecimal::of($amount));
        $entry->forceFill(['own_account_id' => $this->account->ledger_account_id])->save();

        return $entry;
    }

    private function sample(): void
    {
        $this->pay($this->account, 'Sample Cafe', 'Eating out', '250.00', ['2026-03-05', '2026-05-05', '2026-06-05']);
        $this->pay($this->account, 'Sample Store', 'Groceries', '1000.10', ['2026-03-31', '2026-04-01', '2025-12-31']);
        $this->pay($this->account, 'Sample Trains', 'Travel', '600.00', ['2026-05-20', '2026-06-10']);
        $this->pay($this->account, 'Sample Fund', 'Mutual funds', '5000.00', ['2026-05-10']);
    }

    public function test_the_four_sentences_of_the_plan(): void
    {
        $this->sample();

        $food = $this->ask('food spending in March');
        $this->assertSame('amount', $food['shape']);
        $this->assertSame(['category_id' => $this->idOf('Food'), 'from' => '2026-03-01', 'to' => '2026-03-31'], $food['filters']);
        $this->assertSame(['Food', 'spent', '1250.10'], [$food['lines'][0]['name'], $food['lines'][0]['verb'], $food['lines'][0]['amount']]);

        $shop = $this->ask('how much to Sample Cafe this year');
        $this->assertSame(['Sample Cafe', 'paid', '750.00'], [$shop['lines'][0]['name'], $shop['lines'][0]['verb'], $shop['lines'][0]['amount']]);

        $top = $this->ask('top 5 categories last quarter');
        $this->assertSame(['2026-01-01', '2026-03-31', '1250.10'], [$top['from'], $top['to'], $top['spent']]);
        $this->assertSame([['Food', '1250.10']], array_map(fn (array $item) => [$item['name'], $item['amount']], $top['items']));

        $both = $this->ask('compare travel this month and last month');
        $this->assertSame('compare', $both['shape']);
        $this->assertSame([['2026-06-01', '600.00', true], ['2026-05-01', '600.00', false]], array_map(fn (array $line) => [$line['from'], $line['amount'], $line['is_running']], $both['lines']));
    }

    public function test_it_never_guesses(): void
    {
        $this->sample();

        foreach ([
            'food except sample cafe', 'food not in march', 'average food last month', 'food next month', 'how much', 'hello', '???', 'food on 31/02/2026',
            'compare food', 'compare food last month', 'food and travel in march and april', 'top food categories', 'top 50 shops', 'top 5', 'top income categories',
            'how much did I earn from food', 'how much did I spend on salary', 'food over 500', 'last month', 'food at sample cafe', 'food with sample cafe',
        ] as $question) {
            $answer = $this->ask($question);
            $this->assertFalse($answer['is_understood'], $question);
            $this->assertNotSame('', $answer['reason']);
        }
    }

    public function test_without_a_period_all_records_count(): void
    {
        $this->sample();

        foreach (['how much did I spend', 'how much did I spend all time'] as $question) {
            $answer = $this->ask($question);
            $this->assertSame([null, '4950.30', ['kind' => 'expense']], [$answer['lines'][0]['from'], $answer['lines'][0]['amount'], $answer['filters']]);
        }
    }

    public function test_an_unknown_word_can_be_searched_for_instead(): void
    {
        $answer = $this->ask('how much did I spend on Petrol last month');

        $this->assertSame('I don’t know the word “petrol”.', $answer['reason']);
        $this->assertSame(['search' => 'petrol', 'from' => '2026-05-01', 'to' => '2026-05-31'], $answer['filters']);
    }

    public function test_spent_earned_and_invested(): void
    {
        $this->sample();
        $this->receive('Salary', '40000.00', '2026-05-01');

        foreach (['how much did I spend in may' => ['spent', '850.00'], 'income in may' => ['earned', '40000.00'], 'how much did i invest in may' => ['invested', '5000.00'],
            'salary in may' => ['earned', '40000.00'], 'how much did I put' => null, 'spending on mutual funds in may' => ['invested', '5000.00']] as $question => $expected) {
            $answer = $this->ask($question);
            $this->assertSame($expected, $answer['is_understood'] ? [$answer['lines'][0]['verb'], $answer['lines'][0]['amount']] : null, $question);
        }
    }

    public function test_two_things_in_one_period_stand_side_by_side(): void
    {
        $this->sample();

        $this->assertSame([['Food', '250.00'], ['Travel', '600.00']], array_map(fn (array $line) => [$line['name'], $line['amount']], $this->ask('compare food with travel in may')['lines']));
        $this->assertSame('-350.00', $this->ask('food and travel in may')['difference']);
        $this->assertNull($this->ask('spent and earned in may')['difference']);
        $this->assertCount(2, $this->ask('spending difference between march and april')['lines']);
        $this->assertSame(['2026-03-01', '2026-04-01'], array_column($this->ask('compare food march to april')['lines'], 'from'));
        $this->assertSame(['2026-06-01', '2026-05-01'], array_column($this->ask('food this and last month')['lines'], 'from'));
    }

    public function test_a_refund_is_taken_off_and_shown(): void
    {
        $this->sample();
        $this->receive('Eating out', '50.00', '2026-05-06');

        $line = $this->ask('eating out in may')['lines'][0];

        $this->assertSame(['Food > Eating out', '200.00', '50.00', '250.00', true], [$line['name'], $line['amount'], $line['money_in'], $line['money_out'], $line['is_net']]);
    }

    public function test_names_are_found_in_other_forms(): void
    {
        $this->sample();

        foreach (['Grocery', 'GROCERIES', 'food > groceries', 'food groceries'] as $name) {
            $this->assertSame('Food > Groceries', $this->ask("{$name} in march")['lines'][0]['name'], $name);
        }

        // Only one name has this word in it.
        $this->assertSame('Sample Cafe', $this->ask('how much to cafe')['lines'][0]['name']);
    }

    public function test_a_word_that_fits_several_names_is_asked_back(): void
    {
        $this->sample();
        $answer = $this->ask('How much to Sample this year?');

        $this->assertSame('More than one name has “sample” in it.', $answer['reason']);
        $this->assertSame(['How much to Sample Cafe this year?', 'How much to Sample Store this year?', 'How much to Sample Trains this year?', 'How much to Sample Fund this year?'], $answer['suggestions']);
        $this->assertTrue($this->ask($answer['suggestions'][0])['is_understood']);
    }

    public function test_two_sub_categories_with_one_name_are_asked_back(): void
    {
        foreach (['Food', 'Home'] as $parent) {
            $this->postJson('/api/categories', ['name' => 'Snacks', 'kind' => 'expense', 'parent_id' => $this->idOf($parent)])->assertCreated();
        }
        $answer = $this->ask('snacks in may');

        $this->assertSame(['Food > Snacks in may', 'Home > Snacks in may'], $answer['suggestions']);
        $this->assertSame('Home > Snacks', $this->ask($answer['suggestions'][1])['lines'][0]['name']);
    }

    public function test_a_name_that_is_a_category_and_a_shop(): void
    {
        $this->pay($this->account, 'Travel', 'Fuel', '100.00', ['2026-05-20']);

        $this->assertSame('spent', $this->ask('travel in may')['lines'][0]['verb']);
        $this->assertSame('paid', $this->ask('how much to travel in may')['lines'][0]['verb']);
    }

    public function test_money_from_a_person(): void
    {
        $person = Merchant::create(['user_id' => $this->user->id, 'name' => 'Asha Sample', 'kind' => MerchantKind::Person]);

        foreach (['how much from Asha', 'how much did I get from Asha', 'how much did Asha send me'] as $question) {
            $this->assertSame('received', $this->ask($question)['lines'][0]['verb'], $question);
        }
        foreach (['how much to Asha', 'show me how much I paid Asha', 'how much did I spend from 1 march to 5 march on Asha'] as $question) {
            $this->assertSame('paid', $this->ask($question)['lines'][0]['verb'], $question);
        }
        $this->assertSame((string) $person->id, $this->ask('how much to Asha')['filters']['merchant_id']);
    }

    public function test_a_tag_adds_up_its_spending(): void
    {
        $this->sample();
        $tag = Tag::create(['user_id' => $this->user->id, 'name' => 'Goa trip 2026']);
        JournalEntry::where('entry_date', '2026-05-20')->sole()->tags()->attach($tag);

        $answer = $this->ask('how much did the Goa trip 2026 cost');

        $this->assertSame(['600.00', null], [$answer['lines'][0]['amount'], $answer['lines'][0]['from']]);
        $this->assertSame(['tag_id' => (string) $tag->id, 'kind' => 'expense'], $answer['filters']);
    }

    public function test_top_lists(): void
    {
        $this->sample();
        $asked = fn (string $question) => array_map(fn (array $item) => [$item['name'], $item['amount']], $this->ask($question)['items']);

        $this->assertSame([['Food', '3750.30'], ['Travel', '1200.00']], $asked('top categories'));
        $this->assertSame([['Food', '3750.30']], $asked('biggest one category'));
        // The fund is no spending, so it is not a top shop.
        $this->assertSame([['Sample Store', '3000.30'], ['Sample Trains', '1200.00']], $asked('Top two shops'));
        // The app only guesses who is a person, so both words give the same list.
        Merchant::where('name', 'Sample Store')->update(['kind' => MerchantKind::Person]);
        $this->assertSame([['Sample Store', '3000.30'], ['Sample Trains', '1200.00']], $asked('top 2 shops and people'));
        $this->assertSame($asked('top shops'), $asked('top people'));
        $this->assertSame([['Travel', '600.00'], ['Food', '250.00']], $asked('Where did my money go last month?'));
    }

    public function test_the_list_with_the_same_filters_adds_up_to_the_answer(): void
    {
        $this->sample();

        foreach (['food in march', 'how much to sample store', 'how much did I spend this year', 'mutual funds'] as $question) {
            $answer = $this->ask($question);
            $this->assertSame($answer['lines'][0]['amount'], $this->getJson('/api/transactions?'.http_build_query($answer['filters']))->assertOk()->json('meta.money_out'), $question);
        }

        foreach ($this->ask('top 5 shops')['items'] as $item) {
            $this->assertSame($item['amount'], $this->getJson('/api/transactions?'.http_build_query($item['filters']))->assertOk()->json('meta.money_out'));
        }
    }

    public function test_it_says_when_the_statements_end_earlier(): void
    {
        $this->assertNull($this->ask('food last month')['records_until']);
        $this->pay($this->account, 'Sample Cafe', 'Eating out', '250.00', ['2026-04-12']);

        $this->assertSame('2026-04-12', $this->ask('food last month')['records_until']);
        $this->assertNull($this->ask('food in march')['records_until']);
    }

    public function test_names_and_amounts_of_others_stay_out(): void
    {
        $this->sample();
        $this->actingAs($this->registeredUser('other@example.com'));

        $this->assertFalse($this->ask('how much to Sample Cafe')['is_understood']);
        $this->assertSame('0.00', $this->ask('food this year')['lines'][0]['amount']);
        $this->assertSame([], $this->ask('top shops')['items']);
    }

    public function test_a_question_is_needed_and_so_is_signing_in(): void
    {
        $this->getJson('/api/questions')->assertUnprocessable()->assertJsonPath('errors.ask.0', 'Type a question first.');
        $this->getJson('/api/questions?ask='.str_repeat('a', 201))->assertUnprocessable();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/questions?ask=food')->assertUnauthorized();
    }
}
