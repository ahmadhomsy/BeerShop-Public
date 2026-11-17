@extends('admin.layouts.adminmaster')
@section('admincontent')


        </header>
        <div class="body flex-grow-1 px-3">
            <div class="container-lg">
                <div class="row">
                    <div class="col-sm-6 col-lg-3">
                        <div class="card mb-4 text-white bg-primary">
                            <div class="card-body pb-0 d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="fs-4 fw-semibold">{{$totalpriceordersdrive}}$ <span class="fs-6 fw-normal">(
                                            <svg class="icon">
                                                <use xlink:href="/dashb/vendors/@coreui/icons/svg/free.svg#cil-arrow-bottom">
                                                </use>
                                            </svg>)</span></div>
                                    <div>Ernings</div>
                                </div>
                                <div class="dropdown">
                                    <button class="btn btn-transparent text-white p-0" type="button"
                                        data-coreui-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                        <svg class="icon">
                                            <use xlink:href="/dashb/vendors/@coreui/icons/svg/free.svg#cil-options"></use>
                                        </svg>
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-end"><a class="dropdown-item"
                                            href="#">Action</a><a class="dropdown-item" href="#">Another
                                            action</a><a class="dropdown-item" href="#">Something else here</a>
                                    </div>
                                </div>
                            </div>
                            <div class="c-chart-wrapper mt-3 mx-3" style="height:70px;">
                                <canvas class="chart" id="card-chart1" height="70"></canvas>
                            </div>
                        </div>
                    </div>
                    <!-- /.col-->
                    <div class="col-sm-6 col-lg-3">
                        <div class="card mb-4 text-white bg-info">
                            <div class="card-body pb-0 d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="fs-4 fw-semibold">{{$completedorders->count()}} <span class="fs-6 fw-normal">({{$completeper}}%
                                            <svg class="icon">
                                                <use xlink:href="/dashb/vendors/@coreui/icons/svg/free.svg#cil-arrow-top">
                                                </use>
                                            </svg>)</span></div>
                                    <div>completed orders</div>
                                </div>
                                <div class="dropdown">
                                    <button class="btn btn-transparent text-white p-0" type="button"
                                        data-coreui-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                        <svg class="icon">
                                            <use xlink:href="/dashb/vendors/@coreui/icons/svg/free.svg#cil-options"></use>
                                        </svg>
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-end"><a class="dropdown-item"
                                            href="#">Action</a><a class="dropdown-item" href="#">Another
                                            action</a><a class="dropdown-item" href="#">Something else here</a>
                                    </div>
                                </div>
                            </div>
                            <div class="c-chart-wrapper mt-3 mx-3" style="height:70px;">
                                <canvas class="chart" id="card-chart2" height="70"></canvas>
                            </div>
                        </div>
                    </div>
                    <!-- /.col-->
                    <div class="col-sm-6 col-lg-3">
                        <div class="card mb-4 text-white bg-warning">
                            <div class="card-body pb-0 d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="fs-4 fw-semibold">{{$productsinusercarts}} <span class="fs-6 fw-normal">({{$bcartsperc}},{{$acartsperc}}%)
                                            <svg class="icon">
                                                <use xlink:href="/dashb/vendors/@coreui/icons/svg/free.svg#cil-arrow-top">
                                                </use>
                                            </svg></span></div>
                                    <div>Products in users carts</div>
                                </div>
                                <div class="dropdown">
                                    <button class="btn btn-transparent text-white p-0" type="button"
                                        data-coreui-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                        <svg class="icon">
                                            <use xlink:href="/dashb/vendors/@coreui/icons/svg/free.svg#cil-options"></use>
                                        </svg>
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-end"><a class="dropdown-item"
                                            href="#">Action</a><a class="dropdown-item" href="#">Another
                                            action</a><a class="dropdown-item" href="#">Something else here</a>
                                    </div>
                                </div>
                            </div>
                            <div class="c-chart-wrapper mt-3" style="height:70px;">
                                <canvas class="chart" id="card-chart3" height="70"></canvas>
                            </div>
                        </div>
                    </div>
                    <!-- /.col-->
                    <div class="col-sm-6 col-lg-3">
                        <div class="card mb-4 text-white bg-danger">
                            <div class="card-body pb-0 d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="fs-4 fw-semibold">44K <span class="fs-6 fw-normal">(-23.6%
                                            <svg class="icon">
                                                <use xlink:href="/dashb/vendors/@coreui/icons/svg/free.svg#cil-arrow-bottom">
                                                </use>
                                            </svg>)</span></div>
                                    <div>Sessions</div>
                                </div>
                                <div class="dropdown">
                                    <button class="btn btn-transparent text-white p-0" type="button"
                                        data-coreui-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                        <svg class="icon">
                                            <use xlink:href="/dashb/vendors/@coreui/icons/svg/free.svg#cil-options"></use>
                                        </svg>
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-end"><a class="dropdown-item"
                                            href="#">Action</a><a class="dropdown-item" href="#">Another
                                            action</a><a class="dropdown-item" href="#">Something else here</a>
                                    </div>
                                </div>
                            </div>
                            <div class="c-chart-wrapper mt-3 mx-3" style="height:70px;">
                                <canvas class="chart" id="card-chart4" height="70"></canvas>
                            </div>
                        </div>
                    </div>
                    <!-- /.col-->
                </div>
                <!-- /.row-->
                <div class="card mb-4">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h4 class="card-title mb-0">Traffic</h4>
                                <div class="small text-medium-emphasis">January - July 2022</div>
                            </div>
                            <div class="btn-toolbar d-none d-md-block" role="toolbar"
                                aria-label="Toolbar with buttons">
                                <div class="btn-group btn-group-toggle mx-3" data-coreui-toggle="buttons">
                                    <input class="btn-check" id="option1" type="radio" name="options"
                                        autocomplete="off">
                                    <label class="btn btn-outline-secondary"> Day</label>
                                    <input class="btn-check" id="option2" type="radio" name="options"
                                        autocomplete="off" checked="">
                                    <label class="btn btn-outline-secondary active"> Month</label>
                                    <input class="btn-check" id="option3" type="radio" name="options"
                                        autocomplete="off">
                                    <label class="btn btn-outline-secondary"> Year</label>
                                </div>
                                <button class="btn btn-primary" type="button">
                                    <svg class="icon">
                                        <use xlink:href="/dashb/vendors/@coreui/icons/svg/free.svg#cil-cloud-download"></use>
                                    </svg>
                                </button>
                            </div>
                        </div>
                        <div class="c-chart-wrapper" style="height:300px;margin-top:40px;">
                            <canvas class="chart" id="main-chart" height="300"></canvas>
                        </div>
                    </div>
                    <div class="card-footer">
                        <div class="row row-cols-1 row-cols-md-5 text-center">
                            <div class="col mb-sm-2 mb-0">
                                <div class="text-medium-emphasis">Visits</div>
                                <div class="fw-semibold">29.703 Users (40%)</div>
                                <div class="progress progress-thin mt-2">
                                    <div class="progress-bar bg-success" role="progressbar" style="width: 40%"
                                        aria-valuenow="40" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                            </div>
                            <div class="col mb-sm-2 mb-0">
                                <div class="text-medium-emphasis">Unique</div>
                                <div class="fw-semibold">24.093 Users (20%)</div>
                                <div class="progress progress-thin mt-2">
                                    <div class="progress-bar bg-info" role="progressbar" style="width: 20%"
                                        aria-valuenow="20" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                            </div>
                            <div class="col mb-sm-2 mb-0">
                                <div class="text-medium-emphasis">Pageviews</div>
                                <div class="fw-semibold">78.706 Views (60%)</div>
                                <div class="progress progress-thin mt-2">
                                    <div class="progress-bar bg-warning" role="progressbar" style="width: 60%"
                                        aria-valuenow="60" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                            </div>
                            <div class="col mb-sm-2 mb-0">
                                <div class="text-medium-emphasis">New Users</div>
                                <div class="fw-semibold">22.123 Users (80%)</div>
                                <div class="progress progress-thin mt-2">
                                    <div class="progress-bar bg-danger" role="progressbar" style="width: 80%"
                                        aria-valuenow="80" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                            </div>
                            <div class="col mb-sm-2 mb-0">
                                <div class="text-medium-emphasis">Bounce Rate</div>
                                <div class="fw-semibold">40.15%</div>
                                <div class="progress progress-thin mt-2">
                                    <div class="progress-bar" role="progressbar" style="width: 40%"
                                        aria-valuenow="40" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- /.card.mb-4-->
                <div class="row">
                    <div class="col-sm-6 col-lg-4">
                        <div class="card mb-4" style="--cui-card-cap-bg: #3b5998">
                            <div
                                class="card-header position-relative d-flex justify-content-center align-items-center">
                                <svg class="icon icon-3xl text-white my-4">
                                    <use xlink:href="/dashb/vendors/@coreui/icons/svg/brand.svg#cib-facebook-f"></use>
                                </svg>
                                <div class="chart-wrapper position-absolute top-0 start-0 w-100 h-100">
                                    <canvas id="social-box-chart-1" height="90"></canvas>
                                </div>
                            </div>
                            <div class="card-body row text-center">
                                <div class="col">
                                    <div class="fs-5 fw-semibold">{{$sellers->count()}}</div>
                                    <div class="text-uppercase text-medium-emphasis small">sellers</div>
                                </div>
                                <div class="vr"></div>
                                <div class="col">
                                    <div class="fs-5 fw-semibold">{{$costemers->count()}}</div>
                                    <div class="text-uppercase text-medium-emphasis small">costemers</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- /.col-->
                    <div class="col-sm-6 col-lg-4">
                        <div class="card mb-4" style="--cui-card-cap-bg: #00aced">
                            <div
                                class="card-header position-relative d-flex justify-content-center align-items-center">
                                <svg class="icon icon-3xl text-white my-4">
                                    <use xlink:href="/dashb/vendors/@coreui/icons/svg/brand.svg#cib-twitter"></use>
                                </svg>
                                <div class="chart-wrapper position-absolute top-0 start-0 w-100 h-100">
                                    <canvas id="social-box-chart-2" height="90"></canvas>
                                </div>
                            </div>
                            <div class="card-body row text-center">
                                <div class="col">
                                    <div class="fs-5 fw-semibold">{{$allcategories->count()}}</div>
                                    <div class="text-uppercase text-medium-emphasis small">categories</div>
                                </div>
                                <div class="vr"></div>
                                <div class="col">
                                    <div class="fs-5 fw-semibold">{{$allproducts->count()}}</div>
                                    <div class="text-uppercase text-medium-emphasis small">products</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- /.col-->
                    <div class="col-sm-6 col-lg-4">
                        <div class="card mb-4" style="--cui-card-cap-bg: #4875b4">
                            <div
                                class="card-header position-relative d-flex justify-content-center align-items-center">
                                <svg class="icon icon-3xl text-white my-4">
                                    <use xlink:href="/dashb/vendors/@coreui/icons/svg/brand.svg#cib-linkedin"></use>
                                </svg>
                                <div class="chart-wrapper position-absolute top-0 start-0 w-100 h-100">
                                    <canvas id="social-box-chart-3" height="90"></canvas>
                                </div>
                            </div>
                            <div class="card-body row text-center">
                                <div class="col">
                                    <div class="fs-5 fw-semibold" id="admin-uncompleted-count">{{$uncompletedorders->count()}}</div>
                                    <div class="text-uppercase text-medium-emphasis small">uncomplete orders</div>
                                </div>
                                <div class="vr"></div>
                                <div class="col">
                                    <div class="fs-5 fw-semibold" id="admin-completed-count">{{$completedorders->count()}}</div>
                                    <div class="text-uppercase text-medium-emphasis small">completed orders</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- /.col-->
                </div>
                <!-- /.row-->
                <div class="row">
                    <div class="col-md-12">
                        <div class="card mb-4">
                            <div class="card-header">Last Orders</div>
                            <div class="card-body">
                                <br>
                                <div class="table-responsive">
                                    <table class="table border mb-0">
                                        <thead class="table-light fw-semibold">
                                            <tr class="align-middle">
                                                <th class="text-center">
                                                    <svg class="icon">
                                                        <use
                                                            xlink:href="/dashb/vendors/@coreui/icons/svg/free.svg#cil-people">
                                                        </use>
                                                    </svg>
                                                </th>
                                                <th>User</th>
                                                <th class="text-center">Email</th>
                                                <th>His Order</th>
                                                <th class="text-center">Payment Method</th>
                                                <th>Order Time</th>
                                                <th></th>
                                            </tr>
                                        </thead>







                                        <tbody id="admin-last-orders-tbody">
                                            @foreach ($lastuserordered as $order)
                                            <tr class="align-middle" id="admin-order-row-{{ $order->id }}">
                                                <td class="text-center">
                                                    <div class="avatar avatar-md"><img class="avatar-img"src="images/avatar.jpg" alt=""></div>
                                                </td>
                                                <td>
                                                    <div>{{$order->name}}</div>
                                                    <div class="small text-medium-emphasis"> Quantity: 10 | Total: ${{$order->total}}</div>
                                                </td>
                                                <td class="text-center">
                                                    {{$order->email}}
                                                </td>
                                                <td id="admin-order-progress-cell-{{ $order->id }}">
                                                    <div class="clearfix">
                                                        <div class="float-start">
                                                            <div class="fw-semibold">
                                                                @if ($order->status == 0)
                                                                10%
                                                                @endif
                                                                @if ($order->status == 1)
                                                                35%
                                                                @endif
                                                                @if ($order->status == 2)
                                                                70%
                                                                @endif
                                                                @if ($order->status === 3)
                                                                100%
                                                                @endif
                                                            </div>
                                                        </div>
                                                        <div class="float-end"><small class="text-medium-emphasis">
                                                        @if ($order->status == 0)
                                                        with seller
                                                        @endif
                                                        @if ($order->status == 1)
                                                        in sellers confirmed
                                                        @endif
                                                        @if ($order->status == 2)
                                                            in drivers confirmed
                                                        @endif
                                                        @if ($order->status == 3)
                                                            order completed
                                                        @endif
                                                        </small></div>
                                                    </div>
                                                    <div class="progress progress-thin">
                                                        <div class="progress-bar @if($order->status == 3) bg-success @elseif($order->status == 2) bg-primary @elseif($order->status == 1) bg-info @else bg-warning @endif" role="progressbar"
                                                                @if($order->status == 0)
                                                                style='width: 10%'
                                                                @endif
                                                                @if($order->status == 1)
                                                                style='width: 35%'
                                                                @endif
                                                                @if($order->status == 2)
                                                                style='width: 70%'
                                                                @endif
                                                                @if($order->status == 3)
                                                                style='width: 100%'
                                                                @endif
                                                              aria-valuenow="50" aria-valuemin="0"
                                                            aria-valuemax="100"></div>
                                                    </div>
                                                </td>
                                                <td class="text-center">
                                                    cash
                                                </td>
                                                <td>
                                                    <div class="small text-medium-emphasis"></div>
                                                    <div class="fw-semibold">{{$order->created_at}}</div>
                                                </td>
                                            </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- /.col-->
                </div>
                <!-- /.row-->
            </div>
        </div>

@endsection

@push('scripts')
<script>
(function () {
    let subscribed = false;

    function initAdminDashboardRealtime() {
        if (subscribed) return;
        if (typeof window.Echo === 'undefined') {
            setTimeout(initAdminDashboardRealtime, 150);
            return;
        }

        subscribed = true;
        console.log('[RealTime Admin] Echo detected, subscribing to private channel: admin.orders...');

        const channel = window.Echo.private('admin.orders');

        channel.subscribed(() => {
            console.log('[RealTime Admin] Successfully subscribed and authorized to private-admin.orders!');
        }).error((err) => {
            console.error('[RealTime Admin] Error subscribing to private-admin.orders:', err);
        });

        const handleNewOrder = function (e) {
            console.log('[RealTime Admin] New Order Event Captured Live:', e);

            // 1. Increment uncompleted orders counter
            const counter = document.getElementById('admin-uncompleted-count');
            if (counter) {
                const current = parseInt(counter.textContent.trim(), 10) || 0;
                counter.textContent = current + 1;
                counter.style.transition = 'transform 0.3s ease, color 0.3s ease';
                counter.style.transform = 'scale(1.3)';
                counter.style.color = '#d97706';
                setTimeout(() => {
                    counter.style.transform = 'scale(1)';
                    counter.style.color = '';
                }, 600);
            }

            // 2. Prepend row into Last Orders table
            const tbody = document.getElementById('admin-last-orders-tbody');
            if (tbody) {
                // If the order already exists in table, skip
                if (document.getElementById(`admin-order-row-${e.id}`)) {
                    return;
                }

                const tr = document.createElement('tr');
                tr.className = 'align-middle table-warning';
                tr.id = `admin-order-row-${e.id}`;
                tr.innerHTML = `
                    <td class="text-center">
                        <div class="avatar avatar-md"><img class="avatar-img" src="/images/avatar.jpg" alt="" onerror="this.src='/images/kkkkk.png'"></div>
                    </td>
                    <td>
                        <div><strong>${e.name || 'New Customer'}</strong> <span class="badge bg-danger ms-1 animate__animated animate__pulse animate__infinite">NEW # ${e.id}</span></div>
                        <div class="small text-medium-emphasis"> Quantity: ${e.quantity || 1} | Total: $${Number(e.total || 0).toFixed(2)}</div>
                    </td>
                    <td class="text-center">${e.email || '-'}</td>
                    <td>
                        <div class="clearfix">
                            <div class="float-start"><div class="fw-semibold">0%</div></div>
                            <div class="float-end"><small class="text-medium-emphasis">${e.status_label || 'with seller'}</small></div>
                        </div>
                        <div class="progress progress-thin">
                            <div class="progress-bar bg-warning" role="progressbar" style="width: 15%" aria-valuenow="15" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                    </td>
                    <td class="text-center">cash</td>
                    <td>
                        <div class="fw-semibold">${e.created_at || 'Just now'}</div>
                    </td>
                `;

                tbody.insertBefore(tr, tbody.firstChild);

                setTimeout(() => {
                    tr.classList.remove('table-warning');
                }, 5000);
            }
        };

        channel.listen('.order.created', handleNewOrder);
        channel.listen('order.created', handleNewOrder);
        channel.listen('OrderCreatedRealtimeEvent', handleNewOrder);

        const handleStatusUpdated = function (e) {
            console.log('[RealTime Admin] Status Updated Event Captured Live:', e);

            const orderId = e.order_id || e.id;
            const st = String(e.status);

            // 1. Update row in Last Orders table if present
            const row = document.getElementById(`admin-order-row-${orderId}`);
            const cell = document.getElementById(`admin-order-progress-cell-${orderId}`);
            if (cell) {
                let perc = '10%';
                let label = 'with seller';
                let barClass = 'bg-warning';
                if (st === '1') {
                    perc = '35%';
                    label = 'in sellers confirmed';
                    barClass = 'bg-info';
                } else if (st === '2') {
                    perc = '70%';
                    label = 'in drivers confirmed';
                    barClass = 'bg-primary';
                } else if (st === '3') {
                    perc = '100%';
                    label = 'order completed';
                    barClass = 'bg-success';
                }

                cell.innerHTML = `
                    <div class="clearfix">
                        <div class="float-start"><div class="fw-semibold">${perc}</div></div>
                        <div class="float-end"><small class="text-medium-emphasis">${label}</small></div>
                    </div>
                    <div class="progress progress-thin">
                        <div class="progress-bar ${barClass}" role="progressbar" style="width: ${perc}" aria-valuenow="100" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                `;
            }

            if (row) {
                row.style.transition = 'background-color 0.5s ease';
                row.style.backgroundColor = '#fef3c7';
                setTimeout(() => { row.style.backgroundColor = ''; }, 4000);
            }

            // 2. If finished (status 3), dynamically increment completed counter and decrement uncompleted counter
            if (st === '3') {
                const compCounter = document.getElementById('admin-completed-count');
                if (compCounter) {
                    const c = parseInt(compCounter.textContent.trim(), 10) || 0;
                    compCounter.textContent = c + 1;
                    compCounter.style.transition = 'transform 0.3s ease, color 0.3s ease';
                    compCounter.style.transform = 'scale(1.3)';
                    compCounter.style.color = '#16a34a';
                    setTimeout(() => {
                        compCounter.style.transform = 'scale(1)';
                        compCounter.style.color = '';
                    }, 600);
                }

                const uncompCounter = document.getElementById('admin-uncompleted-count');
                if (uncompCounter) {
                    const u = parseInt(uncompCounter.textContent.trim(), 10) || 0;
                    if (u > 0) uncompCounter.textContent = u - 1;
                }
            }
        };

        channel.listen('.order.status.updated', handleStatusUpdated);
        channel.listen('order.status.updated', handleStatusUpdated);
        channel.listen('OrderStatusUpdatedRealtimeEvent', handleStatusUpdated);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAdminDashboardRealtime);
    } else {
        initAdminDashboardRealtime();
    }
    window.addEventListener('echo:ready', initAdminDashboardRealtime);
})();
</script>
@endpush
