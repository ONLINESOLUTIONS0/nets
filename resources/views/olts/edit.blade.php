@extends('layouts.app')

@section('title', 'Edit OLT')

@section('content')
<div class="header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
    <div>
        <h1 style="font-size: 28px; font-weight: 700; color: #f8fafc; margin: 0;">Edit OLT Configurations</h1>
        <p style="color: #94a3b8; margin: 5px 0 0 0; font-size: 14px;">Modify connection settings for OLT: {{ $olt->name }}</p>
    </div>
    <div>
        <a href="{{ route('olts.index') }}" class="btn btn-secondary" style="background: rgba(148, 163, 184, 0.1); color: #cbd5e1; padding: 10px 20px; border-radius: 8px; text-decoration: none; font-weight: 600; transition: all 0.2s;">
            <i class="fas fa-arrow-left"></i> Cancel
        </a>
    </div>
</div>

<div class="glass-card" style="max-width: 600px; margin: 0 auto; background: rgba(30, 41, 59, 0.7); border: 1px solid rgba(255, 255, 255, 0.05); border-radius: 12px; padding: 30px;">
    
    @if ($errors->any())
        <div style="background: rgba(239, 68, 68, 0.1); border-left: 4px solid #ef4444; padding: 16px; border-radius: 8px; color: #ef4444; margin-bottom: 20px;">
            <ul style="margin: 0; padding-left: 20px; font-size: 14px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('olts.update', $olt->id) }}" method="POST" style="display: flex; flex-direction: column; gap: 20px;">
        @csrf
        @method('PUT')
        
        <div style="display: flex; flex-direction: column; gap: 8px;">
            <label style="color: #cbd5e1; font-weight: 600; font-size: 14px;">OLT Name / Location Alias</label>
            <input type="text" name="name" value="{{ $olt->name }}" required style="background: rgba(15, 23, 42, 0.5); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 8px; padding: 12px 16px; color: #f8fafc; font-family: 'Inter', sans-serif;">
        </div>

        <div style="display: flex; flex-direction: column; gap: 8px;">
            <label style="color: #cbd5e1; font-weight: 600; font-size: 14px;">IP Address</label>
            <input type="text" name="ip_address" value="{{ $olt->ip_address }}" required style="background: rgba(15, 23, 42, 0.5); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 8px; padding: 12px 16px; color: #f8fafc; font-family: monospace;">
        </div>

        <div style="display: flex; flex-direction: column; gap: 8px;">
            <label style="color: #cbd5e1; font-weight: 600; font-size: 14px;">Vendor</label>
            <select name="vendor" required style="background: rgba(15, 23, 42, 0.5); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 8px; padding: 12px 16px; color: #f8fafc; font-family: 'Inter', sans-serif;">
                <option value="Huawei" {{ $olt->vendor == 'Huawei' ? 'selected' : '' }}>Huawei</option>
                <option value="ZTE" {{ $olt->vendor == 'ZTE' ? 'selected' : '' }}>ZTE</option>
                <option value="Nokia" {{ $olt->vendor == 'Nokia' ? 'selected' : '' }}>Nokia</option>
                <option value="Fiberhome" {{ $olt->vendor == 'Fiberhome' ? 'selected' : '' }}>Fiberhome</option>
                <option value="BDCOM" {{ $olt->vendor == 'BDCOM' ? 'selected' : '' }}>BDCOM</option>
                <option value="Generic" {{ $olt->vendor == 'Generic' ? 'selected' : '' }}>Generic</option>
            </select>
        </div>

        <div style="display: flex; flex-direction: column; gap: 8px;">
            <label style="color: #cbd5e1; font-weight: 600; font-size: 14px;">Hardware Model</label>
            <input type="text" name="hardware_model" value="{{ $olt->hardware_model }}" style="background: rgba(15, 23, 42, 0.5); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 8px; padding: 12px 16px; color: #f8fafc; font-family: 'Inter', sans-serif;">
        </div>

        <div style="display: flex; flex-direction: column; gap: 8px;">
            <label style="color: #cbd5e1; font-weight: 600; font-size: 14px;">SNMP Read Community</label>
            <input type="text" name="snmp_read_community" value="{{ $olt->snmp_read_community }}" required style="background: rgba(15, 23, 42, 0.5); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 8px; padding: 12px 16px; color: #f8fafc; font-family: monospace;">
        </div>

        <div style="border-top: 1px solid rgba(255,255,255,0.05); margin: 10px 0; padding-top: 15px;">
            <h4 style="margin: 0 0 10px 0; color: #38bdf8; font-size: 14px; text-transform: uppercase; letter-spacing: 0.05em;">SSH Connection Settings</h4>
        </div>

        <div style="display: flex; gap: 15px;">
            <div style="display: flex; flex-direction: column; gap: 8px; flex: 1;">
                <label style="color: #cbd5e1; font-weight: 600; font-size: 14px;">SSH Username</label>
                <input type="text" name="username" value="{{ $olt->username }}" placeholder="e.g. admin" style="background: rgba(15, 23, 42, 0.5); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 8px; padding: 12px 16px; color: #f8fafc;">
            </div>
            <div style="display: flex; flex-direction: column; gap: 8px; width: 120px;">
                <label style="color: #cbd5e1; font-weight: 600; font-size: 14px;">SSH Port</label>
                <input type="number" name="port" value="{{ $olt->port ?? 22 }}" required style="background: rgba(15, 23, 42, 0.5); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 8px; padding: 12px 16px; color: #f8fafc; font-family: monospace;">
            </div>
        </div>

        <div style="display: flex; flex-direction: column; gap: 8px;">
            <label style="color: #cbd5e1; font-weight: 600; font-size: 14px;">SSH Password (Leave blank to keep current)</label>
            <input type="password" name="password" placeholder="••••••••" style="background: rgba(15, 23, 42, 0.5); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 8px; padding: 12px 16px; color: #f8fafc;">
        </div>

        <div style="margin-top: 10px;">
            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 14px; background: linear-gradient(135deg, #38bdf8 0%, #2563eb 100%); color: white; border: none; border-radius: 8px; font-weight: 600; font-size: 15px; cursor: pointer; display: flex; justify-content: center; align-items: center; gap: 10px; box-shadow: 0 4px 15px rgba(56, 189, 248, 0.4);">
                <i class="fas fa-save"></i> Save Changes
            </button>
        </div>
    </form>
</div>
@endsection
