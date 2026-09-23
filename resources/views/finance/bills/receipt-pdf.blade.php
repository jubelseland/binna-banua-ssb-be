<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kwitansi {{ $tenant?->name ?? 'SSB' }} — {{ $receiptNumber }}</title>
    <style>
        @page {
            size: 210mm 130mm;
            margin: 0;
        }

        * {
            box-sizing: border-box;
        }

        html,
        body {
            width: 210mm;
            height: 130mm;
            margin: 0;
            padding: 0;
            overflow: hidden;
        }

        body {
            color: #0f172a;
            background: #fff;
            font-family: "Helvetica Neue", Arial, sans-serif;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .paper {
            position: relative;
            width: 210mm;
            height: 130mm;
            overflow: hidden;
            padding: 14mm 16mm;
            background: #fff;
        }

        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            color: rgba(15, 23, 42, .045);
            font-size: 31pt;
            font-weight: 800;
            letter-spacing: 5px;
            line-height: 1;
            text-transform: uppercase;
            transform: translate(-50%, -50%) rotate(-18deg);
            white-space: nowrap;
        }

        .content {
            position: relative;
            z-index: 1;
            height: 100%;
        }

        .header {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            align-items: start;
            gap: 10mm;
            padding-bottom: 5mm;
            border-bottom: 0.7mm solid #0f172a;
        }

        .identity {
            display: flex;
            align-items: center;
            min-width: 0;
            gap: 3mm;
        }

        .logo {
            display: flex;
            flex: 0 0 16mm;
            align-items: center;
            justify-content: center;
            width: 16mm;
            height: 16mm;
            overflow: hidden;
            color: #64748b;
            font-size: 7pt;
            font-weight: 700;
            text-align: center;
            text-transform: uppercase;
            border: 0.3mm solid #cbd5f5;
            border-radius: 2mm;
        }

        .logo img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .tenant-name {
            color: #0f172a;
            font-size: 14pt;
            font-weight: 700;
            text-transform: uppercase;
        }

        .tenant-contact {
            max-width: 92mm;
            margin-top: 1mm;
            color: #64748b;
            font-size: 8.5pt;
            line-height: 1.35;
        }

        .receipt-heading {
            min-width: 62mm;
            text-align: right;
        }

        .receipt-title {
            padding-bottom: 1mm;
            color: #0f172a;
            font-size: 22pt;
            font-weight: 800;
            letter-spacing: 4px;
            text-transform: uppercase;
            border-bottom: 0.8mm solid #0f172a;
        }

        .receipt-number {
            margin-top: 1mm;
            color: #475569;
            font-size: 9pt;
            letter-spacing: .7px;
        }

        .details {
            display: grid;
            grid-template-columns: 43mm minmax(0, 1fr);
            gap: 4mm 3mm;
            margin-top: 7mm;
            font-size: 10.5pt;
        }

        .detail-label {
            color: #64748b;
        }

        .detail-value {
            min-width: 0;
            color: #0f172a;
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        .amount {
            display: inline-block;
            padding: 1.5mm 4mm;
            color: #1e3a8a;
            font-size: 12pt;
            font-weight: 700;
            background: #f1f5f9;
            border: 0.3mm solid #cbd5f5;
            border-radius: 2mm;
        }

        .paid-stamp {
            position: absolute;
            top: 43mm;
            right: 18mm;
            padding: 1mm 5mm;
            color: rgba(34, 197, 94, .18);
            font-size: 43pt;
            font-weight: 900;
            letter-spacing: 3px;
            border: 1.5mm solid rgba(34, 197, 94, .18);
            border-radius: 3mm;
            transform: rotate(-12deg);
            white-space: nowrap;
        }

        .footer {
            position: absolute;
            right: 0;
            bottom: 0;
            left: 0;
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 10mm;
        }

        .note {
            max-width: 64mm;
            color: #94a3b8;
            font-size: 8pt;
            font-style: italic;
            line-height: 1.35;
        }

        .signature {
            min-width: 48mm;
            color: #475569;
            text-align: center;
        }

        .signature-date {
            margin-bottom: 10mm;
            font-size: 9pt;
        }

        .signature-line {
            border-top: 0.3mm solid #0f172a;
        }

        .signature-title {
            padding-top: 1mm;
            color: #0f172a;
            font-size: 9.5pt;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
        }
    </style>
</head>
<body>
    <main class="paper">
        <div class="watermark">{{ $tenant?->name ?? 'SSB' }}</div>

        <div class="content">
            <header class="header">
                <div class="identity">
                    <div class="logo">
                        @if (filled($logoDataUri ?: $logoUrl))
                            <img src="{{ $logoDataUri ?: $logoUrl }}" alt="Logo {{ $tenant?->name ?? 'SSB' }}">
                        @else
                            {{ \Illuminate\Support\Str::limit($tenant?->name ?? 'SSB', 12, '') }}
                        @endif
                    </div>
                    <div>
                        <div class="tenant-name">{{ $tenant?->name ?? 'SSB' }}</div>
                        <div class="tenant-contact">
                            {{ $headerAddress ?: 'Alamat SSB belum diatur' }}
                            @if (filled($tenant?->phone))
                                · Telp. {{ $tenant->phone }}
                            @endif
                        </div>
                    </div>
                </div>
                <div class="receipt-heading">
                    <div class="receipt-title">Kwitansi</div>
                    <div class="receipt-number">NO: {{ $receiptNumber }}</div>
                </div>
            </header>

            <section class="details">
                <div class="detail-label">Telah Terima Dari</div>
                <div class="detail-value">
                    : {{ $student?->name ?? '-' }}
                    @if ($ageClass?->name || $squad?->name)
                        ({{ collect([$ageClass?->name, $squad?->name])->filter()->implode(' / ') }})
                    @endif
                </div>

                <div class="detail-label">Uang Sejumlah</div>
                <div><span class="amount">{{ $paidAmount }}</span></div>

                <div class="detail-label">Untuk Pembayaran</div>
                <div class="detail-value">
                    : {{ $bill->title_id }}
                    @if ($billType?->name)
                        ({{ $billType->name }})
                    @endif
                </div>

                <div class="detail-label">Metode Bayar</div>
                <div class="detail-value">: {{ $paymentMethod }}</div>

                @if (filled($paymentReference))
                    <div class="detail-label">Referensi Bayar</div>
                    <div class="detail-value">: {{ $paymentReference }}</div>
                @endif
            </section>

            <div class="paid-stamp">LUNAS</div>

            <footer class="footer">
                <div class="note">
                    Bukti pembayaran ini sah dan diterbitkan secara elektronik. Simpan sebagai bukti transaksi yang valid.
                </div>
                <div class="signature">
                    <div class="signature-date">{{ $receiptPlace }}, {{ $paidAt ?? '-' }}</div>
                    <div class="signature-line"></div>
                    <div class="signature-title">Bendahara SSB</div>
                </div>
            </footer>
        </div>
    </main>
</body>
</html>
