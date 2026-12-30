<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/repository.php';
require_once __DIR__ . '/../includes/icons.php';
require_once __DIR__ . '/../includes/public_header.php';
require_once __DIR__ . '/../includes/layout_head.php';
require_once __DIR__ . '/../includes/layout_foot.php';

$settings = get_business_settings();
$publicStats = get_public_outlet_stats();
$orderCodeInput = (string) ($_GET['code'] ?? '');
$errorMsg = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $orderCodeInput = (string) ($_POST['order_code'] ?? '');
    $normalized = normalize_order_code($orderCodeInput);
    if ($normalized === '') {
        $errorMsg = 'Masukkan kode pesananmu dulu ya.';
    } elseif (!is_valid_order_code_format($normalized)) {
        $errorMsg = 'Format kode belum pas. Contoh yang benar: OMH-202612-101.';
    } else {
        $found = find_order_by_code($normalized);
        if (!$found) {
            $errorMsg = "Kode {$normalized} belum ketemu. Cek lagi tulisan di nota atau chat admin.";
        } else {
            redirect_to('/track/' . rawurlencode($normalized));
        }
    }
}

$waUrl = build_whatsapp_url($settings['whatsappNumber']);
$foldedImgUrl = asset_url('assets/img/folded-laundry.jpg');
$ironingImgUrl = asset_url('assets/img/ironing-process.jpg');
$rackImgUrl = asset_url('assets/img/clothes-rack.jpg');

$serviceNotes = [
    'Reguler' => 'Cuci, kering, dan lipat rapi untuk baju harian atau kos.',
    'Kilat' => 'Prioritas pengerjaan lebih cepat buat kebutuhan mendadak.',
    'Satuan' => 'Dihitung per potong untuk jas, kemeja kerja, jaket, atau gaun.',
    'Treatment' => 'Fokus bersihkan noda membandel atau bahan yang butuh perhatian lebih.',
];

render_layout_head('Omah Laundry — Laundry Bersih & Terpantau di Sukoharjo');
?>
<div class="min-h-screen flex flex-col bg-[#F4F6FB] text-[#1F2D4D]">
  <!-- 1. Floating Capsule Header -->
  <?= render_public_header('home') ?>

  <main class="flex-1">
    <!-- 2. Hero: Asymmetric headline + 1 sentence + 2 buttons + 2 natural photos -->
    <section class="mx-auto max-w-6xl px-4 pt-10 pb-12 sm:px-6 sm:pt-14 sm:pb-16 lg:px-8">
      <div class="grid grid-cols-1 gap-10 lg:grid-cols-12 lg:items-center lg:gap-12">
        <div class="lg:col-span-6 space-y-6">

          <h1 class="ol-hero-heading">
            Cucian bersih,<br />
            tanpa perlu<br />
            tanya terus.
          </h1>

          <p class="max-w-md text-[15px] sm:text-base leading-relaxed text-[#46609A]">
            Layanan cuci harian — setiap nota punya kode unik supaya progres cucian bisa kamu cek sendiri kapan saja.
          </p>

          <div class="flex flex-wrap items-center gap-3 pt-1">
            <a href="<?= e(app_url('/#cek-status')) ?>" data-scroll-target="cek-status" class="ol-btn-navy">
              <span>Cek Status</span>
              <?= lucide_icon('arrow-right', 'h-4 w-4 shrink-0') ?>
            </a>
            <a href="<?= e($waUrl) ?>" target="_blank" rel="noopener noreferrer" class="ol-btn-outline">
              <span>Chat WhatsApp</span>
            </a>
          </div>
        </div>

        <!-- 2 Photos styled after reference (clean rounded frame + crisp white corner label) -->
        <div class="lg:col-span-6 grid grid-cols-12 gap-4 sm:gap-5 items-end">
          <div class="col-span-7">
            <div class="ol-photo-frame aspect-[3/4]">
              <img
                src="<?= e($foldedImgUrl) ?>"
                alt="Tumpukan pakaian katun dan handuk yang sudah dilipat rapi di meja Omah Laundry"
              />
              <span class="ol-photo-tag">
                <span>01</span>
                <span class="ol-photo-tag-sub">Lipat rapi</span>
              </span>
            </div>
          </div>

          <div class="col-span-5 pb-4 sm:pb-8">
            <div class="ol-photo-frame aspect-[4/5]">
              <img
                src="<?= e($ironingImgUrl) ?>"
                alt="Proses menyetrika kemeja biru muda di meja setrika uap Omah Laundry"
              />
              <span class="ol-photo-tag">
                <span>02</span>
                <span class="ol-photo-tag-sub">Setrika uap</span>
              </span>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- 3. Brief business numbers (auto from database with safe fallback) -->
    <section aria-label="Angka Singkat Usaha" class="mx-auto max-w-6xl px-4 pb-12 sm:px-6 sm:pb-16 lg:px-8">
      <div class="ol-stat-strip">
        <div class="ol-stat-cell">
          <p class="ol-stat-value tabular-nums">
            <?= $publicStats['completedThisMonth'] !== null ? e(number_format($publicStats['completedThisMonth'], 0, ',', '.')) : '—' ?>
          </p>
          <p class="ol-stat-label">Cucian selesai bulan ini</p>
          <p class="ol-stat-note"><?= $publicStats['connected'] ? 'Otomatis dari database' : 'Database belum terhubung' ?></p>
        </div>
        <div class="ol-stat-cell">
          <p class="ol-stat-value tabular-nums">
            <?= $publicStats['totalCustomers'] !== null ? e(number_format($publicStats['totalCustomers'], 0, ',', '.')) : '—' ?>
          </p>
          <p class="ol-stat-label">Pelanggan terdaftar</p>
          <p class="ol-stat-note"><?= $publicStats['connected'] ? 'Otomatis dari database' : 'Database belum terhubung' ?></p>
        </div>
        <div class="ol-stat-cell">
          <p class="ol-stat-value">—</p>
          <p class="ol-stat-label">Tahun beroperasi</p>
          <p class="ol-stat-note">2021</p>
        </div>
        <div class="ol-stat-cell">
          <p class="ol-stat-value tabular-nums"><?= (int) LAUNDRY_SERVICES['Reguler']['defaultDays'] ?> hari</p>
          <p class="ol-stat-label">Estimasi selesai reguler</p>
          <p class="ol-stat-note">Standar layanan reguler</p>
        </div>
      </div>
      <p class="mt-2.5 text-xs text-[#8EA6C6]">
        Jumlah cucian selesai dan pelanggan diperbarui otomatis dari database. Untuk tahun beroperasi, silakan isi manual di <code>pages/home.php</code>.
      </p>
    </section>

    <!-- 4. Lacak Pesanan (Primary Feature) -->
    <section id="cek-status" class="mx-auto max-w-6xl px-4 py-8 sm:px-6 sm:py-12 lg:px-8 scroll-mt-24">
      <div class="ol-panel-navy p-7 sm:p-10 lg:p-12">
        <div class="grid grid-cols-1 gap-8 lg:grid-cols-12 lg:items-center">
          <div class="lg:col-span-5 space-y-3">
            <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#8EA6C6]">
              Lacak Pesanan · Tanpa Login
            </p>
            <h2 class="font-display text-4xl sm:text-5xl font-extrabold uppercase leading-[0.95] text-[#FFFFFF]">
              Cucianmu sampai mana?
            </h2>
            <p class="text-sm sm:text-[15px] leading-relaxed text-[#AEBFD8]">
              Ketik kode yang tertulis di nota, lalu progres cucianmu langsung muncul — mulai dari diterima, dicuci, disetrika, sampai siap diambil.
            </p>
          </div>

          <div class="lg:col-span-7">
            <div class="rounded-[20px] bg-[#FFFFFF] p-5 sm:p-6 text-[#1F2D4D]">
              <form id="home-track-form" method="post" action="<?= e(app_url('/')) ?>" class="space-y-3" novalidate>
                <label for="home-order-code" class="block text-xs font-bold uppercase tracking-[0.08em] text-[#4A7A99]">
                  Kode Pesanan
                </label>
                <div class="flex flex-col gap-2.5 sm:flex-row">
                  <div class="relative flex-1 min-w-0">
                    <?= lucide_icon('search', 'pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-[#4A7A99]') ?>
                    <input
                      id="home-order-code"
                      name="order_code"
                      type="text"
                      value="<?= e($orderCodeInput) ?>"
                      placeholder="Contoh: OMH-202612-101"
                      class="w-full min-h-[48px] rounded-[14px] border border-[#DDE5F1] bg-[#F4F6FB] pl-10 pr-4 font-mono text-sm font-semibold text-[#1F2D4D] placeholder:font-sans placeholder:font-normal placeholder:text-[#8EA6C6] focus:border-[#4A7A99] focus:bg-[#FFFFFF] focus:outline-none"
                      autocomplete="off"
                    />
                  </div>
                  <button
                    id="home-track-submit"
                    type="submit"
                    class="ol-btn-navy min-h-[48px] rounded-[14px] px-6 shrink-0 disabled:opacity-60"
                  >
                    <span data-label>Cek Sekarang</span>
                  </button>
                </div>

                <p
                  id="home-track-error"
                  role="alert"
                  class="<?= $errorMsg !== '' ? '' : 'hidden ' ?>rounded-xl border border-[#D9822B] bg-[#FCE8D5] px-3.5 py-2.5 text-xs font-semibold text-[#7A3E0A]"
                >
                  <?= e($errorMsg) ?>
                </p>
              </form>

              <div class="mt-3.5 flex flex-wrap items-center gap-2 text-xs text-[#46609A]">
                <span>Coba contoh kode di data awal:</span>
                <button
                  type="button"
                  id="home-sample-code-btn"
                  data-sample-code="OMH-202612-101"
                  class="cursor-pointer rounded-full border border-[#DDE5F1] bg-[#F4F6FB] px-3 py-1 font-mono text-[11px] font-semibold text-[#1F2D4D] hover:bg-[#DDE5F1]"
                >
                  OMH-202612-101
                </button>
              </div>

              <!-- Instant Inline Tracking Result (populated by JS via /api/track.php) -->
              <div id="home-track-result" class="hidden mt-5 pt-5 border-t border-[#DDE5F1] space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                  <div>
                    <p class="font-mono text-base font-bold text-[#1F2D4D] tabular-nums" data-res-code></p>
                    <p class="text-xs text-[#46609A] mt-0.5" data-res-meta></p>
                  </div>
                  <span class="inline-flex items-center rounded-full bg-[#DDE5F1] px-3 py-1 text-xs font-bold text-[#1F2D4D]" data-res-stage></span>
                </div>

                <div>
                  <div class="ol-track-progress-bar" data-res-bar aria-hidden="true"></div>
                  <div class="mt-2 flex items-center justify-between text-[11px] text-[#4A7A99]">
                    <span>Diterima</span>
                    <span data-res-step-label></span>
                    <span>Selesai</span>
                  </div>
                </div>

                <div data-res-issue class="hidden rounded-xl border border-[#D9822B] bg-[#FCE8D5] px-3.5 py-2.5 text-xs font-semibold text-[#7A3E0A]"></div>

                <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                  <span class="text-[#46609A]">
                    Estimasi selesai: <strong class="text-[#1F2D4D] tabular-nums" data-res-est></strong>
                  </span>
                  <a href="#" data-res-link class="font-bold text-[#1F2D4D] underline underline-offset-4 hover:text-[#4A7A99]">
                    Lihat timeline lengkap
                  </a>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- 5. Layanan: Price list layout (NOT 4 twin cards) -->
    <section id="layanan" class="mx-auto max-w-6xl px-4 py-14 sm:px-6 sm:py-20 lg:px-8 scroll-mt-24">
      <div class="grid grid-cols-1 gap-10 lg:grid-cols-12 lg:items-start lg:gap-14">
        <div class="lg:col-span-5 space-y-6">
          <div class="space-y-2.5">
            <p class="ol-section-eyebrow">Daftar Layanan</p>
            <h2 class="ol-section-heading">
              Pilih sesuai<br />kebutuhan cucianmu.
            </h2>
            <p class="text-sm sm:text-[15px] leading-relaxed text-[#46609A]">
              Harga jelas dari awal berdasarkan berat atau jumlah potong. Estimasi selesai langsung dicatat di nota.
            </p>
          </div>

          <div class="ol-photo-frame aspect-[4/3]">
            <img
              src="<?= e($rackImgUrl) ?>"
              alt="Rak gantung pakaian kemeja dan jaket bersih hasil cuci satuan dan treatment"
            />
            <span class="ol-photo-tag">
              <span>03</span>
              <span class="ol-photo-tag-sub">Siap diambil</span>
            </span>
          </div>
        </div>

        <div class="lg:col-span-7">
          <div class="ol-panel p-6 sm:p-8">
            <div class="flex items-baseline justify-between gap-4 pb-4">
              <h3 class="font-display text-2xl font-bold uppercase text-[#1F2D4D]">
                Tarif Layanan
              </h3>
              <span class="text-xs font-medium text-[#4A7A99]">
                Per kg / per pcs
              </span>
            </div>

            <div class="ol-price-list">
              <?php foreach (LAUNDRY_SERVICES as $svc): ?>
                <div class="ol-price-row">
                  <div class="min-w-0">
                    <div class="flex flex-wrap items-baseline gap-2.5">
                      <span class="font-display text-2xl font-extrabold uppercase tracking-wide text-[#1F2D4D]">
                        <?= e($svc['label']) ?>
                      </span>
                      <span class="text-xs font-semibold text-[#4A7A99]">
                        Est. <?= (int) $svc['defaultDays'] ?> hari
                      </span>
                    </div>
                    <p class="mt-1 text-sm text-[#46609A] leading-relaxed">
                      <?= e($serviceNotes[$svc['key']] ?? $svc['description']) ?>
                    </p>
                  </div>

                  <div class="sm:text-right shrink-0">
                    <p class="font-display text-2xl font-extrabold text-[#1F2D4D] tabular-nums leading-none">
                      <?= e(format_rupiah($svc['pricePerUnit'])) ?>
                    </p>
                    <p class="mt-1 text-xs font-semibold text-[#4A7A99]">
                      per <?= e($svc['unit']) ?>
                    </p>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>

            <p class="mt-4 text-xs text-[#8EA6C6]">
              Catatan: Tarif di atas mengikuti data layanan aktif pada sistem. Sesuaikan bila ada perubahan harga di outlet.
            </p>
          </div>
        </div>
      </div>
    </section>

    <!-- 6. Tentang Omah Laundry -->
    <section id="tentang" class="mx-auto max-w-6xl px-4 pb-16 sm:px-6 sm:pb-24 lg:px-8 scroll-mt-24">
      <div class="ol-panel p-7 sm:p-10 lg:p-12">
        <div class="grid grid-cols-1 gap-8 lg:grid-cols-12 lg:items-start lg:gap-12">
          <div class="lg:col-span-5 space-y-3">
            <p class="ol-section-eyebrow">Tentang Kami</p>
            <h2 class="ol-section-heading">
              Laundry lokal <br /> yang rapi<br />soal pencatatan.
            </h2>
          </div>

          <div class="lg:col-span-7 space-y-7">
            <p class="text-[15px] sm:text-base leading-relaxed text-[#46609A]">
              <?= e($settings['businessName']) ?> hadir melayani kebutuhan cuci harian mahasiswa kos, pekerja, dan keluarga. Setiap pesanan dipisahkan per pelanggan, dikerjakan sesuai urutan masuk, dan diberi kode pelacakan supaya kamu tahu persis kapan cucian sudah selesai tanpa harus bolak-balik datang atau menunggu balasan chat.
            </p>

            <div class="grid grid-cols-1 gap-6 sm:grid-cols-3 pt-5 border-t border-[#DDE5F1]">
              <div>
                <p class="font-display text-3xl font-extrabold text-[#4A7A99] leading-none">01</p>
                <p class="mt-2 text-sm font-bold text-[#1F2D4D]">Titip &amp; terima kode</p>
                <p class="mt-1 text-xs leading-relaxed text-[#46609A]">
                  Cucian ditimbang di kasir dan langsung tercatat dengan kode unik di nota.
                </p>
              </div>
              <div>
                <p class="font-display text-3xl font-extrabold text-[#4A7A99] leading-none">02</p>
                <p class="mt-2 text-sm font-bold text-[#1F2D4D]">Diproses bertahap</p>
                <p class="mt-1 text-xs leading-relaxed text-[#46609A]">
                  Status diperbarui oleh tim saat dicuci, dikeringkan, disetrika, sampai dikemas.
                </p>
              </div>
              <div>
                <p class="font-display text-3xl font-extrabold text-[#4A7A99] leading-none">03</p>
                <p class="mt-2 text-sm font-bold text-[#1F2D4D]">Siap diambil</p>
                <p class="mt-1 text-xs leading-relaxed text-[#46609A]">
                  Kalau ada catatan kendala cuaca atau noda khusus, langsung tertulis di statusmu.
                </p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  </main>

  <!-- 7. Closing / Footer: WA CTA + Address & Opening Hours (placeholders) -->
  <footer class="mx-auto w-full max-w-6xl px-4 pb-8 sm:px-6 lg:px-8">
    <div class="ol-panel-navy-card p-7 sm:p-10">
      <div class="grid grid-cols-1 gap-8 lg:grid-cols-12 lg:items-end">
        <div class="lg:col-span-6 space-y-4">
          <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#8EA6C6]">
            Ada pertanyaan soal cucian?
          </p>
          <h2 class="font-display text-3xl sm:text-4xl font-extrabold uppercase leading-[0.98] text-[#FFFFFF]">
            Chat admin lewat WhatsApp untuk tanya jadwal atau status.
          </h2>
          <div class="pt-1">
            <a href="<?= e($waUrl) ?>" target="_blank" rel="noopener noreferrer" class="ol-btn-light">
              <?= lucide_icon('message-circle', 'h-4 w-4 shrink-0') ?>
              <span>Chat Admin WhatsApp</span>
            </a>
          </div>
        </div>

        <div class="lg:col-span-6 grid grid-cols-1 gap-5 sm:grid-cols-2 pt-6 border-t border-[#46609A] lg:border-t-0 lg:pt-0">
          <div>
            <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#8EA6C6]">Alamat</p>
            <p class="mt-1.5 text-sm leading-relaxed text-[#FFFFFF]">
              <?= e($settings['businessAddress']) ?>
            </p>
          </div>
          <div>
            <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#8EA6C6]">Jam Buka</p>
            <p class="mt-1.5 text-sm leading-relaxed text-[#FFFFFF]">
              <?= e($settings['businessHours']) ?>
            </p>
          </div>
        </div>
      </div>

      <div class="mt-8 pt-6 border-t border-[#46609A] flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <?= render_brand_mark('dark') ?>
        <nav class="flex flex-wrap items-center gap-x-6 gap-y-2 text-xs font-semibold text-[#AEBFD8]" aria-label="Tautan Footer">
          <a href="<?= e(app_url('/#cek-status')) ?>" data-scroll-target="cek-status" class="hover:text-[#FFFFFF]">Cek Status</a>
          <a href="<?= e(app_url('/#layanan')) ?>" data-scroll-target="layanan" class="hover:text-[#FFFFFF]">Layanan</a>
          <a href="<?= e(app_url('/#tentang')) ?>" data-scroll-target="tentang" class="hover:text-[#FFFFFF]">Tentang</a>
          <a href="<?= e(app_url('/login')) ?>" class="hover:text-[#FFFFFF]">Masuk Admin &amp; Karyawan</a>
        </nav>
      </div>
    </div>
  </footer>
</div>
<?php
render_layout_foot();
