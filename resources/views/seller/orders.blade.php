@extends('seller.layouts.sellermaster')
@section('sellercontent')
    <div class="container sellerorders mt-100" style="position: relative; min-height:100vh;">
        <table {{ $currentPage = 'showorders-page' }}>
            <thead {{$count = ($orderparts->currentPage() - 1) * $orderparts->perPage() + 1;}}>
                <tr>
                    <th>#</th>
                    <th>name</th>
                    <th>email</th>
                    <th>address</th>
                    <th>phone</th>
                    <th>note</th>
                    <th>ordertotal</th>
                    <th>status</th>
                    <th>Action</th>
                    <th>prod</th>
                </tr>
            </thead>
            <tbody id="seller-orders-tbody">
                @if (count($orderparts) === 0)
                <tr id="seller-empty-row">
                    <td colspan="10" style="font-size: 14px">
                        {{ __('string.myorder9') }}
                    </td>
                </tr>
                @else
                @foreach ($orderparts as $item)
                <tr id="seller-orderpart-row-{{ $item->id }}" data-order-id="{{ $item->order_id }}" data-orderpart-id="{{ $item->id }}">
                    <td>#{{ $count }}</td>
                    <td>{{$item->order->name}}</td>
                    <td>{{$item->order->email}}</td>
                    <td>{{$item->order->address}}</td>
                    <td>{{$item->order->phone}}</td>
                    <td>{{$item->order->note}}</td>
                    <td>{{$item->total}}</td>
                    <td id="seller-orderpart-status-{{ $item->id }}">
                        @if ($item->status == 0)
                        <p>in seller confirmed</p>
                        @endif
                        @if ($item->status == 1)
                        <p>with diliverd corporation</p>
                        @endif
                        @if ($item->status == 2)
                        <p>in user receive confirmed</p>
                        @endif
                        @if ($item->status == 3)
                        <p>finishedorder</p>
                        @endif
                    </td>
                    <td id="seller-orderpart-action-{{ $item->id }}">
                        @if ($item->status == 0)
                            <a href="/sellerconfirm/{{$item->id}}">confirm-order</a>
                        @endif
                    </td>
                    <td>
                        @foreach ($orderdetails as $value)
                            @if ($item->id == $value->orderpart_id)
                            <p style="font-size: 12px; padding: 10px 20px; background-color:bisque;">
                                N:{{ $value->product->name }}, Q:{{ $value->quantity }}, P:{{ $value->price }}
                            </p>
                            @endif
                        @endforeach
                    </td>
                </tr {{ $count++ }}>
                @endforeach
                @endif
            </tbody>
        </table>
    </div>
    <div class="links">
        {{ $orderparts->links() }}
    </div>
@endsection

@push('scripts')
<script>
(function () {
    const sellerId = {{ auth()->id() ?? 'null' }};
    if (!sellerId) return;

    let subscribed = false;

    function initSellerOrdersRealtime() {
        if (subscribed) return;
        if (typeof window.Echo === 'undefined') {
            setTimeout(initSellerOrdersRealtime, 150);
            return;
        }

        subscribed = true;
        console.log('[RealTime Seller Orders] Subscribing to private-seller.orders.' + sellerId);

        const channel = window.Echo.private(`seller.orders.${sellerId}`);

        channel.subscribed(() => {
            console.log(`[RealTime Seller Orders] Successfully subscribed to private-seller.orders.${sellerId}`);
        }).error((err) => {
            console.error('[RealTime Seller Orders] Error subscribing:', err);
        });

        const handleNewOrder = function (e) {
            console.log('[RealTime Seller Orders] New incoming order:', e);

            const tbody = document.getElementById('seller-orders-tbody');
            if (!tbody) return;

            // Remove empty row if present
            const emptyRow = document.getElementById('seller-empty-row');
            if (emptyRow) emptyRow.remove();

            // Check if this order contains an order part for this seller
            const parts = e.order_parts || [];
            const myParts = parts.filter(p => Number(p.seller_id) === Number(sellerId));

            if (myParts.length === 0) {
                return;
            }

            myParts.forEach(function (part) {
                if (document.getElementById(`seller-orderpart-row-${part.id}`)) {
                    return;
                }

                let productsHtml = '';
                (part.details || []).forEach(function (d) {
                    productsHtml += `<p style="font-size: 12px; padding: 10px 20px; background-color:bisque;">N:${d.product_name}, Q:${d.quantity}, P:${d.price}</p>`;
                });

                const tr = document.createElement('tr');
                tr.id = `seller-orderpart-row-${part.id}`;
                tr.setAttribute('data-order-id', e.id || e.order_id);
                tr.setAttribute('data-orderpart-id', part.id);
                tr.style.backgroundColor = '#fef3c7';
                tr.style.transition = 'background-color 0.5s ease';
                tr.innerHTML = `
                    <td><strong>#NEW (${part.id})</strong></td>
                    <td><strong>${e.name || 'Customer'}</strong></td>
                    <td>${e.email || '-'}</td>
                    <td>${e.address || '-'}</td>
                    <td>${e.phone || '-'}</td>
                    <td>${e.note || ''}</td>
                    <td><strong>$${Number(part.total).toFixed(2)}</strong></td>
                    <td id="seller-orderpart-status-${part.id}">
                        <p>in seller confirmed</p>
                    </td>
                    <td id="seller-orderpart-action-${part.id}">
                        <a href="/sellerconfirm/${part.id}">confirm-order</a>
                    </td>
                    <td>${productsHtml}</td>
                `;

                tbody.insertBefore(tr, tbody.firstChild);

                setTimeout(() => {
                    tr.style.backgroundColor = '';
                }, 4000);
            });
        };

        const handleStatusUpdate = function (e) {
            console.log('[RealTime Seller Orders] Status updated:', e);

            const orderId = Number(e.order_id || e.id);
            const st = String(e.status);
            const statusLabel = e.status_label || '';

            // Status text matching blade template conventions
            let statusHtml = '';
            if (st === '0') {
                statusHtml = '<p>in seller confirmed</p>';
            } else if (st === '1') {
                statusHtml = '<p>with diliverd corporation</p>';
            } else if (st === '2') {
                statusHtml = '<p>in user receive confirmed</p>';
            } else if (st === '3') {
                statusHtml = '<p>finishedorder</p>';
            } else {
                statusHtml = `<p>${statusLabel || st}</p>`;
            }

            // Find all matching rows for this order on the seller page
            const rowsToUpdate = new Set();

            // 1. By data-order-id attribute
            if (orderId) {
                document.querySelectorAll(`tr[data-order-id="${orderId}"]`).forEach(r => rowsToUpdate.add(r));
            }

            // 2. By order_part_ids if present in payload
            if (Array.isArray(e.order_part_ids)) {
                e.order_part_ids.forEach(function (pid) {
                    const r = document.getElementById(`seller-orderpart-row-${pid}`);
                    if (r) rowsToUpdate.add(r);
                });
            }

            // 3. Fallback: check tbody rows by data-order-id
            if (rowsToUpdate.size === 0 && orderId) {
                document.querySelectorAll('#seller-orders-tbody tr').forEach(function (r) {
                    if (r.getAttribute('data-order-id') == orderId) {
                        rowsToUpdate.add(r);
                    }
                });
            }

            console.log(`[RealTime Seller Orders] Updating ${rowsToUpdate.size} rows for order #${orderId} to status "${st}"`);

            rowsToUpdate.forEach(function (row) {
                const partId = row.getAttribute('data-orderpart-id') || row.id.replace('seller-orderpart-row-', '');

                // 1. Update Status Cell
                const statusCell = row.querySelector(`[id^="seller-orderpart-status-"]`) || document.getElementById(`seller-orderpart-status-${partId}`);
                if (statusCell) {
                    statusCell.innerHTML = statusHtml;
                }

                // 2. Update Action Cell (hide confirm button once confirmed or beyond)
                const actionCell = row.querySelector(`[id^="seller-orderpart-action-"]`) || document.getElementById(`seller-orderpart-action-${partId}`);
                if (actionCell) {
                    if (st === '0') {
                        actionCell.innerHTML = `<a href="/sellerconfirm/${partId}">confirm-order</a>`;
                    } else {
                        actionCell.innerHTML = '<span class="text-muted small">&mdash;</span>';
                    }
                }

                // 3. Visual pulse animation to clearly indicate live status change
                const originalBg = row.style.backgroundColor;
                row.style.transition = 'background-color 0.4s ease';
                row.style.backgroundColor = (st === '3') ? '#dcfce7' : (st === '2' ? '#e0f2fe' : '#fef9c3');
                setTimeout(() => {
                    row.style.backgroundColor = originalBg;
                }, 2500);
            });
        };

        channel.listen('.order.created', handleNewOrder);
        channel.listen('order.created', handleNewOrder);
        channel.listen('OrderCreatedRealtimeEvent', handleNewOrder);

        channel.listen('.order.status.updated', handleStatusUpdate);
        channel.listen('order.status.updated', handleStatusUpdate);
        channel.listen('OrderStatusUpdatedRealtimeEvent', handleStatusUpdate);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initSellerOrdersRealtime);
    } else {
        initSellerOrdersRealtime();
    }
    window.addEventListener('echo:ready', initSellerOrdersRealtime);
})();
</script>
@endpush
