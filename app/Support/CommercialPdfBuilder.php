<?php

namespace App\Support;

use App\Models\Invoice;

class CommercialPdfBuilder
{
    /**
     * Build a binary PDF 1.4 Commercial Invoice or Official Payment Receipt document.
     */
    public static function build(Invoice $invoice, bool $asReceipt = false): string
    {
        $invoice->loadMissing(['customer', 'shipment.originLocation', 'shipment.destinationLocation', 'freightQuote.originLocation', 'freightQuote.destinationLocation']);

        $docTitle = $asReceipt ? 'OFFICIAL PAYMENT RECEIPT' : 'COMMERCIAL FREIGHT INVOICE';
        $docNumber = $asReceipt ? ($invoice->receipt_number ?? $invoice->invoice_number) : $invoice->invoice_number;

        $lines = [];
        $y = 770;

        // Header Banner
        $lines[] = '0.078 0.078 0.075 rg 40 735 515 65 re f';
        $lines[] = self::textCmd(56, 774, 'F2', 16, 'NUSA FREIGHT', [0.953, 0.945, 0.925]);
        $lines[] = self::textCmd(56, 754, 'F1', 9, 'Multimodal Spice & Essential Oil Export Visibility', [0.710, 0.690, 0.651]);
        $lines[] = self::textCmd(355, 774, 'F2', 12, $docTitle, [0.831, 0.569, 0.290]);
        $lines[] = self::textCmd(355, 754, 'F3', 10, 'Doc: '.$docNumber, [0.953, 0.945, 0.925]);

        // Status & Metadata Box
        $y = 708;
        $lines[] = '0.980 0.973 0.957 rg 40 632 515 88 re f';
        $lines[] = '0.85 0.84 0.80 RG 0.8 w 40 632 515 88 re S';

        $customerName = $invoice->customer?->company_name ?: ($invoice->customer?->name ?? 'Shipper');
        $taxId = $invoice->customer?->tax_id ?: 'Standard Account';
        $country = $invoice->customer?->country_code ?: '-';

        $lines[] = self::textCmd(52, $y, 'F2', 9, 'BILLED TO (SHIPPER / CONSIGNEE)', [0.42, 0.40, 0.38]);
        $lines[] = self::textCmd(52, $y - 16, 'F2', 11, self::clip($customerName, 44), [0.08, 0.08, 0.07]);
        $lines[] = self::textCmd(52, $y - 31, 'F1', 9, 'Email: '.self::clip((string) ($invoice->customer?->email ?? '-'), 42), [0.29, 0.28, 0.26]);
        $lines[] = self::textCmd(52, $y - 45, 'F3', 8.5, "Tax ID: {$taxId} ({$country})", [0.29, 0.28, 0.26]);

        $lines[] = self::textCmd(340, $y, 'F2', 9, 'INVOICE DETAILS', [0.42, 0.40, 0.38]);
        $lines[] = self::textCmd(340, $y - 16, 'F3', 9, 'Status: '.$invoice->status, $invoice->status === 'PAID' ? [0.239, 0.420, 0.322] : [0.604, 0.306, 0.110]);
        $lines[] = self::textCmd(340, $y - 31, 'F3', 9, 'Issued: '.($invoice->created_at?->format('Y-m-d') ?? date('Y-m-d')), [0.29, 0.28, 0.26]);
        $lines[] = self::textCmd(340, $y - 45, 'F3', 9, 'Due Date: '.($invoice->due_date?->format('Y-m-d') ?? '-').' | Incoterms: '.$invoice->incoterms, [0.29, 0.28, 0.26]);

        // Corridor & Consignment Summary
        $y = 606;
        $origin = $invoice->shipment?->originLocation ?? $invoice->freightQuote?->originLocation;
        $dest = $invoice->shipment?->destinationLocation ?? $invoice->freightQuote?->destinationLocation;
        $mode = $invoice->shipment?->transport_mode ?? $invoice->freightQuote?->transport_mode ?? 'SEA';
        $ref = $invoice->shipment?->tracking_number ?? ($invoice->freightQuote?->quote_number ?? '-');

        $lines[] = self::textCmd(40, $y, 'F2', 9.5, 'CONSIGNMENT & ROUTE', [0.08, 0.08, 0.07]);
        $lines[] = self::textCmd(40, $y - 16, 'F1', 9, sprintf(
            'Corridor: %s (%s) to %s (%s) | Mode: %s | Ref: %s',
            $origin?->short_name ?? 'Origin',
            $origin?->display_code ?? '-',
            $dest?->short_name ?? 'Destination',
            $dest?->display_code ?? '-',
            $mode,
            $ref
        ), [0.29, 0.28, 0.26]);

        // Line Items Table Header
        $y = 560;
        $lines[] = '0.918 0.902 0.867 rg 40 550 515 22 re f';
        $lines[] = self::textCmd(50, 557, 'F2', 8.5, 'CODE', [0.08, 0.08, 0.07]);
        $lines[] = self::textCmd(115, 557, 'F2', 8.5, 'CHARGE DESCRIPTION', [0.08, 0.08, 0.07]);
        $lines[] = self::textCmd(455, 557, 'F2', 8.5, "AMOUNT ({$invoice->currency_code})", [0.08, 0.08, 0.07]);

        $rowY = 530;
        $decimals = strtoupper($invoice->currency_code) === 'IDR' ? 0 : 2;
        foreach ((array) $invoice->line_items as $item) {
            $amtFormatted = number_format((float) ($item['amount'] ?? 0), $decimals);
            $lines[] = self::textCmd(50, $rowY, 'F3', 8.5, (string) ($item['code'] ?? 'ITEM'), [0.29, 0.28, 0.26]);
            $lines[] = self::textCmd(115, $rowY, 'F1', 8.5, self::clip((string) ($item['description'] ?? ''), 58), [0.08, 0.08, 0.07]);
            $lines[] = self::textCmd(455, $rowY, 'F3', 8.5, str_pad($amtFormatted, 14, ' ', STR_PAD_LEFT), [0.08, 0.08, 0.07]);
            $lines[] = sprintf('0.88 0.87 0.84 RG 0.5 w 40 %d m 555 %d l S', $rowY - 8, $rowY - 8);
            $rowY -= 24;
            if ($rowY < 260) {
                break;
            }
        }

        // Totals Block
        $totY = max(230, $rowY - 12);
        $totalFormatted = number_format((float) $invoice->total_amount, $decimals).' '.$invoice->currency_code;
        $lines[] = '0.980 0.973 0.957 rg 300 '.($totY - 46).' 255 62 re f';
        $lines[] = '0.85 0.84 0.80 RG 0.8 w 300 '.($totY - 46).' 255 62 re S';
        $lines[] = self::textCmd(312, $totY - 4, 'F2', 10, 'TOTAL DUE', [0.08, 0.08, 0.07]);
        $lines[] = self::textCmd(405, $totY - 4, 'F3', 11, $totalFormatted, [0.604, 0.306, 0.110]);
        $lines[] = self::textCmd(312, $totY - 24, 'F3', 8, sprintf(
            'FX Ref: USD %s | IDR %s',
            number_format((float) $invoice->usd_equivalent_amount, 2),
            number_format((float) $invoice->idr_equivalent_amount, 0)
        ), [0.42, 0.40, 0.38]);

        // Settlement Verification Block
        $settleY = $totY - 92;
        if ($invoice->status === Invoice::STATUS_PAID) {
            $lines[] = '0.933 0.957 0.941 rg 40 '.($settleY - 40).' 515 58 re f';
            $lines[] = '0.239 0.420 0.322 RG 0.8 w 40 '.($settleY - 40).' 515 58 re S';
            $lines[] = self::textCmd(52, $settleY, 'F2', 9.5, 'SETTLEMENT VERIFIED (PAID)', [0.239, 0.420, 0.322]);
            $lines[] = self::textCmd(52, $settleY - 16, 'F3', 8.5, sprintf(
                'Receipt: %s | Gateway: %s | Ref: %s',
                $invoice->receipt_number ?? '-',
                $invoice->paid_gateway ?? '-',
                $invoice->paid_reference ?? '-'
            ), [0.08, 0.08, 0.07]);
            $lines[] = self::textCmd(52, $settleY - 30, 'F3', 8, 'Settled At: '.($invoice->paid_at?->toIso8601String() ?? '-'), [0.29, 0.28, 0.26]);
        } else {
            $lines[] = self::textCmd(40, $settleY, 'F1', 8.5, 'Accepted Gateways: Stripe (USD/EUR Card) and Midtrans (IDR QRIS / Virtual Account).', [0.42, 0.40, 0.38]);
        }

        // Footer
        $lines[] = self::textCmd(40, 48, 'F1', 8, 'Generated electronically by Nusa Freight Commercial Billing Engine. Verify status online in portal.', [0.42, 0.40, 0.38]);

        $contentStream = implode("\n", $lines);

        return self::assemblePdf($contentStream);
    }

    /**
     * @param  array{0: float, 1: float, 2: float}  $rgb
     */
    protected static function textCmd(float $x, float $y, string $font, float $size, string $text, array $rgb): string
    {
        $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], self::ascii($text));

        return sprintf('BT %.3F %.3F %.3F rg /%s %.1F Tf %.2F %.2F Td (%s) Tj ET', $rgb[0], $rgb[1], $rgb[2], $font, $size, $x, $y, $escaped);
    }

    protected static function ascii(string $text): string
    {
        $converted = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);

        return $converted !== false ? $converted : preg_replace('/[^\x20-\x7E]/', '', $text);
    }

    protected static function clip(string $text, int $max): string
    {
        return strlen($text) > $max ? substr($text, 0, $max - 3).'...' : $text;
    }

    protected static function assemblePdf(string $stream): string
    {
        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R /F2 5 0 R /F3 6 0 R >> >> /Contents 7 0 R >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            5 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>',
            6 => '<< /Type /Font /Subtype /Type1 /BaseFont /Courier >>',
            7 => '<< /Length '.strlen($stream)." >>\nstream\n".$stream."\nendstream",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0 => 0];

        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= "{$num} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n";
        $pdf .= "0000000000 65535 f \n";

        foreach ($objects as $num => $body) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$num]);
        }

        $pdf .= "trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }
}
