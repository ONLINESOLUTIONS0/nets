@extends('layouts.app')

@section('title', 'Company Profile - NetMon Pro')

@section('content')
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
    <div>
        <h1 style="margin: 0; font-size: 1.8rem; font-weight: 700; color: var(--text-primary);">Company Profile</h1>
        <p style="margin: 5px 0 0 0; color: var(--text-secondary);">Manage your company details, branding, and contact information.</p>
    </div>
</div>

@if(session('success'))
<script>
    document.addEventListener("DOMContentLoaded", function() {
        toast(@json(session('success')));
    });
</script>
@endif

<div class="glass-card">
    <form action="{{ route('settings.company-profile.update') }}" method="POST" enctype="multipart/form-data">
        @csrf
        
        <div style="display: flex; gap: 30px; flex-wrap: wrap;">
            <!-- Logo Section -->
            <div style="flex: 1; min-width: 250px; text-align: center; display: flex; flex-direction: column; align-items: center; padding: 20px; border: 1px dashed var(--border-color); border-radius: 12px; background: var(--surface-subtle);">
                <label style="display: block; color: var(--text-secondary); margin-bottom: 15px; font-weight: 600;">Company Logo</label>
                
                <div style="width: 150px; height: 150px; border-radius: 50%; background: var(--card-bg); display: flex; align-items: center; justify-content: center; margin-bottom: 20px; overflow: hidden; border: 2px solid var(--accent-blue);">
                    @if(isset($settings['company_logo']) && $settings['company_logo'])
                        <img src="{{ asset($settings['company_logo']) }}" alt="Company Logo" style="width: 100%; height: 100%; object-fit: cover;">
                    @else
                        <i class="fas fa-building" style="font-size: 4rem; color: var(--text-secondary);"></i>
                    @endif
                </div>
                
                <label class="btn" style="background: rgba(56, 189, 248, 0.1); color: var(--accent-blue); border: 1px solid var(--accent-blue); display: inline-block; cursor: pointer;">
                    <i class="fas fa-upload"></i> Upload New Logo
                    <input type="file" name="logo" accept="image/*" style="display: none;" onchange="toast('Logo selected for upload. Save changes to apply.');">
                </label>
                
                <div style="width: 100%; border-top: 1px solid var(--border-color); margin: 20px 0;"></div>
                
                <label style="display: block; color: var(--text-secondary); margin-bottom: 10px; font-weight: 600; font-size: 0.9rem;">Login Background</label>
                @if(isset($settings['login_background']) && $settings['login_background'])
                    <div style="width: 100%; height: 80px; border-radius: 8px; background: url('{{ asset($settings['login_background']) }}') center/cover; margin-bottom: 10px; border: 1px solid var(--border-color);"></div>
                @endif
                <label class="btn" style="background: var(--surface-subtle); color: var(--text-primary); border: 1px solid var(--border-color); display: inline-block; cursor: pointer; font-size: 0.85rem; padding: 6px 12px; margin-bottom: 20px;">
                    <i class="fas fa-image"></i> Set Login Image
                    <input type="file" name="login_background" accept="image/*" style="display: none;" onchange="toast('Login background selected.');">
                </label>

                <label style="display: block; color: var(--text-secondary); margin-bottom: 10px; font-weight: 600; font-size: 0.9rem;">Logout Background</label>
                @if(isset($settings['logout_background']) && $settings['logout_background'])
                    <div style="width: 100%; height: 80px; border-radius: 8px; background: url('{{ asset($settings['logout_background']) }}') center/cover; margin-bottom: 10px; border: 1px solid var(--border-color);"></div>
                @endif
                <label class="btn" style="background: var(--surface-subtle); color: var(--text-primary); border: 1px solid var(--border-color); display: inline-block; cursor: pointer; font-size: 0.85rem; padding: 6px 12px;">
                    <i class="fas fa-image"></i> Set Logout Image
                    <input type="file" name="logout_background" accept="image/*" style="display: none;" onchange="toast('Logout background selected.');">
                </label>
            </div>

            <!-- Details Section -->
            <div style="flex: 2; min-width: 300px;">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div>
                        <label style="display: block; margin-bottom: 8px; color: var(--text-secondary);">Company Name</label>
                        <input type="text" name="company_name" value="{{ $settings['company_name'] ?? '' }}" class="form-control" style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid var(--border-color); background: var(--input-bg, var(--card-bg)); color: var(--text-primary);" placeholder="e.g. ABS Net">
                    </div>
                    <div>
                        <label style="display: block; margin-bottom: 8px; color: var(--text-secondary);">Tax / GST Number</label>
                        <input type="text" name="tax_id" value="{{ $settings['tax_id'] ?? '' }}" class="form-control" style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid var(--border-color); background: var(--input-bg, var(--card-bg)); color: var(--text-primary);" placeholder="e.g. GSTIN12345678">
                    </div>
                    <div>
                        <label style="display: block; margin-bottom: 8px; color: var(--text-secondary);">Contact Phone</label>
                        <input type="text" name="phone" value="{{ $settings['phone'] ?? '' }}" class="form-control" style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid var(--border-color); background: var(--input-bg, var(--card-bg)); color: var(--text-primary);" placeholder="e.g. +91 9876543210">
                    </div>
                    <div>
                        <label style="display: block; margin-bottom: 8px; color: var(--text-secondary);">Support Email</label>
                        <input type="email" name="email" value="{{ $settings['email'] ?? '' }}" class="form-control" style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid var(--border-color); background: var(--input-bg, var(--card-bg)); color: var(--text-primary);" placeholder="e.g. support@absnet.com">
                    </div>
                    <div style="grid-column: span 2;">
                        <label style="display: block; margin-bottom: 8px; color: var(--text-secondary);">Website URL</label>
                        <input type="url" name="website" value="{{ $settings['website'] ?? '' }}" class="form-control" style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid var(--border-color); background: var(--input-bg, var(--card-bg)); color: var(--text-primary);" placeholder="e.g. https://absnet.com">
                    </div>
                    <div style="grid-column: span 2;">
                        <label style="display: block; margin-bottom: 8px; color: var(--text-secondary);">Company Address</label>
                        <textarea name="address" rows="3" class="form-control" style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid var(--border-color); background: var(--input-bg, var(--card-bg)); color: var(--text-primary); resize: vertical;" placeholder="123 Internet Street...
City, State, Zip Code">{{ $settings['address'] ?? '' }}</textarea>
                    </div>
                </div>

                <div style="margin-top: 25px; text-align: right;">
                    <button type="submit" class="btn btn-primary" style="padding: 12px 25px; font-size: 1rem;"><i class="fas fa-save"></i> Save Profile Details</button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection
