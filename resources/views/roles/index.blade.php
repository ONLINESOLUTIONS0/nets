@extends('layouts.app')

@section('content')
<div class="header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:10px;">
    <div>
        <h2 style="margin:0; color:var(--text-primary); font-size:1.25rem;"><i class="fas fa-user-shield" style="color:var(--accent-purple); margin-right:6px;"></i>Manage Roles</h2>
        <div style="color:var(--text-secondary); font-size:0.78rem; margin-top:2px;">Define roles and specify system privileges</div>
    </div>
    <button onclick="openRoleModal()" class="btn" style="background:var(--accent-blue); color:#fff; border:none; border-radius:7px; padding:6px 12px; cursor:pointer; font-weight:600; white-space:nowrap;">
        <i class="fas fa-plus"></i> Create New Role
    </button>
</div>

@if(session('success'))
<div style="background:rgba(34,197,94,0.1); border-left:4px solid #22c55e; color:#22c55e; padding:12px 16px; border-radius:8px; margin-bottom:20px;">
    {{ session('success') }}
</div>
@endif

@if(session('error'))
<div style="background:rgba(239,68,68,0.1); border-left:4px solid #ef4444; color:#ef4444; padding:12px 16px; border-radius:8px; margin-bottom:20px;">
    {{ session('error') }}
</div>
@endif

<div style="background:var(--card-bg); border: 1px solid var(--border-color); border-radius:10px; overflow-x:auto;">
    <table style="width:100%; border-collapse:collapse; text-align:left;">
        <thead>
            <tr style="background:var(--surface-subtle); color:var(--text-secondary); font-size:0.85rem; text-transform:uppercase; letter-spacing:0.05em;">
                <th style="padding:16px; border-bottom:1px solid var(--border-color);">Role Name</th>
                <th style="padding:16px; border-bottom:1px solid var(--border-color);">Privileges</th>
                <th style="padding:16px; border-bottom:1px solid var(--border-color); text-align:right;">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($roles as $role)
            <tr style="border-bottom:1px solid var(--border-color); transition:0.2s;" onmouseover="this.style.background='var(--card-bg-hover)'" onmouseout="this.style.background='transparent'">
                <td style="padding:16px;">
                    <div style="font-weight:600; color:var(--text-primary); display:flex; align-items:center;">
                        {{ $role->role_name }}
                        @if(strtolower($role->role_name) === 'admin')
                            <span style="margin-left:8px; background:rgba(239,68,68,0.2); color:#ef4444; padding:2px 8px; border-radius:12px; font-size:0.7rem; text-transform:uppercase;">System</span>
                        @endif
                    </div>
                </td>
                <td style="padding:16px;">
                    @if(strtolower($role->role_name) === 'admin')
                        <span style="color:var(--text-secondary); font-size:0.9rem;"><i class="fas fa-shield-alt" style="color: var(--accent-green); margin-right: 4px;"></i> Full System Access (All Privileges)</span>
                    @else
                        <div style="display:flex; flex-wrap:wrap; gap:4px;">
                            @if(is_array($role->permissions) && count($role->permissions) > 0)
                                @foreach($role->permissions as $perm)
                                    <span style="background:rgba(56,189,248,0.15); color: var(--accent-blue); border: 1px solid rgba(56,189,248,0.25); padding:2px 6px; border-radius:5px; font-size:0.72rem; font-weight:500; white-space:nowrap;">
                                        {{ $flatPrivileges[$perm] ?? $perm }}
                                    </span>
                                @endforeach
                            @else
                                <span style="color:var(--text-muted); font-size:0.85rem; font-style:italic;">No privileges assigned</span>
                            @endif
                        </div>
                    @endif
                </td>
                <td style="padding:16px; text-align:right;">
                    @if(strtolower($role->role_name) !== 'admin')
                        <button onclick="editRole({{ $role->id }}, '{{ htmlspecialchars($role->role_name) }}', {{ json_encode($role->permissions ?? []) }})" style="background:rgba(56,189,248,0.1); color:var(--accent-blue); border:none; padding:6px 12px; border-radius:6px; cursor:pointer; margin-right:8px; transition:0.2s;"><i class="fas fa-edit"></i> Edit</button>
                        <form action="{{ route('roles.destroy', $role->id) }}" method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this role?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" style="background:rgba(239,68,68,0.1); color:#ef4444; border:none; padding:6px 12px; border-radius:6px; cursor:pointer; transition:0.2s;"><i class="fas fa-trash"></i> Delete</button>
                        </form>
                    @endif
                </td>
            </tr>
            @endforeach
            
            @if($roles->isEmpty())
            <tr>
                <td colspan="3" style="padding:32px; text-align:center; color:var(--text-muted);">
                    <i class="fas fa-user-shield" style="font-size:2rem; margin-bottom:12px; opacity:0.5;"></i>
                    <div>No roles found.</div>
                </td>
            </tr>
            @endif
        </tbody>
    </table>
</div>
@endsection

@section('modals')

<!-- Role Modal -->
<div id="roleModal" style="display:none; position:fixed; z-index:100000; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.6); align-items:flex-start; justify-content:center; padding:40px 20px; overflow-y:auto; box-sizing:border-box;">
    <div style="background:var(--bg-color); border:1px solid var(--border-color); border-radius:12px; padding:24px; width:750px; max-width:100%; box-shadow:var(--shadow-lg); margin:0 auto; position:relative;">
        <h3 id="roleModalTitle" style="margin-top:0; color:var(--text-primary); font-size:1.4rem; margin-bottom:20px; border-bottom:1px solid var(--border-color); padding-bottom:10px;">Create New Role</h3>
        
        <form id="roleForm" action="{{ route('roles.store') }}" method="POST">
            @csrf
            <input type="hidden" name="_method" id="roleMethod" value="POST">
            
            <div style="margin-bottom:20px;">
                <label style="display:block; font-size:0.95rem; font-weight:600; color:var(--text-primary); margin-bottom:8px;">Role Name <span style="color:var(--accent-red);">*</span></label>
                <input type="text" name="role_name" id="roleName" required style="width:100%; padding:12px 16px; border-radius:8px; background:var(--card-bg); border:1px solid var(--border-color); color:var(--text-primary); font-size:1rem; outline:none; transition:0.2s;" placeholder="e.g. Support Manager" onfocus="this.style.borderColor='var(--accent-blue)'" onblur="this.style.borderColor='var(--border-color)'">
            </div>

            <div style="margin-bottom:30px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; flex-wrap: wrap; gap: 10px;">
                    <label style="font-size:0.95rem; font-weight:600; color:var(--text-primary); margin: 0;">Assign Privileges & Permissions</label>
                    <div style="display: flex; gap: 8px;">
                        <button type="button" onclick="selectAllPrivileges(true)" class="btn secondary" style="padding: 5px 12px; font-size: 0.8rem; background: rgba(56, 189, 248, 0.15); color: var(--accent-blue); border: 1px solid rgba(56, 189, 248, 0.3);">
                            <i class="fas fa-check-double"></i> Select All Options
                        </button>
                        <button type="button" onclick="selectAllPrivileges(false)" class="btn secondary" style="padding: 5px 12px; font-size: 0.8rem; background: rgba(239, 68, 68, 0.15); color: var(--accent-red); border: 1px solid rgba(239, 68, 68, 0.3);">
                            <i class="fas fa-times"></i> Deselect All
                        </button>
                    </div>
                </div>

                <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(300px, 1fr)); gap:16px; max-height: 55vh; overflow-y: auto; padding-right:10px;">
                    @foreach($availablePrivileges as $category => $privileges)
                        @php
                            $catSafe = 'cat_' . \Illuminate\Support\Str::slug($category, '_');
                        @endphp
                        <div style="grid-column: 1 / -1; margin-top: 14px; margin-bottom: 2px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-color); padding-bottom: 6px;">
                            <h4 style="color:var(--text-primary); font-size:0.95rem; font-weight:700; margin:0;"><i class="fas fa-folder-open" style="color: var(--accent-blue); margin-right: 6px;"></i>{{ $category }}</h4>
                            <button type="button" onclick="toggleCategory('{{ $catSafe }}')" style="background: var(--surface-subtle); border: 1px solid var(--border-color); color: var(--text-secondary); padding: 3px 8px; border-radius: 4px; font-size: 0.75rem; cursor: pointer;">
                                Toggle Category
                            </button>
                        </div>
                        @foreach($privileges as $key => $label)
                            <label style="display:flex; align-items:center; justify-content:space-between; background:var(--card-bg); border:1px solid var(--border-color); padding:12px 16px; border-radius:8px; cursor:pointer; transition:0.2s;" onmouseover="this.style.borderColor='var(--accent-blue)';" onmouseout="this.style.borderColor='var(--border-color)';">
                                <span style="color:var(--text-primary); font-size:0.9rem; font-weight:500;">{{ $label }}</span>
                                <div class="toggle-switch" style="position:relative; width:44px; height:24px;">
                                    <input type="checkbox" name="permissions[]" value="{{ $key }}" class="role-permission {{ $catSafe }}" style="opacity:0; width:0; height:0;">
                                    <span class="slider" style="position:absolute; cursor:pointer; top:0; left:0; right:0; bottom:0; background-color:var(--border-color); transition:.4s; border-radius:34px;">
                                        <span class="slider-circle" style="position:absolute; content:''; height:18px; width:18px; left:3px; bottom:3px; background-color:#fff; transition:.4s; border-radius:50%; box-shadow:0 2px 4px rgba(0,0,0,0.2);"></span>
                                    </span>
                                </div>
                            </label>
                        @endforeach
                    @endforeach
                </div>
                <style>
                    .role-permission:checked + .slider { background-color: var(--accent-blue) !important; }
                    .role-permission:checked + .slider .slider-circle { transform: translateX(20px); }
                </style>
            </div>

            <div style="display:flex; justify-content:flex-end; gap:16px; border-top:1px solid var(--border-color); padding-top:20px;">
                <button type="button" onclick="closeRoleModal()" class="btn secondary">Cancel</button>
                <button type="submit" class="btn primary">Save Role</button>
            </div>
        </form>
    </div>
</div>

<script>
function selectAllPrivileges(checkState) {
    document.querySelectorAll('.role-permission').forEach(cb => {
        cb.checked = checkState;
    });
}

function toggleCategory(catClass) {
    const checkboxes = document.querySelectorAll('.' + catClass);
    const anyUnchecked = Array.from(checkboxes).some(cb => !cb.checked);
    checkboxes.forEach(cb => cb.checked = anyUnchecked);
}

function openRoleModal() {
    document.getElementById('roleModalTitle').innerText = 'Create New Role';
    document.getElementById('roleForm').action = "{{ route('roles.store') }}";
    document.getElementById('roleMethod').value = 'POST';
    document.getElementById('roleName').value = '';
    
    document.querySelectorAll('.role-permission').forEach(cb => cb.checked = false);
    
    document.getElementById('roleModal').style.display = 'flex';
}

function editRole(id, name, permissions) {
    document.getElementById('roleModalTitle').innerText = 'Edit Role';
    document.getElementById('roleForm').action = "{{ url('/roles') }}/" + id;
    document.getElementById('roleMethod').value = 'PUT';
    document.getElementById('roleName').value = name;
    
    document.querySelectorAll('.role-permission').forEach(cb => {
        cb.checked = permissions && permissions.includes(cb.value);
    });
    
    document.getElementById('roleModal').style.display = 'flex';
}

function closeRoleModal() {
    document.getElementById('roleModal').style.display = 'none';
}
</script>
@endsection
