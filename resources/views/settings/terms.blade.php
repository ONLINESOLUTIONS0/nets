@extends('layouts.app')

@section('title', 'Terms & Conditions - NetMon Pro')

@section('content')
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
    <div>
        <h1 style="margin: 0; font-size: 1.8rem; font-weight: 700; color: var(--text-primary);">Terms & Conditions</h1>
        <p style="margin: 5px 0 0 0; color: var(--text-secondary);">Manage the Terms & Conditions text displayed on printed customer invoices.</p>
    </div>
</div>

@if(session('success'))
<script>
    document.addEventListener("DOMContentLoaded", function() {
        toast(@json(session('success')));
    });
</script>
@endif

<div class="glass-card" style="padding: 40px; margin-bottom: 30px;">
    <form action="{{ route('settings.terms.update') }}" method="POST">
        @csrf
        
        <div style="margin-bottom: 20px;">
            <label style="display: block; margin-bottom: 10px; color: var(--text-secondary); font-weight: 600; font-size: 0.95rem;">Terms & Conditions (Printed on Invoice PDF/Prints)</label>
            <textarea name="terms_and_conditions" rows="10" class="form-control" style="width: 100%; padding: 15px; border-radius: 8px; border: 1px solid var(--border-color); background: var(--input-bg, var(--card-bg)); color: var(--text-primary); font-size: 1rem; line-height: 1.6; resize: vertical;" placeholder="Enter invoice terms & conditions here...">{{ $settings['terms_and_conditions'] ?? 'Payment is due by the due date. Standard GST invoice generated electronically.' }}</textarea>
            <p style="margin: 8px 0 0 0; color: var(--text-muted); font-size: 0.85rem;">This text will appear in the footer section of all customer invoice prints.</p>
        </div>

        <div style="text-align: right;">
            <button type="submit" class="btn btn-primary" style="padding: 12px 25px; font-size: 1rem;"><i class="fas fa-save"></i> Save Terms & Conditions</button>
        </div>
    </form>
</div>
@endsection
