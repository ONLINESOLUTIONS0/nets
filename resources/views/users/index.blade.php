@extends('layouts.app')

@section('content')
<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
    <div>
        <h2 style="margin:0; color:var(--text-primary); font-size:1.5rem;"><i class="fas fa-users-cog" style="color:var(--accent-purple); margin-right:8px;"></i>Manage Users</h2>
        <div style="color:var(--text-secondary); font-size:0.9rem; margin-top:4px;">Add staff and manage their system access</div>
    </div>
    <button onclick="openUserModal()" class="btn" style="background:var(--accent-blue); color:#fff; border:none; border-radius:8px; padding:10px 16px; cursor:pointer; font-weight:600; box-shadow:0 4px 12px rgba(56,189,248,0.3);">
        <i class="fas fa-plus"></i> Add New User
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

<div style="background:var(--card-bg); border: 1px solid var(--border-color); border-radius:12px; overflow-x:auto;">
    <table style="width:100%; border-collapse:collapse; text-align:left;">
        <thead>
            <tr style="background:var(--surface-subtle); color:var(--text-secondary); font-size:0.85rem; text-transform:uppercase; letter-spacing:0.05em;">
                <th style="padding:16px; border-bottom:1px solid var(--border-color);">ID</th>
                <th style="padding:16px; border-bottom:1px solid var(--border-color);">Username</th>
                <th style="padding:16px; border-bottom:1px solid var(--border-color);">Role</th>
                <th style="padding:16px; border-bottom:1px solid var(--border-color);">Districts / Zones &amp; Assigned OLTs</th>
                <th style="padding:16px; border-bottom:1px solid var(--border-color);">Created</th>
                <th style="padding:16px; border-bottom:1px solid var(--border-color); text-align:right;">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($users as $user)
            <tr style="border-bottom:1px solid var(--border-color); transition:0.2s;" onmouseover="this.style.background='var(--card-bg-hover)'" onmouseout="this.style.background='transparent'">
                <td style="padding:16px; color:var(--text-secondary);">#{{ $user->id }}</td>
                <td style="padding:16px;">
                    <div style="font-weight:600; color:var(--text-primary); display:flex; align-items:center;">
                        {{ $user->username }}
                        @if($user->id === auth()->id())
                            <span style="margin-left:8px; background:rgba(56,189,248,0.2); color:var(--accent-blue); padding:2px 8px; border-radius:12px; font-size:0.7rem; text-transform:uppercase;">You</span>
                        @endif
                    </div>
                </td>
                <td style="padding:16px;">
                    <span style="background:var(--surface-subtle); color:var(--text-secondary); padding:4px 10px; border-radius:6px; font-size:0.85rem; font-weight:600;">
                        {{ ucfirst($user->role) }}
                    </span>
                    @if($user->is_admin)
                        <i class="fas fa-crown" style="color:#eab308; margin-left:6px; font-size:0.8rem;" title="System Administrator"></i>
                    @endif
                    @if(!$user->is_active)
                        <span style="background:rgba(239,68,68,0.15); color:#ef4444; padding:2px 6px; border-radius:4px; font-size:0.75rem; margin-left:6px;">Inactive</span>
                    @endif
                </td>
                <td style="padding:16px;">
                    @if($user->zones->isNotEmpty() || $user->olts->isNotEmpty())
                        <div style="display:flex; flex-wrap:wrap; gap:4px;">
                            @foreach($user->zones as $z)
                                <span style="background:rgba(56,189,248,0.14); color:var(--accent-blue); border:1px solid rgba(56,189,248,0.3); padding:2px 8px; border-radius:999px; font-size:0.75rem; font-weight:600;">{{ $z->district_label !== $z->name ? $z->district_label . ' • ' : '' }}{{ $z->name }}</span>
                            @endforeach
                            @foreach($user->olts as $uo)
                                <span style="background:rgba(168,85,247,0.16); color:var(--accent-purple); border:1px solid rgba(168,85,247,0.35); padding:2px 8px; border-radius:999px; font-size:0.75rem; font-weight:700;"><i class="fas fa-server" style="margin-right:3px;font-size:0.68rem;"></i>{{ $uo->name }}</span>
                            @endforeach
                        </div>
                    @elseif($user->is_admin)
                        <span style="color:#22c55e; font-size:0.8rem; font-weight:600;">All Districts &amp; OLTs (Admin)</span>
                    @else
                        <span style="color:var(--text-muted); font-size:0.8rem;">No District / OLT Assigned</span>
                    @endif
                </td>
                <td style="padding:16px; color:var(--text-muted); font-size:0.9rem;">
                    {{ $user->created_at ? $user->created_at->format('M d, Y') : 'Unknown' }}
                </td>
                <td style="padding:16px; text-align:right;">
                    <button onclick="viewUser({{ $user->id }}, '{{ htmlspecialchars($user->username) }}', '{{ htmlspecialchars($user->role) }}', '{{ $user->created_at ? $user->created_at->format('M d, Y') : 'Unknown' }}')" style="background:rgba(34,197,94,0.1); color:#22c55e; border:none; padding:6px 12px; border-radius:6px; cursor:pointer; margin-right:8px; transition:0.2s;"><i class="fas fa-eye"></i> View</button>
                    <button onclick="editUser({{ $user->id }}, '{{ htmlspecialchars($user->username) }}', '{{ htmlspecialchars($user->role) }}', {{ json_encode([
                        'full_name' => $user->full_name,
                        'phone' => $user->phone,
                        'employee_code' => $user->employee_code,
                        'is_active' => (bool) ($user->is_active ?? true),
                        'zone_ids' => $user->zones->pluck('id')->map(fn($zid) => (int)$zid)->values()->all(),
                        'olt_ids' => $user->olts->pluck('id')->map(fn($oid) => (int)$oid)->values()->all(),
                    ]) }})" style="background:rgba(56,189,248,0.1); color:var(--accent-blue); border:none; padding:6px 12px; border-radius:6px; cursor:pointer; margin-right:8px; transition:0.2s;"><i class="fas fa-edit"></i> Edit</button>
                    
                    @if($user->id !== 1 && $user->username !== 'admin' && auth()->id() !== $user->id)
                    <form action="{{ route('users.destroy', $user->id) }}" method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this user?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" style="background:rgba(239,68,68,0.1); color:#ef4444; border:none; padding:6px 12px; border-radius:6px; cursor:pointer; transition:0.2s;"><i class="fas fa-trash"></i> Delete</button>
                    </form>
                    @endif
                </td>
            </tr>
            @endforeach
            
            @if($users->isEmpty())
            <tr>
                <td colspan="5" style="padding:32px; text-align:center; color:var(--text-muted);">
                    <i class="fas fa-users" style="font-size:2rem; margin-bottom:12px; opacity:0.5;"></i>
                    <div>No users found.</div>
                </td>
            </tr>
            @endif
        </tbody>
    </table>
</div>
@endsection

@section('modals')

<!-- View User Modal -->
<div id="viewUserModal" style="display:none; position:fixed; z-index:100000; inset:0; width:100%; height:100%; background:rgba(0,0,0,0.65); align-items:flex-start; justify-content:center; padding:24px 16px; overflow-y:auto; box-sizing:border-box;">
    <div style="background:var(--bg-color); border:1px solid var(--border-color); border-radius:12px; padding:24px; width:460px; max-width:100%; margin:auto; box-shadow:var(--shadow-lg); position:relative;">
        <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid var(--border-color); padding-bottom:12px; margin-bottom:20px;">
            <h3 style="margin:0; color:var(--text-primary); font-size:1.4rem;">User Details</h3>
            <button onclick="closeViewUserModal()" style="background:none; border:none; color:var(--text-muted); cursor:pointer; font-size:1.2rem;"><i class="fas fa-times"></i></button>
        </div>
        
        <div style="display:flex; flex-direction:column; gap:16px;">
            <div style="background:var(--card-bg); padding:16px; border-radius:8px; border: 1px solid var(--border-color);">
                <div style="color:var(--text-secondary); font-size:0.85rem; margin-bottom:4px; text-transform:uppercase; letter-spacing:0.05em;">User ID</div>
                <div id="viewUserId" style="color:var(--text-primary); font-size:1.1rem; font-weight:600;"></div>
            </div>
            
            <div style="background:var(--card-bg); padding:16px; border-radius:8px; border: 1px solid var(--border-color);">
                <div style="color:var(--text-secondary); font-size:0.85rem; margin-bottom:4px; text-transform:uppercase; letter-spacing:0.05em;">Username</div>
                <div id="viewUsername" style="color:var(--text-primary); font-size:1.1rem; font-weight:600;"></div>
            </div>
            
            <div style="background:var(--card-bg); padding:16px; border-radius:8px; border: 1px solid var(--border-color);">
                <div style="color:var(--text-secondary); font-size:0.85rem; margin-bottom:4px; text-transform:uppercase; letter-spacing:0.05em;">Assigned Role</div>
                <div id="viewUserRole" style="color:var(--accent-blue); font-size:1.1rem; font-weight:600;"></div>
            </div>
            
            <div style="background:var(--card-bg); padding:16px; border-radius:8px; border: 1px solid var(--border-color);">
                <div style="color:var(--text-secondary); font-size:0.85rem; margin-bottom:4px; text-transform:uppercase; letter-spacing:0.05em;">Account Created</div>
                <div id="viewUserCreated" style="color:var(--text-primary); font-size:1.1rem; font-weight:600;"></div>
            </div>
        </div>
        
        <div style="display:flex; justify-content:flex-end; border-top:1px solid var(--border-color); padding-top:20px; margin-top:20px;">
            <button type="button" onclick="closeViewUserModal()" class="btn primary">Close</button>
        </div>
    </div>
</div>

<!-- User Modal -->
<div id="userModal" style="display:none; position:fixed; z-index:100000; inset:0; width:100%; height:100%; background:rgba(0,0,0,0.65); align-items:flex-start; justify-content:center; padding:24px 16px; overflow-y:auto; box-sizing:border-box;">
    <div style="background:var(--bg-color); border:1px solid var(--border-color); border-radius:12px; padding:24px; width:680px; max-width:100%; max-height:calc(100vh - 48px); overflow-y:auto; box-shadow:var(--shadow-lg); margin:auto; position:relative;">
        <h3 id="userModalTitle" style="margin-top:0; color:var(--text-primary); font-size:1.4rem; margin-bottom:20px; border-bottom:1px solid var(--border-color); padding-bottom:10px;">Add New User</h3>
        
        <form id="userForm" action="{{ route('users.store') }}" method="POST">
            @csrf
            <input type="hidden" name="_method" id="userMethod" value="POST">
            
            <div style="margin-bottom:16px;">
                <label style="display:block; font-size:0.95rem; font-weight:600; color:var(--text-primary); margin-bottom:8px;">Username <span style="color:var(--accent-red);">*</span></label>
                <input type="text" name="username" id="usernameInput" required style="width:100%; padding:12px 16px; border-radius:8px; background:var(--card-bg); border:1px solid var(--border-color); color:var(--text-primary); font-size:1rem; outline:none; transition:0.2s;" placeholder="Enter username" onfocus="this.style.borderColor='var(--accent-blue)'" onblur="this.style.borderColor='var(--border-color)'">
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:16px;">
                <div>
                    <label style="display:block; font-size:0.9rem; font-weight:600; color:var(--text-primary); margin-bottom:6px;">Full Name</label>
                    <input type="text" name="full_name" id="fullNameInput" style="width:100%; padding:10px 14px; border-radius:8px; background:var(--card-bg); border:1px solid var(--border-color); color:var(--text-primary); font-size:0.95rem; outline:none;" placeholder="e.g. Tariq Ahmad">
                </div>
                <div>
                    <label style="display:block; font-size:0.9rem; font-weight:600; color:var(--text-primary); margin-bottom:6px;">Mobile / Phone</label>
                    <input type="text" name="phone" id="phoneInput" style="width:100%; padding:10px 14px; border-radius:8px; background:var(--card-bg); border:1px solid var(--border-color); color:var(--text-primary); font-size:0.95rem; outline:none;" placeholder="e.g. 9906xxxxxx">
                </div>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:16px; align-items:end;">
                <div>
                    <label style="display:block; font-size:0.9rem; font-weight:600; color:var(--text-primary); margin-bottom:6px;">Employee Code</label>
                    <input type="text" name="employee_code" id="empCodeInput" style="width:100%; padding:10px 14px; border-radius:8px; background:var(--card-bg); border:1px solid var(--border-color); color:var(--text-primary); font-size:0.95rem; outline:none;" placeholder="e.g. ENG-01">
                </div>
                <label style="display:flex; align-items:center; gap:8px; color:var(--text-primary); font-weight:600; padding-bottom:10px; cursor:pointer;">
                    <input type="checkbox" name="is_active" id="isActiveInput" value="1" checked>
                    Active Staff / Login Enabled
                </label>
            </div>

            <div style="margin-bottom:16px;">
                <label style="display:block; font-size:0.95rem; font-weight:600; color:var(--text-primary); margin-bottom:8px;">Password <span id="pwdAsterisk" style="color:var(--accent-red);">*</span></label>
                <input type="password" name="password" id="passwordInput" style="width:100%; padding:12px 16px; border-radius:8px; background:var(--card-bg); border:1px solid var(--border-color); color:var(--text-primary); font-size:1rem; outline:none; transition:0.2s;" placeholder="Enter password" onfocus="this.style.borderColor='var(--accent-blue)'" onblur="this.style.borderColor='var(--border-color)'">
                <div id="pwdHint" style="display:none; color:var(--text-muted); font-size:0.85rem; margin-top:6px;">Leave blank to keep current password</div>
            </div>

            <div style="margin-bottom:30px;">
                <label style="display:block; font-size:0.95rem; font-weight:600; color:var(--text-primary); margin-bottom:8px;">Assigned Role <span style="color:var(--accent-red);">*</span></label>
                <select name="role" id="roleSelect" required style="width:100%; padding:12px 16px; border-radius:8px; background:var(--card-bg); border:1px solid var(--border-color); color:var(--text-primary); font-size:1rem; outline:none; transition:0.2s;" onfocus="this.style.borderColor='var(--accent-blue)'" onblur="this.style.borderColor='var(--border-color)'">
                    <option value="" disabled selected>Select a role...</option>
                    <!-- Admin role is always available -->
                    <option value="admin">Admin (Full System Access)</option>
                    @foreach($roles as $role)
                        @if(strtolower($role->role_name) !== 'admin')
                        <option value="{{ $role->role_name }}">{{ $role->role_name }}</option>
                        @endif
                    @endforeach
                </select>
            </div>

            <div style="margin-bottom:18px;">
                <input type="hidden" name="zones_submitted" value="1">
                <label style="display:block; font-size:0.95rem; font-weight:600; color:var(--text-primary); margin-bottom:8px;">Assigned District / Service Zones</label>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px; max-height:130px; overflow-y:auto; padding:10px; border:1px solid var(--border-color); border-radius:8px; background:var(--surface-subtle);">
                    @forelse(($zones ?? []) as $z)
                        <label style="display:flex; align-items:center; gap:8px; font-size:0.88rem; color:var(--text-primary); cursor:pointer;">
                            <input type="checkbox" class="zone-checkbox" name="zones[]" value="{{ $z->id }}">
                            <span>{{ $z->district_label !== $z->name ? $z->district_label . ' • ' : '' }}{{ $z->name }} <small style="color:var(--text-muted);">({{ $z->code }})</small></span>
                        </label>
                    @empty
                        <span style="color:var(--text-muted); font-size:0.85rem;">No district zones configured yet under OLT/ODN Zones.</span>
                    @endforelse
                </div>
            </div>

            <div style="margin-bottom:24px;">
                <input type="hidden" name="olts_submitted" value="1">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                    <label style="font-size:0.95rem; font-weight:600; color:var(--text-primary); margin:0;">Assigned OLTs (Select 1 or Multiple OLTs)</label>
                    <a href="javascript:void(0)" onclick="document.querySelectorAll('.olt-checkbox').forEach(c => c.checked = true);" style="font-size:0.78rem; color:var(--accent-blue); text-decoration:none;">Select All</a>
                </div>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px; max-height:140px; overflow-y:auto; padding:10px; border:1px solid rgba(168,85,247,0.35); border-radius:8px; background:rgba(168,85,247,0.04);">
                    @forelse(($olts ?? []) as $o)
                        <label style="display:flex; align-items:center; gap:8px; font-size:0.88rem; color:var(--text-primary); cursor:pointer;">
                            <input type="checkbox" class="olt-checkbox" name="olts[]" value="{{ $o->id }}">
                            <span>{{ $o->name }} @if($o->zone)<small style="color:var(--text-muted);">({{ $o->zone->district_label }})</small>@endif</span>
                        </label>
                    @empty
                        <span style="color:var(--text-muted); font-size:0.85rem;">No OLTs registered yet.</span>
                    @endforelse
                </div>
                <div style="color:var(--text-muted); font-size:0.8rem; margin-top:6px;">Engineers get access to ALL ticked OLTs plus OLTs &amp; Leads in their assigned District Zones.</div>
            </div>

            <div style="display:flex; justify-content:flex-end; gap:16px; border-top:1px solid var(--border-color); padding-top:20px;">
                <button type="button" onclick="closeUserModal()" class="btn secondary">Cancel</button>
                <button type="submit" class="btn primary">Save User</button>
            </div>
        </form>
    </div>
</div>

<script>
function viewUser(id, username, role, created) {
    document.getElementById('viewUserId').innerText = '#' + id;
    document.getElementById('viewUsername').innerText = username;
    document.getElementById('viewUserRole').innerText = role.toUpperCase();
    document.getElementById('viewUserCreated').innerText = created;
    document.getElementById('viewUserModal').style.display = 'flex';
}

function closeViewUserModal() {
    document.getElementById('viewUserModal').style.display = 'none';
}

function openUserModal() {
    document.getElementById('userModalTitle').innerText = 'Add New User';
    document.getElementById('userForm').action = "{{ route('users.store') }}";
    document.getElementById('userMethod').value = 'POST';
    document.getElementById('usernameInput').value = '';
    document.getElementById('fullNameInput').value = '';
    document.getElementById('phoneInput').value = '';
    document.getElementById('empCodeInput').value = '';
    document.getElementById('isActiveInput').checked = true;
    document.querySelectorAll('.zone-checkbox').forEach(cb => cb.checked = false);
    document.querySelectorAll('.olt-checkbox').forEach(cb => cb.checked = false);
    document.getElementById('passwordInput').value = '';
    document.getElementById('passwordInput').required = true;
    document.getElementById('pwdAsterisk').style.display = 'inline';
    document.getElementById('pwdHint').style.display = 'none';
    document.getElementById('roleSelect').value = '';
    
    document.getElementById('userModal').style.display = 'flex';
}

function editUser(id, username, role, meta = {}) {
    document.getElementById('userModalTitle').innerText = 'Edit User';
    document.getElementById('userForm').action = "{{ url('/users') }}/" + id;
    document.getElementById('userMethod').value = 'PUT';
    document.getElementById('usernameInput').value = username;
    document.getElementById('fullNameInput').value = meta.full_name || '';
    document.getElementById('phoneInput').value = meta.phone || '';
    document.getElementById('empCodeInput').value = meta.employee_code || '';
    document.getElementById('isActiveInput').checked = meta.is_active !== false;
    const assignedZones = Array.isArray(meta.zone_ids) ? meta.zone_ids.map(Number) : [];
    document.querySelectorAll('.zone-checkbox').forEach(cb => {
        cb.checked = assignedZones.includes(Number(cb.value));
    });
    const assignedOlts = Array.isArray(meta.olt_ids) ? meta.olt_ids.map(Number) : [];
    document.querySelectorAll('.olt-checkbox').forEach(cb => {
        cb.checked = assignedOlts.includes(Number(cb.value));
    });
    
    document.getElementById('passwordInput').value = '';
    document.getElementById('passwordInput').required = false;
    document.getElementById('pwdAsterisk').style.display = 'none';
    document.getElementById('pwdHint').style.display = 'block';
    
    // Select the correct role
    const roleSelect = document.getElementById('roleSelect');
    let roleFound = false;
    for (let i = 0; i < roleSelect.options.length; i++) {
        if (roleSelect.options[i].value.toLowerCase() === role.toLowerCase()) {
            roleSelect.selectedIndex = i;
            roleFound = true;
            break;
        }
    }
    if(!roleFound) roleSelect.value = 'admin'; // fallback
    
    document.getElementById('userModal').style.display = 'flex';
}

function closeUserModal() {
    document.getElementById('userModal').style.display = 'none';
}
</script>
@endsection
