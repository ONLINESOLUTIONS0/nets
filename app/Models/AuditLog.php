<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $fillable = [
        'user_id',
        'module',
        'action',
        'description',
        'old_value',
        'new_value',
        'ip_address',
        'user_agent'
    ];

    protected $casts = [
        'old_value' => 'array',
        'new_value' => 'array',
    ];

    public static function log($module, $action, $description = null, $oldValue = null, $newValue = null)
    {
        try {
            return self::create([
                'user_id' => auth()->check() ? auth()->id() : null,
                'module' => $module,
                'action' => $action,
                'description' => $description,
                'old_value' => $oldValue,
                'new_value' => $newValue,
                'ip_address' => request()->ip(),
                'user_agent' => substr((string)request()->userAgent(), 0, 255),
            ]);
        } catch (\Throwable $e) {
            // Silently swallow audit logging errors to prevent breaking main business flows
        }
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
