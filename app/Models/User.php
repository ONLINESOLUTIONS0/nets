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
        'full_name',
        'phone',
        'email',
        'emergency_contact',
        'blood_group',
        'address',
        'id_proof_number',
        'profile_photo',
        'employee_code',
        'password',
        'is_admin',
        'is_active',
        'role',
        'designation',
        'department',
        'employment_type',
        'joining_date',
        'shift_start',
        'shift_end',
        'base_salary',
        'bank_name',
        'bank_account',
        'ifsc_code',
        'upi_id',
        'casual_leave_quota',
        'sick_leave_quota',
        'duty_status',
        'last_latitude',
        'last_longitude',
        'last_gps_accuracy_m',
        'last_location_at',
        'last_location_note',
        'wallet_balance'
    ];

    public function getProfilePhotoUrlAttribute(): ?string
    {
        $path = trim((string) ($this->profile_photo ?? ''));
        if ($path === '') {
            return null;
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, 'data:')) {
            return $path;
        }
        return asset(ltrim($path, '/'));
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'api_token',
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
            'joining_date' => 'date',
            'base_salary' => 'float',
            'casual_leave_quota' => 'integer',
            'sick_leave_quota' => 'integer',
            'last_latitude' => 'float',
            'last_longitude' => 'float',
            'last_gps_accuracy_m' => 'float',
            'last_location_at' => 'datetime',
        ];
    }
    
    public function reseller() { return $this->hasOne(Reseller::class); }
    public function lco() { return $this->hasOne(Lco::class); }

    public function zones()
    {
        return $this->belongsToMany(OltZone::class, 'olt_zone_user', 'user_id', 'olt_zone_id')
            ->withPivot('is_primary')
            ->withTimestamps();
    }

    public function olts()
    {
        return $this->belongsToMany(Olt::class, 'olt_user', 'user_id', 'olt_id')
            ->withPivot('is_primary')
            ->withTimestamps();
    }

    public function assignedSubscribers()
    {
        return $this->hasMany(Subscriber::class, 'assigned_engineer_id');
    }

    public function assignedTickets()
    {
        return $this->hasMany(Ticket::class, 'assigned_to');
    }

    public function collectedPayments()
    {
        return $this->hasMany(Payment::class, 'collected_by');
    }

    public function attendances()
    {
        return $this->hasMany(HrAttendance::class);
    }

    public function locations()
    {
        return $this->hasMany(EmployeeLocation::class)->orderByDesc('recorded_at');
    }

    public function leaves()
    {
        return $this->hasMany(HrLeave::class)->orderByDesc('id');
    }

    public function payrolls()
    {
        return $this->hasMany(HrPayroll::class)->orderByDesc('pay_month');
    }

    public function assignedZoneIds(): array
    {
        return $this->zones()->pluck('olt_zones.id')->map(fn ($id) => (int) $id)->all();
    }

    /** Direct zone assignments + zones of any directly assigned OLTs. */
    public function effectiveZoneIds(): array
    {
        $viaZones = $this->zones()->pluck('olt_zones.id')->map(fn ($id) => (int) $id)->all();
        $viaOlts = $this->olts()->whereNotNull('olts.zone_id')->pluck('olts.zone_id')->map(fn ($id) => (int) $id)->all();
        return array_values(array_unique(array_merge($viaZones, $viaOlts)));
    }

    /** Direct OLT assignments + OLTs residing in assigned service zones. */
    public function effectiveOltIds(): array
    {
        $direct = $this->olts()->pluck('olts.id')->map(fn ($id) => (int) $id)->all();
        $zoneIds = $this->assignedZoneIds();
        $viaZone = !empty($zoneIds)
            ? Olt::whereIn('zone_id', $zoneIds)->pluck('id')->map(fn ($id) => (int) $id)->all()
            : [];
        return array_values(array_unique(array_merge($direct, $viaZone)));
    }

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
