@extends('portal.layouts.app')

@section('content')
<style>
    /* ==========================================
       WHATSAPP CHAT APPLICATION DESIGN SYSTEM
       ========================================== */
    .wa-app-wrapper {
        display: flex;
        height: calc(100vh - 120px);
        min-height: 580px;
        max-height: 850px;
        background: var(--card-bg);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        border: 1px solid var(--glass-border);
        border-radius: 20px;
        overflow: hidden;
        box-shadow: 0 20px 50px rgba(0, 0, 0, 0.4);
        margin-bottom: 20px;
        position: relative;
    }

    [data-theme="light"] .wa-app-wrapper {
        background: #ffffff;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
    }

    /* Left Sidebar */
    .wa-sidebar {
        width: 360px;
        min-width: 320px;
        background: var(--card-bg);
        border-right: 1px solid var(--glass-border);
        display: flex;
        flex-direction: column;
        z-index: 2;
        transition: all 0.3s ease;
    }

    [data-theme="light"] .wa-sidebar {
        background: #f8fafc;
        border-right: 1px solid rgba(0,0,0,0.08);
    }

    .wa-sidebar-header {
        padding: 10px 12px;
        background: var(--card-bg);
        border-bottom: 1px solid var(--glass-border);
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 6px;
    }

    [data-theme="light"] .wa-sidebar-header {
        background: #f1f5f9;
    }

    .wa-user-badge {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .wa-avatar-circle {
        width: 34px;
        height: 34px;
        border-radius: 50%;
        background: linear-gradient(135deg, #00a884, #128c7e);
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 0.95rem;
        box-shadow: 0 4px 12px rgba(0, 168, 132, 0.3);
        flex-shrink: 0;
    }

    .wa-direct-banner {
        margin: 12px 16px 4px 16px;
        background: linear-gradient(135deg, rgba(37, 211, 102, 0.15), rgba(18, 140, 126, 0.25));
        border: 1px solid rgba(37, 211, 102, 0.4);
        padding: 10px 14px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        text-decoration: none;
        color: var(--text-primary);
        transition: transform 0.2s, box-shadow 0.2s;
    }
    .wa-direct-banner:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 18px rgba(37, 211, 102, 0.25);
    }

    .wa-search-container {
        padding: 8px 10px;
        border-bottom: 1px solid var(--glass-border);
    }

    .wa-search-input-wrap {
        position: relative;
    }
    .wa-search-input-wrap i {
        position: absolute;
        left: 14px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--text-secondary);
        font-size: 0.9rem;
    }
    .wa-search-input {
        width: 100%;
        padding: 10px 14px 10px 38px;
        background: var(--input-bg, var(--card-bg));
        border: 1px solid var(--glass-border);
        border-radius: 20px;
        color: var(--text-primary);
        font-size: 0.88rem;
        outline: none;
        transition: border-color 0.2s;
    }
    [data-theme="light"] .wa-search-input {
        background: #ffffff;
    }
    .wa-search-input:focus {
        border-color: #00a884;
    }

    .wa-chats-list {
        flex: 1;
        overflow-y: auto;
        padding: 8px 0;
    }
    .wa-chats-list::-webkit-scrollbar {
        width: 5px;
    }
    .wa-chats-list::-webkit-scrollbar-thumb {
        background: var(--surface-subtle);
        border-radius: 4px;
    }

    .wa-chat-item {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 9px 12px;
        cursor: pointer;
        transition: background 0.2s;
        border-bottom: 1px solid var(--border-color);
        position: relative;
    }
    .wa-chat-item:hover {
        background: var(--surface-subtle);
    }
    [data-theme="light"] .wa-chat-item:hover {
        background: var(--surface-subtle);
    }
    .wa-chat-item.active {
        background: rgba(0, 168, 132, 0.15) !important;
        border-left: 4px solid #00a884;
    }

    .wa-chat-item-info {
        flex: 1;
        min-width: 0;
    }
    .wa-chat-item-top {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 4px;
    }
    .wa-chat-item-title {
        font-weight: 600;
        font-size: 0.95rem;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        color: var(--text-primary);
    }
    .wa-chat-item-time {
        font-size: 0.75rem;
        color: var(--text-secondary);
        white-space: nowrap;
    }
    .wa-chat-item-preview {
        font-size: 0.82rem;
        color: var(--text-secondary);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .wa-badge {
        font-size: 0.72rem;
        padding: 2px 8px;
        border-radius: 12px;
        font-weight: 600;
        display: inline-block;
    }
    .wa-badge-open { background: rgba(37, 211, 102, 0.18); color: #25D366; }
    .wa-badge-pending { background: rgba(245, 158, 11, 0.18); color: #f59e0b; }
    .wa-badge-closed { background: rgba(148, 163, 184, 0.18); color: var(--text-muted); }
    .wa-badge-high { background: rgba(239, 68, 68, 0.18); color: #ef4444; }

    /* Right Main Chat Pane */
    .wa-chat-pane {
        flex: 1;
        display: flex;
        flex-direction: column;
        background: #0b141a;
        position: relative;
    }

    [data-theme="light"] .wa-chat-pane {
        background: #efeae2;
    }

    /* WhatsApp Wallpaper Pattern Overlay */
    .wa-wallpaper-overlay {
        position: absolute;
        inset: 0;
        opacity: 0.06;
        pointer-events: none;
        background-image: radial-gradient(#ffffff 1px, transparent 1px);
        background-size: 20px 20px;
    }

    .wa-chat-header {
        padding: 12px 20px;
        background: var(--card-bg);
        backdrop-filter: blur(10px);
        border-bottom: 1px solid var(--glass-border);
        display: flex;
        align-items: center;
        justify-content: space-between;
        z-index: 10;
    }

    [data-theme="light"] .wa-chat-header {
        background: #f0f2f5;
        border-bottom: 1px solid rgba(0,0,0,0.08);
    }

    .wa-agent-info {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .wa-agent-avatar {
        width: 44px;
        height: 44px;
        border-radius: 50%;
        background: linear-gradient(135deg, #10b981, #059669);
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        position: relative;
    }

    .wa-status-dot {
        position: absolute;
        bottom: 2px;
        right: 2px;
        width: 11px;
        height: 11px;
        background: #10b981;
        border: 2px solid #1e293b;
        border-radius: 50%;
    }

    .wa-chat-body {
        flex: 1;
        overflow-y: auto;
        padding: 20px;
        display: flex;
        flex-direction: column;
        gap: 16px;
        z-index: 1;
    }

    .wa-chat-body::-webkit-scrollbar {
        width: 6px;
    }
    .wa-chat-body::-webkit-scrollbar-thumb {
        background: rgba(255, 255, 255, 0.2);
        border-radius: 4px;
    }

    /* Date Separator Pill */
    .wa-date-divider {
        display: flex;
        justify-content: center;
        margin: 8px 0;
    }
    .wa-date-chip {
        background: var(--card-bg);
        color: var(--text-secondary);
        font-size: 0.75rem;
        font-weight: 600;
        padding: 4px 14px;
        border-radius: 12px;
        border: 1px solid var(--glass-border);
        box-shadow: 0 2px 8px rgba(0,0,0,0.2);
    }
    [data-theme="light"] .wa-date-chip {
        background: #ffffff;
        box-shadow: 0 2px 6px rgba(0,0,0,0.08);
    }

    /* Message Bubbles */
    .wa-msg-row {
        display: flex;
        flex-direction: column;
        max-width: 75%;
        animation: msgPop 0.25s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }
    @keyframes msgPop {
        from { opacity: 0; transform: translateY(8px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .wa-msg-row.outgoing {
        align-self: flex-end;
    }
    .wa-msg-row.incoming {
        align-self: flex-start;
    }

    .wa-msg-bubble {
        padding: 10px 14px 6px 14px;
        border-radius: 12px;
        position: relative;
        font-size: 0.92rem;
        line-height: 1.5;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
    }

    .wa-msg-row.outgoing .wa-msg-bubble {
        background: #005c4b;
        color: #e9edef;
        border-top-right-radius: 2px;
    }

    [data-theme="light"] .wa-msg-row.outgoing .wa-msg-bubble {
        background: #d9fdd3;
        color: #111b21;
    }

    .wa-msg-row.incoming .wa-msg-bubble {
        background: #202c33;
        color: #e9edef;
        border-top-left-radius: 2px;
    }

    [data-theme="light"] .wa-msg-row.incoming .wa-msg-bubble {
        background: #ffffff;
        color: #111b21;
    }

    .wa-msg-sender {
        font-size: 0.78rem;
        font-weight: 700;
        margin-bottom: 4px;
        color: var(--accent-blue);
    }
    .wa-msg-row.outgoing .wa-msg-sender {
        color: #25D366;
    }

    .wa-msg-text {
        white-space: pre-wrap;
        word-break: break-word;
    }

    .wa-msg-meta {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 4px;
        margin-top: 4px;
        font-size: 0.68rem;
        color: rgba(255, 255, 255, 0.6);
        float: right;
        margin-left: 12px;
    }

    [data-theme="light"] .wa-msg-row.outgoing .wa-msg-meta {
        color: rgba(0, 0, 0, 0.45);
    }

    .wa-msg-ticks {
        color: #53bdeb;
        font-size: 0.75rem;
    }

    /* Pinned Original Query Card */
    .wa-ticket-origin-card {
        background: linear-gradient(135deg, rgba(30, 41, 59, 0.9), rgba(15, 23, 42, 0.9));
        border: 1px solid rgba(56, 189, 248, 0.3);
        border-radius: 14px;
        padding: 16px;
        margin-bottom: 12px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.3);
    }
    [data-theme="light"] .wa-ticket-origin-card {
        background: #ffffff;
        border: 1px solid rgba(56, 189, 248, 0.4);
    }

    /* Chat Footer Input Area */
    .wa-chat-footer {
        padding: 12px 16px;
        background: var(--input-bg, var(--card-bg));
        backdrop-filter: blur(10px);
        border-top: 1px solid var(--glass-border);
        z-index: 10;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    [data-theme="light"] .wa-chat-footer {
        background: #f0f2f5;
        border-top: 1px solid rgba(0,0,0,0.08);
    }

    .wa-quick-chips {
        display: flex;
        gap: 8px;
        overflow-x: auto;
        padding-bottom: 4px;
    }
    .wa-quick-chips::-webkit-scrollbar { display: none; }

    .wa-chip {
        background: var(--surface-subtle);
        border: 1px solid var(--glass-border);
        color: var(--text-primary);
        padding: 4px 12px;
        border-radius: 16px;
        font-size: 0.78rem;
        font-weight: 500;
        white-space: nowrap;
        cursor: pointer;
        transition: all 0.2s;
    }
    .wa-chip:hover {
        background: #00a884;
        color: #ffffff;
        border-color: #00a884;
    }

    .wa-input-row {
        display: flex;
        align-items: flex-end;
        gap: 10px;
    }

    .wa-textarea-wrap {
        flex: 1;
        background: var(--input-bg, var(--card-bg));
        border: 1px solid var(--glass-border);
        border-radius: 20px;
        padding: 8px 16px;
        display: flex;
        align-items: center;
        transition: border-color 0.2s;
    }
    [data-theme="light"] .wa-textarea-wrap {
        background: #ffffff;
    }
    .wa-textarea-wrap:focus-within {
        border-color: #00a884;
    }

    .wa-input-textarea {
        width: 100%;
        background: transparent;
        border: none;
        color: var(--text-primary);
        font-size: 0.92rem;
        outline: none;
        resize: none;
        max-height: 100px;
        min-height: 24px;
        font-family: inherit;
        line-height: 1.4;
    }

    .wa-send-btn {
        width: 44px;
        height: 44px;
        border-radius: 50%;
        background: #00a884;
        color: #ffffff;
        border: none;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
        cursor: pointer;
        transition: transform 0.2s, background 0.2s;
        box-shadow: 0 4px 12px rgba(0, 168, 132, 0.4);
        flex-shrink: 0;
    }
    .wa-send-btn:hover {
        transform: scale(1.06);
        background: #008f70;
    }
    .wa-send-btn:active {
        transform: scale(0.95);
    }

    /* Mobile Back Button */
    .wa-mobile-back-btn {
        display: none;
        background: transparent;
        border: none;
        color: var(--text-primary);
        font-size: 1.2rem;
        cursor: pointer;
        padding: 4px 8px;
        margin-right: 4px;
    }

    /* Empty State Pane */
    .wa-empty-state {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        height: 100%;
        text-align: center;
        padding: 30px;
        color: var(--text-secondary);
    }
    .wa-empty-icon {
        width: 90px;
        height: 90px;
        border-radius: 50%;
        background: rgba(0, 168, 132, 0.15);
        color: #00a884;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2.8rem;
        margin-bottom: 20px;
        box-shadow: 0 8px 24px rgba(0, 168, 132, 0.2);
    }

    /* Mobile Floating Action Button */
    .wa-fab-btn {
        display: none;
        position: fixed;
        bottom: calc(84px + env(safe-area-inset-bottom, 0px));
        right: 16px;
        width: 52px;
        height: 52px;
        border-radius: 50%;
        background: linear-gradient(135deg, #00a884, #128c7e);
        color: #ffffff;
        border: none;
        box-shadow: 0 8px 24px rgba(0, 168, 132, 0.45);
        z-index: 999;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        cursor: pointer;
        transition: transform 0.2s;
        touch-action: manipulation;
    }
    .wa-fab-btn:active {
        transform: scale(0.92);
    }

    /* Responsive Mobile CSS */
    @media (max-width: 768px) {
        .wa-app-wrapper {
            height: calc(100dvh - 172px);
            min-height: 400px;
            border-radius: 18px;
            margin-bottom: 0;
            backdrop-filter: none;
            -webkit-backdrop-filter: none;
        }
        .wa-sidebar {
            width: 100%;
            min-width: 100%;
        }
        .wa-chat-pane {
            display: none;
            width: 100%;
            position: absolute;
            inset: 0;
            z-index: 100;
        }
        .wa-app-wrapper.mobile-chat-open .wa-sidebar {
            display: none;
        }
        .wa-app-wrapper.mobile-chat-open .wa-chat-pane {
            display: flex;
        }
        .wa-app-wrapper:not(.mobile-chat-open) + .wa-fab-btn {
            display: flex;
        }
        .wa-mobile-back-btn {
            display: block;
        }
        .wa-msg-row {
            max-width: 92%;
        }
        .wa-chat-header {
            padding: 10px 10px !important;
        }
        .wa-agent-info {
            gap: 8px !important;
        }
        .wa-agent-avatar {
            width: 36px !important;
            height: 36px !important;
            font-size: 1rem !important;
        }
        #waHeaderSubject {
            font-size: 0.90rem !important;
            max-width: 110px !important;
            white-space: nowrap !important;
            overflow: hidden !important;
            text-overflow: ellipsis !important;
        }
        #waHeaderMeta {
            font-size: 0.70rem !important;
            gap: 4px !important;
        }
        .wa-online-support-label {
            display: none !important;
        }
        #waSoundStyleSelect {
            max-width: 75px !important;
            font-size: 0.72rem !important;
            padding: 4px 6px !important;
        }
        #waSoundToggleBtn {
            padding: 4px 8px !important;
        }
    }
</style>

<div class="wa-app-wrapper" id="waAppWrapper">
    <!-- LEFT SIDEBAR: Conversations List -->
    <div class="wa-sidebar">
        <!-- Sidebar Header -->
        <div class="wa-sidebar-header">
            <div class="wa-user-badge">
                <div class="wa-avatar-circle">
                    {{ strtoupper(substr($subscriber->username, 0, 1)) }}
                </div>
                <div>
                    <div style="font-weight: 700; font-size: 0.95rem; color: var(--text-primary);">
                        Support Chats
                    </div>
                    <div style="font-size: 0.75rem; color: var(--text-secondary);">
                        {{ count($tickets) }} Active Thread{{ count($tickets) == 1 ? '' : 's' }}
                    </div>
                </div>
            </div>
            
            <div style="display:flex; gap:5px; flex-wrap:wrap;">
                <button onclick="openTroubleshooterModal()" class="btn" style="background:rgba(56, 189, 248, 0.12); color:var(--accent-blue); border:1px solid rgba(56, 189, 248, 0.3); padding:5px 9px; border-radius:8px; font-weight:600; display:inline-flex; align-items:center; gap:4px; font-size:0.74rem; white-space:nowrap;" title="Interactive Troubleshooter & FAQ">
                    <i class="fas fa-magic"></i> Troubleshoot
                </button>
                <button onclick="openNewTicketModal(event)" class="btn" style="background:#00a884; color:#fff; border:none; padding:5px 10px; border-radius:8px; font-weight:600; display:inline-flex; align-items:center; gap:4px; font-size:0.75rem; white-space:nowrap;" title="Start New Support Ticket">
                    <i class="fas fa-plus"></i> New
                </button>
            </div>
        </div>



        @php
            $activeTickets = $tickets->reject(function($t) { return strtolower($t->status) === 'closed'; });
            $closedTickets = $tickets->filter(function($t) { return strtolower($t->status) === 'closed'; });
        @endphp

        <!-- Search Bar -->
        <div class="wa-search-container">
            <div class="wa-search-input-wrap">
                <i class="fas fa-search"></i>
                <input type="text" id="waSearchInput" class="wa-search-input" placeholder="Search chats by subject or ID..." onkeyup="filterTickets()">
            </div>
        </div>

        <!-- Sidebar Sub-Tabs: Active vs Old History -->
        <div style="display:flex; padding:0 14px 10px 14px; border-bottom:1px solid var(--glass-border); gap:6px;">
            <button onclick="switchSidebarTab('active')" id="sidebarTabActive" class="btn" style="flex:1; padding:7px 8px; font-size:0.78rem; font-weight:600; border-radius:8px; background:rgba(0,168,132,0.2); color:#25D366; border:1px solid rgba(0,168,132,0.4); text-align:center;">
                Active Chats ({{ count($activeTickets) }})
            </button>
            <button onclick="switchSidebarTab('closed')" id="sidebarTabClosed" class="btn" style="flex:1; padding:7px 8px; font-size:0.78rem; font-weight:600; border-radius:8px; background:var(--surface-subtle); color:var(--text-secondary); border:1px solid var(--glass-border); text-align:center;">
                📜 Old History ({{ count($closedTickets) }})
            </button>
        </div>

        <!-- Ticket / Chat List -->
        <div class="wa-chats-list" id="waChatsList">
            <!-- ACTIVE CHATS SECTION -->
            <div id="activeChatsSection">
                @forelse($activeTickets as $index => $t)
                    @php
                        $lastComment = $t->comments->last();
                        $lastMsgText = $lastComment ? $lastComment->comment : $t->description;
                        $lastTime = $t->updated_at ? $t->updated_at->diffForHumans() : $t->created_at->diffForHumans();
                    @endphp
                    <div class="wa-chat-item {{ $index === 0 ? 'active' : '' }}" 
                         id="ticket-item-{{ $t->id }}" 
                         onclick="selectTicket({{ $t->id }})"
                         data-subject="{{ strtolower($t->subject) }}"
                         data-id="{{ $t->id }}">
                        <div class="wa-avatar-circle" style="background: linear-gradient(135deg, var(--accent-blue), var(--accent-purple)); font-size:0.95rem;">
                            #{{ $t->id }}
                        </div>
                        <div class="wa-chat-item-info">
                            <div class="wa-chat-item-top">
                                <span class="wa-chat-item-title">{{ $t->subject }}</span>
                                <span class="wa-chat-item-time">{{ $lastTime }}</span>
                            </div>
                            <div class="wa-chat-item-preview">
                                <span class="wa-badge wa-badge-{{ strtolower($t->status) }}">{{ $t->status }}</span>
                                <span style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">{{ $lastMsgText }}</span>
                            </div>
                        </div>
                    </div>
                @empty
                    <div style="text-align:center; padding:30px 16px; color:var(--text-secondary);">
                        <i class="fas fa-comments" style="font-size:2rem; opacity:0.3; margin-bottom:8px;"></i>
                        <div style="font-weight:600; margin-bottom:4px; font-size:0.9rem;">No Active Support Chats</div>
                        <div style="font-size:0.8rem; margin-bottom:14px;">Need help? Start a new ticket now.</div>
                        <button onclick="openNewTicketModal(event)" class="btn" style="background:#00a884; color:#fff; border:none; padding:7px 14px; border-radius:8px; font-size:0.82rem; font-weight:600;">
                            <i class="fas fa-plus"></i> Open New Chat
                        </button>
                    </div>
                @endforelse
            </div>

            <!-- CLOSED OLD CHATS HISTORY SECTION -->
            <div id="closedChatsSection" style="display:none;">
                @forelse($closedTickets as $index => $t)
                    @php
                        $lastComment = $t->comments->last();
                        $lastMsgText = $lastComment ? $lastComment->comment : $t->description;
                        $lastTime = $t->updated_at ? $t->updated_at->diffForHumans() : $t->created_at->diffForHumans();
                    @endphp
                    <div class="wa-chat-item" 
                         id="ticket-item-{{ $t->id }}" 
                         onclick="selectTicket({{ $t->id }})"
                         data-subject="{{ strtolower($t->subject) }}"
                         data-id="{{ $t->id }}">
                        <div class="wa-avatar-circle" style="background: rgba(148, 163, 184, 0.2); color:var(--text-muted); font-size:0.95rem;">
                            #{{ $t->id }}
                        </div>
                        <div class="wa-chat-item-info">
                            <div class="wa-chat-item-top">
                                <span class="wa-chat-item-title" style="color:var(--text-secondary);">{{ $t->subject }}</span>
                                <span class="wa-chat-item-time">{{ $lastTime }}</span>
                            </div>
                            <div class="wa-chat-item-preview">
                                <span class="wa-badge wa-badge-closed">Closed</span>
                                <span style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">{{ $lastMsgText }}</span>
                            </div>
                        </div>
                    </div>
                @empty
                    <div style="text-align:center; padding:30px 16px; color:var(--text-secondary);">
                        <i class="fas fa-history" style="font-size:2rem; opacity:0.3; margin-bottom:8px;"></i>
                        <div style="font-weight:600; font-size:0.9rem;">No Closed Chat History</div>
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- RIGHT CHAT PANE -->
    <div class="wa-chat-pane" id="waChatPane">
        <div class="wa-wallpaper-overlay"></div>

        <!-- Chat Header -->
        <div class="wa-chat-header" id="waChatHeader" style="display:none;">
            <div style="display:flex; align-items:center;">
                <button class="wa-mobile-back-btn" onclick="backToChatsList()" title="Back to chats">
                    <i class="fas fa-arrow-left"></i>
                </button>
                <div class="wa-agent-info">
                    <div class="wa-agent-avatar">
                        <i class="fas fa-headset"></i>
                        <div class="wa-status-dot"></div>
                    </div>
                    <div>
                        <div style="font-weight:700; font-size:1rem; color:var(--text-primary);" id="waHeaderSubject">
                            Ticket Subject
                        </div>
                        <div style="font-size:0.76rem; color:var(--text-secondary); display:flex; align-items:center; gap:8px;" id="waHeaderMeta">
                            <span id="waHeaderStatusPill" class="wa-badge wa-badge-open">Open</span>
                            <span>•</span>
                            <span id="waHeaderId">#00</span>
                            <span class="wa-online-support-label">•</span>
                            <span class="wa-online-support-label" style="color:#10b981; font-weight:600;"><i class="fas fa-circle" style="font-size:0.5rem; vertical-align:middle;"></i> Online Support</span>
                        </div>
                    </div>
                </div>
            </div>

            <div style="display:flex; align-items:center; gap:6px;">
                <select id="waSoundStyleSelect" onchange="changeSoundStyle(this.value)" style="background:var(--input-bg, var(--card-bg)); color:var(--text-primary); border:1px solid var(--glass-border); padding:6px 8px; border-radius:8px; font-size:0.78rem; outline:none; cursor:pointer;" title="Choose Notification Sound Style">
                    <option value="wa_bell">🔔 Bell</option>
                    <option value="wa_pop">💦 Water Pop</option>
                    <option value="ios_tritone">🎶 Tri-Tone</option>
                    <option value="classic">🎵 Chime</option>
                </select>
                <button onclick="toggleSound()" class="btn" id="waSoundToggleBtn" style="background:var(--surface-subtle); color:var(--text-primary); border:1px solid var(--glass-border); padding:6px 10px; border-radius:8px; font-size:0.85rem;" title="Sound Notifications: ON">
                    <i class="fas fa-volume-up" id="waSoundIcon" style="color:#10b981;"></i>
                </button>
                <button onclick="refreshCurrentChat()" class="btn" style="background:var(--surface-subtle); color:var(--text-primary); border:1px solid var(--glass-border); padding:6px 10px; border-radius:8px; font-size:0.85rem;" title="Refresh Chat">
                    <i class="fas fa-sync-alt" id="refreshSpinIcon"></i>
                </button>
            </div>
        </div>

        <!-- Messages Body Canvas -->
        <div class="wa-chat-body" id="waChatBody">
            <div class="wa-empty-state" id="waEmptyState">
                <div class="wa-empty-icon">
                    <i class="fab fa-whatsapp"></i>
                </div>
                <h3 style="margin-bottom:8px; color:var(--text-primary); font-size:1.3rem;">Welcome to Customer Support</h3>
                <p style="max-width:400px; line-height:1.5; font-size:0.9rem; margin-bottom:20px;">
                    Select a support ticket from the sidebar or start a new chat to get instant help from our technicians.
                </p>
                <button onclick="openNewTicketModal(event)" class="btn" style="background:#00a884; color:#fff; border:none; padding:10px 20px; border-radius:10px; font-size:0.95rem; font-weight:600; box-shadow:0 4px 15px rgba(0,168,132,0.3);">
                    <i class="fas fa-plus"></i> Open New Support Ticket
                </button>
            </div>
        </div>

        <!-- Closed Ticket Notice Banner -->
        <div id="waClosedNoticeBanner" style="display:none; padding:12px 18px; background:var(--card-bg); backdrop-filter:blur(10px); border-top:1px solid var(--glass-border); color:var(--text-secondary); font-size:0.85rem; align-items:center; justify-content:space-between; z-index:10;">
            <span style="display:flex; align-items:center; gap:8px;">
                <i class="fas fa-lock" style="color:var(--text-secondary);"></i> This ticket is <strong>Closed</strong>. Read-only mode.
            </span>
            <button onclick="openNewTicketModal(event)" class="btn" style="background:#00a884; color:#fff; border:none; padding:6px 14px; font-size:0.8rem; border-radius:8px; font-weight:600; white-space:nowrap;">
                <i class="fas fa-plus"></i> Open New Chat
            </button>
        </div>

        <!-- Chat Input Footer -->
        <div class="wa-chat-footer" id="waChatFooter" style="display:none;">
            <!-- Attachment Preview Container -->
            <div id="attachmentPreviewBar" style="display:none; padding:8px 12px; background:rgba(0,168,132,0.15); border:1px solid rgba(0,168,132,0.3); border-radius:10px; font-size:0.82rem; color:#00a884; align-items:center; justify-content:space-between;">
                <div style="display:flex; align-items:center; gap:8px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                    <i class="fas fa-image"></i> <span id="attachmentFileName">photo.jpg</span>
                </div>
                <button onclick="clearAttachmentPreview()" style="background:transparent; border:none; color:var(--text-secondary); cursor:pointer; font-size:0.9rem;">✕</button>
            </div>

            <!-- Quick Chips -->
            <div class="wa-quick-chips">
                <div class="wa-chip" onclick="insertQuickChip('⚡ High Priority Update: ')">⚡ High Priority</div>
                <div class="wa-chip" onclick="insertQuickChip('🌐 Internet connection is down/slow.')">🌐 Internet Issue</div>
                <div class="wa-chip" onclick="insertQuickChip('👍 Thanks for the update, checking now!')">👍 Thanks!</div>
                <div class="wa-chip" onclick="insertQuickChip('📞 Please request staff to call me back.')">📞 Request Call</div>
            </div>

            <div class="wa-input-row">
                <label for="waAttachmentInput" title="Attach Photo or Screenshot" style="width:40px; height:40px; border-radius:50%; background:var(--surface-subtle); display:flex; align-items:center; justify-content:center; cursor:pointer; color:var(--text-secondary); transition:all 0.2s; flex-shrink:0;">
                    <i class="fas fa-paperclip" style="font-size:1.1rem;"></i>
                </label>
                <input type="file" id="waAttachmentInput" accept="image/*,.pdf,.doc,.docx" style="display:none;" onchange="handleFileSelect(event)">

                <div class="wa-textarea-wrap">
                    <textarea id="waMessageInput" class="wa-input-textarea" placeholder="Type a message..." rows="1" onkeydown="handleKeyDown(event)"></textarea>
                </div>
                <button class="wa-send-btn" onclick="sendChatMessage()" title="Send Message (Enter)">
                    <i class="fas fa-paper-plane"></i>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Mobile Floating Action Button -->
<button class="wa-fab-btn" onclick="openNewTicketModal(event)" title="Create New Support Ticket">
    <i class="fas fa-plus"></i>
</button>

<!-- NEW TICKET MODAL -->
<div id="waNewTicketModal" class="modal">
    <div class="modal-content" style="max-width: 500px; border-top: 4px solid #00a884;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
            <h2 style="margin:0; font-size:1.25rem; color:var(--text-primary);"><i class="fab fa-whatsapp" style="color:#00a884;"></i> Start New Support Chat</h2>
            <button onclick="closeNewTicketModal()" style="background:transparent; border:none; color:var(--text-secondary); font-size:1.2rem; cursor:pointer;">✕</button>
        </div>

        <form id="waNewTicketForm" onsubmit="handleNewTicketSubmit(event)">
            @csrf
            <div style="margin-bottom:16px;">
                <label style="display:block; color:var(--text-secondary); font-size:0.88rem; margin-bottom:6px; font-weight:600;">Issue Subject</label>
                <input type="text" id="newTicketSubject" name="subject" required class="wa-search-input" style="padding-left:14px; border-radius:8px;" placeholder="e.g., Slow speed / Router red light">
            </div>

            <div style="margin-bottom:16px;">
                <label style="display:block; color:var(--text-secondary); font-size:0.88rem; margin-bottom:6px; font-weight:600;">Priority Level</label>
                <select id="newTicketPriority" name="priority" style="width:100%; padding:10px 14px; background:var(--input-bg, var(--card-bg)); border:1px solid var(--glass-border); border-radius:8px; color:var(--text-primary);">
                    <option value="Low">Low Priority</option>
                    <option value="Medium" selected>Medium Priority</option>
                    <option value="High">High Priority (Urgent)</option>
                </select>
            </div>

            <div style="margin-bottom:20px;">
                <label style="display:block; color:var(--text-secondary); font-size:0.88rem; margin-bottom:6px; font-weight:600;">Problem Details</label>
                <textarea id="newTicketDescription" name="description" required rows="4" style="width:100%; padding:12px; background:var(--input-bg, var(--card-bg)); border:1px solid var(--glass-border); border-radius:8px; color:var(--text-primary); font-family:inherit; resize:vertical;" placeholder="Describe your issue in detail..."></textarea>
            </div>

            <div style="margin-bottom:16px;">
                <label style="display:block; color:var(--text-secondary); font-size:0.88rem; margin-bottom:6px; font-weight:600;">Attach Screenshot / File (Optional)</label>
                <input type="file" id="newTicketAttachment" name="attachment" accept="image/*,.pdf,.doc,.docx" class="wa-search-input" style="padding:8px 14px; border-radius:8px;">
            </div>

            <div style="display:flex; justify-content:flex-end; gap:10px;">
                <button type="button" onclick="closeNewTicketModal()" class="btn secondary">Cancel</button>
                <button type="submit" class="btn" style="background:#00a884; color:#fff; border:none; padding:10px 20px; border-radius:8px; font-weight:600;"><i class="fas fa-paper-plane"></i> Start Chat</button>
            </div>
        </form>
    </div>
</div>

<!-- INTERACTIVE TROUBLESHOOTER MODAL -->
<div id="waTroubleshooterModal" class="modal">
    <div class="modal-content" style="max-width: 520px; border-top: 4px solid var(--accent-blue);">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
            <h2 style="margin:0; font-size:1.2rem; color:var(--text-primary);"><i class="fas fa-magic" style="color:var(--accent-blue);"></i> Instant Self-Help Troubleshooter</h2>
            <button onclick="hideModal('waTroubleshooterModal')" style="background:transparent; border:none; color:var(--text-secondary); font-size:1.2rem; cursor:pointer;">✕</button>
        </div>

        <div style="font-size:0.85rem; color:var(--text-secondary); margin-bottom:16px;">Select the issue you are experiencing for quick step-by-step resolution:</div>

        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:10px; margin-bottom:18px;">
            <button onclick="loadTroubleshootSteps('wifi')" class="btn" style="padding:12px 10px; background:rgba(56, 189, 248, 0.1); border:1px solid rgba(56, 189, 248, 0.3); color:var(--accent-blue); border-radius:10px; text-align:left; font-size:0.82rem; font-weight:600;">
                📶 Wi-Fi / No Internet
            </button>
            <button onclick="loadTroubleshootSteps('speed')" class="btn" style="padding:12px 10px; background:rgba(129, 140, 248, 0.1); border:1px solid rgba(129, 140, 248, 0.3); color:var(--accent-purple); border-radius:10px; text-align:left; font-size:0.82rem; font-weight:600;">
                🚀 Slow Speed / Lag
            </button>
            <button onclick="loadTroubleshootSteps('los')" class="btn" style="padding:12px 10px; background:rgba(239, 68, 68, 0.1); border:1px solid rgba(239, 68, 68, 0.3); color:var(--danger); border-radius:10px; text-align:left; font-size:0.82rem; font-weight:600;">
                🔴 Red Light / Cable Fault
            </button>
            <button onclick="loadTroubleshootSteps('billing')" class="btn" style="padding:12px 10px; background:rgba(245, 158, 11, 0.1); border:1px solid rgba(245, 158, 11, 0.3); color:var(--warning); border-radius:10px; text-align:left; font-size:0.82rem; font-weight:600;">
                💳 Recharge / Payment
            </button>
        </div>

        <div id="troubleshootGuideBox" style="background:var(--card-bg); border:1px solid var(--glass-border); padding:14px; border-radius:12px; margin-bottom:18px; display:none;">
            <h4 id="guideTitle" style="margin-top:0; margin-bottom:8px; color:var(--text-primary); font-size:0.95rem;">-</h4>
            <div id="guideSteps" style="font-size:0.85rem; color:var(--text-secondary); line-height:1.5;"></div>
        </div>

        <div style="display:flex; justify-content:space-between; align-items:center;">
            <button type="button" onclick="hideModal('waTroubleshooterModal')" class="btn secondary">Close</button>
            <button type="button" onclick="createTicketFromTroubleshooter()" class="btn" style="background:#00a884; color:#fff; border:none; padding:8px 16px; border-radius:8px; font-weight:600; font-size:0.85rem;">
                <i class="fas fa-ticket-alt"></i> Issue Not Solved? Open Ticket
            </button>
        </div>
    </div>
</div>

<!-- PHOTO LIGHTBOX MODAL -->
<div id="waImageLightboxModal" class="modal" onclick="hideModal('waImageLightboxModal')">
    <div style="position:relative; max-width:90vw; max-height:90vh;">
        <img id="lightboxImage" src="" alt="Enlarged Attachment" style="max-width:100%; max-height:85vh; border-radius:16px; box-shadow:0 20px 50px rgba(0,0,0,0.8); display:block; margin:auto;">
    </div>
</div>

<script>
    var activeTicketId = null;
    if (window.__waAutoPollTimer) {
        clearInterval(window.__waAutoPollTimer);
        window.__waAutoPollTimer = null;
    }
    var autoPollTimer = null;
    var isSubmitting = false;
    var seenMessageIds = new Set();
    var soundMuted = localStorage.getItem('waSoundMuted') === 'true';
    var soundStyle = localStorage.getItem('waSoundStyle') || 'wa_bell';
    var audioCtx = window.__waAudioCtx || null;
    var currentTroubleshootCategory = 'wifi';

    if (!window.__waBeforeNavBound) {
        window.__waBeforeNavBound = true;
        document.addEventListener('spa:before-navigate', function () {
            if (window.__waAutoPollTimer) {
                clearInterval(window.__waAutoPollTimer);
                window.__waAutoPollTimer = null;
            }
        });
    }

    function initSupportPage() {
        const soundSelect = document.getElementById('waSoundStyleSelect');
        if (soundSelect) soundSelect.value = soundStyle;
        updateSoundBtnUI();

        document.addEventListener('click', initAudioContext, { once: true });

        const firstActiveItem = document.querySelector('#activeChatsSection .wa-chat-item');
        if (firstActiveItem) {
            const ticketId = firstActiveItem.getAttribute('data-id');
            selectTicket(ticketId);
        } else {
            const firstClosedItem = document.querySelector('#closedChatsSection .wa-chat-item');
            if (firstClosedItem) {
                switchSidebarTab('closed');
                const ticketId = firstClosedItem.getAttribute('data-id');
                selectTicket(ticketId);
            }
        }

        const textarea = document.getElementById('waMessageInput');
        if (textarea) {
            textarea.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = (this.scrollHeight) + 'px';
            });
        }

        // Handle ?subject=... deep link (e.g. "Request Plan Change" from Plans page)
        const prefillSubject = new URLSearchParams(window.location.search).get('subject');
        if (prefillSubject) {
            const subjInput = document.getElementById('newTicketSubject');
            const descInput = document.getElementById('newTicketDescription');
            if (subjInput) subjInput.value = prefillSubject;
            if (descInput && !descInput.value.trim()) {
                descInput.value = `Please assist with: ${prefillSubject}`;
            }
            openNewTicketModal();
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initSupportPage);
    } else {
        initSupportPage();
    }

    function switchSidebarTab(tab) {
        const activeSec = document.getElementById('activeChatsSection');
        const closedSec = document.getElementById('closedChatsSection');
        const btnActive = document.getElementById('sidebarTabActive');
        const btnClosed = document.getElementById('sidebarTabClosed');

        if (tab === 'active') {
            if (activeSec) activeSec.style.display = 'block';
            if (closedSec) closedSec.style.display = 'none';
            if (btnActive) {
                btnActive.style.background = 'rgba(0,168,132,0.2)';
                btnActive.style.color = '#25D366';
                btnActive.style.borderColor = 'rgba(0,168,132,0.4)';
            }
            if (btnClosed) {
                btnClosed.style.background = 'rgba(255,255,255,0.05)';
                btnClosed.style.color = 'var(--text-secondary)';
                btnClosed.style.borderColor = 'var(--glass-border)';
            }
        } else {
            if (activeSec) activeSec.style.display = 'none';
            if (closedSec) closedSec.style.display = 'block';
            if (btnClosed) {
                btnClosed.style.background = 'rgba(148, 163, 184, 0.2)';
                btnClosed.style.color = '#94a3b8';
                btnClosed.style.borderColor = 'rgba(148, 163, 184, 0.4)';
            }
            if (btnActive) {
                btnActive.style.background = 'rgba(255,255,255,0.05)';
                btnActive.style.color = 'var(--text-secondary)';
                btnActive.style.borderColor = 'var(--glass-border)';
            }
        }
    }

    function initAudioContext() {
        if (!audioCtx) {
            try {
                audioCtx = new (window.AudioContext || window.webkitAudioContext)();
            } catch (e) {}
        } else if (audioCtx.state === 'suspended') {
            audioCtx.resume();
        }
    }

    function handleFileSelect(e) {
        const file = e.target.files[0];
        const bar = document.getElementById('attachmentPreviewBar');
        const nameSpan = document.getElementById('attachmentFileName');
        if (file && bar && nameSpan) {
            nameSpan.textContent = file.name;
            bar.style.display = 'flex';
        }
    }

    function clearAttachmentPreview() {
        const input = document.getElementById('waAttachmentInput');
        const bar = document.getElementById('attachmentPreviewBar');
        if (input) input.value = '';
        if (bar) bar.style.display = 'none';
    }

    function openLightbox(url) {
        const img = document.getElementById('lightboxImage');
        if (img) img.src = url;
        showModal('waImageLightboxModal');
    }

    function formatMessageComment(commentText) {
        if (!commentText) return '';
        let escaped = escapeHtml(commentText);

        const attachmentRegex = /\[attachment:(https?:\/\/[^\]]+)\]/gi;
        escaped = escaped.replace(attachmentRegex, function(match, url) {
            const isImg = /\.(jpeg|jpg|gif|png|webp)(\?.*)?$/i.test(url);
            if (isImg) {
                return `<div class="wa-msg-attachment-box" style="margin-top: 8px;">
                    <img src="${url}" alt="Photo Attachment" onclick="openLightbox('${url}')" style="max-width: 100%; max-height: 220px; border-radius: 10px; cursor: pointer; display: block; border: 1px solid var(--border-color); box-shadow: 0 4px 12px rgba(0,0,0,0.3);">
                </div>`;
            } else {
                return `<div class="wa-msg-attachment-box" style="margin-top: 8px;">
                    <a href="${url}" target="_blank" download style="display: inline-flex; align-items: center; gap: 8px; background: var(--surface-subtle); padding: 8px 12px; border-radius: 8px; color: var(--accent-blue); text-decoration: none; font-size: 0.85rem;">
                        <i class="fas fa-file-download" style="font-size: 1.1rem;"></i> Download Attachment
                    </a>
                </div>`;
            }
        });
        return escaped;
    }

    function openTroubleshooterModal() {
        loadTroubleshootSteps('wifi');
        showModal('waTroubleshooterModal');
    }

    function loadTroubleshootSteps(cat) {
        currentTroubleshootCategory = cat;
        const box = document.getElementById('troubleshootGuideBox');
        const title = document.getElementById('guideTitle');
        const steps = document.getElementById('guideSteps');
        if (!box || !title || !steps) return;

        box.style.display = 'block';

        if (cat === 'wifi') {
            title.innerHTML = '📶 Wi-Fi / No Internet Diagnostic Steps';
            steps.innerHTML = `
                <ol style="padding-left:18px; margin:0;">
                    <li><strong>Power Cycle Router</strong>: Unplug the router power adapter, wait 30 seconds, and plug it back in.</li>
                    <li><strong>Check Fiber Cable</strong>: Ensure the fiber patch cord cable is firmly connected without sharp bends.</li>
                    <li><strong>Verify Subscription</strong>: Check your dashboard to make sure your monthly account has not expired.</li>
                </ol>
            `;
        } else if (cat === 'speed') {
            title.innerHTML = '🚀 Slow Speed / Buffering Troubleshooting';
            steps.innerHTML = `
                <ol style="padding-left:18px; margin:0;">
                    <li><strong>Test Speed on Ethernet</strong>: Connect your PC via LAN cable or stand within 5 feet of the 5GHz Wi-Fi router.</li>
                    <li><strong>Pause Background Downloads</strong>: Ensure no background torrents, OS updates, or cloud syncs are running.</li>
                    <li><strong>Clear Browser Cache</strong>: Clear browser cache or test on speedtest.net.</li>
                </ol>
            `;
        } else if (cat === 'los') {
            title.innerHTML = '🔴 Red Light (LOS) Fiber Line Fault';
            steps.innerHTML = `
                <ol style="padding-left:18px; margin:0;">
                    <li><strong>Inspect Optical Fiber Cable</strong>: Check if the thin yellow cable behind your router is cut, damaged, or disconnected.</li>
                    <li><strong>Do Not Bend Fiber Wire</strong>: Optical fiber wires break easily if twisted tightly.</li>
                    <li>If the LOS light remains solid red, a field technician must fix the physical fiber drop line.</li>
                </ol>
            `;
        } else if (cat === 'billing') {
            title.innerHTML = '💳 Recharge & Payment Verification';
            steps.innerHTML = `
                <ol style="padding-left:18px; margin:0;">
                    <li><strong>Check Billing History</strong>: View payment receipts under the Billing & Payments tab.</li>
                    <li><strong>Instant Auto-Activation</strong>: Online payments usually activate your connection within 2 minutes.</li>
                    <li>If amount was deducted but plan did not renew, provide your UTR / Transaction ID below.</li>
                </ol>
            `;
        }
    }

    function createTicketFromTroubleshooter() {
        hideModal('waTroubleshooterModal');
        const subjects = {
            'wifi': 'Wi-Fi Connected but No Internet Access',
            'speed': 'Slow Internet Speeds & High Latency',
            'los': 'Fiber Optical Cable LOS Red Light Fault',
            'billing': 'Payment Deducted but Subscription Pending'
        };
        const priorities = {
            'wifi': 'Medium',
            'speed': 'Medium',
            'los': 'High',
            'billing': 'High'
        };

        const subjectInput = document.getElementById('newTicketSubject');
        const prioritySelect = document.getElementById('newTicketPriority');
        const descInput = document.getElementById('newTicketDescription');

        if (subjectInput) subjectInput.value = subjects[currentTroubleshootCategory] || 'Technical Support Request';
        if (prioritySelect) prioritySelect.value = priorities[currentTroubleshootCategory] || 'Medium';
        if (descInput) descInput.value = `Attempted self-help troubleshooter steps for ${subjects[currentTroubleshootCategory] || 'issue'}. Problem persists, please assist.`;

        openNewTicketModal();
    }

    function changeSoundStyle(val) {
        soundStyle = val;
        localStorage.setItem('waSoundStyle', val);
        soundMuted = false;
        localStorage.setItem('waSoundMuted', 'false');
        updateSoundBtnUI();
        playNotificationSound();
        const names = {
            'wa_bell': '🔔 Bell',
            'wa_pop': '💦 Water Pop',
            'ios_tritone': '🎶 Tri-Tone',
            'classic': '🎵 Chime'
        };
        if (typeof toast === 'function') toast(`Sound set to ${names[val] || val}`);
    }

    function playNotificationSound() {
        if (soundMuted) return;

        try {
            initAudioContext();
            if (!audioCtx) return;

            const now = audioCtx.currentTime;

            if (soundStyle === 'wa_pop') {
                // Water Pop Sound
                const osc = audioCtx.createOscillator();
                const gain = audioCtx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(1400, now);
                osc.frequency.exponentialRampToValueAtTime(450, now + 0.08);
                gain.gain.setValueAtTime(0.5, now);
                gain.gain.exponentialRampToValueAtTime(0.001, now + 0.08);
                osc.connect(gain);
                gain.connect(audioCtx.destination);
                osc.start(now);
                osc.stop(now + 0.08);
            } else if (soundStyle === 'ios_tritone') {
                // iOS Marimba Tri-Tone
                const notes = [1046.50, 1318.51, 1567.98];
                notes.forEach((freq, idx) => {
                    const startTime = now + (idx * 0.08);
                    const osc = audioCtx.createOscillator();
                    const gain = audioCtx.createGain();
                    osc.type = 'triangle';
                    osc.frequency.setValueAtTime(freq, startTime);
                    gain.gain.setValueAtTime(0.35, startTime);
                    gain.gain.exponentialRampToValueAtTime(0.001, startTime + 0.22);
                    osc.connect(gain);
                    gain.connect(audioCtx.destination);
                    osc.start(startTime);
                    osc.stop(startTime + 0.22);
                });
            } else if (soundStyle === 'classic') {
                // Classic Ding-Dong
                const osc1 = audioCtx.createOscillator();
                const gain1 = audioCtx.createGain();
                osc1.type = 'sine';
                osc1.frequency.setValueAtTime(880, now);
                gain1.gain.setValueAtTime(0.4, now);
                gain1.gain.exponentialRampToValueAtTime(0.001, now + 0.25);
                osc1.connect(gain1);
                gain1.connect(audioCtx.destination);
                osc1.start(now);
                osc1.stop(now + 0.25);

                const osc2 = audioCtx.createOscillator();
                const gain2 = audioCtx.createGain();
                osc2.type = 'sine';
                osc2.frequency.setValueAtTime(1174.66, now + 0.12);
                gain2.gain.setValueAtTime(0.4, now + 0.12);
                gain2.gain.exponentialRampToValueAtTime(0.001, now + 0.45);
                osc2.connect(gain2);
                gain2.connect(audioCtx.destination);
                osc2.start(now + 0.12);
                osc2.stop(now + 0.45);
            } else {
                // Authentic WhatsApp Web Bell (Default)
                const osc1 = audioCtx.createOscillator();
                const gain1 = audioCtx.createGain();
                osc1.type = 'sine';
                osc1.frequency.setValueAtTime(1567.98, now);
                gain1.gain.setValueAtTime(0.4, now);
                gain1.gain.exponentialRampToValueAtTime(0.0001, now + 0.35);
                osc1.connect(gain1);
                gain1.connect(audioCtx.destination);
                osc1.start(now);
                osc1.stop(now + 0.35);

                const osc2 = audioCtx.createOscillator();
                const gain2 = audioCtx.createGain();
                osc2.type = 'sine';
                osc2.frequency.setValueAtTime(2093.00, now + 0.05);
                gain2.gain.setValueAtTime(0.35, now + 0.05);
                gain2.gain.exponentialRampToValueAtTime(0.0001, now + 0.5);
                osc2.connect(gain2);
                gain2.connect(audioCtx.destination);
                osc2.start(now + 0.05);
                osc2.stop(now + 0.5);
            }
        } catch (e) {
            console.log('Audio playback error:', e);
        }
    }

    function toggleSound() {
        soundMuted = !soundMuted;
        localStorage.setItem('waSoundMuted', soundMuted ? 'true' : 'false');
        updateSoundBtnUI();
        if (!soundMuted) {
            playNotificationSound();
            if (typeof toast === 'function') toast('🔔 Notification sound enabled');
        } else {
            if (typeof toast === 'function') toast('🔕 Notification sound muted');
        }
    }

    function updateSoundBtnUI() {
        const btn = document.getElementById('waSoundToggleBtn');
        const icon = document.getElementById('waSoundIcon');
        if (!btn || !icon) return;
        if (soundMuted) {
            icon.className = 'fas fa-volume-mute';
            icon.style.color = 'var(--danger)';
            btn.title = 'Sound Notifications: MUTED (Click to enable)';
        } else {
            icon.className = 'fas fa-volume-up';
            icon.style.color = '#10b981';
            btn.title = 'Sound Notifications: ON (Click to mute)';
        }
    }

    function selectTicket(id) {
        if (!id) return;
        activeTicketId = id;
        seenMessageIds.clear();

        // Highlight selected chat in sidebar
        document.querySelectorAll('.wa-chat-item').forEach(item => item.classList.remove('active'));
        const selectedItem = document.getElementById(`ticket-item-${id}`);
        if (selectedItem) selectedItem.classList.add('active');

        // On mobile: switch view to chat pane
        const wrapper = document.getElementById('waAppWrapper');
        wrapper.classList.add('mobile-chat-open');

        // Show chat components
        document.getElementById('waEmptyState').style.display = 'none';
        document.getElementById('waChatHeader').style.display = 'flex';
        document.getElementById('waChatFooter').style.display = 'flex';

        fetchMessages(id, true);

        // Reset & start auto polling for updates every 5 seconds
        if (window.__waAutoPollTimer) clearInterval(window.__waAutoPollTimer);
        window.__waAutoPollTimer = setInterval(() => {
            if (!document.getElementById('waChatBody')) {
                clearInterval(window.__waAutoPollTimer);
                window.__waAutoPollTimer = null;
                return;
            }
            if (activeTicketId) fetchMessages(activeTicketId, false);
        }, 5000);
        autoPollTimer = window.__waAutoPollTimer;
    }

    function fetchMessages(id, scrollBottom = false) {
        const spinIcon = document.getElementById('refreshSpinIcon');
        if (spinIcon) spinIcon.classList.add('fa-spin');

        fetch(`/portal/support/${id}/messages`)
            .then(res => res.json())
            .then(data => {
                if (spinIcon) spinIcon.classList.remove('fa-spin');
                if (!document.getElementById('waChatBody') || String(activeTicketId) !== String(id)) return;

                if (data.success) {
                    renderChatHeader(data.ticket);

                    let hasNewStaffMsg = false;
                    data.messages.forEach(msg => {
                        const msgKey = String(msg.id);
                        if (!seenMessageIds.has(msgKey)) {
                            seenMessageIds.add(msgKey);
                            if (msg.is_staff && !scrollBottom) {
                                hasNewStaffMsg = true;
                            }
                        }
                    });

                    renderMessageStream(data.ticket, data.messages);

                    if (hasNewStaffMsg) {
                        playNotificationSound();
                        if (typeof toast === 'function') {
                            toast('💬 New reply received from Support Staff!');
                        }
                        scrollToChatBottom();
                    } else if (scrollBottom) {
                        scrollToChatBottom();
                    }
                }
            })
            .catch(err => {
                if (spinIcon) spinIcon.classList.remove('fa-spin');
                console.error('Failed to load messages:', err);
            });
    }

    function renderChatHeader(ticket) {
        const subjEl = document.getElementById('waHeaderSubject');
        const idEl = document.getElementById('waHeaderId');
        const pill = document.getElementById('waHeaderStatusPill');
        if (subjEl) subjEl.textContent = ticket.subject;
        if (idEl) idEl.textContent = `#${ticket.id}`;
        if (pill) {
            pill.textContent = ticket.status;
            pill.className = `wa-badge wa-badge-${ticket.status.toLowerCase()}`;
        }

        const isClosed = (ticket.status || '').toLowerCase() === 'closed';
        const footer = document.getElementById('waChatFooter');
        const notice = document.getElementById('waClosedNoticeBanner');

        if (isClosed) {
            if (footer) footer.style.display = 'none';
            if (notice) notice.style.display = 'flex';
        } else {
            if (footer) footer.style.display = 'flex';
            if (notice) notice.style.display = 'none';
        }
    }

    function renderMessageStream(ticket, messages) {
        const chatBody = document.getElementById('waChatBody');
        
        let html = `
            <!-- Ticket Info Pinned Header Card -->
            <div class="wa-ticket-origin-card">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                    <span style="font-weight:700; font-size:0.88rem; color:#00a884;"><i class="fas fa-ticket-alt"></i> Ticket #${ticket.id} Details</span>
                    <span class="wa-badge wa-badge-${ticket.priority.toLowerCase()}">Priority: ${ticket.priority}</span>
                </div>
                <div style="font-weight:600; font-size:1.05rem; color:var(--text-primary); margin-bottom:6px;">${escapeHtml(ticket.subject)}</div>
                <div style="font-size:0.78rem; color:var(--text-secondary);"><i class="far fa-clock"></i> Opened on ${ticket.created_at_formatted}</div>
            </div>
            <div class="wa-date-divider"><span class="wa-date-chip">Ticket Conversation Started</span></div>
        `;

        messages.forEach(msg => {
            const isOutgoing = !msg.is_staff;
            const bubbleClass = isOutgoing ? 'outgoing' : 'incoming';

            html += `
                <div class="wa-msg-row ${bubbleClass}" id="msg-${msg.id}">
                    <div class="wa-msg-bubble">
                        <div class="wa-msg-sender">${escapeHtml(msg.sender_name)}</div>
                        <div class="wa-msg-text">${formatMessageComment(msg.comment)}</div>
                        <div class="wa-msg-meta">
                            <span>${msg.time}</span>
                            ${isOutgoing ? '<span class="wa-msg-ticks"><i class="fas fa-check-double"></i></span>' : ''}
                        </div>
                    </div>
                </div>
            `;
        });

        chatBody.innerHTML = html;
    }

    function sendChatMessage() {
        if (!activeTicketId || isSubmitting) return;

        const input = document.getElementById('waMessageInput');
        const attachmentInput = document.getElementById('waAttachmentInput');
        const text = input.value.trim();
        const file = attachmentInput ? attachmentInput.files[0] : null;

        if (!text && !file) return;

        isSubmitting = true;
        const csrfToken = '{{ csrf_token() }}';

        const formData = new FormData();
        formData.append('comment', text || (file ? 'Sent photo attachment' : ''));
        if (file) {
            formData.append('attachment', file);
        }

        input.value = '';
        input.style.height = 'auto';
        clearAttachmentPreview();

        fetch(`/portal/support/${activeTicketId}/reply-ajax`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            isSubmitting = false;
            if (data.success) {
                appendSingleMessage(data.message);
                scrollToChatBottom();
            } else {
                alert(data.message || 'Could not send reply.');
            }
        })
        .catch(err => {
            isSubmitting = false;
            console.error('Error sending message:', err);
        });
    }

    function appendSingleMessage(msg) {
        const chatBody = document.getElementById('waChatBody');
        if (!chatBody) return;
        seenMessageIds.add(String(msg.id));
        const isOutgoing = !msg.is_staff;
        const bubbleClass = isOutgoing ? 'outgoing' : 'incoming';

        const msgDiv = document.createElement('div');
        msgDiv.className = `wa-msg-row ${bubbleClass}`;
        msgDiv.id = `msg-${msg.id}`;
        msgDiv.innerHTML = `
            <div class="wa-msg-bubble">
                <div class="wa-msg-sender">${escapeHtml(msg.sender_name)}</div>
                <div class="wa-msg-text">${formatMessageComment(msg.comment)}</div>
                <div class="wa-msg-meta">
                    <span>${msg.time}</span>
                    ${isOutgoing ? '<span class="wa-msg-ticks"><i class="fas fa-check-double"></i></span>' : ''}
                </div>
            </div>
        `;
        chatBody.appendChild(msgDiv);
    }

    function scrollToChatBottom() {
        const chatBody = document.getElementById('waChatBody');
        chatBody.scrollTop = chatBody.scrollHeight;
    }

    function handleKeyDown(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendChatMessage();
        }
    }

    function insertQuickChip(chipText) {
        const input = document.getElementById('waMessageInput');
        input.value = chipText;
        input.focus();
    }

    function refreshCurrentChat() {
        if (activeTicketId) fetchMessages(activeTicketId, false);
    }

    function backToChatsList() {
        const wrapper = document.getElementById('waAppWrapper');
        wrapper.classList.remove('mobile-chat-open');
    }

    function filterTickets() {
        const query = document.getElementById('waSearchInput').value.toLowerCase().trim();
        const chatItems = document.querySelectorAll('.wa-chat-item');

        chatItems.forEach(item => {
            const subject = item.getAttribute('data-subject');
            const id = item.getAttribute('data-id');
            if (subject.includes(query) || id.includes(query)) {
                item.style.display = 'flex';
            } else {
                item.style.display = 'none';
            }
        });
    }

    function openNewTicketModal(e) {
        if (e && e.stopPropagation) e.stopPropagation();
        if (typeof showModal === 'function') {
            showModal('waNewTicketModal');
        } else {
            const el = document.getElementById('waNewTicketModal');
            if (el) {
                el.style.display = 'flex';
                setTimeout(() => el.classList.add('open'), 10);
            }
        }
    }

    function closeNewTicketModal() {
        if (typeof hideModal === 'function') {
            hideModal('waNewTicketModal');
        } else {
            const el = document.getElementById('waNewTicketModal');
            if (el) {
                el.classList.remove('open');
                setTimeout(() => el.style.display = 'none', 300);
            }
        }
    }

    function handleNewTicketSubmit(e) {
        e.preventDefault();
        if (isSubmitting) return;

        const form = document.getElementById('waNewTicketForm');
        const formData = new FormData(form);
        isSubmitting = true;
        const csrfToken = '{{ csrf_token() }}';

        fetch('{{ route("portal.support.store.ajax") }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: formData
        })
        .then(res => {
            if (!res.ok) {
                return res.json().then(err => { throw err; });
            }
            return res.json();
        })
        .then(data => {
            isSubmitting = false;
            if (data.success) {
                closeNewTicketModal();
                if (typeof toast === 'function') toast('Support ticket created successfully!');
                setTimeout(() => window.location.reload(), 500);
            } else {
                if (typeof toast === 'function') {
                    toast(data.message || 'Could not create support ticket.', true);
                } else {
                    alert(data.message || 'Could not create support ticket.');
                }
            }
        })
        .catch(err => {
            isSubmitting = false;
            console.error('Error creating ticket:', err);
            const msg = (err && err.message) ? err.message : 'An error occurred while creating ticket.';
            if (typeof toast === 'function') {
                toast(msg, true);
            } else {
                alert(msg);
            }
        });
    }

    function escapeHtml(str) {
        if (!str) return '';
        return str
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }
</script>
@endsection
