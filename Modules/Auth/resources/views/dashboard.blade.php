@extends('auth::layouts.admin')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('breadcrumb')
    <li class="breadcrumb-item active">Dashboard</li>
@endsection

@section('content')

{{-- =====================================================================
     ROW 1 — Stat cards
     ===================================================================== --}}
<div class="erp-stats">
    @can('view_finance_reports')
    <a class="erp-stat" href="{{ route('admin.finance.sales') }}">
        <span class="erp-stat-top">Today's revenue <span class="erp-stat-icon" aria-hidden="true"><i class="fas fa-coins"></i></span></span>
        <strong>{{ $currencySymbol }}{{ number_format($todayRevenue ?? 0, 2) }}</strong>
    </a>
    @endcan
    @can('operate_pos')
    <a class="erp-stat" href="{{ route('admin.pos.daily-summary') }}">
        <span class="erp-stat-top">Today's transactions <span class="erp-stat-icon is-info" aria-hidden="true"><i class="fas fa-cash-register"></i></span></span>
        <strong>{{ $todaySalesCount ?? 0 }}</strong>
    </a>
    @endcan
    @can('view_orders')
    <a class="erp-stat" href="{{ route('admin.orders.index', ['status' => 'pending']) }}">
        <span class="erp-stat-top">Pending orders <span class="erp-stat-icon{{ ($pendingOrdersCount ?? 0) > 0 ? ' is-danger' : '' }}" aria-hidden="true"><i class="fas fa-clock"></i></span></span>
        <strong>{{ $pendingOrdersCount ?? 0 }}</strong>
    </a>
    @endcan
    @can('view_inventory')
    <a class="erp-stat" href="{{ route('admin.inventory.index', ['low_stock' => 1]) }}">
        <span class="erp-stat-top">Low stock alerts <span class="erp-stat-icon{{ ($lowStockCount ?? 0) > 0 ? ' is-warning' : '' }}" aria-hidden="true"><i class="fas fa-triangle-exclamation"></i></span></span>
        <strong>{{ $lowStockCount ?? 0 }}</strong>
    </a>
    @endcan
    @can('view_products')
    <a class="erp-stat" href="{{ route('admin.products.index') }}">
        <span class="erp-stat-top">Active products <span class="erp-stat-icon" aria-hidden="true"><i class="fas fa-box-open"></i></span></span>
        <strong>{{ $totalProducts ?? 0 }}</strong>
    </a>
    @endcan
</div>

{{-- =====================================================================
     ROW 2 — Monthly revenue chart + Quick actions
     ===================================================================== --}}
<div class="row">

    @can('view_finance_reports')
    @if($monthlyChartData)
    <div class="col-md-8">
        <div class="card card-outline card-success">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-chart-area mr-2"></i>Revenue, last 6 months
                </h3>
                <div class="card-tools">
                    <a href="{{ route('admin.finance.sales') }}" class="btn btn-sm btn-outline-success">
                        Full report
                    </a>
                </div>
            </div>
            <div class="card-body">
                <div class="erp-chart"><canvas id="revenueChart" role="img" aria-label="Bar chart of revenue for the last 6 months"></canvas></div>
            </div>
            @if(isset($thisMonthRevenue) && isset($thisMonthExpenses))
            @php $net = $thisMonthRevenue - $thisMonthCogs - $thisMonthExpenses; @endphp
            <div class="card-footer erp-figures">
                <div>
                    <span>Revenue this month</span>
                    <strong>{{ $currencySymbol }}{{ number_format($thisMonthRevenue, 2) }}</strong>
                </div>
                <div>
                    <span>Cost of goods</span>
                    <strong>{{ $currencySymbol }}{{ number_format($thisMonthCogs, 2) }}</strong>
                </div>
                <div>
                    <span>Expenses this month</span>
                    <strong>{{ $currencySymbol }}{{ number_format($thisMonthExpenses, 2) }}</strong>
                </div>
                <div>
                    <span>Estimated net</span>
                    <strong class="{{ $net >= 0 ? 'text-success' : 'text-danger' }}">{{ $net < 0 ? '−' : '' }}{{ $currencySymbol }}{{ number_format(abs($net), 2) }}</strong>
                </div>
            </div>
            @endif
        </div>
    </div>
    @endif
    @endcan

    {{-- Quick actions --}}
    <div class="@can('view_finance_reports') col-md-4 @else col-md-6 @endcan">
        <div class="card card-outline card-primary">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-bolt mr-2"></i>Quick actions</h3>
            </div>
            <div class="card-body erp-actions">
                @can('operate_pos')
                <a href="{{ route('admin.pos.index') }}"><i class="fas fa-cash-register" aria-hidden="true"></i> Open POS</a>
                @endcan
                @can('manage_products')
                <a href="{{ route('admin.products.create') }}"><i class="fas fa-plus" aria-hidden="true"></i> Add product</a>
                @endcan
                @can('manage_inventory')
                <a href="{{ route('admin.inventory.adjust') }}"><i class="fas fa-boxes" aria-hidden="true"></i> Adjust stock</a>
                @endcan
                @can('manage_expenses')
                <a href="{{ route('admin.finance.expenses.create') }}"><i class="fas fa-receipt" aria-hidden="true"></i> Log expense</a>
                @endcan
                @can('view_finance_reports')
                <a href="{{ route('admin.finance.profit') }}"><i class="fas fa-chart-line" aria-hidden="true"></i> Profit report</a>
                @endcan
                @can('view_orders')
                <a href="{{ route('admin.orders.index') }}"><i class="fas fa-shopping-bag" aria-hidden="true"></i> View orders</a>
                @endcan
            </div>
        </div>
    </div>

</div>

{{-- =====================================================================
     ROW 3 — Recent sales + Low stock + Pending orders
     ===================================================================== --}}
<div class="row">

    {{-- Recent Sales --}}
    @can('view_finance_reports')
    @if($recentSales && $recentSales->isNotEmpty())
    <div class="col-md-6">
        <div class="card card-outline card-info">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-history mr-2"></i>Recent sales</h3>
                <div class="card-tools">
                    <a href="{{ route('admin.finance.sales') }}" class="btn btn-sm btn-outline-info">
                        All sales
                    </a>
                </div>
            </div>
            <div class="card-body p-0">
                <table class="table table-hover table-sm mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th>Sale #</th>
                            <th>Time</th>
                            <th>Payment</th>
                            <th class="text-right">Total</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentSales as $sale)
                        <tr>
                            <td class="text-nowrap"><strong>{{ $sale->sale_number }}</strong></td>
                            <td class="text-nowrap">
                                <span title="{{ $sale->created_at->format('d M Y H:i') }}">
                                    {{ $sale->created_at->diffForHumans() }}
                                </span>
                            </td>
                            <td>
                                <span class="badge badge-secondary">
                                    {{ ucfirst(str_replace('_', ' ', $sale->payment_method)) }}
                                </span>
                            </td>
                            <td class="text-right font-weight-bold">
                                {{ $currencySymbol }}{{ number_format($sale->total, 2) }}
                            </td>
                            <td>
                                <a href="{{ route('admin.pos.sales.receipt', $sale) }}"
                                   class="btn btn-xs btn-outline-secondary" aria-label="View receipt {{ $sale->sale_number }}">
                                    <i class="fas fa-receipt"></i>
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif
    @endcan

    {{-- Low Stock + Pending Orders side by side --}}
    <div class="@can('view_finance_reports') col-md-6 @else col-md-12 @endcan">
        <div class="row">

            {{-- Low stock products --}}
            @can('view_inventory')
            @if($lowStockProducts && $lowStockProducts->isNotEmpty())
            <div class="col-12 mb-3">
                <div class="card card-outline card-warning">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-exclamation-triangle mr-2 text-warning"></i>
                            Low stock
                            <span class="badge badge-warning ml-1">≤ {{ $threshold }} units</span>
                        </h3>
                        <div class="card-tools">
                            <a href="{{ route('admin.inventory.index', ['low_stock' => 1]) }}"
                               class="btn btn-sm btn-outline-warning">
                                View all
                            </a>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-sm mb-0">
                            <tbody>
                                @foreach($lowStockProducts as $p)
                                <tr>
                                    <td>
                                        <a href="{{ route('admin.inventory.product-history', $p) }}"
                                           class="text-dark font-weight-bold">
                                            {{ $p->name }}
                                        </a>
                                        <small class="text-muted d-block">{{ $p->sku }}</small>
                                    </td>
                                    <td class="text-right">
                                        <span class="badge badge-{{ $p->current_stock <= 0 ? 'danger' : 'warning' }} px-2">
                                            {{ $p->current_stock }} left
                                        </span>
                                    </td>
                                    @can('manage_inventory')
                                    <td class="text-right" style="width:80px;">
                                        <a href="{{ route('admin.inventory.adjust', ['product_id' => $p->id]) }}"
                                           class="btn btn-xs btn-success">
                                            Restock
                                        </a>
                                    </td>
                                    @endcan
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            @endif
            @endcan

            {{-- Pending orders --}}
            @can('view_orders')
            @if($pendingOrders && $pendingOrders->isNotEmpty())
            <div class="col-12">
                <div class="card card-outline card-danger">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-clock mr-2 text-danger"></i>
                            Pending orders
                        </h3>
                        <div class="card-tools">
                            <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}"
                               class="btn btn-sm btn-outline-secondary">
                                View all
                            </a>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-sm mb-0">
                            <tbody>
                                @foreach($pendingOrders as $order)
                                <tr>
                                    <td>
                                        <a href="{{ route('admin.orders.show', $order) }}"
                                           class="font-weight-bold text-dark">
                                            #{{ $order->id }}
                                        </a>
                                        <small class="text-muted d-block">{{ $order->customer_name }}</small>
                                    </td>
                                    <td class="text-muted text-right" style="font-size:.8rem;">
                                        {{ $order->created_at->diffForHumans() }}
                                    </td>
                                    <td class="text-right">
                                        <a href="{{ route('admin.orders.show', $order) }}"
                                           class="btn btn-xs btn-outline-secondary">
                                            Process
                                        </a>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            @endif
            @endcan

        </div>
    </div>

</div>

{{-- =====================================================================
     ROW 4 — System info
     ===================================================================== --}}
{{--
<div class="row">
    <div class="col-md-6">
        <div class="card card-outline card-secondary">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-info-circle mr-2"></i>System Info</h3>
            </div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <tbody>
                        <tr>
                            <td class="text-muted" width="40%">Application</td>
                            <td><strong>{{ \Modules\Auth\Models\Setting::getValue('app_name', config('app.name')) }}</strong></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Laravel Version</td>
                            <td>{{ app()->version() }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">PHP Version</td>
                            <td>{{ PHP_VERSION }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Environment</td>
                            <td>
                                <span class="badge badge-{{ config('app.env') === 'production' ? 'danger' : 'warning' }}">
                                    {{ config('app.env') }}
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted">Logged in as</td>
                            <td>{{ auth()->user()->name }}
                                <span class="badge badge-secondary ml-1">
                                    {{ auth()->user()->roles->first()?->name ?? 'No role' }}
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted">Queue Driver</td>
                            <td><code>{{ config('queue.default') }}</code></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
--}}

@endsection

@push('scripts')
@can('view_finance_reports')
@if(!empty($monthlyChartData))
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
<script>
const ctx = document.getElementById('revenueChart').getContext('2d');
Chart.defaults.font.family = '"DM Sans", system-ui, sans-serif';
Chart.defaults.color = '#5c685f';
const labels = @json(array_column($monthlyChartData, 'label'));
const revenues = @json(array_column($monthlyChartData, 'revenue'));

new Chart(ctx, {
    type: 'bar',
    data: {
        labels: labels,
        datasets: [{
            label: 'Revenue ({{ $currencySymbol }})',
            data: revenues,
            backgroundColor: '#2b5a3e',
            hoverBackgroundColor: '#1f452f',
            borderRadius: 4,
            maxBarThickness: 48,
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: {
                    label: ctx => '{{ $currencySymbol }}' + ctx.parsed.y.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})
                }
            }
        },
        scales: {
            x: { grid: { display: false } },
            y: {
                beginAtZero: true,
                grid: { color: '#edf0ea', drawBorder: false },
                ticks: {
                    callback: val => '{{ $currencySymbol }}' + val.toLocaleString()
                }
            }
        }
    }
});
</script>
@endif
@endcan
@endpush
