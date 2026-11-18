@extends('admin.layouts.adminmaster')
@section('admincontent')
    <div class="container">
        <table>
            <thead {{ $count = ($orderparts->currentPage() - 1) * $orderparts->perPage() + 1 }}>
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
                    <th>order details</th>
                </tr>
            </thead>
            <tbody id="admin-orderparts-table-tbody">
                @foreach ($orderparts as $item)
                    <tr id="admin-orderpart-row-{{ $item->id }}" data-order-id="{{ $item->order_id }}" data-orderpart-id="{{ $item->id }}">
                        <td>#{{ $count }}</td>
                        <td>{{ $item->order->name }}</td>
                        <td>{{ $item->order->email }}</td>
                        <td>{{ $item->order->address }}</td>
                        <td>{{ $item->order->phone }}</td>
                        <td>{{ $item->order->note }}</td>
                        <td>{{ $item->total }}</td>
                        <td id="admin-orderpart-cell-status-{{ $item->id }}">
                            <p>
                                @if ($item->status == 0)
                                    with seller
                                @endif
                                @if ($item->status == 1)
                                    with driver corporation
                                @endif
                                @if ($item->status == 2)
                                    with costemer
                                @endif
                                @if ($item->status == 3)
                                    orderfinished
                                @endif
                            </p>
                        </td>
                        <td id="admin-orderpart-cell-action-{{ $item->id }}">
                            @if ($item->status == 0)
                                <a style="color:white; font-size: 14px; padding: 4px 10px; background-color:darkblue; border-radius:5px;text-decoration:none;"
                                    href="/sconfirm/{{ $item->id }}">seller-confirm</a>
                            @endif
                        </td>
                        <td>
                            @foreach ($orderdetails as $value)
                                @if ($item->id == $value->orderpart_id)
                                    <p style="  margin-bottom: 2px; font-size: 12px; padding: 10px 20px; background-color:bisque;">
                                        product: {{ $value->product->name }}, q:{{ $value->quantity }},
                                        p:{{ $value->price }}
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
        {{ $orderparts->links() }}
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

    function initSellerPartsRealtime() {
        if (subscribed) return;
        if (typeof window.Echo === 'undefined') {
            setTimeout(initSellerPartsRealtime, 150);
            return;
        }

        subscribed = true;
        console.log('[RealTime Admin SellerParts] Echo detected, subscribing to admin.orders...');
        const channel = window.Echo.private('admin.orders');

        const handleStatusUpdated = function (e) {
            console.log('[RealTime Admin SellerParts] Status update captured:', e);
            const orderId = Number(e.order_id || e.id);
            const rawStatus = String(e.status ?? '').trim().toLowerCase();
            const rawLabel = String(e.status_label ?? '').trim().toLowerCase();

            let st = '0';
            if (rawStatus === '1' || rawStatus === 'with delivery corp' || rawLabel.includes('delivery') || rawLabel.includes('driver')) {
                st = '1';
            } else if (rawStatus === '2' || rawStatus === 'with customer' || rawLabel.includes('customer')) {
                st = '2';
            } else if (rawStatus === '3' || rawStatus === 'order finished' || rawLabel.includes('finished')) {
                st = '3';
            } else {
                st = rawStatus;
            }

            const rows = new Set();
            if (orderId) {
                document.querySelectorAll(`tr[data-order-id="${orderId}"]`).forEach(r => rows.add(r));
            }
            if (Array.isArray(e.order_part_ids)) {
                e.order_part_ids.forEach(pid => {
                    const r = document.getElementById(`admin-orderpart-row-${pid}`);
                    if (r) rows.add(r);
                });
            }

            rows.forEach(function (row) {
                const pid = row.getAttribute('data-orderpart-id') || row.id.replace('admin-orderpart-row-', '');
                const statusCell = document.getElementById(`admin-orderpart-cell-status-${pid}`) || row.querySelector('[id^="admin-orderpart-cell-status-"]');
                if (statusCell) {
                    let label = 'with seller';
                    if (st === '1') label = 'with driver corporation';
                    else if (st === '2') label = 'with costemer';
                    else if (st === '3') label = 'orderfinished';
                    statusCell.innerHTML = `<p>${label}</p>`;
                }

                const actionCell = document.getElementById(`admin-orderpart-cell-action-${pid}`) || row.querySelector('[id^="admin-orderpart-cell-action-"]');
                if (actionCell) {
                    if (st === '0') {
                        actionCell.innerHTML = `<a style="color:white; font-size: 14px; padding: 4px 10px; background-color:darkblue; border-radius:5px;text-decoration:none;" href="/sconfirm/${pid}">seller-confirm</a>`;
                    } else {
                        actionCell.innerHTML = '';
                    }
                }

                row.style.transition = 'background-color 0.4s ease';
                row.style.backgroundColor = (st === '3') ? '#dcfce7' : (st === '1' ? '#fef9c3' : '#e0f2fe');
                setTimeout(() => { row.style.backgroundColor = ''; }, 2500);
            });
        };

        channel.listen('.order.status.updated', handleStatusUpdated);
        channel.listen('order.status.updated', handleStatusUpdated);
        channel.listen('OrderStatusUpdatedRealtimeEvent', handleStatusUpdated);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initSellerPartsRealtime);
    } else {
        initSellerPartsRealtime();
    }
    window.addEventListener('echo:ready', initSellerPartsRealtime);
})();
</script>
@endpush
