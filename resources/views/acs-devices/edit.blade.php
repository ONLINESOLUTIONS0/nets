@extends('layouts.app')

@section('head')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    /* Dark mode styling for Select2 */
    .select2-container--default .select2-selection--single {
        background-color: var(--card-bg) !important;
        border: 1px solid var(--border-color) !important;
        border-radius: 8px !important;
        height: 44px !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        color: var(--text-primary) !important;
        line-height: 44px !important;
        padding-left: 16px !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 42px !important;
        right: 10px !important;
    }
    .select2-dropdown {
        background-color: var(--card-bg) !important;
        border: 1px solid var(--border-color) !important;
        color: var(--text-primary) !important;
    }
    .select2-container--default .select2-results__option--selected {
        background-color: #334155 !important;
    }
    .select2-container--default .select2-results__option--highlighted.select2-results__option--selectable {
        background-color: #6366f1 !important;
    }
    .select2-search--dropdown .select2-search__field {
        background-color: var(--card-bg) !important;
        border: 1px solid var(--border-color) !important;
        color: var(--text-primary) !important;
        border-radius: 4px;
    }
</style>
@endsection

@section('content')
<div class="header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
    <div>
        <h1 style="font-size: 28px; font-weight: 700; color: var(--text-primary); margin: 0;">Edit ACS Device</h1>
        <p style="color: var(--text-muted); margin-top: 5px; font-size: 14px;">Update TR-069 CPE Device information: {{ $acs_device->serial_number }}</p>
    </div>
    <div>
        <a href="{{ route('acs-devices.index') }}" class="btn btn-secondary" style="background: rgba(148, 163, 184, 0.1); color: var(--text-secondary); padding: 10px 20px; border-radius: 8px; text-decoration: none; font-weight: 600; transition: all 0.2s;">
            <i class="fas fa-arrow-left"></i> Back to List
        </a>
    </div>
</div>

<div class="glass-card" style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 10px; overflow: hidden; padding: 30px; box-shadow: var(--shadow-sm); max-width: 800px;">
    
    @if ($errors->any())
        <div style="background: rgba(239, 68, 68, 0.1); border-left: 4px solid #ef4444; padding: 16px; border-radius: 8px; color: var(--accent-red); margin-bottom: 24px;">
            <ul style="margin: 0; padding-left: 20px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('acs-devices.update', $acs_device->id) }}" method="POST">
        @csrf
        @method('PUT')
        
        <h4 style="color: #818cf8; font-size: 14px; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 16px; border-bottom: 1px solid var(--border-color); padding-bottom: 8px;">Device Identity</h4>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 24px;">
            <div>
                <label style="display: block; margin-bottom: 8px; color: var(--text-muted); font-size: 14px; font-weight: 500;">Serial Number *</label>
                <input type="text" name="serial_number" value="{{ old('serial_number', $acs_device->serial_number) }}" required style="width: 100%; padding: 12px 16px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary); outline: none; transition: border 0.3s;" onfocus="this.style.border='1px solid #6366f1'" onblur="this.style.border='1px solid var(--border-color)'">
            </div>
            <div>
                <label style="display: block; margin-bottom: 8px; color: var(--text-muted); font-size: 14px; font-weight: 500;">MAC Address</label>
                <input type="text" name="mac_address" value="{{ old('mac_address', $acs_device->mac_address) }}" style="width: 100%; padding: 12px 16px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary); outline: none; transition: border 0.3s;" onfocus="this.style.border='1px solid #6366f1'" onblur="this.style.border='1px solid var(--border-color)'">
            </div>
        </div>

        <h4 style="color: #818cf8; font-size: 14px; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 16px; border-bottom: 1px solid var(--border-color); padding-bottom: 8px;">Hardware & Software</h4>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 24px;">
            <div>
                <label style="display: block; margin-bottom: 8px; color: var(--text-muted); font-size: 14px; font-weight: 500;">Manufacturer</label>
                <input type="text" name="manufacturer" value="{{ old('manufacturer', $acs_device->manufacturer) }}" style="width: 100%; padding: 12px 16px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary); outline: none; transition: border 0.3s;" onfocus="this.style.border='1px solid #6366f1'" onblur="this.style.border='1px solid var(--border-color)'">
            </div>
            <div>
                <label style="display: block; margin-bottom: 8px; color: var(--text-muted); font-size: 14px; font-weight: 500;">Model Name</label>
                <input type="text" name="model_name" value="{{ old('model_name', $acs_device->model_name) }}" style="width: 100%; padding: 12px 16px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary); outline: none; transition: border 0.3s;" onfocus="this.style.border='1px solid #6366f1'" onblur="this.style.border='1px solid var(--border-color)'">
            </div>
            <div>
                <label style="display: block; margin-bottom: 8px; color: var(--text-muted); font-size: 14px; font-weight: 500;">Software Version</label>
                <input type="text" name="software_version" value="{{ old('software_version', $acs_device->software_version) }}" style="width: 100%; padding: 12px 16px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary); outline: none; transition: border 0.3s;" onfocus="this.style.border='1px solid #6366f1'" onblur="this.style.border='1px solid var(--border-color)'">
            </div>
            <div>
                <label style="display: block; margin-bottom: 8px; color: var(--text-muted); font-size: 14px; font-weight: 500;">IP Address</label>
                <input type="text" name="ip_address" value="{{ old('ip_address', $acs_device->ip_address) }}" style="width: 100%; padding: 12px 16px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary); outline: none; transition: border 0.3s;" onfocus="this.style.border='1px solid #6366f1'" onblur="this.style.border='1px solid var(--border-color)'">
            </div>
            <div>
                <label style="display: block; margin-bottom: 8px; color: var(--text-muted); font-size: 14px; font-weight: 500;">Status</label>
                <select name="status" style="width: 100%; padding: 12px 16px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary); outline: none; transition: border 0.3s;" onfocus="this.style.border='1px solid #6366f1'" onblur="this.style.border='1px solid var(--border-color)'">
                    <option value="online" {{ old('status', $acs_device->status) === 'online' ? 'selected' : '' }}>Online</option>
                    <option value="offline" {{ old('status', $acs_device->status) === 'offline' ? 'selected' : '' }}>Offline</option>
                    <option value="rebooting" {{ old('status', $acs_device->status) === 'rebooting' ? 'selected' : '' }}>Rebooting</option>
                </select>
            </div>
        </div>

        <h4 style="color: #818cf8; font-size: 14px; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 16px; border-bottom: 1px solid var(--border-color); padding-bottom: 8px;">Customer Assignment</h4>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 30px; align-items: end;">
            <div>
                <label style="display: block; margin-bottom: 8px; color: var(--text-muted); font-size: 14px; font-weight: 500;">Attach Customer (Subscriber)</label>
                <select name="subscriber_id" style="width: 100%; padding: 12px 16px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary); outline: none; transition: border 0.3s;" onfocus="this.style.border='1px solid #6366f1'" onblur="this.style.border='1px solid var(--border-color)'">
                    <option value="">-- None --</option>
                    @foreach($subscribers as $subscriber)
                        <option value="{{ $subscriber->id }}" {{ old('subscriber_id', $acs_device->subscriber_id) == $subscriber->id ? 'selected' : '' }}>
                            {{ $subscriber->full_name }} ({{ $subscriber->username }})
                        </option>
                    @endforeach
                </select>
            </div>
            
            @if($acs_device->subscriber_id)
            <div>
                <a href="{{ route('subscribers.view', $acs_device->subscriber_id) }}" target="_blank" class="btn" style="display: inline-block; padding: 12px 20px; background: rgba(56, 189, 248, 0.1); border: 1px solid rgba(56, 189, 248, 0.2); color: var(--accent-blue); border-radius: 8px; cursor: pointer; font-weight: 500; text-decoration: none;">
                    <i class="fas fa-user-circle"></i> Check Details of this Customer
                </a>
            </div>
            @endif
        </div>

        <div style="margin-top: 30px; display: flex; justify-content: flex-end;">
            <button type="submit" class="btn btn-primary" style="background: linear-gradient(135deg, #6366f1, #4f46e5); color: white; padding: 12px 24px; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 15px; box-shadow: 0 4px 15px rgba(99, 102, 241, 0.3); transition: all 0.2s;">
                <i class="fas fa-save"></i> Save Device Profile
            </button>
        </div>
    </form>
</div>
@endsection

@section('scripts')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function() {
        $('select[name="subscriber_id"]').select2({
            placeholder: "-- None --",
            allowClear: true,
            width: '100%'
        });
    });
</script>
@endsection
