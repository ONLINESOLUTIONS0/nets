<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'username',
        'password',
        'is_admin',
        'role',
        'wallet_balance'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }
    
    public function reseller() { return $this->hasOne(Reseller::class); }
    public function lco() { return $this->hasOne(Lco::class); }

    public function walletTransactions()
    {
        return $this->hasMany(WalletTransaction::class);
    }

    public function creditWallet($amount, $description = null, $reference_id = null)
    {
        $this->increment('wallet_balance', $amount);
        return $this->walletTransactions()->create([
            'type' => 'credit',
            'amount' => $amount,
            'description' => $description,
            'reference_id' => $reference_id
        ]);
    }

    public function debitWallet($amount, $description = null, $reference_id = null)
    {
        if ($this->wallet_balance < $amount) {
            throw new \Exception("Insufficient wallet balance.");
        }
        $this->decrement('wallet_balance', $amount);
        return $this->walletTransactions()->create([
            'type' => 'debit',
            'amount' => $amount,
            'description' => $description,
            'reference_id' => $reference_id
        ]);
    }

    /**
     * Check if the user has a specific permission.
     */
    public function hasPermission(string $permission): bool
    {
        // Admin has all permissions
        if ($this->is_admin || strtolower($this->role) === 'admin') {
            return true;
        }

        // Resellers have intrinsic permissions
        if (strtolower($this->role) === 'reseller') {
            $resellerPermissions = ['manage_lcos', 'view_subscribers', 'manage_subscribers', 'manage_customer_kyc'];
            if (in_array($permission, $resellerPermissions)) return true;
        }

        // LCOs have intrinsic permissions
        if (strtolower($this->role) === 'lco') {
            $lcoPermissions = ['view_subscribers', 'manage_subscribers', 'manage_customer_kyc', 'manage_routers'];
            if (in_array($permission, $lcoPermissions)) return true;
        }

        // Fetch the user's role from the database
        $roleModel = \App\Models\Role::where('role_name', $this->role)->first();
        if (!$roleModel || empty($roleModel->permissions)) {
            return false;
        }

        return in_array($permission, $roleModel->permissions);
    }
}
