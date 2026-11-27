@extends('layouts.app')
@section('content')
<div class="header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
    <div>
        <h1 style="font-size: 28px; font-weight: 700; color: var(--text-color, #f8fafc); margin: 0;">Add ACS Device</h1>
        <p style="color: var(--text-muted, #94a3b8); margin-top: 5px; font-size: 14px;">Manually provision a new TR-069 CPE Device</p>
    </div>
    <div>
        <a href="{{ route('acs-devices.index') }}" class="btn btn-secondary" style="background: rgba(148, 163, 184, 0.1); color: #cbd5e1; padding: 10px 20px; border-radius: 8px; text-decoration: none; font-weight: 600; transition: all 0.2s;">
            <i class="fas fa-arrow-left"></i> Back to List
        </a>
    </div>
</div>

<div class="glass-card" style="background: rgba(30, 41, 59, 0.7); backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.05); border-radius: 16px; overflow: hidden; padding: 30px; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2); max-width: 800px;">
    
    @if ($errors->any())
        <div style="background: rgba(239, 68, 68, 0.1); border-left: 4px solid #ef4444; padding: 16px; border-radius: 8px; color: #f87171; margin-bottom: 24px;">
            <ul style="margin: 0; padding-left: 20px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('acs-devices.store') }}" method="POST">
        @csrf
        
        <h4 style="color: #818cf8; font-size: 14px; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 16px; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 8px;">Device Identity</h4>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 24px;">
            <div>
                <label style="display: block; margin-bottom: 8px; color: #94a3b8; font-size: 14px; font-weight: 500;">Serial Number *</label>
                <input type="text" name="serial_number" value="{{ old('serial_number') }}" required style="width: 100%; padding: 12px 16px; background: rgba(15, 23, 42, 0.5); border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; color: white; outline: none; transition: border 0.3s;" onfocus="this.style.border='1px solid #6366f1'" onblur="this.style.border='1px solid rgba(255,255,255,0.1)'">
            </div>
            <div>
                <label style="display: block; margin-bottom: 8px; color: #94a3b8; font-size: 14px; font-weight: 500;">MAC Address</label>
                <input type="text" name="mac_address" value="{{ old('mac_address') }}" placeholder="e.g. 00:1A:2B:3C:4D:5E" style="width: 100%; padding: 12px 16px; background: rgba(15, 23, 42, 0.5); border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; color: white; outline: none; transition: border 0.3s;" onfocus="this.style.border='1px solid #6366f1'" onblur="this.style.border='1px solid rgba(255,255,255,0.1)'">
            </div>
        </div>

        <h4 style="color: #818cf8; font-size: 14px; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 16px; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 8px;">Hardware & Software</h4>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 24px;">
            <div>
                <label style="display: block; margin-bottom: 8px; color: #94a3b8; font-size: 14px; font-weight: 500;">Manufacturer</label>
                <input type="text" name="manufacturer" value="{{ old('manufacturer') }}" style="width: 100%; padding: 12px 16px; background: rgba(15, 23, 42, 0.5); border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; color: white; outline: none; transition: border 0.3s;" onfocus="this.style.border='1px solid #6366f1'" onblur="this.style.border='1px solid rgba(255,255,255,0.1)'">
            </div>
            <div>
                <label style="display: block; margin-bottom: 8px; color: #94a3b8; font-size: 14px; font-weight: 500;">Model Name</label>
                <input type="text" name="model_name" value="{{ old('model_name') }}" style="width: 100%; padding: 12px 16px; background: rgba(15, 23, 42, 0.5); border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; color: white; outline: none; transition: border 0.3s;" onfocus="this.style.border='1px solid #6366f1'" onblur="this.style.border='1px solid rgba(255,255,255,0.1)'">
            </div>
            <div>
                <label style="display: block; margin-bottom: 8px; color: #94a3b8; font-size: 14px; font-weight: 500;">Software Version</label>
                <input type="text" name="software_version" value="{{ old('software_version') }}" style="width: 100%; padding: 12px 16px; background: rgba(15, 23, 42, 0.5); border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; color: white; outline: none; transition: border 0.3s;" onfocus="this.style.border='1px solid #6366f1'" onblur="this.style.border='1px solid rgba(255,255,255,0.1)'">
            </div>
            <div>
                <label style="display: block; margin-bottom: 8px; color: #94a3b8; font-size: 14px; font-weight: 500;">IP Address (Optional)</label>
                <input type="text" name="ip_address" value="{{ old('ip_address') }}" style="width: 100%; padding: 12px 16px; background: rgba(15, 23, 42, 0.5); border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; color: white; outline: none; transition: border 0.3s;" onfocus="this.style.border='1px solid #6366f1'" onblur="this.style.border='1px solid rgba(255,255,255,0.1)'">
            </div>
        </div>

        <div style="margin-top: 30px; display: flex; justify-content: flex-end;">
            <button type="submit" class="btn btn-primary" style="background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%); color: white; padding: 12px 24px; border-radius: 8px; border: none; font-weight: 600; cursor: pointer; box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3); transition: all 0.3s ease;">
                <i class="fas fa-save" style="margin-right: 8px;"></i> Save Device
            </button>
        </div>
    </form>
</div>
@endsection
