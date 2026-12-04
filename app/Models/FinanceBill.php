<?php

namespace App\Models;

use App\Models\Concerns\HasTranslatedAttributes;
use App\Support\TenantTimezone;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinanceBill extends Model
{
    /** @use HasFactory<\Database\Factories\FinanceBillFactory> */
    use HasFactory;

    use HasTranslatedAttributes;
    use HasUuids;

    protected $fillable = ['tenant_id', 'student_id', 'bill_type_id', 'training_period_id', 'period_key', 'title', 'title_id', 'original_amount', 'discount_amount', 'amount_due', 'issued_at', 'due_date', 'status', 'notes', 'notes_id'];

    protected $casts = ['title' => 'array', 'notes' => 'array', 'original_amount' => 'decimal:2', 'discount_amount' => 'decimal:2', 'amount_due' => 'decimal:2', 'issued_at' => 'datetime', 'due_date' => 'date'];

    public const INVOICE_NUMBER_PATTERN = '/^INV\/\d{4}\/\d{2}\/\d+$/';

    protected static function booted(): void
    {
        static::creating(function (FinanceBill $bill): void {
            if (filled($bill->invoice_number)) {
                return;
            }

            $bill->invoice_number = self::generateInvoiceNumber(
                $bill->tenant_id !== null ? (string) $bill->tenant_id : null,
                $bill->issued_at ?? $bill->created_at,
                $bill->getKey() !== null ? (string) $bill->getKey() : null,
            );
        });
    }

    public static function generateInvoiceNumber(
        ?string $tenantId,
        CarbonInterface | string | null $issuedAt = null,
        ?string $ignoreBillId = null,
    ): string {
        $tenant = filled($tenantId) ? Tenant::query()->with('settings')->find($tenantId) : null;
        $timezone = TenantTimezone::forTenant($tenant);

        if ($issuedAt instanceof CarbonInterface) {
            $date = CarbonImmutable::instance($issuedAt)->setTimezone($timezone);
        } elseif (is_string($issuedAt) && filled($issuedAt)) {
            $date = CarbonImmutable::parse($issuedAt, (string) config('app.timezone', 'UTC'))->setTimezone($timezone);
        } else {
            $date = CarbonImmutable::now($timezone);
        }

        $prefix = sprintf('INV/%s/%s/', $date->format('Y'), $date->format('m'));

        $query = static::query()->where('invoice_number', 'like', $prefix . '%');

        if (filled($tenantId)) {
            $query->where('tenant_id', $tenantId);
        }

        if (filled($ignoreBillId)) {
            $query->where('id', '!=', $ignoreBillId);
        }

        $maxSequence = $query
            ->pluck('invoice_number')
            ->reduce(function (int $carry, mixed $value) use ($prefix): int {
                if (! is_string($value) || ! str_starts_with($value, $prefix)) {
                    return $carry;
                }

                $suffix = substr($value, strlen($prefix));

                if (! ctype_digit($suffix)) {
                    return $carry;
                }

                return max($carry, (int) $suffix);
            }, 0);

        $sequence = $maxSequence + 1;

        while (true) {
            $candidate = $prefix . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
            $existsQuery = static::query()->where('invoice_number', $candidate);

            if (filled($tenantId)) {
                $existsQuery->where('tenant_id', $tenantId);
            }

            if (filled($ignoreBillId)) {
                $existsQuery->where('id', '!=', $ignoreBillId);
            }

            if (! $existsQuery->exists()) {
                return $candidate;
            }

            $sequence++;
        }
    }

    /** @param string|array{id?: string|null, en?: string|null}|null $value */
    public function setTitleAttribute(string | array | null $value): void
    {
        $this->setTranslatedAttribute('title', $value);
    }

    public function getTitleIdAttribute(): ?string
    {
        return $this->translated('title');
    }

    public function setTitleIdAttribute(?string $value): void
    {
        $this->setTranslatedAttribute('title', $value);
    }

    /** @param string|array{id?: string|null, en?: string|null}|null $value */
    public function setNotesAttribute(string | array | null $value): void
    {
        $this->setTranslatedAttribute('notes', $value);
    }

    public function getNotesIdAttribute(): ?string
    {
        return $this->translated('notes');
    }

    public function setNotesIdAttribute(?string $value): void
    {
        $this->setTranslatedAttribute('notes', $value);
    }

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<BillType, $this> */
    public function billType(): BelongsTo
    {
        return $this->belongsTo(BillType::class);
    }

    /** @return BelongsTo<TrainingPeriod, $this> */
    public function trainingPeriod(): BelongsTo
    {
        return $this->belongsTo(TrainingPeriod::class);
    }

    /** @return HasMany<FinancePaymentAttempt, $this> */
    public function paymentAttempts(): HasMany
    {
        return $this->hasMany(FinancePaymentAttempt::class);
    }

    /** @return HasMany<FinancePayment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(FinancePayment::class);
    }
}
