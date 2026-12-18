<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #0f172a; font-size: 11px; }
        .muted { color: #64748b; }
        .small { font-size: 10px; }
        .tiny { font-size: 9px; }
        .h1 { font-size: 22px; font-weight: 800; margin: 0; }
        .h2 { font-size: 14px; font-weight: 800; margin: 0; }
        .badge { display: inline-block; padding: 4px 8px; border-radius: 999px; font-size: 9px; font-weight: 800; letter-spacing: 0.12em; text-transform: uppercase; }
        .badge-blue { background: #dbeafe; color: #1d4ed8; }
        .badge-emerald { background: #d1fae5; color: #047857; }
        .card { border: 1px solid #e2e8f0; border-radius: 16px; background: #ffffff; padding: 14px; }
        .card-soft { background: #fff7ed; border: 1px solid #fed7aa; }
        .grid { width: 100%; border-collapse: separate; border-spacing: 10px; }
        .grid td { vertical-align: top; }
        .box { border-radius: 16px; padding: 12px; border: 1px solid #e2e8f0; }
        .box-blue { background: #eff6ff; border-color: #bfdbfe; }
        .box-indigo { background: #eef2ff; border-color: #c7d2fe; }
        .box-emerald { background: #ecfdf5; border-color: #a7f3d0; }
        .box-rose { background: #fff1f2; border-color: #fecdd3; }
        .metric-label { font-size: 9px; font-weight: 800; letter-spacing: 0.12em; text-transform: uppercase; color: #475569; margin: 0; }
        .metric-value { font-size: 22px; font-weight: 800; margin: 6px 0 0; }
        .metric-value-lg { font-size: 28px; font-weight: 900; margin: 6px 0 0; }
        .row { width: 100%; }
        .row td { vertical-align: top; }
        .photo { width: 100%; border-radius: 16px; overflow: hidden; background: #e2e8f0; border: 1px solid #e2e8f0; }
        .photo img { width: 100%; height: auto; display: block; }
        .photo-caption { padding: 8px 10px; border-top: 1px solid #e2e8f0; background: #fff; }
        .list { width: 100%; border-collapse: collapse; }
        .list th { text-align: left; font-size: 9px; text-transform: uppercase; letter-spacing: 0.12em; color: #64748b; padding: 8px 10px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; }
        .list td { padding: 8px 10px; border-bottom: 1px solid #eef2f7; }
        .right { text-align: right; }
        .nowrap { white-space: nowrap; }
        .footer { margin-top: 8px; color: #64748b; font-size: 9px; }
    </style>
</head>
<body>
    <table class="row" style="border-collapse: collapse;">
        <tr>
            <td style="width: 70%;">
                <p class="badge badge-blue">Infografis</p>
                <h1 class="h1">{{ $event['name'] }}</h1>
                <p class="muted" style="margin: 6px 0 0;">Lokasi: <span style="font-weight: 700; color: #0f172a;">{{ $event['location'] }}</span></p>
                <p class="muted tiny" style="margin: 4px 0 0;">Diarsip: {{ $event['updated_at'] }}</p>
            </td>
            <td style="width: 30%; text-align: right;">
                <p class="badge badge-emerald">MDMC DIY</p>
                <p class="tiny muted" style="margin: 6px 0 0;">Ringkasan publik (history bencana)</p>
            </td>
        </tr>
    </table>

    <table class="grid">
        <tr>
            <td style="width: 62%;">
                <div class="photo">
                    @if(!empty($photos[0]['src']))
                        <img src="{{ $photos[0]['src'] }}" alt="Dokumentasi">
                        <div class="photo-caption">
                            <div class="tiny muted">{{ $photos[0]['description'] }}</div>
                        </div>
                    @else
                        <div style="height: 260px; background: #0b1b43;"></div>
                        <div class="photo-caption">
                            <div class="tiny muted">Dokumentasi belum tersedia.</div>
                        </div>
                    @endif
                </div>
            </td>
            <td style="width: 38%;">
                <table class="grid" style="border-spacing: 8px; width: 100%;">
                    <tr>
                        <td style="width: 100%;" colspan="2">
                            <div class="photo">
                                @if(!empty($photos[1]['src']))
                                    <img src="{{ $photos[1]['src'] }}" alt="Dokumentasi">
                                    <div class="photo-caption">
                                        <div class="tiny muted">{{ $photos[1]['description'] }}</div>
                                    </div>
                                @else
                                    <div style="height: 122px; background: #e2e8f0;"></div>
                                    <div class="photo-caption">
                                        <div class="tiny muted">Dokumentasi tambahan belum tersedia.</div>
                                    </div>
                                @endif
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td style="width: 50%;">
                            <div class="photo">
                                @if(!empty($photos[2]['src']))
                                    <img src="{{ $photos[2]['src'] }}" alt="Dokumentasi">
                                @else
                                    <div style="height: 122px; background: #e2e8f0;"></div>
                                @endif
                            </div>
                        </td>
                        <td style="width: 50%;">
                            <div class="photo">
                                @if(!empty($photos[3]['src']))
                                    <img src="{{ $photos[3]['src'] }}" alt="Dokumentasi">
                                @else
                                    <div style="height: 122px; background: #e2e8f0;"></div>
                                @endif
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <table class="grid">
        <tr>
            <td style="width: 25%;">
                <div class="box box-blue">
                    <p class="metric-label">Permintaan</p>
                    <p class="metric-value">{{ $summary['totalRequests'] }}</p>
                </div>
            </td>
            <td style="width: 25%;">
                <div class="box box-emerald">
                    <p class="metric-label">Approved</p>
                    <p class="metric-value">{{ $summary['approvedRequests'] }}</p>
                </div>
            </td>
            <td style="width: 25%;">
                <div class="box box-rose">
                    <p class="metric-label">Rejected</p>
                    <p class="metric-value">{{ $summary['rejectedRequests'] }}</p>
                </div>
            </td>
            <td style="width: 25%;">
                <div class="box box-indigo">
                    <p class="metric-label">Penerima Manfaat</p>
                    <p class="metric-value">{{ $summary['totalPenerimaManfaat'] }}</p>
                </div>
            </td>
        </tr>
        <tr>
            <td style="width: 25%;">
                <div class="box box-blue">
                    <p class="metric-label">Logistik Masuk</p>
                    <p class="metric-value">{{ $summary['totalMasuk'] }}</p>
                </div>
            </td>
            <td style="width: 25%;">
                <div class="box">
                    <p class="metric-label">Logistik Keluar</p>
                    <p class="metric-value">{{ $summary['totalKeluar'] }}</p>
                </div>
            </td>
            <td style="width: 25%;" colspan="2">
                <div class="box box-indigo">
                    <table class="row" style="border-collapse: collapse;">
                        <tr>
                            <td style="width: 60%;">
                                <p class="metric-label">Sisa Logistik</p>
                                <p class="metric-value-lg">{{ $summary['totalSisaQty'] }}</p>
                            </td>
                            <td style="width: 40%; text-align: right;">
                                <p class="metric-label">Total Donatur</p>
                                <p class="metric-value">{{ $summary['totalDonatur'] }}</p>
                            </td>
                        </tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    <table class="grid">
        <tr>
            <td style="width: 45%;">
                <div class="card">
                    <h2 class="h2">Rekap Donasi (Top)</h2>
                    <p class="small muted" style="margin: 6px 0 10px;">Sumber: logistik masuk per donatur.</p>
                    <table class="list">
                        <thead>
                            <tr>
                                <th>Donatur</th>
                                <th class="right">Transaksi</th>
                                <th class="right">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($donasi as $row)
                                <tr>
                                    <td style="font-weight: 800;">{{ $row['nama_donatur'] }}</td>
                                    <td class="right nowrap">{{ $row['total_transaksi'] }}</td>
                                    <td class="right nowrap" style="font-weight: 900; color: #1d4ed8;">{{ $row['total_logistik'] }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="muted">Belum ada data donasi.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </td>
            <td style="width: 55%;">
                <div class="card card-soft">
                    <h2 class="h2">Distribusi & Sisa Logistik (Top)</h2>
                    <p class="small muted" style="margin: 6px 0 10px;">Sisa = Masuk - Keluar - Rusak/Expired.</p>
                    <table class="list">
                        <thead>
                            <tr>
                                <th>Barang</th>
                                <th>Satuan</th>
                                <th class="right">Masuk</th>
                                <th class="right">Keluar</th>
                                <th class="right">Sisa</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($sisa as $row)
                                <tr>
                                    <td style="font-weight: 800;">{{ $row['nama_barang'] }}</td>
                                    <td class="muted">{{ $row['nama_satuan'] }}</td>
                                    <td class="right nowrap" style="font-weight: 900; color: #1d4ed8;">{{ $row['masuk'] }}</td>
                                    <td class="right nowrap" style="font-weight: 900;">{{ $row['keluar'] }}</td>
                                    <td class="right nowrap" style="font-weight: 900; color: #4338ca;">{{ $row['sisa'] }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="muted">Belum ada data distribusi.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    <div class="footer">
        Data dihasilkan otomatis dari sistem MDMC DIY: bantuan_requests, barang_masuks, barang_keluars, barang_rusaks, dan galeri peristiwa.
    </div>
</body>
</html>

