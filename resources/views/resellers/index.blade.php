@extends('layouts.app')
@section('title', 'Manage Resellers')

@section('content')
<div class="header" style="margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center;">
    <div>
        <h1 style="margin:0; font-size: 1.8rem;"><i class="fas fa-user-tie" style="color: var(--accent-blue);"></i> Reseller Management</h1>
        <p style="color: var(--text-muted); margin-top: 5px;">Add, update, and manage reseller accounts</p>
    </div>
    <div>
        <button class="btn btn-primary" style="background: var(--accent-blue);" onclick="event.stopPropagation(); openAddResellerModal()">
            <i class="fas fa-plus"></i> Add Reseller
        </button>
    </div>
</div>

@if(session('success'))
<div class="alert" style="background: rgba(16, 185, 129, 0.2); border-left: 4px solid #10b981; padding: 15px; margin-bottom: 20px; color: #10b981;">
    <i class="fas fa-check-circle"></i> {{ session('success') }}
</div>
@endif

@if($errors->any())
<div class="alert" style="background: rgba(239, 68, 68, 0.2); border-left: 4px solid #ef4444; padding: 15px; margin-bottom: 20px; color: #ef4444;">
    <ul style="margin: 0; padding-left: 20px;">
        @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif

<div class="glass-card">
    <div style="overflow-x: auto;">
        <table class="table" style="width: 100%; text-align: left; border-collapse: collapse;">
            <thead>
                <tr style="border-bottom: 1px solid var(--border-color);">
                    <th style="padding: 15px;">ID</th>
                    <th style="padding: 15px;">Company Name</th>
                    <th style="padding: 15px;">Username</th>
                    <th style="padding: 15px;">Phone</th>
                    <th style="padding: 15px;">Balance</th>
                    <th style="padding: 15px;">Commission</th>
                    <th style="padding: 15px;">Agreement</th>
                    <th style="padding: 15px;">Status</th>
                    <th style="padding: 15px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($resellers as $reseller)
                <tr style="border-bottom: 1px solid var(--border-color);">
                    <td style="padding: 15px;">#{{ $reseller->id }}</td>
                    <td style="padding: 15px; font-weight: bold;">{{ $reseller->company_name }}</td>
                    <td style="padding: 15px;">{{ $reseller->user ? $reseller->user->username : 'N/A' }}</td>
                    <td style="padding: 15px;">{{ $reseller->phone ?? 'N/A' }}</td>
                    <td style="padding: 15px; font-weight: bold; color: #10b981;">Rs {{ number_format($reseller->user ? $reseller->user->wallet_balance : 0, 2) }}</td>
                    <td style="padding: 15px; font-weight: bold; color: var(--accent-blue);">{{ $reseller->commission_percent }}%</td>
                    <td style="padding: 15px;">
                        @if($reseller->agreement_file)
                            <a href="{{ Storage::url($reseller->agreement_file) }}" target="_blank" style="color: #3b82f6; text-decoration: none; font-size: 0.9rem;">
                                <i class="fas fa-file-alt"></i> View
                            </a>
                        @else
                            <span style="color: var(--text-muted); font-size: 0.9rem;">N/A</span>
                        @endif
                    </td>
                    <td style="padding: 15px;">
                        <span style="padding: 4px 8px; border-radius: 4px; font-size: 0.85rem; {{ $reseller->status == 'Active' ? 'background: rgba(16,185,129,0.2); color: #10b981;' : 'background: rgba(239,68,68,0.2); color: #ef4444;' }}">
                            {{ $reseller->status }}
                        </span>
                    </td>
                    <td style="padding: 15px; display: flex; gap: 10px;">
                        <a href="{{ route('resellers.show', $reseller->id) }}" class="btn btn-primary" style="background: rgba(16,185,129,0.2); color: #10b981; padding: 6px 12px; font-size: 0.9rem; text-decoration: none;">
                            <i class="fas fa-eye"></i> View
                        </a>
                        <button class="btn btn-primary" style="background: rgba(59,130,246,0.2); color: #3b82f6; padding: 6px 12px; font-size: 0.9rem;" onclick="event.stopPropagation(); openEditResellerModal({{ $reseller->id }}, '{{ $reseller->company_name }}', '{{ $reseller->user ? $reseller->user->username : '' }}', '{{ $reseller->phone }}', '{{ $reseller->status }}', '{{ $reseller->commission_percent }}')">
                            <i class="fas fa-edit"></i> Edit
                        </button>
                        <form action="{{ route('resellers.destroy', $reseller->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this reseller? This will also delete their login account.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-primary" style="background: rgba(239,68,68,0.2); color: #ef4444; padding: 6px 12px; font-size: 0.9rem;">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </form>
                    </td>
                </tr>
                @endforeach
                @if($resellers->isEmpty())
                <tr>
                    <td colspan="6" style="padding: 30px; text-align: center; color: var(--text-muted);">
                        No resellers found. Click "Add Reseller" to create one.
                    </td>
                </tr>
                @endif
            </tbody>
        </table>
    </div>
</div>

<!-- Reseller Modal -->
<div id="resellerModal" class="modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center;">
    <div class="glass-card modal-content" style="width: 100%; max-width: 500px; padding: 30px; border-radius: 12px; background: var(--bg-dark);">
        <h2 id="modalTitle" style="margin-top: 0; margin-bottom: 20px; color: var(--text-primary);">Add Reseller</h2>
        <form id="resellerForm" action="{{ route('resellers.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <input type="hidden" id="methodField" name="_method" value="POST">
            
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; color: var(--text-secondary);">Company Name</label>
                <input type="text" name="company_name" id="company_name" required style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid var(--border-color); background: var(--input-bg, var(--card-bg)); color: var(--text-primary);">
            </div>
            
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; color: var(--text-secondary);">Phone Number</label>
                <input type="text" name="phone" id="phone" style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid var(--border-color); background: var(--input-bg, var(--card-bg)); color: var(--text-primary);">
            </div>

            <hr style="border-color: var(--border-color); margin: 20px 0;">

            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; color: var(--text-secondary);">Login Username</label>
                <input type="text" name="username" id="username" required style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid var(--border-color); background: var(--input-bg, var(--card-bg)); color: var(--text-primary);">
            </div>

            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; color: var(--text-secondary);">Login Password <span id="pwdHint" style="font-size: 0.8rem; color: var(--text-muted);">(Leave blank to keep current password)</span></label>
                <input type="text" name="password" id="password" required style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid var(--border-color); background: var(--input-bg, var(--card-bg)); color: var(--text-primary);">
            </div>

            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; color: var(--text-secondary);">Commission (%)</label>
                <input type="number" step="0.01" name="commission_percent" id="commission_percent" value="0" required style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid var(--border-color); background: var(--input-bg, var(--card-bg)); color: var(--text-primary);">
            </div>

            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; color: var(--text-secondary);">Agreement File <span style="font-size: 0.8rem; color: var(--text-muted);">(PDF/Images, Max 5MB)</span></label>
                <input type="file" name="agreement_file" id="agreement_file" accept=".pdf,.jpg,.jpeg,.png" style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid var(--border-color); background: var(--input-bg, var(--card-bg)); color: var(--text-primary);">
            </div>

            <div style="margin-bottom: 25px;">
                <label style="display: block; margin-bottom: 5px; color: var(--text-secondary);">Status</label>
                <select name="status" id="status" required style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid var(--border-color); background: var(--input-bg, var(--card-bg)); color: var(--text-primary);">
                    <option value="Active">Active</option>
                    <option value="Inactive">Inactive</option>
                </select>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" onclick="closeModal()" class="btn btn-primary" style="background: var(--surface-subtle);">Cancel</button>
                <button type="submit" class="btn btn-primary" style="background: var(--accent-blue);">Save Reseller</button>
            </div>
        </form>
    </div>
</div>

<script>
function openAddResellerModal() {
    try {
        console.log("Opening Add Reseller Modal");
        document.getElementById('modalTitle').innerText = 'Add Reseller';
        document.getElementById('resellerForm').action = "{{ route('resellers.store') }}";
        document.getElementById('methodField').value = 'POST';
        document.getElementById('pwdHint').style.display = 'none';
        document.getElementById('password').required = true;
        
        document.getElementById('company_name').value = '';
        document.getElementById('phone').value = '';
        document.getElementById('username').value = '';
        document.getElementById('password').value = '';
        document.getElementById('status').value = 'Active';
        document.getElementById('commission_percent').value = '0';
        document.getElementById('agreement_file').value = '';
        
        showModal('resellerModal');
        console.log("Modal opened successfully");
    } catch (e) {
        alert("Error opening modal: " + e.message);
        console.error(e);
    }
}

function openEditResellerModal(id, company, username, phone, status, commission) {
    try {
        document.getElementById('modalTitle').innerText = 'Edit Reseller';
        document.getElementById('resellerForm').action = "/resellers/" + id;
        document.getElementById('methodField').value = 'PUT';
        document.getElementById('pwdHint').style.display = 'inline';
        document.getElementById('password').required = false;
        
        document.getElementById('company_name').value = company;
        document.getElementById('phone').value = phone;
        document.getElementById('username').value = username;
        document.getElementById('password').value = '';
        document.getElementById('status').value = status;
        document.getElementById('commission_percent').value = commission || 0;
        
        showModal('resellerModal');
    } catch (e) {
        alert("Error opening modal: " + e.message);
        console.error(e);
    }
}

function closeModal() {
    hideModal('resellerModal');
}
</script>
@endsection
