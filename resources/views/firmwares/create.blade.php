@extends('layouts.app')

@section('title', 'Upload Firmware')

@section('content')
<div class="header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
    <div>
        <h1 style="font-size: 28px; font-weight: 700; color: var(--text-primary); margin: 0;">Upload Firmware</h1>
        <p style="color: var(--text-muted); margin: 5px 0 0 0; font-size: 14px;">Add a new firmware binary for OTA deployment</p>
    </div>
    <div>
        <a href="{{ route('firmwares.index') }}" class="btn btn-secondary" style="background: rgba(148, 163, 184, 0.1); color: var(--text-secondary); padding: 10px 20px; border-radius: 8px; text-decoration: none; font-weight: 600; transition: all 0.2s;">
            <i class="fas fa-arrow-left"></i> Cancel
        </a>
    </div>
</div>

<div class="glass-card" style="max-width: 600px; margin: 0 auto; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 12px; padding: 30px;">
    
    @if ($errors->any())
        <div style="background: rgba(239, 68, 68, 0.1); border-left: 4px solid #ef4444; padding: 16px; border-radius: 8px; color: #ef4444; margin-bottom: 20px;">
            <ul style="margin: 0; padding-left: 20px; font-size: 14px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('firmwares.store') }}" method="POST" enctype="multipart/form-data" style="display: flex; flex-direction: column; gap: 20px;">
        @csrf
        
        <div style="display: flex; flex-direction: column; gap: 8px;">
            <label style="color: var(--text-secondary); font-weight: 600; font-size: 14px;">Vendor</label>
            <input type="text" name="vendor" placeholder="e.g. Huawei, ZTE, Nokia" required style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 8px; padding: 12px 16px; color: var(--text-primary); font-family: 'Inter', sans-serif;">
        </div>

        <div style="display: flex; flex-direction: column; gap: 8px;">
            <label style="color: var(--text-secondary); font-weight: 600; font-size: 14px;">Model</label>
            <input type="text" name="model" placeholder="e.g. HG8145V5" required style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 8px; padding: 12px 16px; color: var(--text-primary); font-family: 'Inter', sans-serif;">
        </div>

        <div style="display: flex; flex-direction: column; gap: 8px;">
            <label style="color: var(--text-secondary); font-weight: 600; font-size: 14px;">Firmware Version</label>
            <input type="text" name="version" placeholder="e.g. V5R019C00S105" required style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 8px; padding: 12px 16px; color: var(--text-primary); font-family: 'Inter', sans-serif;">
        </div>

        <div style="display: flex; flex-direction: column; gap: 8px;">
            <label style="color: var(--text-secondary); font-weight: 600; font-size: 14px;">Firmware Binary File</label>
            <div style="position: relative; border: 2px dashed var(--border-color); border-radius: 8px; padding: 30px; text-align: center; background: var(--card-bg);">
                <input type="file" name="firmware_file" required style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; opacity: 0; cursor: pointer;">
                <i class="fas fa-cloud-upload-alt" style="font-size: 32px; color: var(--accent-blue); margin-bottom: 10px;"></i>
                <div style="color: var(--text-muted); font-size: 14px;">Drag & drop your firmware file here, or click to browse</div>
                <div style="color: #64748b; font-size: 12px; margin-top: 5px;">Accepted formats: .bin, .img, .tar</div>
            </div>
        </div>

        <div style="margin-top: 10px;">
            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 14px; background: linear-gradient(135deg, #38bdf8 0%, #2563eb 100%); color: white; border: none; border-radius: 8px; font-weight: 600; font-size: 15px; cursor: pointer; display: flex; justify-content: center; align-items: center; gap: 10px; box-shadow: 0 4px 15px rgba(56, 189, 248, 0.4);">
                <i class="fas fa-upload"></i> Upload & Save
            </button>
        </div>
    </form>
</div>
@endsection
