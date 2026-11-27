# NetMon Pro — ISP Management, NOC Telemetry & Billing System

NetMon Pro is a full-stack Laravel 12 ISP management platform combining **subscriber provisioning**, **MikroTik RouterOS automation**, **OLT/GPON management**, **TR-069 GenieACS CPE control**, **double-entry accounting & invoicing**, **reseller/LCO hierarchy**, and a **subscriber self-care portal**.

---

## 1. Tech Stack & Dependencies

- **Backend:** PHP `^8.2` (verified on PHP 8.3), Laravel `^12.0` (`composer.json`)
- **Database:** MySQL / MariaDB (`pdo_mysql`)
- **Networking & Device Integration:**
  - `evilfreelancer/routeros-api-php` (`^1.7`) — MikroTik RouterOS API integration
  - `phpseclib/phpseclib` (`^3.0`) — Pure-PHP SSH2 communication for OLT/network devices
  - `curl` — GenieACS REST API, Telegram/SMS/webhook notifications, and MikroTik FTP fallback for `.rsc` backups > 4 KB
- **Frontend:** Blade templates, custom CSS variable theme engine (`public/css/style.css`), Font Awesome 6, Chart.js

---

## 2. Architecture & Core Modules

### A. Central Command & NOC Telemetry
- **Controller:** `DashboardController`
- **Capabilities:** Active/suspended subscriber KPIs, estimated billed monthly revenue, open tickets, device online/offline status, unpaid invoices, daily download/upload totals, 6-month growth & collections trend, plan distribution, expiring-soon alerts, live ping/latency telemetry, and outage command table.

### B. Subscriber Management & Provisioning
- **Controllers:** `SubscriberController`, `RechargeController`, `KycController`, `SubscriberSessionController`, `PlanController`
- **Models:** `Subscriber`, `Plan`, `Recharge`, `FuturePlan`, `SubscriberKyc`, `SubscriberSession`, `SubscriberDataUsage`
- **Capabilities:**
  - Supports **PPPoE**, **Static IP**, and **Hotspot** connection types with MAC binding and ARP/Queue/Secret sync to MikroTik via `MikrotikService`.
  - Plan renewals, scheduled future plans, KYC document management & PDF export, active session tracking, and daily data usage logging.

### C. MikroTik RouterOS & Configuration Backups
- **Controllers:** `MikrotikRouterController`, `RouterBackupController`
- **Service:** `MikrotikService`
- **Model:** `MikrotikRouter`, `RouterBackup`
- **Capabilities:**
  - Automated PPP profile creation, PPP secret management, Simple Queue / ARP / firewall drop rules for expired/suspended subscribers.
  - **Router Configurations Backup (`/settings/configurations`):** Triggers `/export file=...` on RouterOS via `.id`-tracked `/system/script`, polls `/file/print` until completion, retrieves contents via `/file/get` (<= 4 KB) or automatic **cURL FTP fallback** (> 4 KB), cleans up temporary router files, and supports in-browser `.rsc` preview, file size inspection, and download.

### D. OLT & GPON/EPON Management
- **Controllers:** `OltController`, `OltPortController`, `OltGePortController`, `OltDiscoveredOnuController`, `OltTcontProfileController`, `OltVlanProfileController`
- **Service:** `OltService` (SSH2 via `phpseclib`, Telnet, and optional Python fallback)
- **Models:** `Olt`, `OltPort`, `OltGePort`, `OltDiscoveredOnu`, `OltTcontProfile`, `OltVlanProfile`

### E. TR-069 / GenieACS CPE Management
- **Controllers:** `AcsDeviceController`, `AcsParameterController`, `AcsTaskController`, `AcsLogController`, `CwmpController`, `FirmwareController`
- **Service:** `GenieAcsService`
- **Models:** `AcsDevice`, `AcsParameter`, `AcsTask`, `AcsLog`, `Firmware`
- **Capabilities:** Remote CPE discovery, parameter inspection/push, task queuing, firmware management, and connectivity diagnostics (`/settings/acs-server`).

### F. Financial Hub, Billing & Accounting
- **Controllers:** `FinancialDashboardController`, `InvoiceController`, `PaymentController`, `ExpenseController`, `ProfitLossController`, `FinancialReportController`, `ChartOfAccountController`, `BillingAccountController`, `TransactionController`, `WalletController`, `VoucherController`
- **Models:** `Invoice`, `InvoiceItem`, `Payment`, `Expense`, `ExpenseCategory`, `JournalEntry`, `ChartOfAccount`, `BankAccount`, `BillingAccount`, `Transaction`, `Tax`, `Vendor`, `Voucher`, `WalletTransaction`
- **Capabilities:**
  - Date-filtered Financial Command Center (`/financial/dashboard`) with billed revenue, collections, net profit, expenses, overdue debts, bank balances, 6-month cashflow charts, and payment method breakdown.
  - Invoice generation & printing, payment collection, P&L statements, GST/AGR/Cash-Flow/Outstanding reports, vouchers, and wallet recharges.

### G. Reseller & LCO Management
- **Controllers:** `ResellerController`, `LcoController`
- **Models:** `Reseller`, `Lco`
- **Capabilities:** Scoped subscriber & revenue dashboards (`customer_dashboard`) for resellers and LCO partners.

### H. Subscriber Self-Care Portal
- **Controllers:** `PortalAuthController`, `PortalDashboardController`, `PortalBillingController`, `PortalTicketController`, `PortalWifiController`
- **Capabilities:** Dedicated subscriber guard (`subscriber`) with live speed/usage graphs, speed test endpoints, plan browsing, online billing/receipts, Wi-Fi management, and support tickets.

### I. Support, Notifications & RBAC
- **Controllers:** `TicketController`, `TicketCommentController`, `NotificationSettingController`, `RoleController`, `UserController`, `AuditLogController`, `AuditReportController`
- **Service:** `NotificationService`
- **Models:** `Ticket`, `TicketComment`, `NotificationSetting`, `Role`, `User`, `AuditLog`, `LoginLog`

---

## 3. UI Theme System (`/settings/ui-themes`)

- **Controller:** `SettingController@uiThemes`, `SettingController@updateUiThemes`
- **View:** `resources/views/settings/ui_themes.blade.php` & `resources/views/layouts/app.blade.php`
- **Features:**
  - **22 Predefined Themes** defined in `public/css/style.css`: `dark`, `glass`, `cyberpunk`, `ocean`, `dracula`, `nord`, `sunset`, `hacker`, `midnight`, `gruvbox`, `monokai`, `solarized`, `forest`, `lavender`, `contrast`, `miami`, `tokyo`, `material`, `amber`, `neumorph`, `crimson`, `light`.
  - **Per-Browser Personal Overrides** stored in `localStorage` (`theme`, `customAccent`, `customTextPrimary`, `customTextSecondary`, `customBg`).
  - **System-Wide Default** persisted in the `settings` table (`group = 'ui_theme'`), applied automatically whenever a user has no personal `localStorage` override.
  - Zero-FOUC initialization in `<head>` of `layouts/app.blade.php` and theme-aware CSS variables (`--bg-color`, `--sidebar-bg`, `--card-bg`, `--text-primary`, `--text-secondary`, `--border-color`, `--accent-blue`).

---

## 4. Scheduled Tasks (Cron Jobs)

Configured dynamically via `/settings/cron-jobs` and `routes/console.php`:

| Command | Default Frequency | Purpose |
| :--- | :--- | :--- |
| `devices:check-status` | Every 2 minutes | Ping/uptime check for network devices (`NetworkPingService`) |
| `subscribers:expire` | Every 5 minutes | Expire overdue subscribers and enforce MikroTik suspension |
| `mikrotik:poll-sessions` | Every minute | Poll active PPPoE/Hotspot sessions and record usage |
| `billing:check-overdue` | Daily | Check overdue invoices and send reminders |
| `billing:generate-monthly` | Monthly | Generate recurring monthly subscriber invoices |

---

## 5. Local Development & aaPanel Deployment

### Local (Windows / XAMPP)
```powershell
php -v
composer install
php artisan migrate
php artisan view:clear
php artisan serve --host=127.0.0.1 --port=8080
```

### Production (aaPanel / Linux)
1. **PHP:** 8.2 or 8.3 with `curl`, `pdo_mysql`, `openssl`, `mbstring`, `xml`, `bcmath`, `gd`, `zip`, `fileinfo`.
2. **Document Root:** Point the aaPanel site Running Directory to `/public` with the **Laravel** Nginx rewrite rule (`try_files $uri $uri/ /index.php?$query_string;`).
3. **PHP `disable_functions`:** Remove `exec`, `shell_exec`, and `proc_open` if using `NetworkPingService` ICMP ping or OLT Python fallback.
4. **Permissions & Cache:**
   ```bash
   chown -R www:www storage bootstrap/cache public/uploads
   chmod -R 775 storage bootstrap/cache public/uploads
   php artisan migrate --force
   php artisan optimize:clear
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
5. **aaPanel Cron (every 1 minute):**
   ```bash
   php /www/wwwroot/your-domain/artisan schedule:run >> /dev/null 2>&1
   ```
6. **Firewall:** Allow outbound TCP `8728` (MikroTik API), `21` + passive FTP (MikroTik `.rsc` backups > 4 KB), `7557` (GenieACS), and `22`/`23` (OLT).
