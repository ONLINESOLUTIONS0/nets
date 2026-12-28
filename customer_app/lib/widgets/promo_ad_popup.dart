import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';
import '../core/app_theme.dart';
import '../models/customer_models.dart';
import 'native_ui.dart';

/// Floating swipe-to-dismiss promotional popup modal showing uploaded ad artwork.
class PromoAdPopupOverlay extends StatefulWidget {
  final List<PromoAd> ads;
  final VoidCallback onDismiss;

  const PromoAdPopupOverlay({
    super.key,
    required this.ads,
    required this.onDismiss,
  });

  @override
  State<PromoAdPopupOverlay> createState() => _PromoAdPopupOverlayState();
}

class _PromoAdPopupOverlayState extends State<PromoAdPopupOverlay> {
  int _index = 0;

  PromoAd get _currentAd {
    final safeIdx = _index.clamp(0, widget.ads.length - 1);
    return widget.ads[safeIdx];
  }

  Future<void> _openLink(PromoAd ad) async {
    final url = ad.linkUrl?.trim();
    if (url == null || url.isEmpty) return;
    final uri = Uri.tryParse(url);
    if (uri != null) {
      await launchUrl(uri, mode: LaunchMode.externalApplication);
    }
  }

  @override
  Widget build(BuildContext context) {
    if (widget.ads.isEmpty) return const SizedBox.shrink();
    final ad = _currentAd;

    return ColoredBox(
      key: const ValueKey('promo_popup_overlay'),
      color: Colors.black.withValues(alpha: 0.64),
      child: Center(
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 24),
          child: SmoothReveal(
            offsetY: 16,
            child: Dismissible(
              key: ValueKey('promo_popup_dismissible_${ad.id}_$_index'),
              direction: DismissDirection.horizontal,
              onDismissed: (_) => widget.onDismiss(),
              child: ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 380),
                child: Container(
                  decoration: BoxDecoration(
                    color: AppTheme.cardOf(context),
                    borderRadius: BorderRadius.circular(24),
                    border: Border.all(
                      color: AppTheme.borderOf(context),
                      width: 1.2,
                    ),
                    boxShadow: [
                      BoxShadow(
                        color: Colors.black.withValues(alpha: AppTheme.isDark(context) ? 0.55 : 0.16),
                        blurRadius: 28,
                        offset: const Offset(0, 14),
                      ),
                    ],
                  ),
                  clipBehavior: Clip.antiAlias,
                  child: SingleChildScrollView(
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        Stack(
                          children: [
                            if (ad.hasImage)
                              SizedBox(
                                height: 184,
                                width: double.infinity,
                                child: Image.network(
                                  ad.imageUrl!,
                                  fit: BoxFit.cover,
                                  loadingBuilder: (ctx, child, progress) {
                                    if (progress == null) return child;
                                    return _AdImagePlaceholder(title: ad.title);
                                  },
                                  errorBuilder: (_, _, _) =>
                                      _AdImagePlaceholder(title: ad.title),
                                ),
                              )
                            else
                              SizedBox(
                                height: 136,
                                width: double.infinity,
                                child: _AdImagePlaceholder(title: ad.title),
                              ),
                          Positioned(
                            top: 10,
                            left: 12,
                            child: Container(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 10,
                                vertical: 5,
                              ),
                              decoration: BoxDecoration(
                                color: Colors.black.withValues(alpha: 0.62),
                                borderRadius: BorderRadius.circular(99),
                                border: Border.all(
                                  color: AppTheme.cyan.withValues(alpha: 0.45),
                                ),
                              ),
                              child: const Row(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  Icon(
                                    Icons.campaign_rounded,
                                    color: AppTheme.cyan,
                                    size: 13,
                                  ),
                                  SizedBox(width: 5),
                                  Text(
                                    'ABSNET OFFER',
                                    style: TextStyle(
                                      color: Colors.white,
                                      fontSize: 10,
                                      fontWeight: FontWeight.w800,
                                      letterSpacing: 0.8,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ),
                          Positioned(
                            top: 8,
                            right: 8,
                            child: Material(
                              color: Colors.black.withValues(alpha: 0.62),
                              shape: const CircleBorder(),
                              child: IconButton(
                                key: const ValueKey('promo_popup_close_btn'),
                                iconSize: 18,
                                constraints: const BoxConstraints.tightFor(
                                  width: 34,
                                  height: 34,
                                ),
                                padding: EdgeInsets.zero,
                                color: Colors.white,
                                tooltip: 'Close offer',
                                onPressed: widget.onDismiss,
                                icon: const Icon(Icons.close_rounded),
                              ),
                            ),
                          ),
                        ],
                      ),
                      Padding(
                        padding: const EdgeInsets.fromLTRB(18, 14, 18, 14),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.stretch,
                          children: [
                            Text(
                              ad.title,
                              style: TextStyle(
                                color: AppTheme.textOf(context),
                                fontSize: 16.5,
                                fontWeight: FontWeight.w900,
                              ),
                            ),
                            if (ad.description.trim().isNotEmpty) ...[
                              const SizedBox(height: 5),
                              Text(
                                ad.description,
                                maxLines: 3,
                                overflow: TextOverflow.ellipsis,
                                style: TextStyle(
                                  color: AppTheme.mutedOf(context),
                                  fontSize: 12.5,
                                  height: 1.38,
                                ),
                              ),
                            ],
                            const SizedBox(height: 12),
                            Row(
                              children: [
                                if (widget.ads.length > 1) ...[
                                  IconButton(
                                    visualDensity: VisualDensity.compact,
                                    onPressed: _index > 0
                                        ? () => setState(() => _index--)
                                        : null,
                                    icon: Icon(
                                      Icons.chevron_left_rounded,
                                      color: AppTheme.mutedOf(context),
                                    ),
                                  ),
                                  Text(
                                    '${_index + 1}/${widget.ads.length}',
                                    style: TextStyle(
                                      color: AppTheme.mutedOf(context),
                                      fontSize: 11.5,
                                      fontWeight: FontWeight.w700,
                                    ),
                                  ),
                                  IconButton(
                                    visualDensity: VisualDensity.compact,
                                    onPressed: _index < widget.ads.length - 1
                                        ? () => setState(() => _index++)
                                        : null,
                                    icon: Icon(
                                      Icons.chevron_right_rounded,
                                      color: AppTheme.mutedOf(context),
                                    ),
                                  ),
                                ],
                                const Spacer(),
                                if (ad.linkUrl != null && ad.linkUrl!.trim().isNotEmpty)
                                  ElevatedButton.icon(
                                    onPressed: () => _openLink(ad),
                                    icon: const Icon(Icons.open_in_new_rounded, size: 16),
                                    label: const Text('Open Offer'),
                                  )
                                else
                                  OutlinedButton(
                                    style: OutlinedButton.styleFrom(
                                      foregroundColor: AppTheme.textOf(context),
                                      side: BorderSide(color: AppTheme.borderOf(context)),
                                    ),
                                    onPressed: widget.onDismiss,
                                    child: const Text('Dismiss'),
                                  ),
                              ],
                            ),
                            const SizedBox(height: 6),
                            Center(
                              child: Text(
                                'Swipe left or right to close',
                                style: TextStyle(
                                  color: AppTheme.mutedOf(context),
                                  fontSize: 10.5,
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ),
        ),
      ),
    ),
  );
  }
}

class _AdImagePlaceholder extends StatelessWidget {
  final String title;
  const _AdImagePlaceholder({required this.title});

  @override
  Widget build(BuildContext context) {
    return Container(
      decoration: const BoxDecoration(gradient: AppTheme.heroGradient),
      alignment: Alignment.center,
      padding: const EdgeInsets.all(16),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          const Icon(Icons.local_offer_rounded, color: AppTheme.cyan, size: 34),
          const SizedBox(height: 8),
          Text(
            title,
            textAlign: TextAlign.center,
            maxLines: 2,
            overflow: TextOverflow.ellipsis,
            style: const TextStyle(
              color: Colors.white,
              fontWeight: FontWeight.w800,
              fontSize: 14,
            ),
          ),
        ],
      ),
    );
  }
}
