<?php

namespace App\Models;

use App\Enums\UserStatus;
use App\Notifications\Auth\ConfirmEmail;
use App\Notifications\Auth\ResetPassword;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\PasskeyAuthenticatable;
use Laravel\Sanctum\HasApiTokens;
use SensitiveParameter;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable, PasskeyAuthenticatable;

    /** @var array<string, mixed> */
    protected $attributes = ['status' => 'active', 'email_verified_at' => null];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'status' => UserStatus::class,
        ];
    }

    /** @return HasMany<LedgerAccount, $this> */
    public function ledgerAccounts(): HasMany
    {
        return $this->hasMany(LedgerAccount::class);
    }

    /** @return HasMany<BankAccount, $this> */
    public function bankAccounts(): HasMany
    {
        return $this->hasMany(BankAccount::class);
    }

    /** @return HasMany<JournalEntry, $this> */
    public function journalEntries(): HasMany
    {
        return $this->hasMany(JournalEntry::class);
    }

    /** @return HasMany<StatementImport, $this> */
    public function statementImports(): HasMany
    {
        return $this->hasMany(StatementImport::class);
    }

    /** @return HasMany<ImportFailure, $this> */
    public function importFailures(): HasMany
    {
        return $this->hasMany(ImportFailure::class);
    }

    /** @return HasMany<Merchant, $this> */
    public function merchants(): HasMany
    {
        return $this->hasMany(Merchant::class);
    }

    /** @return HasMany<BankTransaction, $this> */
    public function bankTransactions(): HasMany
    {
        return $this->hasMany(BankTransaction::class);
    }

    /** @return HasMany<RecurringItem, $this> */
    public function recurringItems(): HasMany
    {
        return $this->hasMany(RecurringItem::class);
    }

    /** @return HasMany<SavedView, $this> */
    public function savedViews(): HasMany
    {
        return $this->hasMany(SavedView::class);
    }

    /** @return HasMany<Tag, $this> */
    public function tags(): HasMany
    {
        return $this->hasMany(Tag::class);
    }

    /** @return HasMany<CategorizationRule, $this> */
    public function categorizationRules(): HasMany
    {
        return $this->hasMany(CategorizationRule::class);
    }

    /** @return HasMany<Dashboard, $this> */
    public function dashboards(): HasMany
    {
        return $this->hasMany(Dashboard::class);
    }

    /** @return HasMany<AccessGrant, $this> requests of admins to see this user's money data, and the answers */
    public function accessGrants(): HasMany
    {
        return $this->hasMany(AccessGrant::class);
    }

    /** @return HasMany<UserSetting, $this> */
    public function settings(): HasMany
    {
        return $this->hasMany(UserSetting::class);
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::Active;
    }

    /** Called by Laravel's password broker. */
    public function sendPasswordResetNotification(#[SensitiveParameter] $token): void
    {
        $this->notify(new ResetPassword($token));
    }

    /** Called by Laravel after someone registers on the website. */
    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new ConfirmEmail);
    }
}
