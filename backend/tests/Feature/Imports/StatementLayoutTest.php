<?php

namespace Tests\Feature\Imports;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\StatementPdf;
use Tests\TestCase;

class StatementLayoutTest extends TestCase
{
    public function test_it_saves_positions_but_nothing_private(): void
    {
        Storage::fake('local');
        $pdf = StatementPdf::airtel([['01-04-2026', 'PAYMENT MADE VIA UPI TO VPA asha@okbank AGAINST RRN 400000000001', 'TXN1', '12.50', null, '87.50']]);
        $file = UploadedFile::fake()->createWithContent('statement.pdf', $pdf);

        $this->artisan('app:statement-layout', ['file' => $file->getPathname()])
            ->expectsQuestion('PDF password (leave empty if it has none)', '')
            ->assertSuccessful();

        $layout = Storage::disk('local')->get('statement-layout.txt');
        $this->assertMatchesRegularExpression('/^p1 x[\d.]+-[\d.]+ y[\d.]+-[\d.]+ PAYMENT$/m', $layout);
        $this->assertStringContainsString(' 99-99-9999', $layout);
        $this->assertDoesNotMatchRegularExpression('/asha|sample|okbank|4000|12\.50|87\.50|TXN/i', preg_replace('/^p\S+ x\S+ y\S+ /m', '', $layout));
    }
}
