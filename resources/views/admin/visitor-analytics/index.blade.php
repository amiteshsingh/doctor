@include('admin.layout.header')
@include('admin.layout.sidebar')

<div class="page-wrapper">
    <div class="content container-fluid">

        {{-- Page Header --}}
        <div class="page-header">
            <div class="row align-items-center">
                <div class="col">
                    <h3 class="page-title"><i class="fa fa-bar-chart text-primary"></i> Visitor Analytics</h3>
                    <ul class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item active">Visitor Analytics</li>
                    </ul>
                </div>
            </div>
        </div>

        {{-- Period Filter --}}
        <div class="card shadow-sm mb-4">
            <div class="card-body py-3">
                <form method="GET" action="{{ route('admin.visitor-analytics.index') }}" id="periodForm">
                    <div class="row align-items-end g-2">
                        <div class="col-auto">
                            <label class="form-label mb-1 fw-semibold">Period</label>
                            <div class="btn-group flex-wrap" role="group">
                                @foreach([
                                    'today'   => 'Today',
                                    'week'    => 'This Week',
                                    'month'   => 'This Month',
                                    '2months' => '2 Months',
                                    '3months' => '3 Months',
                                    '1year'   => '1 Year',
                                    'custom'  => 'Custom',
                                ] as $key => $label)
                                <a href="{{ route('admin.visitor-analytics.index', ['period' => $key]) }}"
                                   class="btn btn-sm {{ $period === $key ? 'btn-primary' : 'btn-outline-primary' }}">
                                    {{ $label }}
                                </a>
                                @endforeach
                            </div>
                        </div>
                        @if($period === 'custom')
                        <div class="col-auto">
                            <label class="form-label mb-1 fw-semibold">From</label>
                            <input type="date" name="from" class="form-control form-control-sm" value="{{ $dateFrom }}">
                        </div>
                        <div class="col-auto">
                            <label class="form-label mb-1 fw-semibold">To</label>
                            <input type="date" name="to" class="form-control form-control-sm" value="{{ $dateTo }}">
                        </div>
                        <div class="col-auto">
                            <button class="btn btn-sm btn-success mt-3">Apply</button>
                        </div>
                        @endif
                        <input type="hidden" name="period" value="{{ $period }}">
                    </div>
                </form>
                <small class="text-muted mt-1 d-block">
                    Showing: <strong>{{ $periodLabel }}</strong>
                    &nbsp;|&nbsp; {{ \Carbon\Carbon::parse($dateFrom)->format('d M Y') }}
                    @if($dateFrom !== $dateTo) — {{ \Carbon\Carbon::parse($dateTo)->format('d M Y') }} @endif
                </small>
            </div>
        </div>

        {{-- Summary Cards --}}
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="card text-white bg-primary shadow-sm h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="fs-1 opacity-75"><i class="fa fa-eye"></i></div>
                        <div>
                            <div class="fs-4 fw-bold">{{ number_format($totalVisits) }}</div>
                            <div class="small">Total Visits</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card text-white bg-success shadow-sm h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="fs-1 opacity-75"><i class="fa fa-globe"></i></div>
                        <div>
                            <div class="fs-4 fw-bold">{{ number_format($uniqueIps) }}</div>
                            <div class="small">Unique IPs</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card text-white bg-info shadow-sm h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="fs-1 opacity-75"><i class="fa fa-user-circle"></i></div>
                        <div>
                            <div class="fs-4 fw-bold">{{ number_format($loggedInVisits) }}</div>
                            <div class="small">Logged-In Visits</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card text-white bg-warning shadow-sm h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="fs-1 opacity-75"><i class="fa fa-user-secret"></i></div>
                        <div>
                            <div class="fs-4 fw-bold">{{ number_format($guestVisits) }}</div>
                            <div class="small">Guest Visits</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Daily Chart --}}
        <div class="card shadow-sm mb-4">
            <div class="card-header fw-semibold"><i class="fa fa-line-chart text-primary"></i> Daily Visits — {{ $periodLabel }}</div>
            <div class="card-body">
                <canvas id="dailyChart" height="80"></canvas>
            </div>
        </div>

        {{-- Breakdowns Row --}}
        <div class="row g-3 mb-4">
            {{-- Browser --}}
            <div class="col-md-4">
                <div class="card shadow-sm h-100">
                    <div class="card-header fw-semibold"><i class="fa fa-chrome text-info"></i> Browser</div>
                    <div class="card-body p-0">
                        <table class="table table-sm table-hover mb-0">
                            <thead class="table-light"><tr><th>Browser</th><th class="text-end">Visits</th><th class="text-end">%</th></tr></thead>
                            <tbody>
                                @forelse($browsers as $row)
                                <tr>
                                    <td>{{ $row->browser ?: 'Unknown' }}</td>
                                    <td class="text-end">{{ number_format($row->total) }}</td>
                                    <td class="text-end">
                                        {{ $totalVisits ? round($row->total / $totalVisits * 100, 1) : 0 }}%
                                    </td>
                                </tr>
                                @empty
                                <tr><td colspan="3" class="text-center text-muted">No data</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Device --}}
            <div class="col-md-4">
                <div class="card shadow-sm h-100">
                    <div class="card-header fw-semibold"><i class="fa fa-mobile text-success"></i> Device</div>
                    <div class="card-body">
                        <canvas id="deviceChart" height="160"></canvas>
                        <table class="table table-sm table-hover mb-0 mt-3">
                            <thead class="table-light"><tr><th>Device</th><th class="text-end">Visits</th></tr></thead>
                            <tbody>
                                @forelse($devices as $row)
                                <tr>
                                    <td>
                                        @if($row->device === 'Mobile') <i class="fa fa-mobile text-success"></i>
                                        @elseif($row->device === 'Tablet') <i class="fa fa-tablet text-warning"></i>
                                        @else <i class="fa fa-desktop text-primary"></i>
                                        @endif
                                        {{ $row->device ?: 'Unknown' }}
                                    </td>
                                    <td class="text-end">{{ number_format($row->total) }}</td>
                                </tr>
                                @empty
                                <tr><td colspan="2" class="text-center text-muted">No data</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Platform --}}
            <div class="col-md-4">
                <div class="card shadow-sm h-100">
                    <div class="card-header fw-semibold"><i class="fa fa-windows text-primary"></i> Platform / OS</div>
                    <div class="card-body p-0">
                        <table class="table table-sm table-hover mb-0">
                            <thead class="table-light"><tr><th>Platform</th><th class="text-end">Visits</th><th class="text-end">%</th></tr></thead>
                            <tbody>
                                @forelse($platforms as $row)
                                <tr>
                                    <td>{{ $row->platform ?: 'Unknown' }}</td>
                                    <td class="text-end">{{ number_format($row->total) }}</td>
                                    <td class="text-end">
                                        {{ $totalVisits ? round($row->total / $totalVisits * 100, 1) : 0 }}%
                                    </td>
                                </tr>
                                @empty
                                <tr><td colspan="3" class="text-center text-muted">No data</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- Country + Top Pages --}}
        <div class="row g-3 mb-4">
            {{-- Countries --}}
            <div class="col-md-5">
                <div class="card shadow-sm h-100">
                    <div class="card-header fw-semibold"><i class="fa fa-map-marker text-danger"></i> Top Countries</div>
                    <div class="card-body p-0">
                        <table class="table table-sm table-hover mb-0">
                            <thead class="table-light"><tr><th>#</th><th>Country</th><th class="text-end">Visits</th></tr></thead>
                            <tbody>
                                @forelse($countries as $i => $row)
                                <tr>
                                    <td class="text-muted">{{ $i + 1 }}</td>
                                    <td>{{ $row->country ?: '—' }}</td>
                                    <td class="text-end">{{ number_format($row->total) }}</td>
                                </tr>
                                @empty
                                <tr><td colspan="3" class="text-center text-muted">No geo data yet (IP lookup not run)</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Top Pages --}}
            <div class="col-md-7">
                <div class="card shadow-sm h-100">
                    <div class="card-header fw-semibold"><i class="fa fa-file-text-o text-warning"></i> Top Pages</div>
                    <div class="card-body p-0">
                        <table class="table table-sm table-hover mb-0">
                            <thead class="table-light"><tr><th>URL</th><th class="text-end">Hits</th></tr></thead>
                            <tbody>
                                @forelse($topPages as $row)
                                <tr>
                                    <td class="text-break" style="max-width:420px; word-break:break-all;">
                                        <a href="{{ $row->url }}" target="_blank" class="text-decoration-none text-dark">
                                            {{ $row->url }}
                                        </a>
                                    </td>
                                    <td class="text-end">{{ number_format($row->total) }}</td>
                                </tr>
                                @empty
                                <tr><td colspan="2" class="text-center text-muted">No data</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- User Visits --}}
        @if($userVisits->count())
        <div class="card shadow-sm mb-4">
            <div class="card-header fw-semibold"><i class="fa fa-users text-info"></i> Logged-In User Visits</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>User</th>
                                <th>Email</th>
                                <th class="text-center">Total Visits</th>
                                <th>Last Visit</th>
                                <th>Last IP</th>
                                <th>Location</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($userVisits as $i => $uv)
                            <tr>
                                <td class="text-muted">{{ $i + 1 }}</td>
                                <td>{{ $uv->user_name }}</td>
                                <td class="text-muted small">{{ $uv->user_email }}</td>
                                <td class="text-center"><span class="badge bg-primary">{{ $uv->visit_count }}</span></td>
                                <td class="small">{{ $uv->last_visit ? \Carbon\Carbon::parse($uv->last_visit)->format('d M Y H:i') : '—' }}</td>
                                <td class="font-monospace small">{{ $uv->last_ip ?? '—' }}</td>
                                <td class="small">
                                    @if($uv->last_city || $uv->last_country)
                                        {{ implode(', ', array_filter([$uv->last_city, $uv->last_country])) }}
                                    @else —
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @endif

        {{-- All Visit History --}}
        <div class="card shadow-sm mb-4">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span class="fw-semibold"><i class="fa fa-history text-secondary"></i> All Visit History
                    <span class="badge bg-secondary ms-1">{{ number_format($totalHistory) }}</span>
                </span>
                <form method="GET" action="{{ route('admin.visitor-analytics.index') }}" class="d-flex gap-2">
                    <input type="hidden" name="period" value="{{ $period }}">
                    @if($period === 'custom')
                        <input type="hidden" name="from" value="{{ $dateFrom }}">
                        <input type="hidden" name="to" value="{{ $dateTo }}">
                    @endif
                    <input type="text" name="search" class="form-control form-control-sm"
                           placeholder="Search IP, URL, browser, city…"
                           value="{{ request('search') }}" style="width:260px;">
                    <button class="btn btn-sm btn-outline-secondary">Search</button>
                    @if(request('search'))
                    <a href="{{ route('admin.visitor-analytics.index', ['period' => $period]) }}"
                       class="btn btn-sm btn-outline-danger">Clear</a>
                    @endif
                </form>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Date &amp; Time</th>
                                <th>User</th>
                                <th>IP Address</th>
                                <th>Browser</th>
                                <th>Device / OS</th>
                                <th>Location</th>
                                <th>Method</th>
                                <th>URL</th>
                                <th>Referer</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($history as $i => $log)
                            <tr>
                                <td class="text-muted small">{{ ($page - 1) * $pageSize + $i + 1 }}</td>
                                <td class="small text-nowrap">{{ $log->created_at->format('d M Y') }}<br><span class="text-muted">{{ $log->created_at->format('H:i:s') }}</span></td>
                                <td class="small">
                                    @if($log->user)
                                        <span class="badge bg-info text-dark">{{ $log->user->name }}</span>
                                        <div class="text-muted" style="font-size:11px;">{{ $log->user->email }}</div>
                                    @else
                                        <span class="text-muted">Guest</span>
                                    @endif
                                </td>
                                <td class="font-monospace small text-nowrap">{{ $log->ip_address ?? '—' }}</td>
                                <td class="small">
                                    @php
                                        $bIcon = match($log->browser) {
                                            'Chrome'  => 'fab fa-chrome text-warning',
                                            'Firefox' => 'fab fa-firefox text-danger',
                                            'Safari'  => 'fab fa-safari text-primary',
                                            'Microsoft Edge' => 'fab fa-edge text-info',
                                            'Opera'   => 'fab fa-opera text-danger',
                                            default   => 'fa fa-globe text-secondary',
                                        };
                                    @endphp
                                    <i class="{{ $bIcon }}"></i> {{ $log->browser ?? '—' }}
                                </td>
                                <td class="small text-nowrap">
                                    @if($log->device === 'Mobile') <i class="fa fa-mobile text-success"></i>
                                    @elseif($log->device === 'Tablet') <i class="fa fa-tablet text-warning"></i>
                                    @else <i class="fa fa-desktop text-primary"></i>
                                    @endif
                                    {{ $log->device }}
                                    <div class="text-muted" style="font-size:11px;">{{ $log->platform }}</div>
                                </td>
                                <td class="small text-nowrap">
                                    @if($log->city || $log->country)
                                        {{ implode(', ', array_filter([$log->city, $log->country])) }}
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td><span class="badge {{ $log->method === 'GET' ? 'bg-success' : 'bg-warning text-dark' }}">{{ $log->method }}</span></td>
                                <td class="small" style="max-width:200px; word-break:break-all;">
                                    <a href="{{ $log->url }}" target="_blank" class="text-decoration-none text-dark" title="{{ $log->url }}">
                                        {{ Str::limit($log->url, 50) }}
                                    </a>
                                </td>
                                <td class="small text-muted" style="max-width:160px; word-break:break-all;">
                                    {{ $log->referer ? Str::limit($log->referer, 40) : '—' }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="10" class="text-center py-4 text-muted">
                                    <i class="fa fa-inbox fa-2x mb-2 d-block"></i> No visits recorded for this period.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Pagination --}}
            @if($totalHistory > $pageSize)
            <div class="card-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
                <small class="text-muted">
                    Showing {{ number_format(($page - 1) * $pageSize + 1) }}–{{ number_format(min($page * $pageSize, $totalHistory)) }}
                    of {{ number_format($totalHistory) }}
                </small>
                <div class="d-flex gap-1 flex-wrap">
                    @php $totalPages = ceil($totalHistory / $pageSize); @endphp
                    @for($p = 1; $p <= $totalPages; $p++)
                        @if($p === 1 || $p === $totalPages || abs($p - $page) <= 2)
                        <a href="{{ request()->fullUrlWithQuery(['page' => $p]) }}"
                           class="btn btn-sm {{ $p === $page ? 'btn-primary' : 'btn-outline-secondary' }}">{{ $p }}</a>
                        @elseif(abs($p - $page) === 3)
                        <span class="btn btn-sm btn-outline-secondary disabled">…</span>
                        @endif
                    @endfor
                </div>
            </div>
            @endif
        </div>

    </div><!-- /content -->
</div><!-- /page-wrapper -->

{{-- Chart.js (CDN) --}}
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
(function () {
    // ── Daily visits line chart ──────────────────────────────────────────
    const dailyData = @json($dailyVisits);
    const labels    = Object.keys(dailyData);
    const counts    = Object.values(dailyData);

    if (labels.length && document.getElementById('dailyChart')) {
        new Chart(document.getElementById('dailyChart'), {
            type: 'line',
            data: {
                labels,
                datasets: [{
                    label: 'Visits',
                    data: counts,
                    fill: true,
                    backgroundColor: 'rgba(54,117,222,0.12)',
                    borderColor: 'rgba(54,117,222,1)',
                    pointBackgroundColor: 'rgba(54,117,222,1)',
                    tension: 0.3,
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1, precision: 0 } }
                }
            }
        });
    }

    // ── Device doughnut chart ────────────────────────────────────────────
    const deviceData   = @json($devices->pluck('total', 'device'));
    const deviceLabels = Object.keys(deviceData);
    const deviceCounts = Object.values(deviceData);

    if (deviceLabels.length && document.getElementById('deviceChart')) {
        new Chart(document.getElementById('deviceChart'), {
            type: 'doughnut',
            data: {
                labels: deviceLabels,
                datasets: [{
                    data: deviceCounts,
                    backgroundColor: ['#3675de','#28a745','#ffc107','#dc3545','#6c757d'],
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { position: 'bottom' } }
            }
        });
    }
})();
</script>

@include('admin.layout.footer')
