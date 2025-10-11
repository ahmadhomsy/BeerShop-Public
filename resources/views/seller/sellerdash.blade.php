@extends('seller.layouts.sellermaster')
@section('sellercontent')
    <div class="container cardscont mt-80" {{ $currentPage = 'main-page' }}>
        <div class="card f">
            <div class="card-body">
                <div class="fs-4 fw-semibold">{{ $productssellerinuserscarts }} of {{ $sellerproductsquantity }}</div>
                <div class="para">your products in costumers carts</div>
                <div class="progress progress-thin my-2">
                    <div class="progress-bar bg-info" role="progressbar" style="width: 25%" aria-valuenow="25" aria-valuemin="0"
                        aria-valuemax="100"></div>
                </div><small class="text-medium-emphasis">"more products more money"</small>
            </div>
        </div>
        <div class="card s">
            <div class="card-body">
                <div class="fs-4 fw-semibold">${{$ernings}}</div>
                <div class="para">total earnings</div>
                <div class="progress progress-thin my-2">
                    <div class="progress-bar bg-warning" role="progressbar" style="width: 25%" aria-valuenow="25"
                        aria-valuemin="0" aria-valuemax="100"></div>
                </div><small class="text-medium-emphasis">This net profit is subtracted from the company's
                    receivables</small>
            </div>
        </div>
        <div class="chart">
            <canvas class="myChart" id="myChart"></canvas>
        </div>
    </div>

    <div class="tablesection sellerdash">
        <div class="container">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th scope="col">#</th>
                        <th scope="col">product img</th>
                        <th scope="col">product name</th>
                        <th scope="col">price</th>
                        <th scope="col">quantity</th>
                        <th scope="col">the add time</th>
                        <th scope="col">actions</th>
                    </tr>
                </thead>
                <tbody {{$count = ($sellerpaginateproducts->currentPage() - 1) * $sellerpaginateproducts->perPage() + 1;}}>
                    @foreach ($sellerpaginateproducts as $item)
                        <tr>
                            <th scope="row">{{ $count }}</th>
                            <td><img src="{{ $item->imgpath }}"></td>
                            <td>{{ $item->name }}</td>
                            <td>${{ $item->price }}</td>
                            <td>{{ $item->quantity }}</td>
                            <td>{{ $item->created_at }}</td>
                            <td><a class="editbutton" href="/editproduct/{{ $item->id }}" type="button">edit</a> <a
                                    class="deletebutton" href="/deleteproduct/{{ $item->id }}"
                                    type="button">delete</a></td>
                        </tr {{ $count++ }}>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <div class="links">
        {{ $sellerpaginateproducts->links() }}
    </div>



    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <script>
        const ctx = document.getElementById('myChart');

        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: [
                    @foreach ($catid as $item)
                        @foreach ($categories as $cat)
                            @if ($cat->id == $item)
                                '{{ $cat->name }}',
                            @endif
                        @endforeach
                    @endforeach
                ],
                datasets: [{
                    label: [
                        @foreach ($catproductsnum as $item)
                            {{ $item }},
                        @endforeach
                    ],

                    data: [
                        @foreach ($catproductsnum as $item)
                            {{ $item }},
                        @endforeach
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                datasets: [{
                    //backgroundColor: '#eee',
                    // Other dataset properties...
                }]
            }
        });
    </script>
@endsection
