@extends('layouts.app')
@section('title', 'New Customer KYC Registration')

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
</style>
<!-- Signature Pad Library -->
<script src="https://cdn.jsdelivr.net/npm/signature_pad@4.0.0/dist/signature_pad.umd.min.js"></script>
<!-- Cropper.js for image cropping -->
<link href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.css" rel="stylesheet">
<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.js"></script>
@endsection

@section('content')
<div class="header" style="margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center;">
    <div>
        <a href="{{ route('kyc.index') }}" class="btn btn-secondary" style="margin-bottom: 10px; display: inline-flex; align-items: center; gap: 8px; text-decoration: none; padding: 6px 14px; font-size: 0.9rem;">
            <i class="fas fa-arrow-left"></i> Back to KYC List
        </a>
        <h1 style="margin:0; font-size: 1.8rem;"><i class="fas fa-id-card-alt" style="color: var(--accent-blue);"></i> Customer KYC Registration Form</h1>
        <p style="color: var(--text-muted); margin-top: 5px;">Register a new customer with full KYC documentation and photo verification</p>
    </div>
</div>

<!-- FORM CONTAINER -->
<div class="glass-card" style="padding: 40px; margin-bottom: 30px;">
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
                <label class="kyc-label">Service Zone / Dispatch Area</label>
                <select name="zone_id" class="kyc-input">
                    <option value="">-- Auto Match by Area Name --</option>
                    @foreach(($zones ?? \App\Models\OltZone::orderBy('name')->get()) as $z)
                        <option value="{{ $z->id }}">{{ $z->name }} ({{ $z->code }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="kyc-label">Assign Field Engineer</label>
                <select name="assigned_engineer_id" class="kyc-input">
                    <option value="">-- Auto-Assign Engineer in Zone --</option>
                    @foreach(($engineers ?? []) as $eng)
                        <option value="{{ $eng->id }}">{{ $eng->full_name ?: $eng->username }} ({{ $eng->role }})</option>
                    @endforeach
                </select>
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

            <!-- Section 4: Document Proofs -->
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

            <!-- Section 5: Photo & Signature -->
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

            <!-- Section 6: Service & Billing Details -->
            <div class="kyc-section-header">
                <h3 class="kyc-section-title">6. Service & Billing Details</h3>
            </div>

            <div>
                <label class="kyc-label">Connection Type</label>
                <select name="connection_type" class="kyc-input">
                    <option value="Optical Fiber">Optical Fiber (FTTH / GPON)</option>
                    <option value="Wireless">Wireless (PTP / Sector / AirFiber)</option>
                    <option value="PPPoE">Home / PPPoE</option>
                    <option value="Static">Business / Static IP</option>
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

            <!-- Section 7: Declarations -->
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
    if (!canvas || !document.body.contains(canvas) || canvas.offsetWidth === 0) return; 
    
    const ratio = Math.max(window.devicePixelRatio || 1, 1);
    const data = sigPad ? sigPad.toData() : null;
    
    canvas.width = canvas.offsetWidth * ratio;
    canvas.height = canvas.offsetHeight * ratio;
    canvas.getContext("2d").scale(ratio, ratio);
    
    if (sigPad && data) {
        sigPad.fromData(data);
    }
}

document.addEventListener("DOMContentLoaded", function() {
    const canvas = document.getElementById('signaturePad');
    if (canvas) {
        sigPad = new SignaturePad(canvas, {
            backgroundColor: 'rgb(255, 255, 255)',
            penColor: 'black'
        });
        resizeCanvas();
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
    }
    initStates();
});

// Cropper Logic
document.getElementById('customer_photo_input').addEventListener('change', function(e) {
    if (e.target.files && e.target.files[0]) {
        const reader = new FileReader();
        reader.onload = function(event) {
            document.getElementById('cropImage').src = event.target.result;
            document.getElementById('cropArea').style.display = 'block';
            document.getElementById('photoPreviewArea').style.display = 'none';
            document.getElementById('customer_photo_input').style.display = 'none';
            
            if (cropper) {
                cropper.destroy();
            }
            
            cropper = new Cropper(document.getElementById('cropImage'), {
                aspectRatio: 1,
                viewMode: 1,
            });
        };
        reader.readAsDataURL(e.target.files[0]);
    }
});

function handleCameraCapture(input) {
    if (input.files && input.files[0]) {
        const dt = new DataTransfer();
        dt.items.add(input.files[0]);
        const mainInput = document.getElementById('customer_photo_input');
        mainInput.files = dt.files;
        mainInput.dispatchEvent(new Event('change'));
    }
}

function applyCrop() {
    if (!cropper) return;
    const canvas = cropper.getCroppedCanvas({ width: 400, height: 400 });
    const dataUrl = canvas.toDataURL('image/jpeg', 0.9);
    
    document.getElementById('customer_photo_cropped').value = dataUrl;
    document.getElementById('photoPreview').src = dataUrl;
    document.getElementById('photoPreviewArea').style.display = 'block';
    
    document.getElementById('cropArea').style.display = 'none';
    cropper.destroy();
    cropper = null;
}

function cancelCrop() {
    if (cropper) {
        cropper.destroy();
        cropper = null;
    }
    document.getElementById('cropArea').style.display = 'none';
    document.getElementById('customer_photo_input').value = '';
    document.getElementById('customer_photo_input').style.display = 'block';
    document.getElementById('photoPreviewArea').style.display = 'none';
    document.getElementById('customer_photo_cropped').value = '';
}

function getLocation() {
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(function(position) {
            document.getElementById('gps_coordinates').value = 
                position.coords.latitude.toFixed(6) + ", " + position.coords.longitude.toFixed(6);
        }, function(error) {
            alert("Error obtaining GPS coordinates: " + error.message);
        });
    } else {
        alert("Geolocation is not supported by this browser.");
    }
}

function togglePermAddress() {
    const chk = document.getElementById('sameAsInstall');
    const container = document.getElementById('permAddressContainer');
    if (chk.checked) {
        container.style.display = 'none';
    } else {
        container.style.display = 'grid';
    }
}

async function submitKyc(e) {
    e.preventDefault();
    
    if (sigPad && !sigPad.isEmpty()) {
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
            msgBox.innerHTML = '<div style="color: #22c55e; padding: 15px; border: 1px solid rgba(34,197,94,0.3); border-radius: 8px; background: rgba(34,197,94,0.1);"><i class="fas fa-check-circle" style="font-size: 1.2rem; margin-bottom: 10px; display: block;"></i> Customer KYC submitted successfully! Redirecting...</div>';
            e.target.reset();
            if (sigPad) sigPad.clear();
            setTimeout(() => { window.location.href = "{{ route('kyc.index') }}"; }, 1500);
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

var statesAndDistricts = {
    "Jammu and Kashmir": ["Anantnag", "Bandipora", "Baramulla", "Budgam", "Doda", "Ganderbal", "Jammu", "Kathua", "Kishtwar", "Kulgam", "Kupwara", "Poonch", "Pulwama", "Rajouri", "Ramban", "Reasi", "Samba", "Shopian", "Srinagar", "Udhampur"],
    "Maharashtra": ["Mumbai City", "Mumbai Suburban", "Thane", "Pune", "Nagpur", "Nashik"],
    "Delhi": ["Central Delhi", "East Delhi", "New Delhi", "North Delhi", "South Delhi", "West Delhi"],
    "Karnataka": ["Bangalore Urban", "Bangalore Rural", "Mysore", "Mangalore", "Hubli"],
    "Punjab": ["Amritsar", "Ludhiana", "Jalandhar", "Patiala", "Bathinda"]
};

function initStates() {
    const stateSelects = ['state', 'perm_state'];
    stateSelects.forEach(selectId => {
        const sel = document.getElementById(selectId);
        if (!sel) return;
        sel.innerHTML = '<option value="">Select State</option>';
        for (const st in statesAndDistricts) {
            const opt = document.createElement('option');
            opt.value = st;
            opt.innerText = st;
            if (st === "Jammu and Kashmir") opt.selected = true;
            sel.appendChild(opt);
        }
    });
    populateDistricts('state', 'district');
    populateDistricts('perm_state', 'perm_district');
}

function populateDistricts(stateId, districtId) {
    const stVal = document.getElementById(stateId).value;
    const distSel = document.getElementById(districtId);
    distSel.innerHTML = '<option value="">Select District</option>';
    if (statesAndDistricts[stVal]) {
        statesAndDistricts[stVal].forEach(d => {
            const opt = document.createElement('option');
            opt.value = d;
            opt.innerText = d;
            distSel.appendChild(opt);
        });
    }
}
</script>
@endsection
