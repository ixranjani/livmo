@extends('layouts.app')
@section('pagetitle', "Dashboard")

@push('styles')
<style>
    .stats-card {
        border-left: 4px solid;
        transition: transform 0.2s;
    }

    .stats-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    }

    .stats-card.card-1 {
        border-left-color: #4472C4;
    }

    .stats-card.card-2 {
        border-left-color: #2C5F2D;
    }

    .stats-card.card-3 {
        border-left-color: #FFA500;
    }

    .stats-card.card-4 {
        border-left-color: #DC3545;
    }

    .stats-icon {
        width: 60px;
        height: 60px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 10px;
        font-size: 24px;
    }

    .stats-value {
        font-size: 28px;
        font-weight: bold;
        margin: 10px 0 5px 0;
    }

    .stats-label {
        font-size: 13px;
        color: #666;
        text-transform: uppercase;
        font-weight: 600;
    }

    .chart-card {
        min-height: 400px;
    }
</style>
@endpush

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-md-flex d-block align-items-center justify-content-between my-4 page-header-breadcrumb">
        <div>
            <h4 class="mb-0">Hi, welcome back <span class="text-primary">{{ auth()->user()->name }}!</span></h4>
        </div>
        <div class="ms-auto">
            <span class="text-muted">{{ now()->format('l, F d, Y') }}</span>
        </div>
    </div>
    <!-- End Page Header -->

    @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    @endif

    <!-- Statistics Cards -->
    <div class="row">
        <div class="col-xl-3 col-lg-6 col-md-6 col-sm-12">
            <div class="card stats-card card-1">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stats-label">Total Vehicles</div>
                            <div class="stats-value text-primary">0</div>
                            <small class="text-muted">Registered Vehicles</small>
                        </div>
                        <div class="stats-icon bg-primary-transparent">
                            <i class="fas fa-truck text-primary"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- <div class="col-xl-3 col-lg-6 col-md-6 col-sm-12">
            <div class="card stats-card card-2">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stats-label">Total Distributors</div>
                            <div class="stats-value text-success">0</div>
                            <small class="text-muted">Active Distributors</small>
                        </div>
                        <div class="stats-icon bg-success-transparent">
                            <i class="fas fa-users text-success"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div> -->
        <div class="col-xl-3 col-lg-6 col-md-6 col-sm-12">
            <div class="card stats-card card-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stats-label">Today's Amount</div>
                            <div class="stats-value text-warning">₹</div>
                            <small class="text-muted">Total Amount Today</small>
                        </div>
                        <div class="stats-icon bg-warning-transparent">
                            <i class="fas fa-rupee-sign text-warning"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- <div class="col-xl-3 col-lg-6 col-md-6 col-sm-12">
            <div class="card stats-card card-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stats-label">Today's Fillings</div>
                            <div class="stats-value text-danger">0</div>
                            <small class="text-muted">Filling Count Today</small>
                        </div>
                        <div class="stats-icon bg-danger-transparent">
                            <i class="fas fa-gas-pump text-danger"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div> -->
    </div>

    <!-- Charts Side-by-Side -->
    <div class="row mt-3">
        <!-- Yearly Bar Chart -->
        <div class="col-xl-6 col-lg-12">
            <div class="card chart-card">
                <div class="card-header bg-primary d-flex justify-content-between align-items-center">
                    <h5 class="card-title text-white mb-0">Monthly Collection Amount</h5>
                    <div class="d-flex align-items-center">
                        <label class="text-white me-2 mb-0">Year:</label>
                        <select id="yearSelect" class="form-select form-select-sm" style="width: 120px;">
                            @for($y = now()->year; $y >= now()->year - 5; $y--)
                            <option value="{{ $y }}" {{ $y == now()->year ? 'selected' : '' }}>{{ $y }}</option>
                            @endfor
                        </select>
                    </div>
                </div>
                <div class="card-body">
                    <canvas id="monthlyChart" style="height: 350px; width: 100%"></canvas>
                </div>
            </div>
        </div>
        <!-- Day-wise Line Chart -->
        <div class="col-xl-6 col-lg-12">
            <div class="card chart-card">
                <div class="card-header bg-success d-flex justify-content-between align-items-center">
                    <h5 class="card-title text-white mb-0">Daily Collection Amount</h5>
                    <div class="d-flex align-items-center">
                        <label class="text-white me-2 mb-0">Year:</label>
                        <select id="dailyYearSelect" class="form-select form-select-sm" style="width: 100px;">
                            @for($y = now()->year; $y >= now()->year - 5; $y--)
                            <option value="{{ $y }}" {{ $y == now()->year ? 'selected' : '' }}>{{ $y }}</option>
                            @endfor
                        </select>
                        <label class="text-white ms-3 me-2 mb-0">Month:</label>
                        <select id="dailyMonthSelect" class="form-select form-select-sm" style="width: 100px;">
                            @for($m = 1; $m <= 12; $m++)
                                <option value="{{ $m }}" {{ $m == now()->month ? 'selected' : '' }}>{{ date('M', mktime(0,0,0,$m,1)) }}</option>
                                @endfor
                        </select>
                    </div>
                </div>
                <div class="card-body">
                    <canvas id="dailyChart" style="height: 350px; width: 100%"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script type="text/javascript">
    $(document).ready(function() {
        // 1. Monthly Chart (Bar for Year)
        let monthlyChart = null;

        function initializeMonthlyChart() {
            const ctx = document.getElementById('monthlyChart').getContext('2d');
            monthlyChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: [],
                    datasets: [{
                        label: 'Amount (₹)',
                        data: [],
                        backgroundColor: 'rgba(68, 114, 196, 0.7)',
                        borderColor: 'rgba(68, 114, 196, 1)',
                        borderWidth: 2,
                        borderRadius: 5,
                        hoverBackgroundColor: 'rgba(68, 114, 196, 0.9)',
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top'
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    let label = context.dataset.label || '';
                                    if (label) label += ': ';
                                    label += '₹ ' + context.parsed.y.toLocaleString('en-IN', {
                                        minimumFractionDigits: 2,
                                        maximiumFractionDigits: 2
                                    });
                                    return label;
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return '₹ ' + value.toLocaleString('en-IN');
                                }
                            },
                            grid: {
                                display: true,
                                color: 'rgba(0,0,0,0.05)'
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            }
                        }
                    }
                }
            });
            loadMonthlyChartData($('#yearSelect').val());
        }

        function loadMonthlyChartData(year) {
            $.ajax({
                url: "{{ route('dashboard_monthly_chart') }}",
                method: 'GET',
                data: {
                    year: year
                },
                beforeSend: function() {
                    if (monthlyChart) {
                        monthlyChart.data.labels = [];
                        monthlyChart.data.datasets[0].data = [];
                        monthlyChart.update();
                    }
                },
                success: function(response) {
                    if (response.success && monthlyChart) {
                        monthlyChart.data.labels = response.data.months;
                        monthlyChart.data.datasets[0].data = response.data.amounts;
                        monthlyChart.update();
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Failed to load monthly chart data:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Failed to load chart data. Please refresh the page.'
                    });
                }
            });
        }
        $('#yearSelect').on('change', function() {
            loadMonthlyChartData($(this).val());
        });
        initializeMonthlyChart();

        // 2. Daily Chart (Line for Month)
        let dailyChart = null;

        function initializeDailyChart() {
            const ctx = document.getElementById('dailyChart').getContext('2d');
            dailyChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: [],
                    datasets: [{
                        label: 'Amount (₹)',
                        data: [],
                        fill: false,
                        borderColor: 'rgba(46, 204, 113, 1)',
                        backgroundColor: 'rgba(46, 204, 113, 0.2)',
                        tension: 0.2,
                        pointRadius: 4,
                        pointBackgroundColor: 'rgba(46, 204, 113, 1)',
                        pointBorderColor: '#fff',
                        pointHoverRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top'
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    let label = context.dataset.label || '';
                                    if (label) label += ': ';
                                    label += '₹ ' + context.parsed.y.toLocaleString('en-IN', {
                                        minimumFractionDigits: 2,
                                        maximiumFractionDigits: 2
                                    });
                                    return label;
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return '₹ ' + value.toLocaleString('en-IN');
                                }
                            },
                            grid: {
                                display: true,
                                color: 'rgba(0,0,0,0.05)'
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            }
                        }
                    }
                }
            });
            loadDailyChartData($('#dailyYearSelect').val(), $('#dailyMonthSelect').val());
        }

        function loadDailyChartData(year, month) {
            $.ajax({
                url: "{{ route('dashboard_daily_chart') }}",
                method: 'GET',
                data: {
                    year: year,
                    month: month
                },
                beforeSend: function() {
                    if (dailyChart) {
                        dailyChart.data.labels = [];
                        dailyChart.data.datasets[0].data = [];
                        dailyChart.update();
                    }
                },
                success: function(response) {
                    if (response.success && dailyChart) {
                        dailyChart.data.labels = response.data.days;
                        dailyChart.data.datasets[0].data = response.data.amounts;
                        dailyChart.update();
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Failed to load daily chart data:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Failed to load daily chart data. Please refresh the page.'
                    });
                }
            });
        }
        $('#dailyYearSelect, #dailyMonthSelect').on('change', function() {
            loadDailyChartData($('#dailyYearSelect').val(), $('#dailyMonthSelect').val());
        });
        initializeDailyChart();
    });
</script>
@endpush