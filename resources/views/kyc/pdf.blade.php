<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>KYC Application - {{ $subscriber->full_name }}</title>
    <style>
        body { font-family: 'Arial', sans-serif; margin: 0; padding: 40px; color: #333; line-height: 1.6; }
        .print-container { max-width: 800px; margin: 0 auto; border: 1px solid #ddd; padding: 40px; }
        .header { text-align: center; border-bottom: 2px solid #2563eb; padding-bottom: 20px; margin-bottom: 30px; }
        .header h1 { margin: 0; color: #1e3a8a; }
        .header p { margin: 5px 0 0; color: #64748b; font-size: 0.9rem; }
        .section { margin-bottom: 30px; }
        .section-title { font-size: 1.2rem; color: #1e40af; border-bottom: 1px solid #e2e8f0; padding-bottom: 5px; margin-bottom: 15px; text-transform: uppercase; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .data-item { margin-bottom: 10px; }
        .label { font-weight: bold; font-size: 0.85rem; color: #64748b; display: block; }
        .value { font-size: 1rem; color: #0f172a; }
        .photo-box { width: 120px; height: 120px; border: 1px solid #cbd5e1; display: flex; align-items: center; justify-content: center; float: right; margin-left: 20px; }
        .photo-box img { max-width: 100%; max-height: 100%; }
        .signature-box { width: 200px; height: 80px; border: 1px solid #cbd5e1; margin-top: 10px; }
        .signature-box img { max-width: 100%; max-height: 100%; }
        @media print {
            body { padding: 0; }
            .print-container { border: none; padding: 0; }
            button { display: none; }
        }
    </style>
</head>
<body onload="window.print()">
    <button onclick="window.print()" style="margin-bottom: 20px; padding: 10px 20px; background: #2563eb; color: white; border: none; border-radius: 4px; cursor: pointer;">Print Document</button>
    
    <div class="print-container">
        <div class="header">
            <h1>Customer KYC Form</h1>
            <p>Application ID: {{ $subscriber->id }} | CAF: {{ $kyc->caf_number ?? 'N/A' }} | Date: {{ $subscriber->created_at->format('d M Y') }}</p>
        </div>

        <div style="overflow: hidden; margin-bottom: 20px;">
            <div class="photo-box">
                @if($kyc && $kyc->customer_photo && \Illuminate\Support\Facades\Storage::disk('public')->exists($kyc->customer_photo))
                    @php
                        $photoData = base64_encode(\Illuminate\Support\Facades\Storage::disk('public')->get($kyc->customer_photo));
                        $photoMime = \Illuminate\Support\Facades\Storage::disk('public')->mimeType($kyc->customer_photo);
                    @endphp
                    <img src="data:{{ $photoMime }};base64,{{ $photoData }}" alt="Photo">
                @else
                    <span style="color: #94a3b8; font-size: 0.8rem;">Affix Photo</span>
                @endif
            </div>
            
            <div class="section" style="float: left; width: calc(100% - 150px);">
                <h2 class="section-title">1. Personal Information</h2>
                <div class="grid-2">
                    <div class="data-item"><span class="label">Full Name</span><span class="value">{{ $subscriber->full_name }}</span></div>
                    <div class="data-item"><span class="label">Father's Name</span><span class="value">{{ $subscriber->fathers_name ?? 'N/A' }}</span></div>
                    <div class="data-item"><span class="label">Phone Number</span><span class="value">{{ $subscriber->phone }}</span></div>
                    <div class="data-item"><span class="label">Email Address</span><span class="value">{{ $subscriber->email ?? 'N/A' }}</span></div>
                    <div class="data-item"><span class="label">National ID Number</span><span class="value">{{ $subscriber->national_id }}</span></div>
                    <div class="data-item"><span class="label">Gender / DOB</span><span class="value">{{ $kyc->gender ?? 'N/A' }} / {{ $kyc->dob ?? 'N/A' }}</span></div>
                </div>
            </div>
        </div>

        <div class="section">
            <h2 class="section-title">2. Address Details</h2>
            <div class="grid-2">
                <div class="data-item"><span class="label">Building/House</span><span class="value">{{ $subscriber->building ?? 'N/A' }}</span></div>
                <div class="data-item"><span class="label">Area/Village</span><span class="value">{{ $subscriber->area ?? 'N/A' }}</span></div>
                <div class="data-item"><span class="label">Street/Road</span><span class="value">{{ $subscriber->address ?? 'N/A' }}</span></div>
                <div class="data-item"><span class="label">District & State</span><span class="value">{{ $subscriber->district ?? 'N/A' }}, {{ $subscriber->state ?? 'N/A' }}</span></div>
                <div class="data-item"><span class="label">PIN Code</span><span class="value">{{ $kyc->pin_code ?? 'N/A' }}</span></div>
                <div class="data-item"><span class="label">GPS Coordinates</span><span class="value">{{ $kyc->gps_coordinates ?? 'N/A' }}</span></div>
            </div>
        </div>

        <div class="section">
            <h2 class="section-title">3. Service & Billing</h2>
            <div class="grid-2">
                <div class="data-item"><span class="label">Connection Type</span><span class="value">{{ $subscriber->connection_type }}</span></div>
                <div class="data-item"><span class="label">Requested Plan ID</span><span class="value">{{ $subscriber->plan_id }}</span></div>
                <div class="data-item"><span class="label">Billing Name</span><span class="value">{{ $kyc->billing_name ?? 'N/A' }}</span></div>
                <div class="data-item"><span class="label">GST Number</span><span class="value">{{ $kyc->gst_number ?? 'N/A' }}</span></div>
            </div>
        </div>

        <div class="section" style="margin-top: 50px;">
            <h2 class="section-title">Declaration & Signature</h2>
            <p style="font-size: 0.85rem; color: #475569; text-align: justify;">
                I hereby declare that the information provided above is true and correct to the best of my knowledge. I have read and agree to the terms and conditions of the ISP service. I consent to my identity and address being verified using the provided documents.
            </p>
            
            <div style="display: flex; justify-content: space-between; margin-top: 30px;">
                <div>
                    <span class="label">Date: {{ date('d/m/Y') }}</span>
                    <span class="label">Place: __________________</span>
                </div>
                <div style="text-align: center;">
                    <div class="signature-box">
                        @if($kyc && $kyc->customer_signature)
                            <img src="{{ $kyc->customer_signature }}" alt="Signature">
                        @endif
                    </div>
                    <span class="label" style="margin-top: 5px;">Customer Signature</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Attached Documents -->
    <div class="print-container" style="margin-top: 30px; page-break-before: always;">
        <div class="header">
            <h2>Attached Documents</h2>
            <p>Application ID: {{ $subscriber->id }}</p>
        </div>
        
        @php
            $docs = [
                'Identity Proof (Front)' => $kyc->identity_proof_front ?? null,
                'Identity Proof (Back)' => $kyc->identity_proof_back ?? null,
                'Address Proof' => $kyc->address_proof_document ?? null
            ];
        @endphp

        @foreach($docs as $title => $docPath)
            @if($docPath && \Illuminate\Support\Facades\Storage::disk('public')->exists($docPath))
                <div class="section" style="margin-bottom: 40px; text-align: center;">
                    <h3 class="section-title" style="text-align: left;">{{ $title }}</h3>
                    @php
                        $docData = base64_encode(\Illuminate\Support\Facades\Storage::disk('public')->get($docPath));
                        $docMime = \Illuminate\Support\Facades\Storage::disk('public')->mimeType($docPath);
                    @endphp
                    <img src="data:{{ $docMime }};base64,{{ $docData }}" style="max-width: 100%; max-height: 800px; border: 1px solid #cbd5e1; padding: 10px; border-radius: 8px;" alt="{{ $title }}">
                </div>
            @endif
        @endforeach
    </div>
</body>
</html>
