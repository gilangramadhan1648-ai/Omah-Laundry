<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/staff_shell.php';
require_once __DIR__ . '/../../includes/layout_head.php';
require_once __DIR__ . '/../../includes/layout_foot.php';

/** @var array $currentUser */

http_response_code(403);
render_layout_head('Akses Terbatas — Omah Laundry');
render_staff_shell_start($currentUser, '/karyawan');
?>
<div class="mx-auto max-w-lg rounded-3xl border border-[#E7DDC7] bg-[#FFFDF7] p-6 text-center space-y-4">
  <h1 class="font-display text-xl font-bold text-[#472F26]">
    Akses Terbatas
  </h1>
  <p class="text-sm text-[#6E594E]">
    Halaman tersebut hanya dapat diakses oleh Pemilik / Admin.
  </p>
  <a
    href="<?= e(app_url('/karyawan')) ?>"
    class="inline-flex items-center min-h-[44px] cursor-pointer rounded-xl bg-[#472F26] px-5 py-2.5 text-sm font-bold text-[#FFFDF7]"
  >
    Ke Dashboard Karyawan
  </a>
</div>
<?php
render_staff_shell_end();
render_layout_foot();
