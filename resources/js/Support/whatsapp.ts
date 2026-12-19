/**
 * Format numeric value as Indonesian Rupiah currency string.
 */
export function formatRupiah(amount: number | string | null | undefined): string {
    const num = Number(amount ?? 0);
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(isNaN(num) ? 0 : num);
}

/**
 * Normalize phone numbers to Indonesian international format without plus (e.g. 6281234567890).
 */
export function normalizePhoneForWhatsApp(phone: string | null | undefined): string {
    if (!phone) return '';
    let cleaned = phone.replace(/[^0-9]/g, '');
    if (cleaned.startsWith('0')) {
        cleaned = '62' + cleaned.slice(1);
    } else if (cleaned.startsWith('8')) {
        cleaned = '62' + cleaned;
    }
    return cleaned;
}

export interface WhatsAppReceiptOptions {
    phone?: string;
    customerName: string;
    invoiceNumber: string;
    storeName?: string;
    intakeDate?: string;
    targetCompletion?: string;
    deliveryLabel?: string;
    items: Array<{
        name: string;
        qty: number | string;
        unit: string;
        subtotal?: number;
    }>;
    tierLabel?: string;
    subtotal?: number;
    surchargeAmount?: number;
    discountAmount?: number;
    notes?: string;
    grandTotal: number;
    paidAmount?: number;
    outstandingBalance?: number;
    receiptUrl?: string;
    storeFooter?: string;
}

function formatFooterSection(rawFooter?: string): string {
    const trimmed = (rawFooter ?? '').trim();
    if (!trimmed) {
        return '_Pakaian bersih, wangi, rapi bersama Andik Laundry!_';
    }

    const firstNumMatch = trimmed.match(/\b1\.\s+/);
    if (!firstNumMatch || firstNumMatch.index === undefined) {
        return `_${trimmed}_`;
    }

    const title = trimmed.slice(0, firstNumMatch.index).trim().replace(/:$/, '') || 'Ketentuan Layanan';
    const items = trimmed
        .slice(firstNumMatch.index)
        .split(/(?=\b\d+\.\s+)/)
        .map((part, idx) => `${idx + 1}. ${part.replace(/^\d+\.\s+/, '').trim()}`)
        .filter(Boolean);

    return `*${title.toUpperCase()}*\n${items.join('\n')}`;
}

/**
 * Generate manual WhatsApp share link with pre-populated intake confirmation template.
 */
export function generateWhatsAppReceiptLink(options: WhatsAppReceiptOptions): string {
    const phone = normalizePhoneForWhatsApp(options.phone);
    const store = options.storeName || 'Andik Laundry';
    const grandTotalFormatted = formatRupiah(options.grandTotal);
    const paid = Number(options.paidAmount ?? 0);
    const debt = Number(options.outstandingBalance ?? 0);
    const surcharge = Number(options.surchargeAmount ?? 0);
    const discount = Number(options.discountAmount ?? 0);

    const paymentStatusText = debt <= 0
        ? '✓ *LUNAS*'
        : `*Belum Lunas* (Bayar Pas Ambil: ${formatRupiah(debt)})`;

    const itemsSummary = options.items.length > 0
        ? options.items
            .map(item => `▪ ${item.name} (${item.qty} ${item.unit})` + (item.subtotal ? ` — *${formatRupiah(item.subtotal)}*` : ''))
            .join('\n')
        : '▪ Layanan Laundry';

    const divider = '━━━━━━━━━━━━━━━━━━━━';

    let text = `*${store.toUpperCase()}*\n`;
    text += `_Bersih, Wangi & Rapi Setiap Hari_\n`;
    text += `${divider}\n\n`;
    text += `Halo Kak *${options.customerName}*,\n`;
    text += `Terima kasih telah mempercayakan cucian Anda kepada kami! Berikut detail nota pesanan Anda:\n\n`;

    text += `*INFORMASI ORDER*\n`;
    text += `• *No. Nota:* \`${options.invoiceNumber}\`\n`;
    if (options.intakeDate) {
        text += `• *Tanggal Masuk:* ${options.intakeDate}\n`;
    }
    if (options.targetCompletion) {
        text += `• *Estimasi Selesai:* ${options.targetCompletion}\n`;
    }
    if (options.deliveryLabel) {
        text += `• *Pengantaran:* ${options.deliveryLabel}\n`;
    }
    if (options.tierLabel) {
        text += `• *Kecepatan:* ${options.tierLabel}\n`;
    }
    if (options.notes) {
        text += `• *Catatan:* ${options.notes}\n`;
    }
    text += `\n`;

    text += `*RINCIAN LAYANAN*\n${itemsSummary}\n\n`;

    text += `*RINGKASAN PEMBAYARAN*\n`;
    if (options.subtotal !== undefined && (surcharge > 0 || discount > 0)) {
        text += `• *Subtotal:* ${formatRupiah(options.subtotal)}\n`;
    }
    if (surcharge > 0) {
        text += `• *Biaya Ekspres:* +${formatRupiah(surcharge)}\n`;
    }
    if (discount > 0) {
        text += `• *Diskon:* -${formatRupiah(discount)}\n`;
    }
    text += `• *Total Tagihan:* *${grandTotalFormatted}*\n`;
    if (paid > 0) {
        text += `• *Sudah Dibayar:* ${formatRupiah(paid)}\n`;
    }
    text += `• *Status Bayar:* ${paymentStatusText}\n\n`;

    if (options.receiptUrl) {
        text += `*PANTAU STATUS & NOTA DIGITAL*\n`;
        text += `Klik tautan berikut untuk melihat progres cucian & QRIS pembayaran:\n`;
        text += `${options.receiptUrl}\n\n`;
    }

    text += `${formatFooterSection(options.storeFooter)}\n\n`;
    text += `${divider}\n`;
    text += `_Ada pertanyaan? Balas pesan ini ya Kak. Terima kasih!_`;

    return `https://wa.me/${phone}?text=${encodeURIComponent(text)}`;
}

/**
 * Format ISO datetime string to Indonesian readable date and time.
 */
export function formatDateTimeIndo(isoString?: string | null): string {
    if (!isoString) return '-';
    try {
        const date = new Date(isoString);
        return new Intl.DateTimeFormat('id-ID', {
            dateStyle: 'medium',
            timeStyle: 'short',
        }).format(date);
    } catch {
        return isoString;
    }
}
