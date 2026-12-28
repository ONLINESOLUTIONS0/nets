@extends('layouts.app')
@section('title', 'Expense Reports')

@section('content')
<div class="content-header" style="margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center;">
    <div>
        <h2 style="font-size: 1.5rem; font-weight: 700; color: var(--text-primary);">Expense Tracking</h2>
        <p style="color: var(--text-muted); font-size: 0.9rem; margin-top: 5px;">Manage and monitor all operational expenses</p>
    </div>
    <button onclick="document.getElementById('logExpenseModal').style.display='flex'" class="btn btn-primary" style="padding: 10px 20px; background: var(--accent-blue); color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: 600;"><i class="fas fa-plus"></i> Log New Expense</button>
</div>

<div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; margin-bottom: 25px;">
    <div class="stat-card glass-card" style="padding: 20px; display: flex; align-items: center; justify-content: space-between;">
        <div>
            <div style="font-size: 0.85rem; color: var(--text-secondary); text-transform: uppercase; font-weight: 600;">Total Expenses</div>
            <div style="font-size: 1.8rem; font-weight: 700; color: var(--accent-red); margin-top: 5px;">₹{{ number_format($totalExpense, 2) }}</div>
        </div>
        <div style="width: 45px; height: 45px; border-radius: 8px; background: rgba(239, 68, 68, 0.1); color: var(--accent-red); display: flex; align-items: center; justify-content: center; font-size: 1.5rem;"><i class="fas fa-money-bill-wave"></i></div>
    </div>
    <div class="stat-card glass-card" style="padding: 20px; display: flex; align-items: center; justify-content: space-between;">
        <div>
            <div style="font-size: 0.85rem; color: var(--text-secondary); text-transform: uppercase; font-weight: 600;">Input GST (Reclaimable)</div>
            <div style="font-size: 1.8rem; font-weight: 700; color: #f59e0b; margin-top: 5px;">₹{{ number_format($totalGst, 2) }}</div>
        </div>
        <div style="width: 45px; height: 45px; border-radius: 8px; background: rgba(245, 158, 11, 0.1); color: #f59e0b; display: flex; align-items: center; justify-content: center; font-size: 1.5rem;"><i class="fas fa-landmark"></i></div>
    </div>
</div>

<div class="glass-card" style="padding: 20px; margin-bottom: 25px;">
    <form method="GET" action="{{ url('/financial/expenses') }}" style="display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap;">
        <div>
            <label class="form-label" style="display: block; margin-bottom: 5px; color: var(--text-secondary); font-size: 0.85rem;">Start Date</label>
            <input type="date" name="start_date" value="{{ request('start_date') }}" class="form-control" style="background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); color: var(--text-primary); padding: 8px 12px; border-radius: 6px;">
        </div>
        <div>
            <label class="form-label" style="display: block; margin-bottom: 5px; color: var(--text-secondary); font-size: 0.85rem;">End Date</label>
            <input type="date" name="end_date" value="{{ request('end_date') }}" class="form-control" style="background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); color: var(--text-primary); padding: 8px 12px; border-radius: 6px;">
        </div>
        <div>
            <label class="form-label" style="display: block; margin-bottom: 5px; color: var(--text-secondary); font-size: 0.85rem;">Category</label>
            <select name="category_id" class="form-control" style="background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); color: var(--text-primary); padding: 8px 12px; border-radius: 6px; min-width: 150px;">
                <option value="All" {{ request('category_id') === 'All' ? 'selected' : '' }}>All Categories</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>
        <div style="margin-left: auto;">
            <button type="submit" class="btn btn-primary" style="padding: 9px 20px; background: var(--accent-blue); color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: 600;"><i class="fas fa-filter"></i> Apply</button>
        </div>
    </form>
</div>

<div class="glass-card" style="padding: 20px;">
    <h3 style="margin-bottom: 20px; font-size: 1.1rem; border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">Expense Ledger</h3>
    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; font-size: 0.9rem;">
            <thead>
                <tr style="text-align: left; color: var(--text-secondary); border-bottom: 1px solid var(--border-color);">
                    <th style="padding: 12px 10px;">Date</th>
                    <th style="padding: 12px 10px;">Category</th>
                    <th style="padding: 12px 10px;">Vendor</th>
                    <th style="padding: 12px 10px;">Ref #</th>
                    <th style="padding: 12px 10px; text-align: right;">Amount (Base)</th>
                    <th style="padding: 12px 10px; text-align: right;">GST</th>
                    <th style="padding: 12px 10px; text-align: right;">Total</th>
                </tr>
            </thead>
            <tbody>
                @forelse($expenses as $exp)
                <tr style="border-bottom: 1px solid var(--border-color);">
                    <td style="padding: 12px 10px; color: var(--text-primary);">{{ \Carbon\Carbon::parse($exp->date)->format('d M Y') }}</td>
                    <td style="padding: 12px 10px; color: var(--text-primary);">{{ $exp->category->name ?? 'Uncategorized' }}</td>
                    <td style="padding: 12px 10px; color: var(--text-primary);">{{ $exp->vendor->name ?? 'N/A' }}</td>
                    <td style="padding: 12px 10px; color: var(--text-muted);">{{ $exp->reference_number }}</td>
                    <td style="padding: 12px 10px; text-align: right; color: var(--text-primary);">₹{{ number_format($exp->amount, 2) }}</td>
                    <td style="padding: 12px 10px; text-align: right; color: #f59e0b;">₹{{ number_format($exp->gst_amount, 2) }}</td>
                    <td style="padding: 12px 10px; text-align: right; font-weight: 600; color: var(--accent-red);">₹{{ number_format($exp->total_amount, 2) }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" style="text-align: center; padding: 30px; color: var(--text-secondary);">No expenses logged for this period.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Log Expense Modal -->
<div id="logExpenseModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 1000; align-items: center; justify-content: center;">
    <div class="glass-card" style="width: min(500px, calc(100vw - 24px)); max-width: 100%; padding: 24px; border-radius: 12px; position: relative; box-sizing: border-box;">
        <button onclick="document.getElementById('logExpenseModal').style.display='none'" style="position: absolute; top: 15px; right: 15px; background: none; border: none; color: var(--text-secondary); cursor: pointer; font-size: 1.2rem;"><i class="fas fa-times"></i></button>
        <h3 style="margin-bottom: 20px; font-size: 1.3rem; color: var(--text-primary);">Log New Expense</h3>
        <form method="POST" action="{{ url('/financial/expenses') }}">
            @csrf
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; color: var(--text-secondary);">Date</label>
                <input type="date" name="date" required value="{{ date('Y-m-d') }}" class="form-control" style="width: 100%; background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); color: var(--text-primary); padding: 10px; border-radius: 6px;">
            </div>
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; color: var(--text-secondary);">Category</label>
                <select name="expense_category_id" required class="form-control" style="width: 100%; background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); color: var(--text-primary); padding: 10px; border-radius: 6px;">
                    <option value="">Select Category</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                <div>
                    <label style="display: block; margin-bottom: 5px; color: var(--text-secondary);">Base Amount</label>
                    <input type="number" step="0.01" name="amount" required class="form-control" style="width: 100%; background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); color: var(--text-primary); padding: 10px; border-radius: 6px;">
                </div>
                <div>
                    <label style="display: block; margin-bottom: 5px; color: var(--text-secondary);">GST Amount</label>
                    <input type="number" step="0.01" name="gst_amount" value="0" required class="form-control" style="width: 100%; background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); color: var(--text-primary); padding: 10px; border-radius: 6px;">
                </div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                <div>
                    <label style="display: block; margin-bottom: 5px; color: var(--text-secondary);">Vendor (Optional)</label>
                    <select name="vendor_id" class="form-control" style="width: 100%; background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); color: var(--text-primary); padding: 10px; border-radius: 6px;">
                        <option value="">Select Vendor</option>
                        @foreach($vendors as $ven)
                            <option value="{{ $ven->id }}">{{ $ven->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label style="display: block; margin-bottom: 5px; color: var(--text-secondary);">Reference / Bill #</label>
                    <input type="text" name="reference_number" placeholder="e.g. INV-9876" class="form-control" style="width: 100%; background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); color: var(--text-primary); padding: 10px; border-radius: 6px;">
                </div>
            </div>
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; color: var(--text-secondary);">Notes / Description</label>
                <input type="text" name="notes" placeholder="Upstream bandwidth, Fiber repair, Office rent..." class="form-control" style="width: 100%; background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); color: var(--text-primary); padding: 10px; border-radius: 6px;">
            </div>
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; color: var(--text-secondary);">Payment Method</label>
                <select name="payment_method" required class="form-control" style="width: 100%; background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); color: var(--text-primary); padding: 10px; border-radius: 6px;">
                    <option value="Bank Transfer">Bank Transfer</option>
                    <option value="Cash">Cash</option>
                    <option value="UPI">UPI</option>
                    <option value="Card">Card</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px; background: var(--accent-blue); color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; margin-top: 10px;">Save Expense</button>
        </form>
    </div>
</div>
@endsection
