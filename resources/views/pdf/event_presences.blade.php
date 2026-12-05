<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Kehadiran Peserta - {{ $event->title }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 14mm 14mm 16mm 14mm;
        }
        body {
            font-family: "DejaVu Sans", Arial, sans-serif;
            font-size: 9pt;
            color: #1f2937;
            margin: 0;
            padding: 0;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2.5pt solid #006837;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .header-table td {
            vertical-align: middle;
        }
        .logo-cell {
            width: 62px;
            text-align: left;
            padding-bottom: 8px;
        }
        .logo-cell img {
            width: 50px;
            height: auto;
        }
        .title-cell {
            padding-bottom: 8px;
        }
        .org-name {
            font-size: 10pt;
            font-weight: bold;
            color: #006837;
            letter-spacing: 0.5px;
        }
        .doc-title {
            font-size: 14pt;
            font-weight: bold;
            color: #111827;
            margin: 2px 0;
        }
        .doc-subtitle {
            font-size: 8.5pt;
            color: #4b5563;
        }
        .meta-box {
            width: 100%;
            border-collapse: collapse;
            background-color: #f8faf9;
            border: 1px solid #d1e7dd;
            margin-bottom: 12px;
        }
        .meta-box td {
            padding: 5px 10px;
            font-size: 8.5pt;
            vertical-align: top;
        }
        .meta-label {
            font-weight: bold;
            color: #0b4628;
            width: 125px;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
        }
        table.data-table thead {
            display: table-header-group;
        }
        table.data-table th {
            background-color: #006837;
            color: #ffffff;
            font-size: 8.2pt;
            font-weight: bold;
            text-align: left;
            padding: 7px 8px;
            border: 1px solid #00552d;
        }
        table.data-table td {
            font-size: 8.2pt;
            padding: 6px 8px;
            border: 1px solid #d1d5db;
            vertical-align: top;
        }
        table.data-table tbody tr:nth-child(even) {
            background-color: #f9fafb;
        }
        .badge-type {
            display: inline-block;
            font-size: 7pt;
            color: #4b5563;
            margin-top: 2px;
        }
        .cert-code {
            font-family: "DejaVu Sans Mono", monospace;
            font-size: 7.4pt;
            color: #0b4628;
        }
        .empty-row {
            text-align: center;
            color: #6b7280;
            padding: 20px;
            font-style: italic;
        }
        .footer-note {
            margin-top: 12px;
            font-size: 7.5pt;
            color: #6b7280;
            text-align: right;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            @if($logoDataUri)
                <td class="logo-cell">
                    <img src="{{ $logoDataUri }}" alt="Logo ISNU">
                </td>
            @endif
            <td class="title-cell">
                <div class="org-name">IKATAN SARJANA NAHDLATUL ULAMA (ISNU) KOTA SURABAYA</div>
                <div class="doc-title">DAFTAR KEHADIRAN PRESENSI PESERTA</div>
                <div class="doc-subtitle">Rekapitulasi kehadiran peserta kegiatan melalui sistem presensi SIKAP ISNU</div>
            </td>
        </tr>
    </table>

    <table class="meta-box">
        <tr>
            <td class="meta-label">Nama Kegiatan</td>
            <td><strong>{{ $event->title }}</strong></td>
            <td class="meta-label">Tanggal &amp; Waktu</td>
            <td>{{ $event->event_date->translatedFormat('l, d F Y') }} ({{ $event->start_time }} - {{ $event->end_time }} WIB)</td>
        </tr>
        <tr>
            <td class="meta-label">Penyelenggara / Seksi</td>
            <td>
                @if($event->workgroup)
                    Pokja: {{ $event->workgroup->name }}
                @elseif($event->section)
                    {{ $event->section->name }}
                @else
                    PC ISNU Kota Surabaya
                @endif
            </td>
            <td class="meta-label">Metode &amp; Lokasi</td>
            <td>{{ ucfirst($event->method) }} - {{ $event->location }}</td>
        </tr>
        <tr>
            <td class="meta-label">Total Kehadiran</td>
            <td><strong>{{ $presences->count() }} Orang</strong></td>
            <td class="meta-label">Filter Pencarian</td>
            <td>{{ $search !== '' ? 'Nama / No. HP mengandung "'.$search.'"' : 'Semua Peserta' }}</td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 34px; text-align: center;">No</th>
                <th style="width: 23%;">Nama Peserta</th>
                <th style="width: 15%;">NIK / No. Anggota</th>
                <th style="width: 13%;">No. WhatsApp / HP</th>
                <th style="width: 19%;">Institusi / PAC</th>
                <th style="width: 13%;">Waktu Presensi</th>
                <th style="width: 17%;">Nomor Sertifikat</th>
            </tr>
        </thead>
        <tbody>
            @forelse($presences as $index => $p)
                <tr>
                    <td style="text-align: center;">{{ $index + 1 }}</td>
                    <td>
                        <strong>{{ $p->name }}</strong><br>
                        <span class="badge-type">{{ $p->member ? 'Anggota SIKAP' : 'Tamu / Umum' }}</span>
                    </td>
                    <td>{{ $p->nik_or_member_number ?: '-' }}</td>
                    <td>{{ $p->phone ?: '-' }}</td>
                    <td>{{ $p->institution_or_pac ?: '-' }}</td>
                    <td>
                        @if($p->attended_at)
                            {{ $p->attended_at->translatedFormat('d M Y') }}<br>
                            <span style="color: #6b7280; font-size: 7.5pt;">{{ $p->attended_at->format('H:i:s') }} WIB</span>
                        @else
                            -
                        @endif
                    </td>
                    <td>
                        @if($p->certificate_number)
                            <span class="cert-code">{{ $p->certificate_number }}</span>
                        @else
                            -
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="empty-row">Belum ada data kehadiran peserta yang sesuai.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer-note">
        Dicetak dari SIKAP ISNU Kota Surabaya pada {{ $printedAt->translatedFormat('d F Y, H:i') }} WIB
    </div>
</body>
</html>
