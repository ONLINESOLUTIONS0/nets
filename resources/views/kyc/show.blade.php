@extends('layouts.app')
@section('title', 'View KYC Details')

@section('content')
<div class="header" style="margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center;">
    <div>
        <h1 style="margin:0; font-size: 1.8rem;"><i class="fas fa-eye" style="color: var(--accent-blue);"></i> View KYC Details</h1>
        <p style="color: var(--text-muted); margin-top: 5px;">{{ $subscriber->full_name }} ({{ $kyc->caf_number ?? 'N/A' }})</p>
    </div>
    <div>
        <a href="{{ route('kyc.index') }}" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to List</a>
        <a href="{{ route('kyc.print_pdf', $subscriber->id) }}" class="btn btn-primary" target="_blank"><i class="fas fa-print"></i> Print PDF</a>
    </div>
</div>

<div class="glass-card" style="max-width: 1000px; padding: 40px; margin-bottom: 30px; margin-left: auto; margin-right: auto;">
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
        <!-- Personal Info -->
        <div>
            <h3 style="color: var(--accent-blue); border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">Personal Information</h3>
            <p><strong>Name:</strong> {{ $subscriber->full_name }}</p>
            <p><strong>Father's Name:</strong> {{ $subscriber->fathers_name ?? 'N/A' }}</p>
            <p><strong>Phone:</strong> {{ $subscriber->phone }}</p>
            <p><strong>Email:</strong> {{ $subscriber->email ?? 'N/A' }}</p>
            <p><strong>National ID:</strong> {{ $subscriber->national_id }}</p>
            <p><strong>Gender:</strong> {{ $kyc->gender ?? 'N/A' }}</p>
            <p><strong>DOB:</strong> {{ $kyc->dob ?? 'N/A' }}</p>
        </div>
        
        <!-- Photo -->
        <div style="text-align: right;">
            @if($kyc && $kyc->customer_photo && \Illuminate\Support\Facades\Storage::disk('public')->exists($kyc->customer_photo))
                @php
                    $photoData = base64_encode(\Illuminate\Support\Facades\Storage::disk('public')->get($kyc->customer_photo));
                    $photoMime = \Illuminate\Support\Facades\Storage::disk('public')->mimeType($kyc->customer_photo);
                @endphp
                <img src="data:{{ $photoMime }};base64,{{ $photoData }}" alt="Customer Photo" style="width: 150px; height: 150px; object-fit: cover; border-radius: 8px; border: 2px solid var(--border-color);">
            @else
                <div style="width: 150px; height: 150px; background: var(--surface-subtle); border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; color: var(--text-muted);">No Photo</div>
            @endif
        </div>

        <!-- Address -->
        <div>
            <h3 style="color: var(--accent-blue); border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">Installation Address</h3>
            <p><strong>Building/House:</strong> {{ $subscriber->building }}</p>
            <p><strong>Address:</strong> {{ $subscriber->address }}</p>
            <p><strong>Area:</strong> {{ $subscriber->area }}</p>
            <p><strong>District:</strong> {{ $subscriber->district }}</p>
            <p><strong>State:</strong> {{ $subscriber->state }}</p>
            <p><strong>PIN Code:</strong> {{ $kyc->pin_code ?? 'N/A' }}</p>
            <p><strong>GPS:</strong> {{ $kyc->gps_coordinates ?? 'N/A' }}</p>
        </div>

        <div>
            <h3 style="color: var(--accent-blue); border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">Service Details</h3>
            <p><strong>Connection Type:</strong> {{ $subscriber->connection_type }}</p>
            <p><strong>Plan ID:</strong> {{ $subscriber->plan_id }}</p>
            <p><strong>Billing Name:</strong> {{ $kyc->billing_name ?? 'N/A' }}</p>
            <p><strong>GST Number:</strong> {{ $kyc->gst_number ?? 'N/A' }}</p>
        </div>

        <!-- Documents -->
        <div style="grid-column: 1 / -1;">
            <h3 style="color: var(--accent-blue); border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">Uploaded Documents</h3>
            <div style="display: flex; gap: 20px;">
                @if($kyc && $kyc->identity_proof_front && \Illuminate\Support\Facades\Storage::disk('public')->exists($kyc->identity_proof_front))
                    @php
                        $docData = base64_encode(\Illuminate\Support\Facades\Storage::disk('public')->get($kyc->identity_proof_front));
                        $docMime = \Illuminate\Support\Facades\Storage::disk('public')->mimeType($kyc->identity_proof_front);
                    @endphp
                    <div>
                        <p><strong>ID Proof (Front)</strong></p>
                        <a href="data:{{ $docMime }};base64,{{ $docData }}" target="_blank">
                            <img src="data:{{ $docMime }};base64,{{ $docData }}" style="height: 100px; border-radius: 4px; border: 1px solid var(--border-color);">
                        </a>
                    </div>
                @endif
                @if($kyc && $kyc->identity_proof_back && \Illuminate\Support\Facades\Storage::disk('public')->exists($kyc->identity_proof_back))
                    @php
                        $docData = base64_encode(\Illuminate\Support\Facades\Storage::disk('public')->get($kyc->identity_proof_back));
                        $docMime = \Illuminate\Support\Facades\Storage::disk('public')->mimeType($kyc->identity_proof_back);
                    @endphp
                    <div>
                        <p><strong>ID Proof (Back)</strong></p>
                        <a href="data:{{ $docMime }};base64,{{ $docData }}" target="_blank">
                            <img src="data:{{ $docMime }};base64,{{ $docData }}" style="height: 100px; border-radius: 4px; border: 1px solid var(--border-color);">
                        </a>
                    </div>
                @endif
                @if($kyc && $kyc->address_proof_document && \Illuminate\Support\Facades\Storage::disk('public')->exists($kyc->address_proof_document))
                    @php
                        $docData = base64_encode(\Illuminate\Support\Facades\Storage::disk('public')->get($kyc->address_proof_document));
                        $docMime = \Illuminate\Support\Facades\Storage::disk('public')->mimeType($kyc->address_proof_document);
                    @endphp
                    <div>
                        <p><strong>Address Proof</strong></p>
                        <a href="data:{{ $docMime }};base64,{{ $docData }}" target="_blank">
                            <img src="data:{{ $docMime }};base64,{{ $docData }}" style="height: 100px; border-radius: 4px; border: 1px solid var(--border-color);">
                        </a>
                    </div>
                @endif
            </div>
        </div>

        <div style="grid-column: 1 / -1;">
            <h3 style="color: var(--accent-blue); border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">Signature</h3>
            @if($kyc && $kyc->customer_signature)
                <img src="{{ $kyc->customer_signature }}" style="max-width: 300px; max-height: 150px; background: white; padding: 10px; border-radius: 8px;">
            @else
                <p>No signature provided.</p>
            @endif
        </div>
    </div>
</div>
@endsection
