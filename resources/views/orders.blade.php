@extends('layouts.master')

@section('content')
<div class="container py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom">
        <div>
            <h1 class="h2 fw-bold text-dark mb-0">
                <i class="fa-solid fa-receipt text-warning me-2"></i>
                {{ session('locale') === 'en' ? 'My Order History' : 'سجل طلباتي' }}
            </h1>
            <p class="text-muted small mt-1 mb-0">
                {{ session('locale') === 'en' ? 'Track your active and previous orders' : 'متابعة حالة الطلبات الحالية والمكتملة' }}
            </p>
        </div>
        <a href="/products" class="btn btn-sm btn-beer-secondary">
            <i class="fa-solid fa-bag-shopping me-1"></i>
            {{ session('locale') === 'en' ? 'Shop More' : 'تسوق المزيد' }}
        </a>
    </div>

    <!-- Orders Card & Table -->
    <div class="card border-0 shadow-sm rounded-3 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col" style="width: 50px;">#</th>
                        <th scope="col">{{ __('string.myorder1') }}</th>
                        <th scope="col">{{ __('string.myorder2') }}</th>
                        <th scope="col">{{ __('string.myorder3') }}</th>
                        <th scope="col">{{ __('string.myorder4') }}</th>
                        <th scope="col">{{ __('string.myorder5') }}</th>
                        <th scope="col">{{ __('string.myorder6') }}</th>
                        <th scope="col">{{ __('string.myorder7') }}</th>
                        <th scope="col">{{ __('string.myorder8') }}</th>
                    </tr>
                </thead>
                <tbody @php $count = ($userorders->currentPage() - 1) * $userorders->perPage() + 1; @endphp>
                    @if (count($userorders) === 0)
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-inbox fa-3x mb-3 text-warning opacity-50 d-block"></i>
                                <span class="fs-6 fw-bold">{{ __('string.myorder9') }}</span>
                            </td>
                        </tr>
                    @else
                        @foreach ($userorders as $item)
                            <tr id="order-row-{{ $item->id }}" data-order-id="{{ $item->id }}" class="order-live-row">
                                <td class="fw-bold text-muted">#{{ $count }}</td>
                                <td class="fw-semibold">{{ $item->name }}</td>
                                <td class="small text-muted">{{ $item->email }}</td>
                                <td class="small">{{ $item->address }}</td>
                                <td class="small font-monospace">{{ $item->phone }}</td>
                                <td class="fw-bold text-warning-emphasis" style="color: var(--bs-primary-beer) !important;">
                                    ${{ number_format($item->total, 2) }}
                                </td>
                                <td id="order-status-container-{{ $item->id }}">
                                    @if ($item->status == 0)
                                        <span class="badge-order-status badge-status-pending" id="order-badge-{{ $item->id }}">
                                            <i class="fa-solid fa-clock me-1"></i> With Seller
                                        </span>
                                    @elseif ($item->status == 1)
                                        <span class="badge-order-status badge-status-processing" id="order-badge-{{ $item->id }}">
                                            <i class="fa-solid fa-truck me-1"></i> With Delivery Corp
                                        </span>
                                    @elseif ($item->status == 2)
                                        <span class="badge-order-status badge-status-processing" id="order-badge-{{ $item->id }}">
                                            <i class="fa-solid fa-person-walking-luggage me-1"></i> With Customer
                                        </span>
                                    @elseif ($item->status == 3)
                                        <span class="badge-order-status badge-status-completed" id="order-badge-{{ $item->id }}">
                                            <i class="fa-solid fa-circle-check me-1"></i> Order Finished
                                        </span>
                                    @else
                                        <span class="badge-order-status badge-status-pending" id="order-badge-{{ $item->id }}">
                                            {{ $item->status }}
                                        </span>
                                    @endif
                                </td>
                                <td id="order-action-container-{{ $item->id }}">
                                    @if ($item->status == 2)
                                        <a href="/costemerconfirm/{{ $item->id }}" class="btn btn-sm btn-beer-primary">
                                            <i class="fa-solid fa-circle-check me-1"></i>
                                            Confirm Receipt
                                        </a>
                                    @else
                                        <span class="text-muted small">&mdash;</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex flex-column gap-2" style="min-width: 220px;">
                                        @foreach ($orderps as $it)
                                            @if ($it->order_id == $item->id)
                                                <div class="p-2 rounded bg-light border">
                                                    <div class="small fw-bold text-dark mb-1">
                                                        <i class="fa-solid fa-store me-1 text-warning"></i>
                                                        Seller: {{ $it->seller->name ?? 'Merchant' }}
                                                    </div>
                                                    @foreach ($orderds as $value)
                                                        @if ($it->id == $value->orderpart_id)
                                                            <div class="small text-muted d-flex justify-content-between border-top pt-1 mt-1">
                                                                <span class="text-truncate" style="max-width: 130px;">
                                                                    {{ $value->product->name ?? 'Product' }}
                                                                </span>
                                                                <span>x{{ $value->quantity }} (${{ number_format($value->price, 2) }})</span>
                                                            </div>
                                                        @endif
                                                    @endforeach
                                                </div>
                                            @endif
                                        @endforeach
                                    </div>
                                </td>
                            </tr>
                            @php $count++; @endphp
                        @endforeach
                    @endif
                </tbody>
            </table>
        </div>
        @if ($userorders->hasPages())
            <div class="card-footer bg-white p-3 d-flex justify-content-center">
                {{ $userorders->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    let initialized = false;

    function initCustomerOrdersRealtime() {
        if (initialized) return;
        if (typeof window.Echo === 'undefined') {
            setTimeout(initCustomerOrdersRealtime, 150);
            return;
        }

        initialized = true;
        console.log('[RealTime Orders] Echo detected, setting up customer order channels...');

        const orderRows = document.querySelectorAll('.order-live-row');
        orderRows.forEach(function (row) {
            const orderId = row.getAttribute('data-order-id');
            if (!orderId) return;

            const channel = window.Echo.private(`order.${orderId}`);

            const handleStatusUpdate = function (e) {
                console.log(`[RealTime] Order #${orderId} status updated:`, e);

                // 1. Highlight row
                row.style.transition = 'background-color 0.5s ease';
                row.style.backgroundColor = '#fef3c7';
                setTimeout(() => {
                    row.style.backgroundColor = '';
                }, 2500);

                // 2. Update status badge
                const statusContainer = document.getElementById(`order-status-container-${orderId}`);
                if (statusContainer) {
                    let badgeHtml = '';
                    const st = String(e.status);
                    if (st === '0') {
                        badgeHtml = '<span class="badge-order-status badge-status-pending"><i class="fa-solid fa-clock me-1"></i> With Seller</span>';
                    } else if (st === '1') {
                        badgeHtml = '<span class="badge-order-status badge-status-processing"><i class="fa-solid fa-truck me-1"></i> With Delivery Corp</span>';
                    } else if (st === '2') {
                        badgeHtml = '<span class="badge-order-status badge-status-processing"><i class="fa-solid fa-person-walking-luggage me-1"></i> With Customer</span>';
                    } else if (st === '3') {
                        badgeHtml = '<span class="badge-order-status badge-status-completed"><i class="fa-solid fa-circle-check me-1"></i> Order Finished</span>';
                    } else {
                        badgeHtml = `<span class="badge-order-status badge-status-pending">${e.status_label || e.status}</span>`;
                    }
                    statusContainer.innerHTML = badgeHtml;
                }

                // 3. Update action button dynamically
                const actionContainer = document.getElementById(`order-action-container-${orderId}`);
                if (actionContainer) {
                    if (String(e.status) === '2') {
                        actionContainer.innerHTML = `
                            <a href="/costemerconfirm/${orderId}" class="btn btn-sm btn-beer-primary">
                                <i class="fa-solid fa-circle-check me-1"></i> Confirm Receipt
                            </a>
                        `;
                    } else {
                        actionContainer.innerHTML = '<span class="text-muted small">&mdash;</span>';
                    }
                }
            };

            channel.listen('.order.status.updated', handleStatusUpdate);
            channel.listen('order.status.updated', handleStatusUpdate);
            channel.listen('OrderStatusUpdatedRealtimeEvent', handleStatusUpdate);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initCustomerOrdersRealtime);
    } else {
        initCustomerOrdersRealtime();
    }
    window.addEventListener('echo:ready', initCustomerOrdersRealtime);
})();
</script>
@endpush
