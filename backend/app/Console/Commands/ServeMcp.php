<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\Console\Output\ConsoleOutputInterface;

/**
 * Started by an AI app on this computer, which talks to it over standard input and output. It asks for no password:
 * whoever can run it can read the database anyway.
 */
#[Signature('app:mcp {email : Whose totals the AI app may read}')]
#[Description('Let an AI app on this computer read the totals of one user')]
class ServeMcp extends Command
{
    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();

        if ($user === null || ! $user->isActive()) {
            // Standard output is only for the AI app's messages.
            $output = $this->output->getOutput();
            ($output instanceof ConsoleOutputInterface ? $output->getErrorOutput() : $output)->writeln('There is no active user with this email.');

            return self::FAILURE;
        }

        Auth::setUser($user);

        return $this->call('mcp:start', ['handle' => 'pennywhere']);
    }
}
