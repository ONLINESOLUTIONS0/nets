@extends('layouts.app')
@section('title', 'Comprehensive Customer KYC')

@section('head')
<style>
.kyc-input { width: 100%; padding: 12px; border-radius: 8px; border: 1px solid var(--border-color); background: var(--input-bg, var(--card-bg)); color: var(--text-primary); transition: var(--transition-fast); margin-bottom: 15px;}
.kyc-input:focus { outline: none; border-color: var(--accent-blue); box-shadow: 0 0 0 3px rgba(59,130,246,0.15); background: var(--input-bg, var(--card-bg)); }
[data-theme="light"] .kyc-input { background: rgba(255,255,255,0.8); }
[data-theme="light"] .kyc-input:focus { background: #fff; }
.kyc-label { font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 6px; display: block; font-weight: 600; }
.kyc-section-title { font-size: 1.1rem; color: var(--accent-blue); margin: 0; }
.kyc-section-header { padding-bottom: 10px; border-bottom: 1px solid var(--border-color); margin-top: 30px; margin-bottom: 20px; grid-column: 1 / -1; }
.sig-canvas { border: 1px dashed var(--border-color); background: var(--surface-subtle); border-radius: 8px; cursor: crosshair; }
[data-theme="light"] .sig-canvas { background: #fff; }
.kyc-table th { background: var(--surface-subtle); }
[data-theme="light"] .kyc-table th { background: var(--surface-subtle); }
[data-theme="light"] .kyc-table td { border-bottom: 1px solid rgba(0, 0, 0, 0.05); }
.btn-export { background:var(--surface-subtle); border:1px solid var(--border-color); color:var(--text-primary); border-radius:7px; height:28px; padding:0 10px; cursor:pointer; font-size:.76rem; font-weight:600; display:inline-flex; align-items:center; gap:5px; white-space:nowrap; transition:var(--transition-smooth); }
.btn-export:hover { background:var(--surface-subtle); }
[data-theme="light"] .btn-export { background: var(--surface-subtle); border-color: rgba(0, 0, 0, 0.1); }
[data-theme="light"] .btn-export:hover { background: var(--surface-subtle); }
</style>
<!-- Signature Pad Library (Lightweight HTML5 Canvas wrapper) -->
<script src="https://cdn.jsdelivr.net/npm/signature_pad@4.0.0/dist/signature_pad.umd.min.js"></script>
<!-- Cropper.js for image cropping -->
<link href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.css" rel="stylesheet">
<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.js"></script>
@endsection

@section('content')
<div class="header" style="margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center;">
    <div>
        <h1 style="margin:0; font-size: 1.8rem;"><i class="fas fa-id-card-alt" style="color: var(--accent-blue);"></i> Comprehensive Customer KYC</h1>
        <p style="color: var(--text-muted); margin-top: 5px;">Register a new customer with full KYC documentation</p>
    </div>
    <div style="display: flex; gap: 6px; align-items: center; flex-wrap: wrap;">
        <button class="btn-export" onclick="window.location.href='{{ route('kyc.import_template') }}'"><i class="fas fa-download"></i> Sample CSV</button>
        <input type="file" id="csvFileInput" accept=".csv" style="display:none;" onchange="importCSV(event)">
        <button class="btn-export" onclick="document.getElementById('csvFileInput').click()"><i class="fas fa-file-import"></i> Import CSV</button>
        <button class="btn-export" onclick="exportCSV()"><i class="fas fa-file-csv"></i> Export CSV</button>
        <a href="{{ route('kyc.create') }}" class="btn btn-primary" style="text-decoration: none; display: inline-flex; align-items: center; gap: 5px; height: 28px; padding: 0 10px; white-space: nowrap;">
            <i class="fas fa-plus"></i> New KYC Form
        </a>
    </div>
</div>

<!-- KYC Subscribers Table -->
<div class="glass-card" style="margin-bottom: 30px; padding: 0; overflow: hidden;">
    <div style="padding: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; border-bottom: 1px solid var(--border-color); background: var(--surface-subtle);">
        <div>
            <h3 class="kyc-section-title" style="margin: 0; display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-list-alt"></i> All KYC Applications
            </h3>
            <span id="kycCounter" style="font-size: 0.82rem; color: var(--text-secondary); margin-top: 4px; display: block;">
                Showing {{ $kycSubscribers->count() }} KYC records
            </span>
        </div>

        <!-- Universal Search Bar -->
        <form action="{{ route('kyc.index') }}" method="GET" style="display: flex; gap: 8px; align-items: center; width: 100%; max-width: 480px; margin: 0;">
            <div style="position: relative; flex: 1;">
                <i class="fas fa-search" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--text-secondary); font-size: 0.9rem; pointer-events: none;"></i>
                <input type="text" id="kycSearchInput" name="search" value="{{ $search ?? '' }}" placeholder="Search by name, phone, Aadhaar, ID, username, state..." onkeyup="filterKycTable()" style="width: 100%; padding: 9px 34px 9px 34px; border-radius: 8px; border: 1px solid var(--border-color); background: var(--input-bg, var(--card-bg)); color: var(--text-primary); font-size: 0.88rem; margin: 0;" autocomplete="off">
                <button type="button" id="clearKycSearch" onclick="resetKycSearch()" style="display: {{ !empty($search) ? 'block' : 'none' }}; position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: transparent; border: none; color: var(--text-secondary); cursor: pointer; font-size: 0.9rem; padding: 2px 6px;">✕</button>
            </div>
            <button type="submit" class="btn btn-primary" style="padding: 9px 16px; font-size: 0.88rem; display: flex; align-items: center; gap: 6px; white-space: nowrap; margin: 0;">
                <i class="fas fa-search"></i> Search
            </button>
            @if(!empty($search))
            <a href="{{ route('kyc.index') }}" class="btn btn-sm" style="background: rgba(239,68,68,0.15); color: var(--accent-red); border: 1px solid rgba(239,68,68,0.3); padding: 9px 12px; text-decoration: none; border-radius: 8px; white-space: nowrap;">Reset</a>
            @endif
        </form>
    </div>

    @if($kycSubscribers->count() > 0)
    <div style="overflow-x: auto;">
        <table class="table kyc-table" id="kycDataTable" style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead>
                <tr>
                    <th style="padding: 12px 20px;">ID</th>
                    <th style="padding: 12px 20px;">Name</th>
                    <th style="padding: 12px 20px;">Phone</th>
                    <th style="padding: 12px 20px;">State/District</th>
                    <th style="padding: 12px 20px;">Status</th>
                    <th style="padding: 12px 20px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($kycSubscribers as $sub)
                <tr>
                    <td style="padding: 12px 20px;">{{ $sub->id }}</td>
                    <td style="padding: 12px 20px;"><strong>{{ $sub->full_name }}</strong></td>
                    <td style="padding: 12px 20px;">{{ $sub->phone }}</td>
                    <td style="padding: 12px 20px;">{{ $sub->state }} / {{ $sub->district }}</td>
                    <td style="padding: 12px 20px;">
                        <span style="background: rgba(239, 161, 36, 0.2); color: #f59e0b; padding: 5px 10px; border-radius: 4px; font-size: 0.8rem; display: inline-block; margin-bottom: 4px;">{{ $sub->status }}</span><br>
                        @if($sub->kyc)
                            <span style="background: rgba(34, 197, 94, 0.2); color: #22c55e; padding: 3px 8px; border-radius: 4px; font-size: 0.75rem; display: inline-block;"><i class="fas fa-check-circle"></i> KYC Done</span>
                        @else
                            <span style="background: rgba(239, 68, 68, 0.2); color: var(--accent-red); padding: 3px 8px; border-radius: 4px; font-size: 0.75rem; display: inline-block;"><i class="fas fa-times-circle"></i> KYC Pending</span>
                        @endif
                    </td>
                    <td style="padding: 12px 20px;">
                        <a href="{{ route('kyc.show', $sub->id) }}" class="btn btn-sm" style="background: rgba(59,130,246,0.1); color: var(--accent-blue); padding: 5px 10px; border-radius: 4px; text-decoration: none; margin-right: 5px;"><i class="fas fa-eye"></i> View</a>
                        <a href="{{ route('kyc.edit', $sub->id) }}" class="btn btn-sm" style="background: rgba(34,197,94,0.1); color: #22c55e; padding: 5px 10px; border-radius: 4px; text-decoration: none; margin-right: 5px;"><i class="fas fa-edit"></i> Edit</a>
                        <a href="{{ route('kyc.print_pdf', $sub->id) }}" class="btn btn-sm" style="background: rgba(168,85,247,0.1); color: #a855f7; padding: 5px 10px; border-radius: 4px; text-decoration: none; margin-right: 5px;"><i class="fas fa-file-pdf"></i> PDF</a>
                        <form action="{{ route('kyc.destroy', $sub->id) }}" method="POST" style="display:inline-block;" onsubmit="return confirm('Are you sure you want to delete this KYC application?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm" style="background: rgba(239,68,68,0.1); color: var(--accent-red); padding: 5px 10px; border-radius: 4px; border: none; cursor: pointer;"><i class="fas fa-trash"></i> Delete</button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @else
    <p style="padding: 20px; color: var(--text-muted);">No KYC applications found.</p>
    @endif
</div>

<!-- FORM CONTAINER -->
<div id="kycFormContainer" class="glass-card" style="padding: 40px; display: none; margin-bottom: 30px;">
    <form id="kycForm" onsubmit="submitKyc(event)" enctype="multipart/form-data">
        @csrf
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0 20px;">
            
            <!-- Section 1: Personal Information -->
            <div class="kyc-section-header" style="margin-top: 0;">
                <h3 class="kyc-section-title">1. Personal Information</h3>
            </div>
            
            <div>
                <label class="kyc-label">Full Name *</label>
                <input type="text" name="full_name" class="kyc-input" required>
            </div>
            <div>
                <label class="kyc-label">Father's/Husband's Name</label>
                <input type="text" name="fathers_name" class="kyc-input">
            </div>
            <div>
                <label class="kyc-label">Date of Birth</label>
                <input type="date" name="dob" class="kyc-input">
            </div>
            <div>
                <label class="kyc-label">Gender</label>
                <select name="gender" class="kyc-input">
                    <option value="">Select Gender</option>
                    <option value="Male">Male</option>
                    <option value="Female">Female</option>
                    <option value="Other">Other</option>
                </select>
            </div>
            <div>
                <label class="kyc-label">Nationality</label>
                <input type="text" name="nationality" class="kyc-input" value="Indian">
            </div>
            <div>
                <label class="kyc-label">Occupation</label>
                <input type="text" name="occupation" class="kyc-input">
            </div>
            <div>
                <label class="kyc-label">Mobile Number *</label>
                <input type="tel" name="phone" class="kyc-input" required>
            </div>
            <div>
                <label class="kyc-label">Alternate Mobile</label>
                <input type="tel" name="alternate_mobile" class="kyc-input">
            </div>
            <div>
                <label class="kyc-label">Email Address</label>
                <input type="email" name="email" class="kyc-input">
            </div>
            <div>
                <label class="kyc-label">Company Name (If Business)</label>
                <input type="text" name="company_name" class="kyc-input">
            </div>

            <!-- Section 2: Installation Address -->
            <div class="kyc-section-header">
                <h3 class="kyc-section-title">2. Installation Address</h3>
            </div>
            <div>
                <label class="kyc-label">Building / House No.</label>
                <input type="text" name="building" class="kyc-input">
            </div>
            <div>
                <label class="kyc-label">Street / Road</label>
                <input type="text" name="address" class="kyc-input">
            </div>
            <div>
                <label class="kyc-label">Landmark</label>
                <input type="text" name="landmark" class="kyc-input">
            </div>
            <div>
                <label class="kyc-label">Village / City / Area</label>
                <input type="text" name="area" class="kyc-input">
            </div>
            <div>
                <label class="kyc-label">State</label>
                <select name="state" id="state" class="kyc-input" onchange="populateDistricts('state', 'district')">
                    <option value="">Select State</option>
                </select>
            </div>
            <div>
                <label class="kyc-label">District</label>
                <select name="district" id="district" class="kyc-input">
                    <option value="">Select District</option>
                </select>
            </div>
            <div>
                <label class="kyc-label">PIN Code</label>
                <input type="text" name="pin_code" class="kyc-input">
            </div>
            <div>
                <label class="kyc-label">GPS Coordinates</label>
                <div style="display: flex; gap: 10px;">
                    <input type="text" id="gps_coordinates" name="gps_coordinates" class="kyc-input" placeholder="e.g. 19.0760, 72.8777" style="margin-bottom: 0;">
                    <button type="button" class="btn btn-secondary" onclick="getLocation()" style="white-space: nowrap; padding: 10px 15px; border-radius: 8px; border: 1px solid var(--border-color); background: var(--surface-subtle); color: var(--text-primary); cursor: pointer;"><i class="fas fa-map-marker-alt"></i> Auto</button>
                </div>
            </div>

            <!-- Section 3: Permanent Address -->
            <div class="kyc-section-header" style="display: flex; justify-content: space-between; align-items: center;">
                <h3 class="kyc-section-title">3. Permanent Address</h3>
                <label style="color: var(--text-primary); font-size: 0.9rem; display: flex; align-items: center; gap: 8px;">
                    <input type="checkbox" name="permanent_address_same" id="sameAsInstall" value="1" checked onchange="togglePermAddress()"> 
                    Same as Installation
                </label>
            </div>
            
            <div id="permAddressContainer" style="display: none; grid-column: 1 / -1; grid-template-columns: 1fr 1fr; gap: 0 20px;">
                <div>
                    <label class="kyc-label">House No.</label>
                    <input type="text" name="perm_house_no" class="kyc-input">
                </div>
                <div>
                    <label class="kyc-label">Street</label>
                    <input type="text" name="perm_street" class="kyc-input">
                </div>
                <div>
                    <label class="kyc-label">City</label>
                    <input type="text" name="perm_city" class="kyc-input">
                </div>
                <div>
                    <label class="kyc-label">State</label>
                    <select name="perm_state" id="perm_state" class="kyc-input" onchange="populateDistricts('perm_state', 'perm_district')">
                        <option value="">Select State</option>
                    </select>
                </div>
                <div>
                    <label class="kyc-label">District</label>
                    <select name="perm_district" id="perm_district" class="kyc-input">
                        <option value="">Select District</option>
                    </select>
                </div>
                <div>
                    <label class="kyc-label">PIN Code</label>
                    <input type="text" name="perm_pin_code" class="kyc-input">
                </div>
            </div>

            <!-- Section 4 & 5: Proofs -->
            <div class="kyc-section-header">
                <h3 class="kyc-section-title">4. Document Proofs</h3>
            </div>
            
            <div style="grid-column: 1 / -1; display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                <!-- Identity Proof -->
                <div style="padding: 20px; border: 1px solid var(--border-color); border-radius: 8px;">
                    <h4 style="margin-top: 0; color: var(--text-primary);">Identity Proof (POI) *</h4>
                    <label class="kyc-label">Document Type</label>
                    <select name="identity_proof_type" class="kyc-input" required>
                        <option value="">Select ID Type</option>
                        <option value="Aadhaar">Aadhaar Card</option>
                        <option value="PAN">PAN Card</option>
                        <option value="Passport">Passport</option>
                        <option value="Voter ID">Voter ID</option>
                        <option value="Driving Licence">Driving Licence</option>
                    </select>
                    <label class="kyc-label">Document Number *</label>
                    <input type="text" name="national_id" class="kyc-input" required>
                    
                    <label class="kyc-label">Upload Front Image *</label>
                    <input type="file" name="identity_proof_front" class="kyc-input" accept="image/*,.pdf" required style="padding-top: 9px;">
                    
                    <label class="kyc-label">Upload Back Image</label>
                    <input type="file" name="identity_proof_back" class="kyc-input" accept="image/*,.pdf" style="padding-top: 9px;">
                </div>

                <!-- Address Proof -->
                <div style="padding: 20px; border: 1px solid var(--border-color); border-radius: 8px;">
                    <h4 style="margin-top: 0; color: var(--text-primary);">Address Proof (POA)</h4>
                    <label class="kyc-label">Document Type</label>
                    <select name="address_proof_type" class="kyc-input">
                        <option value="">Same as ID Proof</option>
                        <option value="Aadhaar">Aadhaar</option>
                        <option value="Electricity Bill">Electricity Bill</option>
                        <option value="Water Bill">Water Bill</option>
                        <option value="Rent Agreement">Rent Agreement</option>
                    </select>
                    <label class="kyc-label">Document Number</label>
                    <input type="text" name="address_proof_number" class="kyc-input">
                    
                    <label class="kyc-label">Upload Address Document</label>
                    <input type="file" name="address_proof_document" class="kyc-input" accept="image/*,.pdf" style="padding-top: 9px;">
                </div>
            </div>

            <!-- Photo & Signature -->
            <div class="kyc-section-header">
                <h3 class="kyc-section-title">5. Photo & Signature</h3>
            </div>
            
            <div style="grid-column: 1 / -1;">
                <label class="kyc-label">Customer Photograph</label>
                <div style="display: flex; gap: 10px; align-items: center; margin-bottom: 5px;">
                    <div style="flex-grow: 1; position: relative;" id="customer_photo_container">
                        <input type="file" id="customer_photo_input" name="customer_photo" class="kyc-input" accept="image/*" style="padding-top: 9px; width: 100%;">
                    </div>
                    <button type="button" class="btn btn-primary" onclick="document.getElementById('customer_photo_camera').click()" style="padding: 10px 15px; border-radius: 8px; flex-shrink: 0;" title="Take Photo with Camera">
                        <i class="fas fa-camera"></i>
                    </button>
                    <!-- Hidden input specifically for camera capture -->
                    <input type="file" id="customer_photo_camera" accept="image/*" capture="environment" style="display: none;" onchange="handleCameraCapture(this)">
                </div>
                <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0px; margin-bottom: 10px;">Upload or capture a photo. You can crop it before submitting.</p>
                
                <div id="cropArea" style="display: none; margin-top: 10px; background: var(--surface-subtle); padding: 15px; border-radius: 8px;">
                    <div style="max-width: 100%; max-height: 400px; margin-bottom: 15px;">
                        <img id="cropImage" src="" style="max-width: 100%; display: block;">
                    </div>
                    <button type="button" class="btn btn-primary" onclick="applyCrop()" style="padding: 8px 15px; margin-right: 10px;"><i class="fas fa-crop"></i> Crop & Save</button>
                    <button type="button" class="btn btn-secondary" onclick="cancelCrop()" style="padding: 8px 15px; background: transparent; border: 1px solid var(--border-color); color: var(--text-primary);">Cancel</button>
                </div>
                
                <div id="photoPreviewArea" style="display: none; margin-top: 10px;">
                    <img id="photoPreview" src="" style="width: 150px; height: 150px; object-fit: cover; border-radius: 8px; border: 2px solid var(--accent-blue);">
                    <br>
                    <button type="button" onclick="document.getElementById('customer_photo_input').click()" style="background: none; border: none; color: var(--accent-blue); text-decoration: underline; cursor: pointer; padding: 0; margin-top: 8px; font-size: 0.85rem;">Change Photo</button>
                </div>
                
                <input type="hidden" name="customer_photo_cropped" id="customer_photo_cropped">
            </div>
            
            <div style="grid-column: 1 / -1; margin-top: 20px;">
                <label class="kyc-label">Digital Signature</label>
                <canvas id="signaturePad" class="sig-canvas" width="400" height="150" style="width: 100%; max-width: 400px; height: 150px;"></canvas>
                <div style="display: flex; justify-content: space-between; max-width: 400px;">
                    <span style="font-size: 0.8rem; color: var(--text-muted);">Sign inside the box</span>
                    <a href="javascript:void(0)" onclick="sigPad.clear()" style="font-size: 0.8rem; color: var(--accent-red); text-decoration: none;">Clear Signature</a>
                </div>
                <input type="hidden" name="customer_signature" id="customer_signature">
            </div>

            <!-- Details & Billing -->
            <div class="kyc-section-header">
                <h3 class="kyc-section-title">6. Service & Billing Details</h3>
            </div>

            <div>
                <label class="kyc-label">Connection Type</label>
                <select name="connection_type" class="kyc-input">
                    <option value="PPPoE">Home / PPPoE</option>
                    <option value="Static">Business / Static</option>
                </select>
            </div>
            <div>
                <label class="kyc-label">Requested Plan</label>
                <select name="plan_id" class="kyc-input">
                    <option value="">-- Select --</option>
                    @foreach($plans as $plan)
                        <option value="{{ $plan->id }}">{{ $plan->plan_name }} (Rs {{ $plan->monthly_price }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="kyc-label">Billing Name</label>
                <input type="text" name="billing_name" class="kyc-input">
            </div>
            <div>
                <label class="kyc-label">GST Number</label>
                <input type="text" name="gst_number" class="kyc-input">
            </div>
            <div>
                <label class="kyc-label">Installation Charges (Rs)</label>
                <input type="number" name="installation_charges" class="kyc-input" value="0">
            </div>
            <div>
                <label class="kyc-label">Security Deposit (Rs)</label>
                <input type="number" name="security_deposit" class="kyc-input" value="0">
            </div>

            <!-- Declarations -->
            <div class="kyc-section-header">
                <h3 class="kyc-section-title">7. Declarations</h3>
            </div>
            
            <div style="grid-column: 1 / -1; display: flex; flex-direction: column; gap: 10px; margin-bottom: 20px;">
                <label style="color: var(--text-primary); font-size: 0.95rem; display: flex; align-items: start; gap: 10px;">
                    <input type="checkbox" name="agreed_terms" value="1" required style="margin-top: 4px;"> 
                    I certify that the information provided is true and correct to the best of my knowledge. I agree to the <a href="#" onclick="showTermsModal(event)" style="color: var(--accent-blue); text-decoration: underline; font-weight: 600;">ISP Terms & Conditions</a>.
                </label>
                <label style="color: var(--text-primary); font-size: 0.95rem; display: flex; align-items: start; gap: 10px;">
                    <input type="checkbox" name="consent_verification" value="1" required style="margin-top: 4px;"> 
                    I consent to identity verification and Aadhaar/document validation.
                </label>
                <label style="color: var(--text-primary); font-size: 0.95rem; display: flex; align-items: start; gap: 10px;">
                    <input type="checkbox" name="consent_notifications" value="1" checked style="margin-top: 4px;"> 
                    I consent to receiving SMS/Email notifications regarding my account.
                </label>
            </div>

            <!-- Submit -->
            <div style="grid-column: 1 / -1; margin-top: 15px;">
                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 18px; font-size: 1.2rem; border-radius: 8px;">
                    <i class="fas fa-check-circle"></i> Submit Full KYC Form
                </button>
            </div>
        </div>
    </form>
    
    <div id="kycMessage" style="margin-top: 20px; text-align: center; display: none;"></div>
</div>

<!-- Terms & Conditions Modal -->
<div id="termsConditionsModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); z-index: 1000; align-items: center; justify-content: center;">
    <div class="glass-card" style="max-width: 600px; width: 90%; max-height: 80vh; overflow-y: auto; padding: 30px; position: relative; margin: auto;">
        <h3 class="kyc-section-title" style="margin-top: 0; margin-bottom: 20px; font-size: 1.3rem;"><i class="fas fa-file-contract"></i> ISP Terms & Conditions</h3>
        <button type="button" onclick="closeTermsModal()" style="position: absolute; top: 20px; right: 20px; background: none; border: none; color: var(--text-secondary); font-size: 1.2rem; cursor: pointer;"><i class="fas fa-times"></i></button>
        <div style="color: var(--text-primary); font-size: 0.95rem; line-height: 1.6; white-space: pre-wrap; background: var(--surface-subtle); padding: 20px; border-radius: 8px; border: 1px solid var(--border-color); margin-bottom: 20px; max-height: 50vh; overflow-y: auto; text-align: left;">{{ \App\Models\Setting::where('key', 'terms_and_conditions')->value('value') ?? 'Payment is due by the due date. Standard GST invoice generated electronically.' }}</div>
        <div style="text-align: right;">
            <button type="button" class="btn btn-secondary" onclick="closeTermsModal()">Close</button>
        </div>
    </div>
</div>

<script>
function showTermsModal(event) {
    event.preventDefault();
    document.getElementById('termsConditionsModal').style.display = 'flex';
}
function closeTermsModal() {
    document.getElementById('termsConditionsModal').style.display = 'none';
}

var sigPad;
var cropper;

// Signature Pad Logic
function resizeCanvas() {
    const canvas = document.getElementById('signaturePad');
    // Only resize if the canvas has actual physical width (i.e., not hidden)
    if (!canvas || !document.body.contains(canvas) || canvas.offsetWidth === 0) return; 
    
    const ratio = Math.max(window.devicePixelRatio || 1, 1);
    
    // Save current signature before resizing
    const data = sigPad ? sigPad.toData() : null;
    
    canvas.width = canvas.offsetWidth * ratio;
    canvas.height = canvas.offsetHeight * ratio;
    canvas.getContext("2d").scale(ratio, ratio);
    
    // Restore signature
    if (sigPad && data) {
        sigPad.fromData(data);
    }
}

document.addEventListener("DOMContentLoaded", function() {
    const canvas = document.getElementById('signaturePad');
    sigPad = new SignaturePad(canvas, {
        backgroundColor: 'rgb(255, 255, 255)',
        penColor: 'black'
    });
    if (window.__kycResizeHandler) window.removeEventListener("resize", window.__kycResizeHandler);
    window.__kycResizeHandler = resizeCanvas;
    window.addEventListener("resize", window.__kycResizeHandler);
    if (!window.__kycResizeCleanupBound) {
        window.__kycResizeCleanupBound = true;
        document.addEventListener("spa:before-navigate", function() {
            if (window.__kycResizeHandler) {
                window.removeEventListener("resize", window.__kycResizeHandler);
                window.__kycResizeHandler = null;
            }
        });
    }
});

// Cropper Logic
document.getElementById('customer_photo_input').addEventListener('change', function(e) {
    if (e.target.files && e.target.files[0]) {
        const reader = new FileReader();
        reader.onload = function(event) {
            document.getElementById('cropImage').src = event.target.result;
            document.getElementById('cropArea').style.display = 'block';
            document.getElementById('photoPreviewArea').style.display = 'none';
            document.getElementById('customer_photo_input').style.display = 'none'; // hide input while cropping
            
            if (cropper) {
                cropper.destroy();
            }
            
            cropper = new Cropper(document.getElementById('cropImage'), {
                aspectRatio: 1, // Square crop for profile photos
                viewMode: 1,
            });
        };
        reader.readAsDataURL(e.target.files[0]);
    }
});

function applyCrop() {
    if (!cropper) return;
    
    // Get cropped canvas
    const canvas = cropper.getCroppedCanvas({
        width: 400,
        height: 400
    });
    
    // Get base64 jpeg
    const base64Image = canvas.toDataURL('image/jpeg', 0.9);
    
    // Save to hidden input
    document.getElementById('customer_photo_cropped').value = base64Image;
    
    // Show preview
    document.getElementById('photoPreview').src = base64Image;
    document.getElementById('photoPreviewArea').style.display = 'block';
    
    // Hide cropper
    document.getElementById('cropArea').style.display = 'none';
    cropper.destroy();
    cropper = null;
}

function cancelCrop() {
    document.getElementById('cropArea').style.display = 'none';
    document.getElementById('customer_photo_input').style.display = 'block';
    document.getElementById('customer_photo_input').value = ''; // clear file
    if (cropper) {
        cropper.destroy();
        cropper = null;
    }
}

function togglePermAddress() {
    const isSame = document.getElementById('sameAsInstall').checked;
    const container = document.getElementById('permAddressContainer');
    container.style.display = isSame ? 'none' : 'grid';
}

function toggleKycForm() {
    const container = document.getElementById('kycFormContainer');
    if (container.style.display === 'none' || container.style.display === '') {
        container.style.display = 'block';
        // Resize signature canvas now that the element is visible!
        setTimeout(resizeCanvas, 50);
    } else {
        container.style.display = 'none';
    }
}

async function submitKyc(e) {
    e.preventDefault();
    
    // Save signature
    if (!sigPad.isEmpty()) {
        document.getElementById('customer_signature').value = sigPad.toDataURL('image/png');
    }

    const btn = e.target.querySelector('button[type="submit"]');
    const oldHtml = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing & Uploading...';
    btn.disabled = true;
    
    const formData = new FormData(e.target);
    
    try {
        const res = await fetch('{{ route('kyc.store') }}', {
            method: 'POST',
            headers: { 'Accept': 'application/json' },
            body: formData
        });
        
        const data = await res.json();
        const msgBox = document.getElementById('kycMessage');
        msgBox.style.display = 'block';
        
        if (data.success) {
            msgBox.innerHTML = '<div style="color: #22c55e; padding: 15px; border: 1px solid rgba(34,197,94,0.3); border-radius: 8px; background: rgba(34,197,94,0.1);"><i class="fas fa-check-circle" style="font-size: 1.2rem; margin-bottom: 10px; display: block;"></i> Customer KYC submitted successfully!</div>';
            e.target.reset();
            sigPad.clear();
            setTimeout(() => { window.location.reload(); }, 1500);
        } else {
            msgBox.innerHTML = `<div style="color: var(--accent-red); padding: 15px; border: 1px solid rgba(239,68,68,0.3); border-radius: 8px; background: rgba(239,68,68,0.1);"><i class="fas fa-exclamation-triangle"></i> Error: ${data.message || 'Unknown error'}</div>`;
        }
    } catch (err) {
        const msgBox = document.getElementById('kycMessage');
        msgBox.style.display = 'block';
        msgBox.innerHTML = `<div style="color: var(--accent-red); padding: 15px; border: 1px solid rgba(239,68,68,0.3); border-radius: 8px; background: rgba(239,68,68,0.1);"><i class="fas fa-exclamation-triangle"></i> Network or server error. Files may be too large.</div>`;
    }
    
    btn.innerHTML = oldHtml;
    btn.disabled = false;
}

// Indian States and Districts Data
var indiaData = {
    "Andhra Pradesh": ["Alluri Sitharama Raju", "Anakapalli", "Ananthapuramu", "Annamayya", "Bapatla", "Chittoor", "Dr. B.R. Ambedkar Konaseema", "East Godavari", "Eluru", "Guntur", "Kakinada", "Krishna", "Kurnool", "Nandyal", "NTR", "Palnadu", "Parvathipuram Manyam", "Prakasam", "Sri Potti Sriramulu Nellore", "Sri Sathya Sai", "Srikakulam", "Tirupati", "Visakhapatnam", "Vizianagaram", "West Godavari", "Y.S.R."],
    "Arunachal Pradesh": ["Anjaw", "Changlang", "East Kameng", "East Siang", "Kamle", "Kra Daadi", "Kurung Kumey", "Lepa Rada", "Lohit", "Longding", "Lower Dibang Valley", "Lower Siang", "Lower Subansiri", "Namsai", "Pakke Kessang", "Papum Pare", "Shi Yomi", "Siang", "Tawang", "Tirap", "Upper Dibang Valley", "Upper Siang", "Upper Subansiri", "West Kameng", "West Siang"],
    "Assam": ["Bajali", "Baksa", "Barpeta", "Biswanath", "Bongaigaon", "Cachar", "Charaideo", "Chirang", "Darrang", "Dhemaji", "Dhubri", "Dibrugarh", "Dima Hasao", "Goalpara", "Golaghat", "Hailakandi", "Hojai", "Jorhat", "Kamrup", "Kamrup Metropolitan", "Karbi Anglong", "Karimganj", "Kokrajhar", "Lakhimpur", "Majuli", "Morigaon", "Nagaon", "Nalbari", "Sivasagar", "South Salmara-Mankachar", "Sonitpur", "Tamulpur", "Tinsukia", "Udalguri", "West Karbi Anglong"],
    "Bihar": ["Araria", "Arwal", "Aurangabad", "Banka", "Begusarai", "Bhagalpur", "Bhojpur", "Buxar", "Darbhanga", "East Champaran", "Gaya", "Gopalganj", "Jamui", "Jehanabad", "Kaimur", "Katihar", "Khagaria", "Kishanganj", "Lakhisarai", "Madhepura", "Madhubani", "Munger", "Muzaffarpur", "Nalanda", "Nawada", "Patna", "Purnia", "Rohtas", "Saharsa", "Samastipur", "Saran", "Sheikhpura", "Sheohar", "Sitamarhi", "Siwan", "Supaul", "Vaishali", "West Champaran"],
    "Chhattisgarh": ["Balod", "Baloda Bazar", "Balrampur", "Bastar", "Bemetara", "Bijapur", "Bilaspur", "Dantewada", "Dhamtari", "Durg", "Gariaband", "Gaurela Pendra Marwahi", "Janjgir-Champa", "Jashpur", "Kabirdham", "Kanker", "Kondagaon", "Korba", "Koriya", "Mahasamund", "Manendragarh-Chirmiri-Bharatpur", "Mohla-Manpur-Ambagarh Chowki", "Mungeli", "Narayanpur", "Raigarh", "Raipur", "Rajnandgaon", "Sakti", "Sarangarh-Bilaigarh", "Sukma", "Surajpur", "Surguja"],
    "Goa": ["North Goa", "South Goa"],
    "Gujarat": ["Ahmedabad", "Amreli", "Anand", "Aravalli", "Banaskantha", "Bharuch", "Bhavnagar", "Botad", "Chhota Udaipur", "Dahod", "Dang", "Devbhoomi Dwarka", "Gandhinagar", "Gir Somnath", "Jamnagar", "Junagadh", "Kheda", "Kutch", "Mahisagar", "Mehsana", "Morbi", "Narmada", "Navsari", "Panchmahal", "Patan", "Porbandar", "Rajkot", "Sabarkantha", "Surat", "Surendranagar", "Tapi", "Vadodara", "Valsad"],
    "Haryana": ["Ambala", "Bhiwani", "Charkhi Dadri", "Faridabad", "Fatehabad", "Gurugram", "Hisar", "Jhajjar", "Jind", "Kaithal", "Karnal", "Kurukshetra", "Mahendragarh", "Nuh", "Palwal", "Panchkula", "Panipat", "Rewari", "Rohtak", "Sirsa", "Sonipat", "Yamunanagar"],
    "Himachal Pradesh": ["Bilaspur", "Chamba", "Hamirpur", "Kangra", "Kinnaur", "Kullu", "Lahaul and Spiti", "Mandi", "Shimla", "Sirmaur", "Solan", "Una"],
    "Jharkhand": ["Bokaro", "Chatra", "Deoghar", "Dhanbad", "Dumka", "East Singhbhum", "Garhwa", "Giridih", "Godda", "Gumla", "Hazaribagh", "Jamtara", "Khunti", "Koderma", "Latehar", "Lohardaga", "Pakur", "Palamu", "Ramgarh", "Ranchi", "Sahibganj", "Saraikela Kharsawan", "Simdega", "West Singhbhum"],
    "Karnataka": ["Bagalkot", "Ballari", "Belagavi", "Bengaluru Rural", "Bengaluru Urban", "Bidar", "Chamarajanagar", "Chikkaballapur", "Chikkamagaluru", "Chitradurga", "Dakshina Kannada", "Davanagere", "Dharwad", "Gadag", "Hassan", "Haveri", "Kalaburagi", "Kodagu", "Kolar", "Koppal", "Mandya", "Mysuru", "Raichur", "Ramanagara", "Shivamogga", "Tumakuru", "Udupi", "Uttara Kannada", "Vijayanagara", "Vijayapura", "Yadgir"],
    "Kerala": ["Alappuzha", "Ernakulam", "Idukki", "Kannur", "Kasaragod", "Kollam", "Kottayam", "Kozhikode", "Malappuram", "Palakkad", "Pathanamthitta", "Thiruvananthapuram", "Thrissur", "Wayanad"],
    "Madhya Pradesh": ["Agar Malwa", "Alirajpur", "Anuppur", "Ashoknagar", "Balaghat", "Barwani", "Betul", "Bhind", "Bhopal", "Burhanpur", "Chhatarpur", "Chhindwara", "Damoh", "Datia", "Dewas", "Dhar", "Dindori", "Guna", "Gwalior", "Harda", "Narmadapuram", "Indore", "Jabalpur", "Jhabua", "Katni", "Khandwa", "Khargone", "Mandla", "Mandsaur", "Morena", "Narsinghpur", "Neemuch", "Niwari", "Panna", "Raisen", "Rajgarh", "Ratlam", "Rewa", "Sagar", "Satna", "Sehore", "Seoni", "Shahdol", "Shajapur", "Sheopur", "Shivpuri", "Sidhi", "Singrauli", "Tikamgarh", "Ujjain", "Umaria", "Vidisha"],
    "Maharashtra": ["Ahmednagar", "Akola", "Amravati", "Aurangabad", "Beed", "Bhandara", "Buldhana", "Chandrapur", "Dhule", "Gadchiroli", "Gondia", "Hingoli", "Jalgaon", "Jalna", "Kolhapur", "Latur", "Mumbai City", "Mumbai Suburban", "Nagpur", "Nanded", "Nandurbar", "Nashik", "Osmanabad", "Palghar", "Parbhani", "Pune", "Raigad", "Ratnagiri", "Sangli", "Satara", "Sindhudurg", "Solapur", "Thane", "Wardha", "Washim", "Yavatmal"],
    "Manipur": ["Bishnupur", "Chandel", "Churachandpur", "Imphal East", "Imphal West", "Jiribam", "Kakching", "Kamjong", "Kangpokpi", "Noney", "Pherzawl", "Senapati", "Tamenglong", "Tengnoupal", "Thoubal", "Ukhrul"],
    "Meghalaya": ["East Garo Hills", "East Jaintia Hills", "East Khasi Hills", "Eastern West Khasi Hills", "North Garo Hills", "Ri Bhoi", "South Garo Hills", "South West Garo Hills", "South West Khasi Hills", "West Garo Hills", "West Jaintia Hills", "West Khasi Hills"],
    "Mizoram": ["Aizawl", "Champhai", "Hnahthial", "Khawzawl", "Kolasib", "Lawngtlai", "Lunglei", "Mamit", "Saiha", "Saitual", "Serchhip"],
    "Nagaland": ["Chumoukedima", "Dimapur", "Kiphire", "Kohima", "Longleng", "Mokokchung", "Mon", "Niuland", "Noklak", "Peren", "Phek", "Shamator", "Tseminyu", "Tuensang", "Wokha", "Zunheboto"],
    "Odisha": ["Angul", "Balangir", "Balasore", "Bargarh", "Bhadrak", "Boudh", "Cuttack", "Deogarh", "Dhenkanal", "Gajapati", "Ganjam", "Jagatsinghpur", "Jajpur", "Jharsuguda", "Kalahandi", "Kandhamal", "Kendrapara", "Kendujhar", "Khordha", "Koraput", "Malkangiri", "Mayurbhanj", "Nabarangpur", "Nayagarh", "Nuapada", "Puri", "Rayagada", "Sambalpur", "Subarnapur", "Sundargarh"],
    "Punjab": ["Amritsar", "Barnala", "Bathinda", "Faridkot", "Fatehgarh Sahib", "Fazilka", "Ferozepur", "Gurdaspur", "Hoshiarpur", "Jalandhar", "Kapurthala", "Ludhiana", "Malerkotla", "Mansa", "Moga", "Muktsar", "Pathankot", "Patiala", "Rupnagar", "Sahibzada Ajit Singh Nagar", "Sangrur", "Shahid Bhagat Singh Nagar", "Tarn Taran"],
    "Rajasthan": ["Ajmer", "Alwar", "Banswara", "Baran", "Barmer", "Bharatpur", "Bhilwara", "Bikaner", "Bundi", "Chittorgarh", "Churu", "Dausa", "Dholpur", "Dungarpur", "Hanumangarh", "Jaipur", "Jaisalmer", "Jalore", "Jhalawar", "Jhunjhunu", "Jodhpur", "Karauli", "Kota", "Nagaur", "Pali", "Pratapgarh", "Rajsamand", "Sawai Madhopur", "Sikar", "Sirohi", "Sri Ganganagar", "Tonk", "Udaipur"],
    "Sikkim": ["East Sikkim", "North Sikkim", "Pakyong", "Soreng", "South Sikkim", "West Sikkim"],
    "Tamil Nadu": ["Ariyalur", "Chengalpattu", "Chennai", "Coimbatore", "Cuddalore", "Dharmapuri", "Dindigul", "Erode", "Kallakurichi", "Kanchipuram", "Kanyakumari", "Karur", "Krishnagiri", "Madurai", "Mayiladuthurai", "Nagapattinam", "Namakkal", "Nilgiris", "Perambalur", "Pudukkottai", "Ramanathapuram", "Ranipet", "Salem", "Sivaganga", "Tenkasi", "Thanjavur", "Theni", "Thoothukudi", "Tiruchirappalli", "Tirunelveli", "Tirupathur", "Tiruppur", "Tiruvallur", "Tiruvannamalai", "Tiruvarur", "Vellore", "Viluppuram", "Virudhunagar"],
    "Telangana": ["Adilabad", "Bhadradri Kothagudem", "Hyderabad", "Jagtial", "Jangaon", "Jayashankar Bhupalpally", "Jogulamba Gadwal", "Kamareddy", "Karimnagar", "Khammam", "Komaram Bheem Asifabad", "Mahabubabad", "Mahabubnagar", "Mancherial", "Medak", "Medchal-Malkajgiri", "Mulugu", "Nagarkurnool", "Nalgonda", "Narayanpet", "Nirmal", "Nizamabad", "Peddapalli", "Rajanna Sircilla", "Ranga Reddy", "Sangareddy", "Siddipet", "Suryapet", "Vikarabad", "Wanaparthy", "Warangal", "Hanamkonda", "Yadadri Bhuvanagiri"],
    "Tripura": ["Dhalai", "Gomati", "Khowai", "North Tripura", "Sepahijala", "South Tripura", "Unakoti", "West Tripura"],
    "Uttar Pradesh": ["Agra", "Aligarh", "Ambedkar Nagar", "Amethi", "Amroha", "Auraiya", "Ayodhya", "Azamgarh", "Baghpat", "Bahraich", "Ballia", "Balrampur", "Banda", "Barabanki", "Bareilly", "Basti", "Bhadohi", "Bijnor", "Budaun", "Bulandshahr", "Chandauli", "Chitrakoot", "Deoria", "Etah", "Etawah", "Farrukhabad", "Fatehpur", "Firozabad", "Gautam Buddha Nagar", "Ghaziabad", "Ghazipur", "Gonda", "Gorakhpur", "Hamirpur", "Hapur", "Hardoi", "Hathras", "Jalaun", "Jaunpur", "Jhansi", "Kannauj", "Kanpur Dehat", "Kanpur Nagar", "Kasganj", "Kaushambi", "Kheri", "Kushinagar", "Lalitpur", "Lucknow", "Maharajganj", "Mahoba", "Mainpuri", "Mathura", "Mau", "Meerut", "Mirzapur", "Moradabad", "Muzaffarnagar", "Pilibhit", "Pratapgarh", "Prayagraj", "Raebareli", "Rampur", "Saharanpur", "Sambhal", "Sant Kabir Nagar", "Shahjahanpur", "Shamli", "Shravasti", "Siddharthnagar", "Sitapur", "Sonbhadra", "Sultanpur", "Unnao", "Varanasi"],
    "Uttarakhand": ["Almora", "Bageshwar", "Chamoli", "Champawat", "Dehradun", "Haridwar", "Nainital", "Pauri Garhwal", "Pithoragarh", "Rudraprayag", "Tehri Garhwal", "Udham Singh Nagar", "Uttarkashi"],
    "West Bengal": ["Alipurduar", "Bankura", "Birbhum", "Cooch Behar", "Dakshin Dinajpur", "Darjeeling", "Hooghly", "Howrah", "Jalpaiguri", "Jhargram", "Kalimpong", "Kolkata", "Malda", "Murshidabad", "Nadia", "North 24 Parganas", "Paschim Bardhaman", "Paschim Medinipur", "Purba Bardhaman", "Purba Medinipur", "Purulia", "South 24 Parganas", "Uttar Dinajpur"],
    "Andaman and Nicobar Islands": ["Nicobar", "North and Middle Andaman", "South Andaman"],
    "Chandigarh": ["Chandigarh"],
    "Dadra and Nagar Haveli and Daman and Diu": ["Dadra and Nagar Haveli", "Daman", "Diu"],
    "Delhi": ["Central Delhi", "East Delhi", "New Delhi", "North Delhi", "North East Delhi", "North West Delhi", "Shahdara", "South Delhi", "South East Delhi", "South West Delhi", "West Delhi"],
    "Jammu and Kashmir": ["Anantnag", "Bandipora", "Baramulla", "Budgam", "Doda", "Ganderbal", "Jammu", "Kathua", "Kishtwar", "Kulgam", "Kupwara", "Poonch", "Pulwama", "Rajouri", "Ramban", "Reasi", "Samba", "Shopian", "Srinagar", "Udhampur"],
    "Ladakh": ["Kargil", "Leh"],
    "Lakshadweep": ["Lakshadweep"],
    "Puducherry": ["Karaikal", "Mahe", "Puducherry", "Yanam"]
};

document.addEventListener("DOMContentLoaded", function() {
    // Populate state dropdowns
    const stateDropdowns = ['state', 'perm_state'];
    stateDropdowns.forEach(id => {
        const select = document.getElementById(id);
        if (select) {
            Object.keys(indiaData).sort().forEach(state => {
                const option = document.createElement('option');
                option.value = state;
                option.textContent = state;
                select.appendChild(option);
            });
        }
    });
});

function populateDistricts(stateId, districtId) {
    const state = document.getElementById(stateId).value;
    const districtSelect = document.getElementById(districtId);
    
    // Clear existing districts
    districtSelect.innerHTML = '<option value="">Select District</option>';
    
    if (state && indiaData[state]) {
        indiaData[state].sort().forEach(district => {
            const option = document.createElement('option');
            option.value = district;
            option.textContent = district;
            districtSelect.appendChild(option);
        });
    }
}

function getLocation() {
    if (navigator.geolocation) {
        document.getElementById('gps_coordinates').value = 'Fetching...';
        navigator.geolocation.getCurrentPosition(function(position) {
            document.getElementById('gps_coordinates').value = position.coords.latitude.toFixed(6) + ', ' + position.coords.longitude.toFixed(6);
        }, function(error) {
            alert('Error getting location: ' + error.message);
            document.getElementById('gps_coordinates').value = '';
        });
    } else {
        alert("Geolocation is not supported by this browser.");
    }
}

async function importCSV(e) {
  const file = e.target.files[0];
  if (!file) return;
  
  const formData = new FormData();
  formData.append('file', file);
  
  toast('Uploading and importing KYC records...', false);
  try {
    const res = await fetch('{{ route('kyc.import') }}', {
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN': '{{ csrf_token() }}'
      },
      body: formData
    });
    const data = await res.json();
    if (data.success) {
      toast(`Imported ${data.imported} KYC records successfully!`);
      setTimeout(() => window.location.reload(), 1500);
    } else {
      toast(data.message || 'Import failed', true);
    }
  } catch(err) {
    toast('Network error during import', true);
  }
}

function exportCSV() {
  window.location = '{{ route('kyc.export') }}';
}

function filterKycTable() {
    const input = document.getElementById('kycSearchInput');
    const filter = input.value.toLowerCase().trim();
    const table = document.getElementById('kycDataTable');
    if (!table) return;

    const rows = table.querySelectorAll('tbody tr');
    const clearBtn = document.getElementById('clearKycSearch');
    let visibleCount = 0;

    if (clearBtn) {
        clearBtn.style.display = filter.length > 0 ? 'block' : 'none';
    }

    rows.forEach(row => {
        const text = row.innerText.toLowerCase();
        if (text.includes(filter)) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }
    });

    const counter = document.getElementById('kycCounter');
    if (counter) {
        counter.innerText = `Showing ${visibleCount} of ${rows.length} KYC records`;
    }
}

function resetKycSearch() {
    const input = document.getElementById('kycSearchInput');
    if (input) {
        input.value = '';
        filterKycTable();
        if (window.location.search.includes('search=')) {
            window.location.href = "{{ route('kyc.index') }}";
        }
    }
}
</script>
@endsection
