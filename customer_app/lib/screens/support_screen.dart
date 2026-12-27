import 'dart:convert';
import 'package:material_ui/material_ui.dart';
import 'package:image_picker/image_picker.dart';
import 'package:url_launcher/url_launcher.dart';
import '../core/app_theme.dart';
import '../models/customer_models.dart';
import '../state/customer_app_state.dart';
import '../widgets/native_ui.dart';

class SupportScreen extends StatefulWidget {
  final CustomerAppState state;

  const SupportScreen({super.key, required this.state});

  @override
  State<SupportScreen> createState() => _SupportScreenState();
}

class _SupportScreenState extends State<SupportScreen> {
  bool _loading = false;
  String? _error;
  String _filter = 'All';

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      await widget.state.refreshTickets();
    } catch (e) {
      _error = e.toString();
    }
    if (mounted) setState(() => _loading = false);
  }

  Future<void> _openCreateSheet() async {
    final created = await showModalBottomSheet<CustomerTicket>(
      context: context,
      isScrollControlled: true,
      builder: (_) => _CreateTicketSheet(state: widget.state),
    );
    if (!mounted || created == null) return;
    await _load();
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text('Ticket #${created.id} submitted!'),
        backgroundColor: AppTheme.emerald,
      ),
    );
  }

  Future<void> _openChat(CustomerTicket ticket) async {
    await Navigator.of(context).push(
      MaterialPageRoute(
        builder: (_) => TicketChatScreen(state: widget.state, ticket: ticket),
      ),
    );
    if (mounted) _load();
  }

  @override
  Widget build(BuildContext context) {
    final all = widget.state.tickets;
    final filtered = _filter == 'All'
        ? all
        : (_filter == 'Open'
            ? all.where((t) => !t.isClosed && t.status.toLowerCase() != 'resolved').toList()
            : all.where((t) => t.isClosed || t.status.toLowerCase() == 'resolved').toList());

    return Scaffold(
      body: RefreshIndicator(
        onRefresh: _load,
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 88),
          children: [
            Row(
              children: [
                for (final f in const ['All', 'Open', 'Closed'])
                  Padding(
                    padding: const EdgeInsets.only(right: 8),
                    child: ChoiceChip(
                      label: Text(f),
                      selected: _filter == f,
                      onSelected: (_) => setState(() => _filter = f),
                    ),
                  ),
                const Spacer(),
                ElevatedButton.icon(
                  key: const ValueKey('new_ticket_btn'),
                  onPressed: _openCreateSheet,
                  icon: const Icon(Icons.add_rounded, size: 18),
                  label: const Text('New Ticket'),
                ),
              ],
            ),
            const SizedBox(height: 14),
            if (_loading && all.isEmpty)
              const Padding(
                padding: EdgeInsets.all(40),
                child: Center(child: CircularProgressIndicator()),
              )
            else if (_error != null && all.isEmpty)
              TactileCard(child: Text(_error!, style: const TextStyle(color: AppTheme.crimson)))
            else if (filtered.isEmpty)
              const TactileCard(
                child: Padding(
                  padding: EdgeInsets.all(24),
                  child: Text(
                    'No support tickets match this filter. Tap New Ticket anytime if you need assistance.',
                    textAlign: TextAlign.center,
                  ),
                ),
              )
            else
              for (final t in filtered)
                Padding(
                  padding: const EdgeInsets.only(bottom: 10),
                  child: TactileCard(
                    onTap: () => _openChat(t),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        Row(
                          children: [
                            Expanded(
                              child: Text(
                                '#${t.id} • ${t.subject}',
                                style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 14.5),
                              ),
                            ),
                            StatusPill(
                              label: t.status,
                              color: AppTheme.statusColor(t.status),
                            ),
                          ],
                        ),
                        const SizedBox(height: 6),
                        Text(
                          t.description,
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                          style: TextStyle(fontSize: 12.5, color: AppTheme.mutedOf(context)),
                        ),
                        const SizedBox(height: 10),
                        Row(
                          children: [
                            StatusPill(
                              label: '${t.priority} Priority',
                              color: t.priority.toLowerCase() == 'high'
                                  ? AppTheme.crimson
                                  : AppTheme.cyan,
                            ),
                            const SizedBox(width: 8),
                            Text(
                              '${t.commentsCount} replies',
                              style: TextStyle(fontSize: 11.5, color: AppTheme.mutedOf(context)),
                            ),
                            const Spacer(),
                            Text(
                              t.updatedHuman ?? '',
                              style: TextStyle(fontSize: 11.5, color: AppTheme.mutedOf(context)),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                ),
          ],
        ),
      ),
    );
  }
}

class _CreateTicketSheet extends StatefulWidget {
  final CustomerAppState state;

  const _CreateTicketSheet({required this.state});

  @override
  State<_CreateTicketSheet> createState() => _CreateTicketSheetState();
}

class _CreateTicketSheetState extends State<_CreateTicketSheet> {
  final _formKey = GlobalKey<FormState>();
  final _subjectCtrl = TextEditingController();
  final _descCtrl = TextEditingController();
  String _priority = 'Medium';
  String? _attachmentBase64;
  String? _attachmentName;
  bool _submitting = false;
  String? _err;

  @override
  void dispose() {
    _subjectCtrl.dispose();
    _descCtrl.dispose();
    super.dispose();
  }

  Future<void> _pickPhoto() async {
    try {
      final picked = await ImagePicker().pickImage(
        source: ImageSource.gallery,
        maxWidth: 1280,
        imageQuality: 78,
      );
      if (picked == null) return;
      final bytes = await picked.readAsBytes();
      if (!mounted) return;
      setState(() {
        _attachmentBase64 = base64Encode(bytes);
        _attachmentName = picked.name;
      });
    } catch (_) {}
  }

  Future<void> _submit() async {
    if (!(_formKey.currentState?.validate() ?? false)) return;
    setState(() {
      _submitting = true;
      _err = null;
    });
    try {
      final created = await widget.state.api.createTicket(
        subject: _subjectCtrl.text.trim(),
        description: _descCtrl.text.trim(),
        priority: _priority,
        attachmentBase64: _attachmentBase64,
      );
      if (!mounted) return;
      Navigator.of(context).pop(created);
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _submitting = false;
        _err = e.toString();
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final inset = MediaQuery.viewInsetsOf(context).bottom;
    return SafeArea(
      child: SingleChildScrollView(
        padding: EdgeInsets.fromLTRB(20, 8, 20, inset + 24),
        child: Form(
          key: _formKey,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              const Text(
                'Raise Support Ticket',
                style: TextStyle(fontSize: 18, fontWeight: FontWeight.w900),
              ),
              const SizedBox(height: 12),
              if (_err != null) ...[
                Text(_err!, style: const TextStyle(color: AppTheme.crimson, fontSize: 12.5)),
                const SizedBox(height: 8),
              ],
              TextFormField(
                controller: _subjectCtrl,
                decoration: const InputDecoration(
                  labelText: 'Subject *',
                  hintText: 'e.g. Slow speed / Red LOS light on ONT',
                ),
                validator: (v) => (v == null || v.trim().isEmpty) ? 'Subject is required' : null,
              ),
              const SizedBox(height: 12),
              TextFormField(
                controller: _descCtrl,
                maxLines: 4,
                decoration: const InputDecoration(
                  labelText: 'Describe the issue *',
                ),
                validator: (v) => (v == null || v.trim().isEmpty) ? 'Description is required' : null,
              ),
              const SizedBox(height: 12),
              Wrap(
                spacing: 8,
                children: [
                  for (final p in const ['Low', 'Medium', 'High'])
                    ChoiceChip(
                      label: Text(p),
                      selected: _priority == p,
                      onSelected: (_) => setState(() => _priority = p),
                    ),
                ],
              ),
              const SizedBox(height: 12),
              OutlinedButton.icon(
                onPressed: _pickPhoto,
                icon: const Icon(Icons.attach_file_rounded, size: 18),
                label: Text(_attachmentName != null ? 'Attached: $_attachmentName' : 'Attach Screenshot (Optional)'),
              ),
              const SizedBox(height: 14),
              ElevatedButton(
                onPressed: _submitting ? null : _submit,
                child: Text(_submitting ? 'Submitting...' : 'Submit Support Ticket'),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class TicketChatScreen extends StatefulWidget {
  final CustomerAppState state;
  final CustomerTicket ticket;

  const TicketChatScreen({
    super.key,
    required this.state,
    required this.ticket,
  });

  @override
  State<TicketChatScreen> createState() => _TicketChatScreenState();
}

class _TicketChatScreenState extends State<TicketChatScreen> {
  final _replyCtrl = TextEditingController();
  List<TicketChatMessage> _messages = const [];
  bool _loading = true;
  bool _sending = false;
  String? _replyAttachmentB64;

  static final RegExp _attachRx = RegExp(r'\[attachment:(https?://[^\]]+)\]', caseSensitive: false);

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _replyCtrl.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    try {
      final msgs = await widget.state.api.fetchTicketMessages(widget.ticket.id);
      if (!mounted) return;
      setState(() {
        _messages = msgs;
        _loading = false;
      });
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _pickReplyImage() async {
    try {
      final picked = await ImagePicker().pickImage(
        source: ImageSource.gallery,
        maxWidth: 1280,
        imageQuality: 78,
      );
      if (picked == null) return;
      final bytes = await picked.readAsBytes();
      if (!mounted) return;
      setState(() => _replyAttachmentB64 = base64Encode(bytes));
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Photo ready: ${picked.name}')),
      );
    } catch (_) {}
  }

  Future<void> _sendReply() async {
    final text = _replyCtrl.text.trim();
    if (text.isEmpty || _sending) return;
    setState(() => _sending = true);
    try {
      final msg = await widget.state.api.replyTicket(
        widget.ticket.id,
        text,
        attachmentBase64: _replyAttachmentB64,
      );
      if (!mounted) return;
      _replyCtrl.clear();
      setState(() {
        _messages = [..._messages, msg];
        _replyAttachmentB64 = null;
        _sending = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() => _sending = false);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.toString()), backgroundColor: AppTheme.crimson),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text('Ticket #${widget.ticket.id}'),
        actions: [
          Padding(
            padding: const EdgeInsets.only(right: 12),
            child: Center(
              child: StatusPill(
                label: widget.ticket.status,
                color: AppTheme.statusColor(widget.ticket.status),
              ),
            ),
          ),
        ],
      ),
      body: Column(
        children: [
          Container(
            width: double.infinity,
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
            color: AppTheme.surfaceOf(context),
            child: Text(
              widget.ticket.subject,
              style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 14),
            ),
          ),
          Expanded(
            child: _loading
                ? const Center(child: CircularProgressIndicator())
                : RefreshIndicator(
                    onRefresh: _load,
                    child: ListView.builder(
                      padding: const EdgeInsets.all(16),
                      itemCount: _messages.length,
                      itemBuilder: (context, i) {
                        final m = _messages[i];
                        final alignRight = !m.isStaff;
                        final attachUrls = _attachRx
                            .allMatches(m.comment)
                            .map((match) => match.group(1)!)
                            .toList();
                        final cleanText = m.comment.replaceAll(_attachRx, '').trim();
                        return Align(
                          alignment: alignRight ? Alignment.centerRight : Alignment.centerLeft,
                          child: Container(
                            constraints: BoxConstraints(
                              maxWidth: MediaQuery.sizeOf(context).width * 0.78,
                            ),
                            margin: const EdgeInsets.only(bottom: 10),
                            padding: const EdgeInsets.all(12),
                            decoration: BoxDecoration(
                              gradient: alignRight ? AppTheme.accentGradient : null,
                              color: alignRight ? null : AppTheme.cardOf(context),
                              borderRadius: BorderRadius.circular(14),
                              border: alignRight
                                  ? null
                                  : Border.all(color: AppTheme.borderOf(context)),
                            ),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  '${m.senderName}${m.time != null ? ' • ${m.time}' : ''}',
                                  style: TextStyle(
                                    fontSize: 10.5,
                                    fontWeight: FontWeight.w700,
                                    color: alignRight ? Colors.white70 : AppTheme.mutedOf(context),
                                  ),
                                ),
                                if (cleanText.isNotEmpty) ...[
                                  const SizedBox(height: 4),
                                  Text(
                                    cleanText,
                                    style: TextStyle(
                                      color: alignRight ? Colors.white : AppTheme.textOf(context),
                                      fontSize: 13.5,
                                    ),
                                  ),
                                ],
                                for (final url in attachUrls) ...[
                                  const SizedBox(height: 8),
                                  InkWell(
                                    onTap: () {
                                      final u = Uri.tryParse(url);
                                      if (u != null) {
                                        launchUrl(u, mode: LaunchMode.externalApplication);
                                      }
                                    },
                                    child: ClipRRect(
                                      borderRadius: BorderRadius.circular(10),
                                      child: Image.network(
                                        url,
                                        height: 140,
                                        fit: BoxFit.cover,
                                        errorBuilder: (_, _, _) => Container(
                                          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                                          decoration: BoxDecoration(
                                            color: Colors.black26,
                                            borderRadius: BorderRadius.circular(8),
                                          ),
                                          child: Row(
                                            mainAxisSize: MainAxisSize.min,
                                            children: [
                                              const Icon(Icons.attachment_rounded, size: 15, color: Colors.white),
                                              const SizedBox(width: 6),
                                              Text(
                                                'Open Attachment',
                                                style: TextStyle(
                                                  fontSize: 12,
                                                  fontWeight: FontWeight.w700,
                                                  color: alignRight ? Colors.white : AppTheme.cyan,
                                                ),
                                              ),
                                            ],
                                          ),
                                        ),
                                      ),
                                    ),
                                  ),
                                ],
                              ],
                            ),
                          ),
                        );
                      },
                    ),
                  ),
          ),
          if (!widget.ticket.isClosed)
            SafeArea(
              top: false,
              child: Container(
                padding: const EdgeInsets.fromLTRB(12, 8, 12, 12),
                decoration: BoxDecoration(
                  color: AppTheme.surfaceOf(context),
                  border: Border(top: BorderSide(color: AppTheme.borderOf(context))),
                ),
                child: Row(
                  children: [
                    IconButton(
                      tooltip: 'Attach Photo',
                      onPressed: _sending ? null : _pickReplyImage,
                      icon: Icon(
                        Icons.photo_camera_outlined,
                        color: _replyAttachmentB64 != null ? AppTheme.emerald : null,
                      ),
                    ),
                    Expanded(
                      child: TextField(
                        controller: _replyCtrl,
                        decoration: const InputDecoration(
                          hintText: 'Write a reply to support...',
                          isDense: true,
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                    IconButton.filled(
                      onPressed: _sending ? null : _sendReply,
                      icon: const Icon(Icons.send_rounded),
                    ),
                  ],
                ),
              ),
            ),
        ],
      ),
    );
  }
}
