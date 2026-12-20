<?php
if (!file_exists(__DIR__ . '/config.php')) {
header('Location: install.php');
exit;
}
require_once __DIR__ . '/config.php';
$settings = [];
try {
$pdo->exec("CREATE TABLE IF NOT EXISTS site_settings (
skey VARCHAR(64) PRIMARY KEY,
svalue TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
foreach ($pdo->query("SELECT skey, svalue FROM site_settings")->fetchAll() as $row) {
$settings[$row['skey']] = $row['svalue'];
}
} catch (Throwable $e) {}
if (!empty($settings['site_title'])) { $siteTitle = $settings['site_title']; }
if (!empty($settings['site_tagline'])) { $siteTagline = $settings['site_tagline']; }
if (!empty($settings['site_desc'])) { $siteDesc = $settings['site_desc']; }
if (!empty($settings['site_url'])) { $canonicalUrl = $settings['site_url']; }
if (!empty($settings['theme_color'])) { $themeColor = $settings['theme_color']; }
$tickerText = $settings['ticker_text'] ?? '24 Jam • Promo Pulsa & Game • QRIS Barcode • DANA, OVO, GoPay, ShopeePay, LinkAja • COD & PayPal • ROYSTHEA77';
$cssUrl = $settings['css_url'] ?? 'https://cdn.jsdelivr.net/gh/roysthea/Blogspot@main/roysthea-skin.css?v=20261220-cms';
$shipRateIdr = (int)($settings['shipping_rate_idr'] ?? 15000);
$shipRateUsd = (float)($settings['shipping_rate_usd'] ?? 1.00);
$codEnabled = ($settings['cod_enabled'] ?? '1') === '1';
$rpage = isset($_GET['rpage']) ? strtolower(trim($_GET['rpage'])) : 'home';
if ($rpage === 'logout') {
session_destroy();
header('Location: index.php?rpage=home');
exit;
}
$stmtCat = $pdo->query("SELECT id, slug, name, is_physical, status, sort_order FROM categories WHERE status = 1 ORDER BY sort_order ASC, id ASC");
$categories = $stmtCat->fetchAll();
$stmt = $pdo->query("SELECT id, code, category, name, is_physical, weight_gram, stock, price_idr, price_usd, status FROM products WHERE status = 1 ORDER BY price_idr ASC");
$products = $stmt->fetchAll();
$recent_orders = [];
$user_paid_count = 0;
if (isset($_SESSION['user_id'])) {
$stmtTrx = $pdo->prepare("SELECT * FROM transactions WHERE user_id = ? ORDER BY id DESC LIMIT 5");
$stmtTrx->execute([$_SESSION['user_id']]);
$recent_orders = $stmtTrx->fetchAll();
$stmtCnt = $pdo->prepare("SELECT COUNT(*) FROM transactions WHERE user_id = ? AND payment_status IN ('PAID','COD_PENDING')");
$stmtCnt->execute([$_SESSION['user_id']]);
$user_paid_count = (int)$stmtCnt->fetchColumn();
}
$catIcons = [
'all' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M4 8h4V4H4v4zm6 12h4v-4h-4v4zm-6 0h4v-4H4v4zm0-6h4v-4H4v4zm6 0h4v-4h-4v4zm6-10v4h4V4h-4zm-6 4h4V4h-4v4zm6 6h4v-4h-4v4zm0 6h4v-4h-4v4z"/></svg>',
'pulsa' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M17 1.01L7 1c-1.1 0-2 .9-2 2v18c0 1.1.9 2 2 2h10c1.1 0 2-.9 2-2V3c0-1.1-.9-1.99-2-1.99zM17 19H7V5h10v14zm-4.2-5.78v1.75l3.2-2.99L12.8 9v1.7c-3.11.43-4.35 2.56-4.8 4.7 1.11-1.5 2.58-2.18 4.8-2.18z"/></svg>',
'data' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M1 9l2 2c4.97-4.97 13.03-4.97 18 0l2-2C16.93 2.93 7.08 2.93 1 9zm8 8l3 3 3-3c-1.65-1.66-4.34-1.66-6 0zm-4-4l2 2c2.76-2.76 7.24-2.76 10 0l2-2C15.14 9.14 8.87 9.14 5 13z"/></svg>',
'ewallet' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M21 18v1c0 1.1-.9 2-2 2H5c-1.11 0-2-.9-2-2V5c0-1.1.89-2 2-2h14c1.1 0 2 .9 2 2v1h-9c-1.11 0-2 .9-2 2v8c0 1.1.89 2 2 2h9zm-9-2h10V8H12v8zm4-2.5c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5z"/></svg>',
'pln' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M11 21h-1l1-7H7.5c-.58 0-.57-.32-.38-.66.19-.34.05-.08.07-.12C8.48 10.94 10.42 7.54 13 3h1l-1 7h3.5c.49 0 .56.33.47.51l-.07.15C12.96 17.55 11 21 11 21z"/></svg>',
'game' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M21 6H3c-1.1 0-2 .9-2 2v8c0 1.1.9 2 2 2h18c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2zm-10 7H8v3H6v-3H3v-2h3V8h2v3h3v2zm4.5 2c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5zm4-3c-.83 0-1.5-.67-1.5-1.5S18.67 9 19.5 9s1.5.67 1.5 1.5-.67 1.5-1.5 1.5z"/></svg>',
'aksesoris' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M12 1c-4.97 0-9 4.03-9 9v7c0 1.66 1.34 3 3 3h3v-8H5v-2c0-3.87 3.13-7 7-7s7 3.13 7 7v2h-4v8h3c1.66 0 3-1.34 3-3v-7c0-4.97-4.03-9-9-9z"/></svg>',
'merchandise' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M18 6h-2c0-2.21-1.79-4-4-4S8 3.79 8 6H6c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2zm-6-2c1.1 0 2 .9 2 2h-4c0-1.1.9-2 2-2zm6 16H6V8h2v2c0 .55.45 1 1 1s1-.45 1-1V8h4v2c0 .55.45 1 1 1s1-.45 1-1V8h2v12z"/></svg>'
];
?>
<!DOCTYPE html>
<html lang="id" dir="ltr">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title><?= htmlspecialchars($siteTitle . ' - ' . $siteTagline, ENT_QUOTES, 'UTF-8') ?></title>
<script>
(function () {
try {
if (localStorage && localStorage.getItem('theme') === 'dark') {  document.documentElement.classList.add('dark-mode');
}
} catch (e) {}
})();
</script>
<link rel="canonical" href="<?= htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8') ?>"/>
<meta name="description" content="<?= htmlspecialchars($siteDesc, ENT_QUOTES, 'UTF-8') ?>"/>
<meta name="theme-color" content="<?= htmlspecialchars($themeColor, ENT_QUOTES, 'UTF-8') ?>"/>
<link rel="stylesheet" href="<?= htmlspecialchars($cssUrl, ENT_QUOTES, 'UTF-8') ?>"/>
</head>
<body>
<?php include __DIR__ . '/includes/topbar.php'; ?>
<header class="header-navigation" id="header">
<div id="header-logo">
<a class="rd-brand-link" href="<?= rpage_url('home') ?>" title="<?= htmlspecialchars($siteTitle) ?>">
<svg width="270" height="67" viewBox="0 0 270 67" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="ROYSTHEA77">
<rect width="270" height="67" fill="none" />
<g stroke="#ffffff" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round">
<path d="M10 55 H35 L45 40 H25 Z" />
<path d="M30 40 L45 20 L60 35" />
<path d="M60 35 L55 45" />
</g>
<text x="75" y="35" font-family="Arial, Helvetica, sans-serif" font-weight="bold" font-size="22" fill="#333333">
ROYSTHEA<tspan fill="#007700">77</tspan>
</text>
<text x="75" y="55" font-family="Arial, Helvetica, sans-serif" font-style="italic" font-size="10" fill="#444444">
<?= htmlspecialchars($siteTagline) ?>
</text>
</svg>
</a>
</div>
</header>
<div class="header-dasi">
<div class="rd-dasi-ticker" aria-label="Info Promo">
<div class="rd-dasi-track">
<span><?= htmlspecialchars($tickerText) ?></span>
<span aria-hidden="true">&bull;</span>
<span aria-hidden="true"><?= htmlspecialchars($tickerText) ?></span>
</div>
</div>
</div>
<div class="header-jass"/>

<div class="rd-below-search-logo">
<div class="rd-below-search-inner">
<div class="rd-brand-badge">
<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>
<div>
<div class="rd-brand-title"><?= htmlspecialchars($siteTitle) ?></div>
<div class="rd-brand-tag"><?= htmlspecialchars($siteTagline) ?></div>
</div>
</div>
<div class="rd-brand-actions">
<a href="<?= rpage_url('home') ?>" class="rd-pill-link">Home</a>
<a href="<?= rpage_url('shop') ?>" class="rd-pill-link">Shop</a>
<a href="<?= rpage_url('blog') ?>" class="rd-pill-link">Blog</a>
<a href="<?= rpage_url('admin') ?>" class="rd-pill-link">Admin</a>
</div>
</div>
</div>

<main class="mp-container">
<?php
switch ($rpage) {
case 'shop': include __DIR__ . '/store/index.php'; break;
case 'blog': include __DIR__ . '/blog/index.php'; break;
case 'login': include __DIR__ . '/user/login.php'; break;
case 'dashboard': include __DIR__ . '/user/dashboard.php'; break;
case 'admin': include __DIR__ . '/admin/index.php'; break;
case 'home':
default:
?>
<section class="mp-hero-card">
<div class="mp-hero-top">
<div class="mp-hero-brand">
<svg width="42" height="42" viewBox="0 0 60 52" fill="none"><g stroke="#18181b" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M8 42 H32 L42 27 H22 Z"/><path d="M27 27 L42 9 L56 23"/><path d="M56 23 L51 32"/></g></svg>
<div>
<h1>ROYSTHEA<span>77</span></h1>
<div class="mp-tagline"><?= htmlspecialchars($siteTagline) ?></div>
</div>
</div>
<a class="mp-hero-pill" href="<?= rpage_url('blog') ?>" title="Buka Blog"><span>Blog</span></a>
</div>
<div style="margin:10px 0;">
<?php if (isset($_SESSION['user_id'])): ?>
<div style="font-size:12px;">Member &bull; <?php echo htmlspecialchars($_SESSION['user_name']); ?></div>
<div style="font-weight:800; font-size:16px;"><?php echo $user_paid_count; ?> Transaksi Aktif</div>
<?php else: ?>
<div style="font-size:12px;">QRIS Barcode &bull; Dompet Digital ID &bull; PayPal &amp; COD</div>
<div style="font-weight:800; font-size:16px;">Digital &amp; Produk Fisik</div>
<?php endif; ?>
</div>
<div class="mp-hero-bottom-bar">
<?php if (!isset($_SESSION['user_id'])): ?>
<span style="font-size:12px;">Masuk dengan akun member untuk SN, Token &amp; Resi</span>
<a class="mp-pill-action" href="<?= rpage_url('login') ?>">Masuk &rarr;</a>
<?php else: ?>
<span style="font-size:12px;">Cek SN, Token PLN &amp; Nomor Resi di Dashboard</span>
<a class="mp-pill-action" href="<?= rpage_url('dashboard') ?>">Dashboard &rarr;</a>
<?php endif; ?>
</div>
</section>
<section class="mp-app-card">
<div class="mp-card-head">
<div>
<h2 style="margin:0; font-size:16px;">Tujuan / Penerima</h2>
<p style="margin:2px 0 0; font-size:12px; opacity:0.7;">Nomor HP / ID Tujuan / Nama &amp; Alamat Penerima</p>
</div>
<button class="mp-pill-action" onclick="document.getElementById('custTarget').focus()" type="button">Isi &rarr;</button>
</div>
<input class="mp-input" id="custTarget" placeholder="Nomor HP / ID Tujuan / Nama Penerima Barang" type="text"/>
<div id="physicalAddressBox" style="display:none;">
<textarea class="mp-textarea" id="shippingAddress" rows="3" placeholder="Alamat Lengkap Pengiriman Barang (wajib untuk Ongkir & COD)"></textarea>
</div>
</section>
<section class="mp-app-card">
<div class="mp-card-head">
<h2 style="margin:0; font-size:16px;">Kategori &amp; Produk</h2>
<button class="mp-pill-action" onclick="filterCat('all', document.querySelector('.mp-cat-tile[data-slug=all]'))" type="button">Semua</button>
</div>
<div class="mp-cat-grid" id="categoryTabs">
<button class="mp-cat-tile active" data-slug="all" onclick="filterCat('all', this)" type="button"><?php echo $catIcons['all']; ?><span>Semua</span></button>
<?php foreach ($categories as $cat): $slug = $cat['slug']; $icon = $catIcons[$slug] ?? $catIcons['all']; ?>
<button class="mp-cat-tile" data-slug="<?php echo htmlspecialchars($slug); ?>" onclick="filterCat('<?php echo htmlspecialchars($slug); ?>', this)" type="button"><?php echo $icon; ?><span><?php echo htmlspecialchars($cat['name']); ?></span></button>
<?php endforeach; ?>
</div>
<div class="mp-prod-grid" id="productContainer"></div>
</section>
<section class="mp-app-card">
<div class="mp-card-head">
<h2 style="margin:0; font-size:16px;">Metode Pembayaran &amp; Ongkir</h2>
<span style="font-size:12px; font-weight:700; color:#f67938;">Tarif/kg: Rp <?= number_format($shipRateIdr, 0, ',', '.') ?></span>
</div>
<div style="font-size:11px;font-weight:700;opacity:0.7;margin-top:8px;">Dompet Digital Indonesia &amp; Barcode</div>
<div class="pay-opt-row">
<button type="button" class="pay-opt-btn active" data-method="QRIS" onclick="setPaymentMethod('QRIS')">QRIS (Barcode)</button>
<button type="button" class="pay-opt-btn" data-method="DANA" onclick="setPaymentMethod('DANA')">DANA</button>
<button type="button" class="pay-opt-btn" data-method="OVO" onclick="setPaymentMethod('OVO')">OVO</button>
<button type="button" class="pay-opt-btn" data-method="GOPAY" onclick="setPaymentMethod('GOPAY')">GoPay</button>
<button type="button" class="pay-opt-btn" data-method="SHOPEEPAY" onclick="setPaymentMethod('SHOPEEPAY')">ShopeePay</button>
<button type="button" class="pay-opt-btn" data-method="LINKAJA" onclick="setPaymentMethod('LINKAJA')">LinkAja</button>
</div>
<div style="font-size:11px;font-weight:700;opacity:0.7;margin-top:8px;">Internasional &amp; Tunai</div>
<div class="pay-opt-row">
<button type="button" class="pay-opt-btn" data-method="PAYPAL_USD" onclick="setPaymentMethod('PAYPAL_USD')">PayPal (USD)</button>
<?php if ($codEnabled): ?>
<button type="button" id="payCodBtn" class="pay-opt-btn" data-method="COD" onclick="setPaymentMethod('COD')" style="display:none;">COD (Bayar di Tempat)</button>
<?php endif; ?>
</div>
<div style="margin-top:10px; font-size:13px; line-height:1.8;">
<div style="display:flex; justify-content:space-between;"><span>Produk:</span><strong id="sumProd">-</strong></div>
<div style="display:flex; justify-content:space-between;"><span>Tipe:</span><strong id="sumType">Digital</strong></div>
<div style="display:flex; justify-content:space-between;"><span>Tujuan:</span><strong id="sumTarget">-</strong></div>
<div style="display:flex; justify-content:space-between;"><span>Ongkir:</span><strong id="sumShip">Gratis / Digital</strong></div>
<div style="display:flex; justify-content:space-between;"><span>Metode:</span><strong id="sumMethod">QRIS (Barcode)</strong></div>
<div style="display:flex; justify-content:space-between; font-size:15px; border-top:1px dashed #d4d4d8; padding-top:6px; margin-top:4px;"><span>Total Bayar:</span><strong id="sumTotal">Rp 0</strong></div>
</div>
</section>
<?php include __DIR__ . '/blog/widget_home.php'; ?>
<?php break; } ?>
</main>
<?php if ($rpage === 'home'): ?>
<div class="mp-bottom-dock" id="checkoutSection">
<button class="mp-dock-btn" id="btnSubmit" onclick="submitOrder()" type="button">
<svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M11 21h-1l1-7H7.5c-.58 0-.57-.32-.38-.66.19-.34.05-.08.07-.12C8.48 10.94 10.42 7.54 13 3h1l-1 7h3.5c.49 0 .56.33.47.51l-.07.15C12.96 17.55 11 21 11 21z"/></svg>
<span>CHECKOUT SEKARANG</span>
</button>
</div>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
<script>
window.STORE_CFG = {
shipRateIdr: <?= (int)$shipRateIdr ?>,
shipRateUsd: <?= json_encode((float)$shipRateUsd) ?>,
codEnabled: <?= $codEnabled ? 'true' : 'false' ?>
};
const CATEGORIES = <?php echo json_encode($categories, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
const CATALOG = <?php echo json_encode($products, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
let currentCategory = 'all';
let searchKeyword = '';
let selectedProduct = CATALOG[0] || null;
let selectedPayment = 'QRIS';
</script>
<script src="assets/app.js?v=20261220-cms5"></script>
</body>
</html>
