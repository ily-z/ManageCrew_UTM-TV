<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rekap Absensi {{ ucfirst($jenis) }} — {{ $label }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: ui-sans-serif, system-ui, "Segoe UI", Arial, sans-serif; color: #1e293b; margin: 32px; font-size: 12px; }
        h1 { font-size: 18px; margin: 0 0 4px; }
        .meta { color: #64748b; margin-bottom: 18px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; vertical-align: top; }
        th { background: #f1f5f9; font-size: 11px; text-transform: uppercase; letter-spacing: .04em; }
        tfoot td { font-weight: 700; background: #f8fafc; }
        .ringkasan { display: flex; gap: 12px; margin-bottom: 16px; flex-wrap: wrap; }
        .ringkasan span { background: #f1f5f9; border-radius: 999px; padding: 4px 10px; }
        .cetak { margin-bottom: 16px; }
        @media print {
            body { margin: 0; }
            .cetak { display: none; }
            th { background: #eee !important; -webkit-print-color-adjust: exact; }
        }
    </style>
</head>
<body>
    <div class="cetak">
        <button onclick="window.print()" style="padding:8px 16px;border-radius:8px;border:0;background:#fbbf24;font-weight:700;cursor:pointer;">Cetak / Simpan PDF</button>
    </div>

    <h1>Rekap Absensi {{ ucfirst($jenis) }} Redaksi UTM TV</h1>
    <div class="meta">Periode: {{ $label }} · Dicetak {{ now(config('app.redaksi_timezone', 'Asia/Jakarta'))->translatedFormat('d F Y H:i') }} WIB</div>

    <div class="ringkasan">
        @foreach ($ringkasan as $status => $jumlah)
            <span>{{ $status }}: {{ $jumlah }}</span>
        @endforeach
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Nama</th>
                <th>No. Induk</th>
                <th>Divisi</th>
                <th>Slot</th>
                <th>Tanggal</th>
                <th>Jam Scan</th>
                <th>Status</th>
                <th>Approval Izin</th>
                <th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $i => $row)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $row['nama'] }}</td>
                    <td>{{ $row['no_induk'] }}</td>
                    <td>{{ $row['divisi'] }}</td>
                    <td>{{ $row['slot'] }}</td>
                    <td>{{ $row['tanggal'] }}</td>
                    <td>{{ $row['jam'] }}</td>
                    <td>{{ $row['status'] }}</td>
                    <td>{{ $row['approval'] }}</td>
                    <td>{{ $row['keterangan'] }}</td>
                </tr>
            @empty
                <tr><td colspan="10" style="text-align:center;color:#64748b;">Tidak ada data pada periode ini.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            @foreach (collect($rows)->groupBy('divisi') as $divisi => $items)
                <tr>
                    <td colspan="10">Subtotal {{ $divisi }}: {{ count($items) }} baris</td>
                </tr>
            @endforeach
            <tr>
                <td colspan="10">Total baris: {{ count($rows) }}</td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
