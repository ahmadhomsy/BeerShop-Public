@extends('admin.layouts.adminmaster')
@section('admincontent')
    <div class="container">
        <table>
            <thead {{ $count = ($orders->currentPage() - 1) * $orders->perPage() + 1 }}>
                <tr>
                    <th>#</th>
                    <th>reciverName</th>
                    <th>reciverEmail</th>
                    <th>reciverAddress</th>
                    <th>reciverPhone</th>
                    <th>reciverNote</th>
                    <th>ordertotal</th>
                    <th>status</th>
                    <th>Actions</th>
                    <th>order parts</th>
                </tr>
            </thead>
            <tbody id="admin-orders-table-tbody">
                @foreach ($orders as $order)
                    <tr id="admin-order-row-{{ $order->id }}" data-order-id="{{ $order->id }}">
                        <td>#{{ $count }}</td>
                        <td>{{ $order->name }}</td>
                        <td>{{ $order->email }}</td>
                        <td>{{ $order->address }}</td>
                        <td>{{ $order->phone }}</td>
                        <td>{{ $order->note }}</td>
                        <td>{{ $order->total }}</td>
                        <td id="admin-order-status-{{ $order->id }}">
                            <p style="font-size: 13px; padding: 4px 10px; background-color:grey; color:white;">
                                @if ($order->status == 0)
                                    with seller
                                @endif
                                @if ($order->status == 1)
                                    with driver corporation
                                @endif
                                @if ($order->status == 2)
                                    with costemer
                                @endif
                                @if ($order->status == 3)
                                    orderfinished
                                @endif
                            </p>
                        </td>
                        <td id="admin-order-action-{{ $order->id }}">
                            @if ($order->status == 0)
                                {{-- <a style="color:white; font-size: 14px; padding: 4px 10px; background-color:darkblue; border-radius:5px;text-decoration:none;" href="/ /{{ $order->id }}">confirm-seller-order</a> --}}
                            @endif
                            @if ($order->status == 1)
                                <a style="color:white; font-size: 14px; padding: 4px 10px; background-color:darkblue; border-radius:5px;text-decoration:none;"
                                    href="/dconfirm/{{ $order->id }}">driver-confirm</a>
                            @endif
                            @if ($order->status == 2)
                                <a style="color:white; font-size: 14px; padding: 4px 10px; background-color:darkblue; border-radius:5px;text-decoration:none;"
                                    href="/cconfirm/{{ $order->id }}">costemer-confirm</a>
                            @endif
                            @if ($order->status == 3)
                                <span class="text-muted small">&mdash;</span>
                            @endif
                        </td>
                        <td id="admin-order-parts-cell-{{ $order->id }}">
                            @foreach ($orderparts as $value)
                                @if ($order->id == $value->order_id)
                                    <p id="admin-orderpart-status-{{ $value->id }}" data-orderpart-id="{{ $value->id }}" style="  font-size: 14px; padding: 5px 12px; background-color:bisque;">
                                        N:{{ $value->seller->name }}, Q:{{ $value->quantity }}, P:{{ $value->total }},
                                        <span class="admin-orderpart-status-text">
                                        S:@if ($value->status == 0)
                                            with seller
                                        @endif
                                        @if ($value->status == 1)
                                            with driver
                                        @endif
                                        @if ($value->status == 2)
                                            with costemer
                                        @endif
                                        @if ($value->status == 3)
                                            orderfinished
                                        @endif
                                        </span>
                                    </p>
                                @endif
                            @endforeach
                        </td>
                    </tr {{ $count++ }}>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="links">
        {{ $orders->links() }}
    </div>

    <style>
        th,
        td {
            padding-left: 10px;
            border-right: 1px solid #eee;
            border-left: 1px solid #eee;
        }

        tr {
            border: 2px solid #898989;
        }

        th:first-of-type,
        td:first-of-type {
            padding-left: 0;
        }
    </style>
@endsection

@push('scripts')
<script>
(function () {
    let subscribed = false;

    function initAdminOrdersRealtime() {
        if (subscribed) return;
        if (typeof window.Echo === 'undefined') {
            setTimeout(initAdminOrdersRealtime, 150);
            return;
        }

        subscribed = true;
        console.log('[RealTime Admin Orders] Echo detected, subscribing to private channel: admin.orders...');

        const channel = window.Echo.private('admin.orders');

        channel.subscribed(() => {
            console.log('[RealTime Admin Orders] Successfully subscribed and authorized to private-admin.orders!');
        }).error((err) => {
            console.error('[RealTime Admin Orders] Error subscribing:', err);
        });

        const handleNewOrder = function (e) {
            console.log('[RealTime Admin Orders] New Order:', e);
            const tbody = document.getElementById('admin-orders-table-tbody');
            if (tbody) {
                if (document.getElementById(`admin-order-row-${e.id}`)) {
                    return;
                }

                let orderPartsHtml = '';
                (e.order_parts || []).forEach(function (part) {
                    orderPartsHtml += `
                        <p id="admin-orderpart-status-${part.id}" data-orderpart-id="${part.id}" style="font-size: 14px; padding: 5px 12px; background-color:bisque;">
                            Q:${part.quantity}, P:${part.total},
                            <span class="admin-orderpart-status-text">S:with seller</span>
                        </p>
                    `;
                });

                const tr = document.createElement('tr');
                tr.id = `admin-order-row-${e.id}`;
                tr.setAttribute('data-order-id', e.id);
                tr.style.backgroundColor = '#fef3c7';
                tr.style.transition = 'background-color 0.5s ease';
                tr.innerHTML = `
                    <td><strong>#NEW (${e.id})</strong></td>
                    <td><strong>${e.name || 'New Customer'}</strong></td>
                    <td>${e.email || '-'}</td>
                    <td>${e.address || '-'}</td>
                    <td>${e.phone || '-'}</td>
                    <td>${e.note || ''}</td>
                    <td><strong>$${Number(e.total || 0).toFixed(2)}</strong></td>
                    <td id="admin-order-status-${e.id}">
                        <p style="font-size: 13px; padding: 4px 10px; background-color:grey; color:white;">with seller</p>
                    </td>
                    <td id="admin-order-action-${e.id}">
                        <span class="text-muted small">&mdash;</span>
                    </td>
                    <td id="admin-order-parts-cell-${e.id}">
                        ${orderPartsHtml || '<span class="badge bg-secondary">Pending seller confirmation</span>'}
                    </td>
                `;
                tbody.insertBefore(tr, tbody.firstChild);

                setTimeout(() => { tr.style.backgroundColor = ''; }, 4000);
            }
        };

        channel.listen('.order.created', handleNewOrder);
        channel.listen('order.created', handleNewOrder);
        channel.listen('OrderCreatedRealtimeEvent', handleNewOrder);

        const handleStatusUpdated = function (e) {
            console.log('[RealTime Admin Orders] Status update captured:', e);
            const orderId = Number(e.order_id || e.id);
            const rawStatus = String(e.status ?? '').trim().toLowerCase();
            const rawLabel = String(e.status_label ?? '').trim().toLowerCase();

            // Robust normalization for all status representations
            let st = '0';
            if (rawStatus === '1' || rawStatus === 'with delivery corp' || rawLabel.includes('delivery') || rawLabel.includes('driver')) {
                st = '1';
            } else if (rawStatus === '2' || rawStatus === 'with customer' || rawLabel.includes('customer') || rawLabel.includes('costemer')) {
                st = '2';
            } else if (rawStatus === '3' || rawStatus === 'order finished' || rawLabel.includes('finished') || rawLabel.includes('completed')) {
                st = '3';
            } else if (rawStatus === '0' || rawStatus === 'with seller' || rawLabel.includes('seller')) {
                st = '0';
            } else {
                st = rawStatus;
            }

            console.log(`[RealTime Admin Orders] Target Order #${orderId} -> Normalized status: "${st}"`);

            // 1. Locate the Row
            const row = document.getElementById(`admin-order-row-${orderId}`) || document.querySelector(`tr[data-order-id="${orderId}"]`);
            if (row) {
                row.style.transition = 'background-color 0.4s ease';
                row.style.backgroundColor = (st === '3') ? '#dcfce7' : (st === '1' ? '#fef9c3' : '#e0f2fe');
                setTimeout(() => { row.style.backgroundColor = ''; }, 3000);
            }

            // 2. Locate and Update the Status Cell
            const statusCell = document.getElementById(`admin-order-status-${orderId}`) || (row ? row.querySelector('[id^="admin-order-status-"]') : null);
            if (statusCell) {
                let label = 'with seller';
                if (st === '1') label = 'with driver corporation';
                else if (st === '2') label = 'with costemer';
                else if (st === '3') label = 'orderfinished';
                else label = e.status_label || 'with seller';

                statusCell.innerHTML = `<p style="font-size: 13px; padding: 4px 10px; background-color:grey; color:white;">${label}</p>`;
            }

            // 3. Locate and Update the Action Cell
            const actionCell = document.getElementById(`admin-order-action-${orderId}`) || (row ? row.querySelector('[id^="admin-order-action-"]') : null);
            if (actionCell) {
                if (st === '1') {
                    actionCell.innerHTML = `<a style="color:white; font-size: 14px; padding: 4px 10px; background-color:darkblue; border-radius:5px; text-decoration:none;" href="/dconfirm/${orderId}">driver-confirm</a>`;
                } else if (st === '2') {
                    actionCell.innerHTML = `<a style="color:white; font-size: 14px; padding: 4px 10px; background-color:darkblue; border-radius:5px; text-decoration:none;" href="/cconfirm/${orderId}">costemer-confirm</a>`;
                } else {
                    actionCell.innerHTML = `<span class="text-muted small">&mdash;</span>`;
                }
            }

            // 4. Update the Order Parts Column (Column 10)
            if (row) {
                const partStatusSpans = row.querySelectorAll('.admin-orderpart-status-text');
                let partLabel = 'S:with seller';
                if (st === '1') partLabel = 'S:with driver';
                else if (st === '2') partLabel = 'S:with costemer';
                else if (st === '3') partLabel = 'S:orderfinished';

                partStatusSpans.forEach(span => {
                    span.textContent = partLabel;
                });
            }
        };

        channel.listen('.order.status.updated', handleStatusUpdated);
        channel.listen('order.status.updated', handleStatusUpdated);
        channel.listen('OrderStatusUpdatedRealtimeEvent', handleStatusUpdated);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAdminOrdersRealtime);
    } else {
        initAdminOrdersRealtime();
    }
    window.addEventListener('echo:ready', initAdminOrdersRealtime);
})();
</script>
@endpush
