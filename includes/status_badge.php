<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/icons.php';

function render_status_badge(string $stage, bool $hasIssue = false, bool $compact = false): string
{
    $styles = [
        'diterima' => 'bg-[#F4F6FB] text-[#1F2D4D] border-[#DDE5F1]',
        'dicuci' => 'bg-[#DDE5F1] text-[#1F2D4D] border-[#AEBFD8]',
        'dikeringkan' => 'bg-[#F5EEDB] text-[#6B4E08] border-[#DFCFA0]',
        'disetrika' => 'bg-[#E2E8F5] text-[#26375C] border-[#AEBFD8]',
        'dikemas' => 'bg-[#DDEAF0] text-[#244E66] border-[#A7C4D4]',
        'siap' => 'bg-[#DCECE5] text-[#1B4A36] border-[#9EC7B5]',
        'selesai' => 'bg-[#1F2D4D] text-[#FFFFFF] border-[#1F2D4D]',
    ];

    $label = get_stage_label($stage);
    $styleClass = $styles[$stage] ?? $styles['diterima'];
    $padClass = $compact ? 'px-2.5 py-0.5 text-[11px]' : 'px-3 py-1 text-xs';

    $html = '<span class="inline-flex items-center gap-1.5 flex-wrap">';
    $html .= '<span class="inline-flex items-center gap-1.5 rounded-full border font-semibold whitespace-nowrap shrink-0 ' . $padClass . ' ' . $styleClass . '">';
    if ($stage === 'selesai') {
        $html .= lucide_icon('check', 'w-3 h-3 shrink-0 stroke-[2.5]');
    } else {
        $html .= '<span style="display:inline-block;width:6px;height:6px;border-radius:9999px;background-color:currentColor;opacity:0.85;flex-shrink:0;" aria-hidden="true"></span>';
    }
    $html .= '<span>' . e($label) . '</span>';
    $html .= '</span>';

    if ($hasIssue && $stage !== 'selesai') {
        $html .= '<span class="inline-flex items-center gap-1 rounded-full border border-[#D9822B] bg-[#FCE8D5] px-2.5 py-0.5 text-[11px] font-semibold text-[#7A3E0A] whitespace-nowrap shrink-0">';
        $html .= lucide_icon('alert-triangle', 'w-3 h-3 shrink-0');
        $html .= '<span>Kendala</span>';
        $html .= '</span>';
    }

    $html .= '</span>';
    return $html;
}

function render_payment_status_badge(string $paymentStatus, bool $compact = false): string
{
    $isPaid = ($paymentStatus === 'lunas');
    $label = get_payment_status_label($paymentStatus);
    $styleClass = $isPaid
        ? 'bg-[#DCECE5] text-[#1B4A36] border-[#9EC7B5]'
        : 'bg-[#F5EEDB] text-[#6B4E08] border-[#DFCFA0]';
    $padClass = $compact ? 'px-2.5 py-0.5 text-[11px]' : 'px-3 py-1 text-xs';

    $html = '<span class="inline-flex items-center gap-1.5 rounded-full border font-semibold whitespace-nowrap shrink-0 ' . $padClass . ' ' . $styleClass . '">';
    if ($isPaid) {
        $html .= lucide_icon('check', 'w-3 h-3 shrink-0 stroke-[2.5]');
    } else {
        $html .= '<span style="display:inline-block;width:6px;height:6px;border-radius:9999px;background-color:currentColor;opacity:0.85;flex-shrink:0;" aria-hidden="true"></span>';
    }
    $html .= '<span>' . e($label) . '</span>';
    $html .= '</span>';
    return $html;
}
