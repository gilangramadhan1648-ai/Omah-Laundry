<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/icons.php';

function render_order_timeline(string $currentStage, array $stageHistory): string
{
    $steps = build_timeline_steps($currentStage, $stageHistory);
    $totalSteps = count($steps);

    ob_start();
    ?>
    <ol class="space-y-0" aria-label="Progres Laundry">
      <?php foreach ($steps as $index => $step): ?>
        <?php
          $isLast = ($index === $totalSteps - 1);
          $formattedTime = format_indonesian_datetime($step['timestamp']);
          $lineColor = $step['state'] === 'completed' ? 'bg-[#1F2D4D]' : 'bg-[#DDE5F1]';
          $titleClass = $step['state'] === 'upcoming'
              ? 'font-medium text-[#8EA6C6]'
              : 'font-semibold text-[#1F2D4D]';
        ?>
        <li class="relative flex gap-3.5 pb-4.5 last:pb-0">
          <?php if (!$isLast): ?>
            <span
              aria-hidden="true"
              class="absolute left-[13px] top-7 bottom-0 w-0.5 <?= $lineColor ?>"
            ></span>
          <?php endif; ?>

          <div class="relative z-10 flex items-start pt-0.5 shrink-0">
            <?php if ($step['state'] === 'completed'): ?>
              <span class="flex h-7 w-7 items-center justify-center rounded-full bg-[#1F2D4D] text-[#FFFFFF]">
                <?= lucide_icon('check', 'h-3.5 w-3.5 stroke-[2.6]') ?>
              </span>
            <?php elseif ($step['state'] === 'current'): ?>
              <span class="flex h-7 w-7 items-center justify-center rounded-full border-2 border-[#4A7A99] bg-[#DDE5F1]">
                <span class="h-2.5 w-2.5 rounded-full bg-[#1F2D4D]"></span>
              </span>
            <?php else: ?>
              <span class="flex h-7 w-7 items-center justify-center rounded-full border border-[#DDE5F1] bg-[#F4F6FB]">
                <span class="h-2 w-2 rounded-full bg-[#AEBFD8]"></span>
              </span>
            <?php endif; ?>
          </div>

          <div class="min-w-0 flex-1 pt-0.5">
            <p class="text-sm leading-snug <?= $titleClass ?>">
              <?= e($step['label']) ?>
            </p>
            <?php if ($step['state'] === 'current'): ?>
              <p class="mt-0.5 text-xs font-semibold text-[#4A7A99]">
                Sedang diproses<?= $formattedTime !== '' ? ' · ' . e($formattedTime) : '' ?>
              </p>
            <?php elseif ($formattedTime !== ''): ?>
              <p class="mt-0.5 text-xs text-[#46609A] tabular-nums"><?= e($formattedTime) ?></p>
            <?php else: ?>
              <p class="mt-0.5 text-xs text-[#8EA6C6]">Belum sampai tahap ini</p>
            <?php endif; ?>
          </div>
        </li>
      <?php endforeach; ?>
    </ol>
    <?php
    return (string) ob_get_clean();
}
