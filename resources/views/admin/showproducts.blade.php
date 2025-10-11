@extends('admin.layouts.adminmaster')
@section('admincontent')
    <style>
        table {
            border-collapse: collapse;
            width: 100%;
        }

        th {
            background-color: #f2f2f2;
        }

        table th,
        table td {
            border: 1px solid black;
            padding: 8px;
            text-align: center;
            max-width: 130px;
            overflow: hidden;

        }
    </style>

    <table id="myTable" style="  width: 600px;">
        <thead {{ $count = ($products->currentPage() - 1) * $products->perPage() + 1 }}>
            <tr>
                <th>#</th>
                <th>img</th>
                <th>Name</th>
                <th>quantity</th>
                <th>price</th>
                <th>description</th>
                <th>cat</th>
                <th>scat</th>
                <th>sellerName</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($products as $item)
                <tr>
                    <td>#{{ $count }}</td>
                    <td><img src="{{ $item->imgpath }}" alt="imgpath"
                            style="max-width: 70px; max-height:70px;min-width: 70px; min-height:70px;"></td>
                    <td>{{ $item->name }}</td>
                    <td>{{ $item->quantity }}</td>
                    <td>{{ $item->price }}</td>
                    <td>{{ $item->description }}</td>
                    <td>{{ $item->category->name }}</td>
                    <td>{{ $item->secondcategory->name }}</td>
                    <td>{{ $item->user->name }}</td>
                    <td>
                        <a class="btn" href="/admineditproduct/{{$item->id}}">edit</a>
                        <a class="btn" href="/admindeleteproduct/{{$item->id}}">delete</a>
                    </td>
                </tr {{ $count++ }}>
            @endforeach
        </tbody>
    </table>
    <div class="links">
        {{ $products->links() }}
    </div>











    <script>
        $(document).ready(function() {
            $('#myTable').DataTable();
        });
    </script>
@endsection
