<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Konfirmasi Kehadiran (RSVP) - {{ $event->title }}</title>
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
        .summary-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .summary-table td {
            width: 25%;
            border: 1px solid #e5e7eb;
            padding: 6px 10px;
            text-align: center;
        }
        .summary-num {
            font-size: 13pt;
            font-weight: bold;
        }
        .summary-lbl {
            font-size: 7.5pt;
            color: #6b7280;
            text-transform: uppercase;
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
        .badge {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 10px;
            font-size: 7.5pt;
            font-weight: bold;
        }
        .badge-hadir {
            background-color: #dcfce7;
            color: #166534;
        }
        .badge-ragu {
            background-color: #fef9c3;
            color: #854d0e;
        }
        .badge-tidak {
            background-color: #fee2e2;
            color: #991b1b;
        }
        .badge-type {
            display: inline-block;
            font-size: 7pt;
            color: #4b5563;
            margin-top: 2px;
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
                <div class="doc-title">DAFTAR KONFIRMASI KEHADIRAN (RSVP) PESERTA</div>
                <div class="doc-subtitle">Rekapitulasi konfirmasi kehadiran peserta kegiatan melalui sistem SIKAP ISNU</div>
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
        @if($search !== '')
            <tr>
                <td class="meta-label">Filter Pencarian</td>
                <td colspan="3">Nama / No. HP mengandung <strong>"{{ $search }}"</strong> (menampilkan {{ $rsvpCounts['total'] }} data yang cocok)</td>
            </tr>
        @endif
    </table>

    <table class="summary-table">
        <tr>
            <td style="background-color: #f3f4f6;">
                <div class="summary-num" style="color: #111827;">{{ $rsvpCounts['total'] }}</div>
                <div class="summary-lbl">Total Responden</div>
            </td>
            <td style="background-color: #f0fdf4;">
                <div class="summary-num" style="color: #15803d;">{{ $rsvpCounts['hadir'] }}</div>
                <div class="summary-lbl">Akan Hadir</div>
            </td>
            <td style="background-color: #fefce8;">
                <div class="summary-num" style="color: #a16207;">{{ $rsvpCounts['ragu'] }}</div>
                <div class="summary-lbl">Ragu / Belum Pasti</div>
            </td>
            <td style="background-color: #fef2f2;">
                <div class="summary-num" style="color: #b91c1c;">{{ $rsvpCounts['tidak_hadir'] }}</div>
                <div class="summary-lbl">Tidak Hadir</div>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 34px; text-align: center;">No</th>
                <th style="width: 24%;">Nama Peserta</th>
                <th style="width: 13%;">Status Konfirmasi</th>
                <th style="width: 14%;">No. WhatsApp / HP</th>
                <th style="width: 20%;">Institusi / PAC</th>
                <th style="width: 15%;">Catatan</th>
                <th style="width: 14%;">Waktu Konfirmasi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rsvps as $index => $r)
                <tr>
                    <td style="text-align: center;">{{ $index + 1 }}</td>
                    <td>
                        <strong>{{ $r->name }}</strong><br>
                        <span class="badge-type">{{ $r->member ? 'Anggota SIKAP' : 'Tamu / Umum' }}</span>
                    </td>
                    <td>
                        @if($r->attendance_status === \App\Models\EventRsvp::STATUS_HADIR)
                            <span class="badge badge-hadir">Akan Hadir</span>
                        @elseif($r->attendance_status === \App\Models\EventRsvp::STATUS_RAGU)
                            <span class="badge badge-ragu">Ragu</span>
                        @else
                            <span class="badge badge-tidak">Tidak Hadir</span>
                        @endif
                    </td>
                    <td>{{ $r->phone ?: '-' }}</td>
                    <td>{{ $r->institution_or_pac ?: '-' }}</td>
                    <td>{{ $r->notes ?: '-' }}</td>
                    <td>
                        @if($r->confirmed_at)
                            {{ $r->confirmed_at->translatedFormat('d M Y') }}<br>
                            <span style="color: #6b7280; font-size: 7.5pt;">{{ $r->confirmed_at->format('H:i') }} WIB</span>
                        @else
                            -
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="empty-row">Belum ada data konfirmasi kehadiran yang sesuai.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer-note">
        Dicetak dari SIKAP ISNU Kota Surabaya pada {{ $printedAt->translatedFormat('d F Y, H:i') }} WIB
    </div>
</body>
</html>
