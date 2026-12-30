import 'dart:convert';
import 'package:material_ui/material_ui.dart';
import 'package:image_picker/image_picker.dart';
import 'package:url_launcher/url_launcher.dart';
import '../core/app_theme.dart';
import '../models/customer_models.dart';
import '../services/customer_api_client.dart';
import '../state/customer_app_state.dart';
import '../widgets/native_ui.dart';
import 'plans_screen.dart';

class SupportScreen extends StatefulWidget {
  final CustomerAppState state;
  final ValueChanged<int>? onNavigateTab;

  const SupportScreen({super.key, required this.state, this.onNavigateTab});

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

  Future<void> _openCreateSheet({
    String? initialSubject,
    String initialPriority = 'Medium',
    String? initialDescription,
  }) async {
    final created = await showModalBottomSheet<CustomerTicket>(
      context: context,
      isScrollControlled: true,
      builder: (_) => _CreateTicketSheet(
        state: widget.state,
        initialSubject: initialSubject,
        initialPriority: initialPriority,
        initialDescription: initialDescription,
      ),
    );
    if (!mounted || created == null) return;
    await _load();
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(
          created.happyCode != null
              ? 'Ticket #${created.id} submitted! Happy Code: ${created.happyCode}'
              : 'Ticket #${created.id} submitted!',
        ),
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

  Future<void> _openSupportBot([String initialPrompt = '']) async {
    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (_) => _SupportBotSheet(
        state: widget.state,
        initialPrompt: initialPrompt,
        onNavigateTab: widget.onNavigateTab,
        onRequestTicket: (subject, priority, description) {
          _openCreateSheet(
            initialSubject: subject,
            initialPriority: priority,
            initialDescription: description,
          );
        },
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final all = widget.state.tickets;
    final filtered = _filter == 'All'
        ? all
        : (_filter == 'Open'
            ? all.where((t) => !t.isClosed && t.status.toLowerCase() != 'resolved').toList()
            : all.where((t) => t.isClosed || t.status.toLowerCase() == 'resolved').toList());

    final c = widget.state.customer;
    return Scaffold(
      body: RefreshIndicator(
        onRefresh: _load,
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 88),
          children: [
            TactileCard(
              gradient: AppTheme.heroGradient,
              borderColor: AppTheme.cyan.withValues(alpha: 0.35),
              padding: const EdgeInsets.all(15),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Row(
                    children: [
                      const Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              'ABSNET 24x7 Care & Quick Help',
                              style: TextStyle(
                                color: Colors.white,
                                fontWeight: FontWeight.w800,
                                fontSize: 15.5,
                              ),
                            ),
                            SizedBox(height: 2),
                            Text(
                              'Run an instant connection check, view requests, or chat with Care.',
                              style: TextStyle(color: Colors.white70, fontSize: 11.5),
                            ),
                          ],
                        ),
                      ),
                      ElevatedButton.icon(
                        key: const ValueKey('new_ticket_btn'),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: Colors.white,
                          foregroundColor: const Color(0xFF0F172A),
                          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 9),
                          minimumSize: Size.zero,
                          tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                        ),
                        onPressed: () => _openCreateSheet(),
                        icon: const Icon(Icons.add_rounded, size: 17),
                        label: const Text('New Ticket', style: TextStyle(fontWeight: FontWeight.w800, fontSize: 12.5)),
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),
                  Row(
                    children: [
                      Expanded(
                        child: Container(
                          decoration: BoxDecoration(
                            gradient: const LinearGradient(
                              colors: [Color(0xFF0EA5E9), Color(0xFF2563EB)],
                            ),
                            borderRadius: BorderRadius.circular(12),
                          ),
                          child: ElevatedButton.icon(
                            key: const ValueKey('open_support_bot_btn'),
                            style: ElevatedButton.styleFrom(
                              backgroundColor: Colors.transparent,
                              shadowColor: Colors.transparent,
                              foregroundColor: Colors.white,
                              minimumSize: const Size.fromHeight(42),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                            ),
                            onPressed: () => _openSupportBot(''),
                            icon: const Icon(Icons.support_agent_rounded, size: 18),
                            label: const Text(
                              'Live Line Check & Care Chat',
                              style: TextStyle(fontWeight: FontWeight.w800, fontSize: 13),
                            ),
                          ),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 8),
                  Row(
                    children: [
                      Expanded(
                        child: OutlinedButton.icon(
                          style: OutlinedButton.styleFrom(
                            foregroundColor: Colors.white,
                            side: const BorderSide(color: Color(0x55FFFFFF)),
                            padding: const EdgeInsets.symmetric(vertical: 8),
                          ),
                          onPressed: () async {
                            final tel = (c?.supportPhone ?? '7006706169').replaceAll(RegExp(r'[^0-9+]'), '');
                            await launchUrl(Uri.parse('tel:$tel'), mode: LaunchMode.externalApplication);
                          },
                          icon: const Icon(Icons.call_rounded, size: 15),
                          label: const Text('Call Care', style: TextStyle(fontSize: 12)),
                        ),
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: OutlinedButton.icon(
                          style: OutlinedButton.styleFrom(
                            foregroundColor: const Color(0xFF6EE7B7),
                            side: const BorderSide(color: Color(0x6634D399)),
                            padding: const EdgeInsets.symmetric(vertical: 8),
                          ),
                          onPressed: () async {
                            final rawPhone = (c?.whatsappPhone ?? c?.supportPhone ?? '7006706169')
                                .replaceAll(RegExp(r'[^0-9]'), '');
                            final num10 = rawPhone.length >= 10 ? rawPhone.substring(rawPhone.length - 10) : rawPhone;
                            final uri = Uri.parse(
                              'https://wa.me/91$num10?text=${Uri.encodeComponent('Hi ABSNET Support (${c?.username ?? ''}), I need assistance.')}',
                            );
                            await launchUrl(uri, mode: LaunchMode.externalApplication);
                          },
                          icon: const Icon(Icons.chat_rounded, size: 15),
                          label: const Text('WhatsApp Care', style: TextStyle(fontSize: 12)),
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),
            const SizedBox(height: 12),
            SectionOptionStrip(
              key: const ValueKey('support_section_strip'),
              items: [
                SectionOptionItem(
                  label: 'No Internet Check',
                  icon: Icons.wifi_tethering_error_rounded,
                  color: AppTheme.cyan,
                  onTap: () => _openSupportBot('Why is my internet not working?'),
                ),
                SectionOptionItem(
                  label: 'Slow Speed',
                  icon: Icons.speed_rounded,
                  color: AppTheme.amber,
                  onTap: () => _openSupportBot('Why is my speed slow?'),
                ),
                SectionOptionItem(
                  label: 'Red LOS / Down',
                  icon: Icons.report_problem_rounded,
                  color: AppTheme.crimson,
                  onTap: () => _openCreateSheet(
                    initialSubject: 'Red LOS Light / Fiber Disconnected',
                    initialPriority: 'High',
                  ),
                ),
                SectionOptionItem(
                  label: 'Wi-Fi Help',
                  icon: Icons.wifi_password_rounded,
                  color: AppTheme.emerald,
                  onTap: () => _openSupportBot('Help with my Wi-Fi password'),
                ),
                SectionOptionItem(
                  label: 'Billing Query',
                  icon: Icons.receipt_long_rounded,
                  color: AppTheme.indigo,
                  onTap: () => _openSupportBot('Check my plan validity and pending bill'),
                ),
              ],
            ),
            const SizedBox(height: 14),
            SectionEyebrow(title: 'My Support Tickets', badge: '${all.length}'),
            const SizedBox(height: 8),
            Wrap(
              spacing: 8,
              runSpacing: 6,
              children: [
                for (final f in const ['All', 'Open', 'Closed'])
                  ChoiceChip(
                    label: Text(f),
                    selected: _filter == f,
                    onSelected: (_) => setState(() => _filter = f),
                  ),
              ],
            ),
            const SizedBox(height: 12),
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
                            Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                StatusPill(
                                  label: t.status,
                                  color: AppTheme.statusColor(t.status),
                                ),
                                if (t.happyCode != null && !t.isResolvedOrClosed) ...[
                                  const SizedBox(width: 6),
                                  StatusPill(
                                    label: 'Code ${t.happyCode}',
                                    color: AppTheme.emerald,
                                  ),
                                ],
                              ],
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
  final String? initialSubject;
  final String initialPriority;
  final String? initialDescription;

  const _CreateTicketSheet({
    required this.state,
    this.initialSubject,
    this.initialPriority = 'Medium',
    this.initialDescription,
  });

  @override
  State<_CreateTicketSheet> createState() => _CreateTicketSheetState();
}

class _CreateTicketSheetState extends State<_CreateTicketSheet> {
  final _formKey = GlobalKey<FormState>();
  final _subjectCtrl = TextEditingController();
  final _descCtrl = TextEditingController();
  String _priority = 'Medium';

  @override
  void initState() {
    super.initState();
    if (widget.initialSubject != null && widget.initialSubject!.isNotEmpty) {
      _subjectCtrl.text = widget.initialSubject!;
    }
    if (widget.initialDescription != null && widget.initialDescription!.isNotEmpty) {
      _descCtrl.text = widget.initialDescription!;
    }
    _priority = widget.initialPriority;
  }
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
  late CustomerTicket _ticket;
  List<TicketChatMessage> _messages = const [];
  bool _loading = true;
  bool _sending = false;
  bool _reopening = false;
  String? _replyAttachmentB64;

  static final RegExp _attachRx = RegExp(r'\[attachment:(https?://[^\]]+)\]', caseSensitive: false);

  @override
  void initState() {
    super.initState();
    _ticket = widget.ticket;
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
      final thread = await widget.state.api.fetchTicketThread(_ticket.id);
      if (!mounted) return;
      setState(() {
        if (thread.ticket != null && thread.ticket!.id > 0) {
          _ticket = thread.ticket!;
        }
        _messages = thread.messages;
        _loading = false;
      });
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _confirmReopen() async {
    if (_reopening) return;
    final reason = await showDialog<String?>(
      context: context,
      builder: (_) => _ReopenTicketDialog(ticketId: _ticket.id),
    );
    if (reason == null || !mounted) return;

    setState(() => _reopening = true);
    try {
      final reopened = await widget.state.api.reopenTicket(_ticket.id, reason: reason);
      if (!mounted) return;
      setState(() {
        _ticket = reopened.id > 0
            ? reopened
            : CustomerTicket(
                id: _ticket.id,
                subject: _ticket.subject,
                description: _ticket.description,
                status: 'Open',
                priority: _ticket.priority,
                category: _ticket.category,
                commentsCount: _ticket.commentsCount + 1,
                happyCode: _ticket.happyCode,
                opmDbm: _ticket.opmDbm,
                closureNotes: _ticket.closureNotes,
                updatedHuman: 'Just now',
              );
        _reopening = false;
      });
      await widget.state.refreshTickets().catchError((_) {});
      await _load();
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Ticket reopened and assigned back to support.'),
          backgroundColor: AppTheme.emerald,
        ),
      );
    } catch (e) {
      if (!mounted) return;
      setState(() => _reopening = false);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.toString()), backgroundColor: AppTheme.crimson),
      );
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
    final happyCode = _ticket.happyCode;
    final hasClosureTelemetry = _ticket.opmDbm != null || (_ticket.closureNotes?.isNotEmpty ?? false);

    return Scaffold(
      appBar: AppBar(
        title: Text('Ticket #${_ticket.id}'),
        actions: [
          Padding(
            padding: const EdgeInsets.only(right: 12),
            child: Center(
              child: StatusPill(
                label: _ticket.status,
                color: AppTheme.statusColor(_ticket.status),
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
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  _ticket.subject,
                  style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 14),
                ),
                if (happyCode != null && !_ticket.isResolvedOrClosed) ...[
                  const SizedBox(height: 8),
                  Container(
                    key: const ValueKey('ticket_happy_code_banner'),
                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                    decoration: BoxDecoration(
                      color: AppTheme.emerald.withValues(alpha: 0.12),
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(color: AppTheme.emerald.withValues(alpha: 0.35)),
                    ),
                    child: Row(
                      children: [
                        const Icon(Icons.verified_user_rounded, size: 18, color: AppTheme.emerald),
                        const SizedBox(width: 8),
                        Expanded(
                          child: Text(
                            'Happy Code: $happyCode  •  Share only after your issue is resolved',
                            style: const TextStyle(
                              fontSize: 12,
                              fontWeight: FontWeight.w700,
                              color: AppTheme.emerald,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
                if (hasClosureTelemetry) ...[
                  const SizedBox(height: 8),
                  Container(
                    key: const ValueKey('ticket_closure_summary_banner'),
                    width: double.infinity,
                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                    decoration: BoxDecoration(
                      color: AppTheme.cyan.withValues(alpha: 0.10),
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(color: AppTheme.cyan.withValues(alpha: 0.3)),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        if (_ticket.opmDbm != null)
                          Text(
                            'Engineer Optical Reading: ${_ticket.opmDbm!.toStringAsFixed(2)} dBm',
                            style: const TextStyle(
                              fontSize: 12,
                              fontWeight: FontWeight.w700,
                              color: AppTheme.cyan,
                            ),
                          ),
                        if (_ticket.closureNotes?.isNotEmpty ?? false) ...[
                          if (_ticket.opmDbm != null) const SizedBox(height: 3),
                          Text(
                            'Resolution Notes: ${_ticket.closureNotes}',
                            style: TextStyle(
                              fontSize: 12,
                              color: AppTheme.textOf(context),
                            ),
                          ),
                        ],
                      ],
                    ),
                  ),
                ],
              ],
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
          if (!_ticket.isResolvedOrClosed)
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
            )
          else
            SafeArea(
              top: false,
              child: Container(
                padding: const EdgeInsets.fromLTRB(16, 10, 16, 12),
                decoration: BoxDecoration(
                  color: AppTheme.surfaceOf(context),
                  border: Border(top: BorderSide(color: AppTheme.borderOf(context))),
                ),
                child: Row(
                  children: [
                    Expanded(
                      child: Text(
                        'Issue still persisting?',
                        style: TextStyle(fontSize: 12.5, color: AppTheme.mutedOf(context)),
                      ),
                    ),
                    ElevatedButton.icon(
                      key: const ValueKey('reopen_ticket_btn'),
                      onPressed: _reopening ? null : _confirmReopen,
                      icon: const Icon(Icons.lock_open_rounded, size: 17),
                      label: Text(_reopening ? 'Reopening...' : 'Reopen Ticket'),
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

class _ReopenTicketDialog extends StatefulWidget {
  final int ticketId;

  const _ReopenTicketDialog({required this.ticketId});

  @override
  State<_ReopenTicketDialog> createState() => _ReopenTicketDialogState();
}

class _ReopenTicketDialogState extends State<_ReopenTicketDialog> {
  final _ctrl = TextEditingController();

  @override
  void dispose() {
    _ctrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AlertDialog(
      title: Text('Reopen Ticket #${widget.ticketId}?'),
      content: TextField(
        key: const ValueKey('reopen_reason_input'),
        controller: _ctrl,
        maxLines: 3,
        decoration: const InputDecoration(
          labelText: 'Reason (Optional)',
          hintText: 'Issue still persisting after visit...',
        ),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.of(context).pop(null),
          child: const Text('Cancel'),
        ),
        ElevatedButton(
          key: const ValueKey('confirm_reopen_ticket_btn'),
          onPressed: () => Navigator.of(context).pop(_ctrl.text.trim()),
          child: const Text('Reopen Ticket'),
        ),
      ],
    );
  }
}

class _BotEntry {
  final bool isUser;
  final String text;
  final String? rootCause;
  final String? overallHealth;
  final List<SupportBotCheck> checks;
  final List<SupportBotAction> actions;
  final List<String> followUps;

  const _BotEntry({
    required this.isUser,
    required this.text,
    this.rootCause,
    this.overallHealth,
    this.checks = const [],
    this.actions = const [],
    this.followUps = const [],
  });
}

class _SupportBotSheet extends StatefulWidget {
  final CustomerAppState state;
  final String initialPrompt;
  final ValueChanged<int>? onNavigateTab;
  final void Function(String subject, String priority, String? description) onRequestTicket;

  const _SupportBotSheet({
    required this.state,
    required this.initialPrompt,
    required this.onNavigateTab,
    required this.onRequestTicket,
  });

  @override
  State<_SupportBotSheet> createState() => _SupportBotSheetState();
}

class _SupportBotSheetState extends State<_SupportBotSheet> {
  final _inputCtrl = TextEditingController();
  final _scrollCtrl = ScrollController();
  final List<_BotEntry> _entries = [];
  String _agentName = 'Aarav • ABSNET Care Desk';
  String _agentStatus = 'Online • Live Network Care Executive';
  bool _loading = false;
  bool _rebooting = false;

  @override
  void initState() {
    super.initState();
    Future.microtask(() => _sendQuery(widget.initialPrompt));
  }

  @override
  void dispose() {
    _inputCtrl.dispose();
    _scrollCtrl.dispose();
    super.dispose();
  }

  List<Map<String, String>> _historyPayload() {
    final slice = _entries.length > 8 ? _entries.sublist(_entries.length - 8) : _entries;
    return [
      for (final e in slice)
        if (e.text.trim().isNotEmpty)
          {'role': e.isUser ? 'user' : 'agent', 'text': e.text},
    ];
  }

  Future<void> _sendQuery(String raw) async {
    if (_loading) return;
    final trimmed = raw.trim();
    final history = _historyPayload();
    setState(() {
      if (trimmed.isNotEmpty) {
        _entries.add(_BotEntry(isUser: true, text: trimmed));
      }
      _loading = true;
      _inputCtrl.clear();
    });
    _scrollToBottom();

    try {
      final res = await widget.state.api.askSupportBot(trimmed, history);
      if (!mounted) return;
      setState(() {
        _loading = false;
        if (res.agentName.trim().isNotEmpty) {
          _agentName = res.agentName;
        }
        if (res.agentStatus.trim().isNotEmpty) {
          _agentStatus = res.agentStatus;
        }
        _entries.add(_BotEntry(
          isUser: false,
          text: res.reply,
          rootCause: res.rootCause,
          overallHealth: res.overallHealth,
          checks: res.checks,
          actions: res.suggestedActions,
          followUps: res.followUpPrompts,
        ));
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _loading = false;
        _entries.add(_BotEntry(
          isUser: false,
          text: 'Could not reach the live diagnostic line right now ($e). You can log a ticket below and our NOC engineer will call or inspect manually.',
          actions: const [
            SupportBotAction(
              action: 'create_ticket',
              label: 'Assign Support Engineer',
              payload: {'subject': 'Internet / Connectivity Support Needed', 'priority': 'Medium'},
            ),
          ],
        ));
      });
    }
    _scrollToBottom();
  }

  void _scrollToBottom() {
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted || !_scrollCtrl.hasClients) return;
      _scrollCtrl.animateTo(
        _scrollCtrl.position.maxScrollExtent,
        duration: const Duration(milliseconds: 250),
        curve: Curves.easeOut,
      );
    });
  }

  Future<void> _handleAction(SupportBotAction act) async {
    switch (act.action) {
      case 'speed_test':
        Navigator.of(context).pop();
        widget.onNavigateTab?.call(1);
        return;
      case 'billing':
        Navigator.of(context).pop();
        widget.onNavigateTab?.call(3);
        return;
      case 'wifi':
        Navigator.of(context).pop();
        widget.onNavigateTab?.call(4);
        return;
      case 'plans':
        Navigator.of(context).pop();
        if (widget.onNavigateTab != null) {
          widget.onNavigateTab!.call(2);
        } else {
          Navigator.of(context).push(MaterialPageRoute(builder: (_) => PlansScreen(state: widget.state)));
        }
        return;
      case 'create_ticket':
        final subj = (act.payload['subject'] ?? 'Broadband Support Request').toString();
        final prio = (act.payload['priority'] ?? 'Medium').toString();
        final desc = act.payload['description']?.toString();
        Navigator.of(context).pop();
        widget.onRequestTicket(subj, prio, desc);
        return;
      case 'reboot_router':
        if (_rebooting) return;
        setState(() => _rebooting = true);
        try {
          final msg = await widget.state.api.rebootRouter();
          if (!mounted) return;
          setState(() {
            _entries.add(_BotEntry(
              isUser: false,
              text: 'Done — I have triggered a clean restart on your router ($msg). Please allow 60–90 seconds for Wi-Fi to reconnect, then check if browsing works.',
              followUps: const ['Restarted, still not working', 'Internet is working now!'],
            ));
          });
        } catch (e) {
          if (!mounted) return;
          setState(() {
            _entries.add(_BotEntry(
              isUser: false,
              text: 'Remote restart could not reach your router right now ($e). Please unplug the router power for 15 seconds and plug it back in.',
            ));
          });
        } finally {
          if (mounted) setState(() => _rebooting = false);
          _scrollToBottom();
        }
        return;
    }
  }

  Color _statusColor(String status) {
    final s = status.toLowerCase();
    if (s == 'critical') return AppTheme.crimson;
    if (s == 'warning') return AppTheme.amber;
    if (s == 'info') return AppTheme.cyan;
    return AppTheme.emerald;
  }

  @override
  Widget build(BuildContext context) {
    final bottomInset = MediaQuery.viewInsetsOf(context).bottom;
    final h = MediaQuery.sizeOf(context).height;
    return Padding(
      padding: EdgeInsets.only(bottom: bottomInset),
      child: Container(
        height: (h * 0.85).clamp(420.0, 690.0),
        decoration: BoxDecoration(
          color: AppTheme.bgOf(context),
          borderRadius: const BorderRadius.vertical(top: Radius.circular(24)),
          border: Border.all(color: AppTheme.borderOf(context)),
        ),
        child: SafeArea(
          top: false,
          child: Column(
            children: [
              Padding(
                padding: const EdgeInsets.fromLTRB(16, 12, 12, 10),
                child: Row(
                  children: [
                    Stack(
                      clipBehavior: Clip.none,
                      children: [
                        Container(
                          width: 40,
                          height: 40,
                          decoration: BoxDecoration(
                            gradient: const LinearGradient(colors: [Color(0xFF0EA5E9), Color(0xFF2563EB)]),
                            borderRadius: BorderRadius.circular(13),
                          ),
                          alignment: Alignment.center,
                          child: const Icon(Icons.support_agent_rounded, color: Colors.white, size: 22),
                        ),
                        Positioned(
                          right: -2,
                          bottom: -2,
                          child: Container(
                            width: 11,
                            height: 11,
                            decoration: BoxDecoration(
                              color: AppTheme.emerald,
                              shape: BoxShape.circle,
                              border: Border.all(color: AppTheme.bgOf(context), width: 2),
                            ),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            _agentName,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(fontSize: 15, fontWeight: FontWeight.w900, color: AppTheme.textOf(context)),
                          ),
                          Text(
                            _loading ? 'Checking your fiber signal & router live...' : _agentStatus,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(
                              fontSize: 11,
                              fontWeight: FontWeight.w600,
                              color: _loading ? AppTheme.cyan : AppTheme.emerald,
                            ),
                          ),
                        ],
                      ),
                    ),
                    IconButton(
                      tooltip: 'Re-check line now',
                      onPressed: _loading ? null : () => _sendQuery(''),
                      icon: const Icon(Icons.refresh_rounded),
                    ),
                    IconButton(
                      tooltip: 'Close',
                      onPressed: () => Navigator.of(context).pop(),
                      icon: const Icon(Icons.close_rounded),
                    ),
                  ],
                ),
              ),
              Container(height: 1, color: AppTheme.borderOf(context)),
              SizedBox(
                height: 44,
                child: ListView(
                  scrollDirection: Axis.horizontal,
                  padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 6),
                  children: [
                    for (final q in const [
                      'Mera internet nahi chal raha',
                      'Why is my internet not working?',
                      'Why is speed slow?',
                      'Check bill & expiry',
                      'Wi-Fi & blocked devices',
                    ])
                      Padding(
                        padding: const EdgeInsets.only(right: 8),
                        child: ActionChip(
                          label: Text(q, style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w600)),
                          onPressed: _loading ? null : () => _sendQuery(q),
                        ),
                      ),
                  ],
                ),
              ),
              Expanded(
                child: ListView.builder(
                  controller: _scrollCtrl,
                  padding: const EdgeInsets.fromLTRB(14, 6, 14, 14),
                  itemCount: _entries.length + (_loading ? 1 : 0),
                  itemBuilder: (ctx, idx) {
                    if (_loading && idx == _entries.length) {
                      return Container(
                        margin: const EdgeInsets.symmetric(vertical: 6),
                        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                        decoration: BoxDecoration(
                          color: AppTheme.cardOf(context),
                          borderRadius: BorderRadius.circular(14),
                          border: Border.all(color: AppTheme.borderOf(context)),
                        ),
                        child: Row(
                          children: [
                            const SizedBox(width: 16, height: 16, child: CircularProgressIndicator(strokeWidth: 2)),
                            const SizedBox(width: 10),
                            Expanded(
                              child: Text(
                                _entries.isEmpty
                                    ? 'Connecting you with Aarav at ABSNET Care Desk...'
                                    : 'Checking your account & line details...',
                                style: TextStyle(fontSize: 12, color: AppTheme.mutedOf(context)),
                              ),
                            ),
                          ],
                        ),
                      );
                    }
                    final item = _entries[idx];
                    final isLatestAgent = !item.isUser && idx == _entries.length - 1;
                    if (item.isUser) {
                      return Align(
                        alignment: Alignment.centerRight,
                        child: Container(
                          margin: const EdgeInsets.symmetric(vertical: 5),
                          padding: const EdgeInsets.symmetric(horizontal: 13, vertical: 9),
                          decoration: BoxDecoration(
                            color: AppTheme.indigo,
                            borderRadius: BorderRadius.circular(14),
                          ),
                          child: Text(
                            item.text,
                            style: const TextStyle(color: Colors.white, fontSize: 13, fontWeight: FontWeight.w600),
                          ),
                        ),
                      );
                    }
                    final healthColor = item.overallHealth == 'critical'
                        ? AppTheme.crimson
                        : (item.overallHealth == 'warning' ? AppTheme.amber : AppTheme.emerald);
                    return Container(
                      margin: const EdgeInsets.symmetric(vertical: 6),
                      padding: const EdgeInsets.all(13),
                      decoration: BoxDecoration(
                        color: AppTheme.cardOf(context),
                        borderRadius: BorderRadius.circular(16),
                        border: Border.all(color: AppTheme.borderOf(context)),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: [
                          Row(
                            children: [
                              Text(
                                'Care Desk',
                                style: TextStyle(
                                  fontSize: 10.5,
                                  fontWeight: FontWeight.w800,
                                  color: AppTheme.cyan,
                                  letterSpacing: 0.2,
                                ),
                              ),
                              if (item.rootCause != null) ...[
                                const SizedBox(width: 8),
                                Expanded(
                                  child: Align(
                                    alignment: Alignment.centerRight,
                                    child: Container(
                                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                      decoration: BoxDecoration(
                                        color: healthColor.withValues(alpha: 0.12),
                                        borderRadius: BorderRadius.circular(999),
                                      ),
                                      child: Text(
                                        item.rootCause!,
                                        maxLines: 1,
                                        overflow: TextOverflow.ellipsis,
                                        style: TextStyle(fontWeight: FontWeight.w800, fontSize: 10.5, color: healthColor),
                                      ),
                                    ),
                                  ),
                                ),
                              ],
                            ],
                          ),
                          const SizedBox(height: 8),
                          Text(
                            item.text,
                            style: TextStyle(fontSize: 13.2, height: 1.45, color: AppTheme.textOf(context)),
                          ),
                          if (item.checks.isNotEmpty) ...[
                            const SizedBox(height: 10),
                            Container(
                              padding: const EdgeInsets.all(9),
                              decoration: BoxDecoration(
                                color: AppTheme.bgOf(context).withValues(alpha: 0.65),
                                borderRadius: BorderRadius.circular(11),
                                border: Border.all(color: AppTheme.borderOf(context)),
                              ),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  for (final chk in item.checks)
                                    Padding(
                                      padding: const EdgeInsets.only(bottom: 4),
                                      child: Row(
                                        crossAxisAlignment: CrossAxisAlignment.start,
                                        children: [
                                          Padding(
                                            padding: const EdgeInsets.only(top: 3),
                                            child: Icon(
                                              chk.status == 'ok'
                                                  ? Icons.check_circle_rounded
                                                  : (chk.status == 'critical'
                                                      ? Icons.error_rounded
                                                      : (chk.status == 'info'
                                                          ? Icons.info_outline_rounded
                                                          : Icons.warning_amber_rounded)),
                                              size: 13,
                                              color: _statusColor(chk.status),
                                            ),
                                          ),
                                          const SizedBox(width: 6),
                                          Expanded(
                                            child: Text(
                                              '${chk.layer}: ${chk.detail}',
                                              style: TextStyle(fontSize: 11, color: AppTheme.mutedOf(context)),
                                            ),
                                          ),
                                        ],
                                      ),
                                    ),
                                ],
                              ),
                            ),
                          ],
                          if (item.actions.isNotEmpty) ...[
                            const SizedBox(height: 10),
                            Wrap(
                              spacing: 8,
                              runSpacing: 6,
                              children: [
                                for (final act in item.actions)
                                  ElevatedButton.icon(
                                    style: ElevatedButton.styleFrom(
                                      padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 7),
                                      minimumSize: Size.zero,
                                      tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                                      textStyle: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700),
                                    ),
                                    onPressed: _rebooting ? null : () => _handleAction(act),
                                    icon: Icon(
                                      act.action == 'reboot_router'
                                          ? Icons.restart_alt_rounded
                                          : (act.action == 'speed_test'
                                              ? Icons.bolt_rounded
                                              : (act.action == 'billing'
                                                  ? Icons.payment_rounded
                                                  : (act.action == 'create_ticket'
                                                      ? Icons.engineering_rounded
                                                      : Icons.wifi_rounded))),
                                      size: 15,
                                    ),
                                    label: Text(act.label),
                                  ),
                              ],
                            ),
                          ],
                          if (isLatestAgent && item.followUps.isNotEmpty) ...[
                            const SizedBox(height: 9),
                            Wrap(
                              spacing: 6,
                              runSpacing: 6,
                              children: [
                                for (final fq in item.followUps)
                                  ActionChip(
                                    visualDensity: VisualDensity.compact,
                                    padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                                    label: Text(fq, style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600)),
                                    onPressed: _loading ? null : () => _sendQuery(fq),
                                  ),
                              ],
                            ),
                          ],
                        ],
                      ),
                    );
                  },
                ),
              ),
              Container(
                padding: const EdgeInsets.fromLTRB(12, 8, 12, 10),
                decoration: BoxDecoration(
                  color: AppTheme.surfaceOf(context),
                  border: Border(top: BorderSide(color: AppTheme.borderOf(context))),
                ),
                child: Row(
                  children: [
                    Expanded(
                      child: TextField(
                        key: const ValueKey('support_bot_input'),
                        controller: _inputCtrl,
                        textInputAction: TextInputAction.send,
                        onSubmitted: (v) {
                          if (v.trim().isNotEmpty) _sendQuery(v);
                        },
                        decoration: const InputDecoration(
                          hintText: 'Write your message to ABSNET Care...',
                          isDense: true,
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                    IconButton.filled(
                      key: const ValueKey('support_bot_send_btn'),
                      onPressed: _loading
                          ? null
                          : () {
                              if (_inputCtrl.text.trim().isNotEmpty) {
                                _sendQuery(_inputCtrl.text);
                              }
                            },
                      icon: const Icon(Icons.send_rounded),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
