<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>RITME Monthly Review — {{ $report['month_label'] }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #1e293b; font-size: 12px; line-height: 1.5; margin: 28px; }
        .header { border-bottom: 2px solid #0f172a; padding-bottom: 14px; margin-bottom: 20px; }
        .brand { font-size: 18px; font-weight: bold; color: #0f172a; letter-spacing: 0.5px; }
        .subtitle { font-size: 11px; color: #64748b; margin-top: 2px; }
        .meta { margin-top: 8px; font-size: 11px; color: #475569; }
        .score-box { background: #0f172a; color: #ffffff; padding: 12px 16px; border-radius: 8px; margin-bottom: 18px; }
        .score-value { font-size: 24px; font-weight: bold; color: #60a5fa; }
        h2 { font-size: 13px; color: #0f172a; border-bottom: 1px solid #e2e8f0; padding-bottom: 5px; margin-top: 20px; margin-bottom: 10px; text-transform: uppercase; letter-spacing: 0.4px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        th, td { border: 1px solid #e2e8f0; padding: 7px 10px; text-align: left; font-size: 11px; }
        th { background: #f8fafc; color: #334155; font-weight: bold; }
        .kpi-grid td { text-align: center; width: 25%; background: #f8fafc; }
        .kpi-num { font-size: 16px; font-weight: bold; color: #0f172a; display: block; margin-top: 3px; }
        .box { background: #f8fafc; border: 1px solid #e2e8f0; padding: 10px 12px; border-radius: 6px; margin-bottom: 10px; }
        .muted { color: #64748b; font-size: 11px; }
        .footer { margin-top: 28px; border-top: 1px solid #e2e8f0; padding-top: 8px; font-size: 10px; color: #94a3b8; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">RITME — Laporan Evaluasi Bulanan</div>
        <div class="subtitle">Rencana, Impian, Target, Monitoring, dan Evaluasi</div>
        <div class="meta">
            Pengguna: <strong>{{ $user->name }}</strong> ({{ $user->email }}) &nbsp;|&nbsp;
            Periode: <strong>{{ $report['month_label'] }}</strong> &nbsp;|&nbsp;
            Dicetak: {{ now()->translatedFormat('d F Y') }}
        </div>
    </div>

    <div class="score-box">
        <div style="font-size: 11px; color: #cbd5e1;">LIFE SCORE BULAN {{ strtoupper($report['month_label']) }}</div>
        <div class="score-value">{{ $report['life_score']['score'] }} / 100 <span style="font-size: 12px; color: #e2e8f0;">({{ $report['life_score']['level'] }})</span></div>
        <div style="font-size: 10px; color: #94a3b8; margin-top: 4px;">
            Indikator motivasi berbasis data aktual aktivitas, kebiasaan, target, dan jurnal. Bukan penilaian mutlak atas kehidupan pengguna.
        </div>
    </div>

    <table class="kpi-grid">
        <tr>
            <td>
                <span class="muted">Target Selesai</span>
                <span class="kpi-num">{{ $report['completed_goals']->count() }}</span>
            </td>
            <td>
                <span class="muted">Aktivitas Selesai</span>
                <span class="kpi-num">{{ $report['tasks_completed'] }} / {{ $report['tasks_total'] }}</span>
            </td>
            <td>
                <span class="muted">Keberhasilan Habit</span>
                <span class="kpi-num">{{ $report['habit_rate'] }}%</span>
            </td>
            <td>
                <span class="muted">Total Jurnal</span>
                <span class="kpi-num">{{ $report['journals_count'] }}</span>
            </td>
        </tr>
    </table>

    <h2>Target yang Berhasil Diselesaikan</h2>
    @if ($report['completed_goals']->isEmpty())
        <p class="muted">Belum ada target berstatus Completed.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>Nama Target</th>
                    <th>Kategori</th>
                    <th>Progres</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($report['completed_goals'] as $goal)
                    <tr>
                        <td>{{ $goal->title }}</td>
                        <td>{{ $goal->category?->name ?? 'Tanpa Kategori' }}</td>
                        <td>{{ $goal->progress_percentage }}%</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>Target yang Masih Berjalan</h2>
    @if ($report['in_progress_goals']->isEmpty())
        <p class="muted">Tidak ada target yang sedang berjalan.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>Nama Target</th>
                    <th>Kategori</th>
                    <th>Progres</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($report['in_progress_goals'] as $goal)
                    <tr>
                        <td>{{ $goal->title }}</td>
                        <td>{{ $goal->category?->name ?? 'Tanpa Kategori' }}</td>
                        <td>{{ $goal->progress_percentage }}%</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>Ringkasan Jurnal & Mood</h2>
    @if ($report['mood_distribution']->isEmpty())
        <p class="muted">Belum ada catatan jurnal pada bulan ini.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>Mood</th>
                    <th>Frekuensi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($report['mood_distribution'] as $moodKey => $count)
                    <tr>
                        <td>{{ $moods[$moodKey]['label'] ?? $moodKey }}</td>
                        <td>{{ $count }} kali</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>Pencapaian Terbaik & Rencana Perbaikan</h2>
    <div class="box">
        <strong>Pencapaian Terbaik Bulan Ini:</strong>
        <p style="margin: 4px 0 0 0;">{{ $report['review']?->best_achievement ?: 'Belum diisi.' }}</p>
    </div>
    <div class="box">
        <strong>Hal yang Perlu Diperbaiki Bulan Berikutnya:</strong>
        <p style="margin: 4px 0 0 0;">{{ $report['review']?->next_month_improvements ?: 'Belum diisi.' }}</p>
    </div>
    @if ($report['review']?->summary_notes)
        <div class="box">
            <strong>Catatan Ringkasan:</strong>
            <p style="margin: 4px 0 0 0;">{{ $report['review']->summary_notes }}</p>
        </div>
    @endif

    <div class="footer">
        Dokumen ini dibuat otomatis oleh aplikasi RITME Personal Productivity Tracker.
    </div>
</body>
</html>
