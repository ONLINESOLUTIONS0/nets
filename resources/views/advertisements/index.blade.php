@extends('layouts.app')

@section('title', 'Manage Advertisements')

@section('content')
<div class="card">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 15px;">
        <div>
            <h2 style="margin: 0; font-size: 1.5rem; font-weight: 700; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-ad" style="color: var(--accent-blue);"></i> Advertisement Banners
            </h2>
            <p style="color: var(--text-secondary); font-size: 0.9rem; margin-top: 4px;">
                Upload and manage promotional banners displayed on the customer self-service portal.
            </p>
        </div>
        <button class="btn primary" onclick="showModal('createAdModal')" style="display: flex; align-items: center; gap: 8px;">
            <i class="fas fa-plus"></i> Upload New Banner
        </button>
    </div>

    @if(session('success'))
        <div style="background: rgba(16, 185, 129, 0.12); border-left: 4px solid var(--success); padding: 14px 18px; border-radius: 8px; margin-bottom: 20px; color: var(--success); display: flex; align-items: center; gap: 10px;">
            <i class="fas fa-check-circle" style="font-size: 1.2rem;"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div style="background: rgba(239, 68, 68, 0.12); border-left: 4px solid var(--danger); padding: 14px 18px; border-radius: 8px; margin-bottom: 20px; color: var(--accent-red);">
            <i class="fas fa-exclamation-circle" style="margin-right: 8px;"></i>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    @if(count($advertisements) > 0)
        <div style="overflow-x: auto;">
            <table class="table" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="text-align: left; border-bottom: 1px solid var(--glass-border); color: var(--text-secondary); font-size: 0.85rem; text-transform: uppercase;">
                        <th style="padding: 12px;">Banner Preview</th>
                        <th style="padding: 12px;">Title & Subtitle</th>
                        <th style="padding: 12px;">Target Link</th>
                        <th style="padding: 12px;">Display Position</th>
                        <th style="padding: 12px;">Status</th>
                        <th style="padding: 12px; text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($advertisements as $ad)
                    <tr style="border-bottom: 1px solid var(--glass-border);">
                        <td style="padding: 14px 12px;">
                            <img src="{{ asset($ad->image_path) }}" alt="{{ $ad->title }}" style="max-height: 55px; max-width: 140px; border-radius: 8px; object-fit: cover; border: 1px solid var(--border-color); box-shadow: 0 2px 8px rgba(0,0,0,0.2);">
                        </td>
                        <td style="padding: 14px 12px;">
                            <div style="font-weight: 700; color: var(--text-primary); font-size: 0.98rem;">{{ $ad->title }}</div>
                            @if($ad->subtitle)
                                <div style="font-size: 0.82rem; color: var(--text-secondary); margin-top: 2px;">{{ $ad->subtitle }}</div>
                            @endif
                        </td>
                        <td style="padding: 14px 12px; font-family: monospace; font-size: 0.85rem; color: var(--accent-blue);">
                            @if($ad->target_url)
                                <a href="{{ $ad->target_url }}" target="_blank" style="color: var(--accent-blue); text-decoration: none;">
                                    {{ Str::limit($ad->target_url, 30) }} <i class="fas fa-external-link-alt" style="font-size: 0.75rem; margin-left: 4px;"></i>
                                </a>
                            @else
                                <span style="color: var(--text-secondary);">None</span>
                            @endif
                        </td>
                        <td style="padding: 14px 12px;">
                            <span style="background: rgba(56, 189, 248, 0.1); color: var(--accent-blue); padding: 4px 10px; border-radius: 6px; font-size: 0.8rem; font-weight: 600; text-transform: capitalize;">
                                {{ $ad->position }}
                            </span>
                        </td>
                        <td style="padding: 14px 12px;">
                            <form action="{{ route('advertisements.toggle', $ad->id) }}" method="POST" style="margin:0;">
                                @csrf
                                <button type="submit" style="background: none; border: none; cursor: pointer; padding: 0;">
                                    @if($ad->is_active)
                                        <span style="background: rgba(16, 185, 129, 0.15); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.3); padding: 4px 12px; border-radius: 20px; font-size: 0.8rem; font-weight: 700; display: inline-flex; align-items: center; gap: 6px;">
                                            <i class="fas fa-check-circle"></i> Active
                                        </span>
                                    @else
                                        <span style="background: rgba(239, 68, 68, 0.15); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.3); padding: 4px 12px; border-radius: 20px; font-size: 0.8rem; font-weight: 700; display: inline-flex; align-items: center; gap: 6px;">
                                            <i class="fas fa-times-circle"></i> Inactive
                                        </span>
                                    @endif
                                </button>
                            </form>
                        </td>
                        <td style="padding: 14px 12px; text-align: right;">
                            <div style="display: flex; justify-content: flex-end; gap: 8px;">
                                <button class="action-btn" onclick="openEditModal({{ json_encode($ad) }})" style="padding: 6px 12px; border-radius: 6px; font-size: 0.8rem;" title="Edit Advertisement">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <form action="{{ route('advertisements.destroy', $ad->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this advertisement banner?');" style="margin:0;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="action-btn" style="background: rgba(239,68,68,0.15); color: var(--danger); padding: 6px 12px; border-radius: 6px; font-size: 0.8rem;" title="Delete Banner">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div style="margin-top: 20px;">
            {{ $advertisements->links() }}
        </div>
    @else
        <div style="text-align: center; padding: 50px 20px; color: var(--text-secondary);">
            <i class="fas fa-ad" style="font-size: 3.5rem; opacity: 0.3; margin-bottom: 16px;"></i>
            <h3 style="margin-bottom: 8px; color: var(--text-primary);">No Advertisements Uploaded</h3>
            <p style="margin-bottom: 20px; font-size: 0.9rem;">Upload promotional banners to showcase offers & announcements to your subscribers on their dashboard.</p>
            <button class="btn primary" onclick="showModal('createAdModal')">
                <i class="fas fa-plus"></i> Upload First Advertisement
            </button>
        </div>
    @endif
</div>

<!-- Upload New Advertisement Modal -->
<div id="createAdModal" class="modal">
    <div class="modal-content" style="max-width: 500px;">
        <h2><i class="fas fa-upload" style="color: var(--accent-blue);"></i> Upload Advertisement</h2>
        
        <form action="{{ route('advertisements.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div style="margin-bottom: 16px;">
                <label style="display: block; margin-bottom: 6px; font-size: 0.88rem; color: var(--text-secondary); font-weight: 600;">Banner Title *</label>
                <input type="text" name="title" placeholder="e.g. Special Upgrade Offer 50% Off" required style="width: 100%; padding: 10px 12px; background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary); font-size: 0.9rem; outline: none;">
            </div>

            <div style="margin-bottom: 16px;">
                <label style="display: block; margin-bottom: 6px; font-size: 0.88rem; color: var(--text-secondary); font-weight: 600;">Subtitle / Tagline</label>
                <input type="text" name="subtitle" placeholder="e.g. Upgrade to Gigabit Fiber Today!" style="width: 100%; padding: 10px 12px; background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary); font-size: 0.9rem; outline: none;">
            </div>

            <div style="margin-bottom: 16px;">
                <label style="display: block; margin-bottom: 6px; font-size: 0.88rem; color: var(--text-secondary); font-weight: 600;">Banner Image *</label>
                <input type="file" name="image" accept="image/*" required style="width: 100%; padding: 10px; background: var(--input-bg, var(--card-bg)); border: 1px dashed var(--accent-blue); border-radius: 8px; color: var(--text-primary); font-size: 0.85rem; cursor: pointer;">
                <div style="font-size: 0.78rem; color: var(--text-secondary); margin-top: 4px;">Recommended size: Small banner (e.g. 600x200px or compact aspect ratio).</div>
            </div>

            <div style="margin-bottom: 16px;">
                <label style="display: block; margin-bottom: 6px; font-size: 0.88rem; color: var(--text-secondary); font-weight: 600;">Target Link / Action URL</label>
                <input type="text" name="target_url" placeholder="e.g. /portal/plans or https://absnet.in/offer" style="width: 100%; padding: 10px 12px; background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary); font-size: 0.9rem; outline: none;">
            </div>

            <div style="margin-bottom: 20px; display: flex; gap: 16px; align-items: center;">
                <div style="flex: 1;">
                    <label style="display: block; margin-bottom: 6px; font-size: 0.88rem; color: var(--text-secondary); font-weight: 600;">Display Position</label>
                    <select name="position" style="width: 100%; padding: 10px 12px; background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary); font-size: 0.9rem; outline: none;">
                        <option value="dashboard">Portal Dashboard</option>
                        <option value="popup">Popup Overlay &amp; App</option>
                        <option value="billing">Billing Page</option>
                        <option value="all">All Pages</option>
                    </select>
                </div>
                <div style="margin-top: 22px;">
                    <label style="display: flex; align-items: center; gap: 8px; color: var(--text-primary); font-size: 0.9rem; cursor: pointer;">
                        <input type="checkbox" name="is_active" value="1" checked style="accent-color: var(--accent-blue);"> Active Immediately
                    </label>
                </div>
            </div>

            <div style="display: flex; gap: 10px;">
                <button type="button" class="btn secondary" onclick="hideModal('createAdModal')" style="flex: 1;">Cancel</button>
                <button type="submit" class="btn primary" style="flex: 1;"><i class="fas fa-upload"></i> Upload Banner</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Advertisement Modal -->
<div id="editAdModal" class="modal">
    <div class="modal-content" style="max-width: 500px;">
        <h2><i class="fas fa-edit" style="color: var(--accent-blue);"></i> Edit Advertisement</h2>
        
        <form id="editAdForm" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            
            <div style="margin-bottom: 16px;">
                <label style="display: block; margin-bottom: 6px; font-size: 0.88rem; color: var(--text-secondary); font-weight: 600;">Banner Title *</label>
                <input type="text" id="edit_title" name="title" required style="width: 100%; padding: 10px 12px; background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary); font-size: 0.9rem; outline: none;">
            </div>

            <div style="margin-bottom: 16px;">
                <label style="display: block; margin-bottom: 6px; font-size: 0.88rem; color: var(--text-secondary); font-weight: 600;">Subtitle / Tagline</label>
                <input type="text" id="edit_subtitle" name="subtitle" style="width: 100%; padding: 10px 12px; background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary); font-size: 0.9rem; outline: none;">
            </div>

            <div style="margin-bottom: 16px;">
                <label style="display: block; margin-bottom: 6px; font-size: 0.88rem; color: var(--text-secondary); font-weight: 600;">Replace Banner Image (Optional)</label>
                <input type="file" name="image" accept="image/*" style="width: 100%; padding: 10px; background: var(--input-bg, var(--card-bg)); border: 1px dashed var(--accent-blue); border-radius: 8px; color: var(--text-primary); font-size: 0.85rem; cursor: pointer;">
            </div>

            <div style="margin-bottom: 16px;">
                <label style="display: block; margin-bottom: 6px; font-size: 0.88rem; color: var(--text-secondary); font-weight: 600;">Target Link / Action URL</label>
                <input type="text" id="edit_target_url" name="target_url" style="width: 100%; padding: 10px 12px; background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary); font-size: 0.9rem; outline: none;">
            </div>

            <div style="margin-bottom: 20px; display: flex; gap: 16px; align-items: center;">
                <div style="flex: 1;">
                    <label style="display: block; margin-bottom: 6px; font-size: 0.88rem; color: var(--text-secondary); font-weight: 600;">Display Position</label>
                    <select id="edit_position" name="position" style="width: 100%; padding: 10px 12px; background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary); font-size: 0.9rem; outline: none;">
                        <option value="dashboard">Portal Dashboard</option>
                        <option value="billing">Billing Page</option>
                        <option value="all">All Pages</option>
                    </select>
                </div>
                <div style="margin-top: 22px;">
                    <label style="display: flex; align-items: center; gap: 8px; color: var(--text-primary); font-size: 0.9rem; cursor: pointer;">
                        <input type="checkbox" id="edit_is_active" name="is_active" value="1" style="accent-color: var(--accent-blue);"> Active
                    </label>
                </div>
            </div>

            <div style="display: flex; gap: 10px;">
                <button type="button" class="btn secondary" onclick="hideModal('editAdModal')" style="flex: 1;">Cancel</button>
                <button type="submit" class="btn primary" style="flex: 1;"><i class="fas fa-save"></i> Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openEditModal(ad) {
        document.getElementById('editAdForm').action = '/advertisements/' + ad.id;
        document.getElementById('edit_title').value = ad.title || '';
        document.getElementById('edit_subtitle').value = ad.subtitle || '';
        document.getElementById('edit_target_url').value = ad.target_url || '';
        document.getElementById('edit_position').value = ad.position || 'dashboard';
        document.getElementById('edit_is_active').checked = ad.is_active ? true : false;
        showModal('editAdModal');
    }
</script>
@endsection
