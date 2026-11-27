<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    protected $fillable = [
        'subscriber_id',
        'invoice_number',
        'issue_date',
        'due_date',
        'subtotal',
        'tax_amount',
        'discount_amount',
        'total_amount',
        'status',
        'is_prorated',
        'related_month',
        'notes',
    ];

    public function subscriber()
    {
        return $this->belongsTo(Subscriber::class);
    }

    public function items()
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public static function getFinancialYearString($date = null)
    {
        $carbon = $date ? \Carbon\Carbon::parse($date) : \Carbon\Carbon::now();
        $year = (int)$carbon->year;
        $month = (int)$carbon->month;

        if ($month >= 4) {
            $startYear = sprintf("%02d", $year % 100);
            $endYear = sprintf("%02d", ($year + 1) % 100);
        } else {
            $startYear = sprintf("%02d", ($year - 1) % 100);
            $endYear = sprintf("%02d", $year % 100);
        }

        return "{$startYear}-{$endYear}";
    }

    public static function generateNextInvoiceNumber($date = null)
    {
        $fy = self::getFinancialYearString($date);
        $prefix = "ABS/{$fy}/";

        $latest = self::where('invoice_number', 'like', "{$prefix}%")
                      ->orderBy('id', 'desc')
                      ->first();

        if ($latest) {
            $parts = explode('/', $latest->invoice_number);
            $lastNum = (int) end($parts);
            $nextNum = $lastNum + 1;
        } else {
            $maxId = self::max('id') ?: 0;
            $nextNum = $maxId + 1;
        }

        return $prefix . str_pad($nextNum, 4, '0', STR_PAD_LEFT);
    }

    public static function calculateDueDate($issueDate = null, $days = null)
    {
        $start = $issueDate ? \Carbon\Carbon::parse($issueDate) : \Carbon\Carbon::now();
        if (is_null($days)) {
            try {
                $days = (int) (\App\Models\Setting::where('key', 'invoice_due_days')->value('value') ?? 10);
            } catch (\Exception $e) {
                $days = 10;
            }
        }
        return (clone $start)->addDays($days)->toDateString();
    }

    public function isExpired()
    {
        if (in_array($this->status, ['Paid', 'Cancelled'])) {
            return false;
        }

        if (!$this->due_date) {
            return false;
        }

        return \Carbon\Carbon::parse($this->due_date)->endOfDay()->isPast();
    }

    public function hasLateFee()
    {
        return $this->items()->where(function($q) {
            $q->where('description', 'like', '%Late%Fee%')
              ->orWhere('description', 'like', '%Late%Payment%');
        })->exists();
    }

    public function getBillingPeriodRangeAttribute()
    {
        $startDate = $this->issue_date ? \Carbon\Carbon::parse($this->issue_date) : \Carbon\Carbon::now();

        $months = 1;
        if ($this->relationLoaded('items') || $this->items) {
            foreach ($this->items as $item) {
                if (preg_match('/(\d+)\s*month/i', $item->description, $matches)) {
                    $months = (int) $matches[1];
                    break;
                }
            }
        }

        if ($months == 1 && $this->subscriber && $this->subscriber->plan && $this->subscriber->plan->duration_months) {
            $months = (int) $this->subscriber->plan->duration_months;
        }

        // Calculate End Date based strictly on plan validity (months)
        $endDate = (clone $startDate)->addMonths($months)->subDay();

        return $startDate->format('d/m/Y') . ' to ' . $endDate->format('d/m/Y');
    }

    public function applyLateFee($amount = 50.00)
    {
        if ($this->hasLateFee()) {
            return false;
        }

        $lateFeeAmount = floatval($amount > 0 ? $amount : 50.00);

        $this->items()->create([
            'description' => 'Late Payment Fee',
            'quantity' => 1,
            'unit_price' => $lateFeeAmount,
            'total' => $lateFeeAmount,
        ]);

        $newSubtotal = $this->items()->sum('total');
        $this->subtotal = $newSubtotal;

        $tax = \App\Models\Tax::where('is_active', true)->where('name', 'GST')->first();
        $taxPercent = $tax ? $tax->rate_percent : 18;

        if ($this->tax_amount > 0 || $tax) {
            $this->tax_amount = round($newSubtotal * ($taxPercent / 100), 2);
        }

        $this->total_amount = $this->subtotal + $this->tax_amount - ($this->discount_amount ?? 0);

        if ($this->status === 'Unpaid') {
            $this->status = 'Overdue';
        }

        $this->save();

        return true;
    }

    public function removeLateFee()
    {
        $lateItems = $this->items()->where(function($q) {
            $q->where('description', 'like', '%Late%Fee%')
              ->orWhere('description', 'like', '%Late%Payment%');
        })->get();

        if ($lateItems->isEmpty()) {
            return false;
        }

        foreach ($lateItems as $item) {
            $item->delete();
        }

        $newSubtotal = $this->items()->sum('total');
        $this->subtotal = $newSubtotal;

        $tax = \App\Models\Tax::where('is_active', true)->where('name', 'GST')->first();
        $taxPercent = $tax ? $tax->rate_percent : 18;

        if ($this->tax_amount > 0 || $tax) {
            $this->tax_amount = round($newSubtotal * ($taxPercent / 100), 2);
        }

        $this->total_amount = $this->subtotal + $this->tax_amount - ($this->discount_amount ?? 0);

        if (!$this->isExpired() && $this->status === 'Overdue') {
            $this->status = 'Unpaid';
        }

        $this->save();

        return true;
    }
}
