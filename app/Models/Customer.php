<?php

namespace App\Models;

use App\Models\Listing;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Customer extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'email',
        'name',
        'slug',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Customer $customer) {
            $customer->slug ??= Str::random(8);
        });
    }

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class, 'owner_email', 'email');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'payer_email', 'email');
    }

    public static function findOrCreateByEmail(string $email, ?string $name = null): self
    {
        $customer = static::firstOrCreate(['email' => $email]);

        if ($name && ! $customer->name) {
            $customer->update(['name' => $name]);
        }

        return $customer;
    }
}
