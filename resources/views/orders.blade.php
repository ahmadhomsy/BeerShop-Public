@extends('layouts.master')
@section('content')
    <div class="container userorders" >
        <table style="{{session()->get('locale') === 'en' ? '' : 'direction: rtl;' }}">
            <thead {{ $count = ($userorders->currentPage() - 1) * $userorders->perPage() + 1 }}>
                <tr>
                    <th>#</th>
                    <th>{{ __('string.myorder1') }}</th>
                    <th>{{ __('string.myorder2') }}</th>
                    <th>{{ __('string.myorder3') }}</th>
                    <th>{{ __('string.myorder4') }}</th>
                    <th>{{ __('string.myorder5') }}</th>
                    <th>{{ __('string.myorder6') }}</th>
                    <th>{{ __('string.myorder7') }}</th>
                    <th>{{ __('string.myorder8') }}</th>
                </tr>
            </thead>
            <tbody>
                @if (count($userorders) === 0)
                <tr>
                    <td colspan="9" style="font-size: 14px">
                        {{ __('string.myorder9') }}
                    </td>
                </tr>
                @else
                @foreach ($userorders as $item)
                <tr>
                    <td>#{{ $count }}</td>
                    <td>{{ $item->name }}</td>
                    <td>{{ $item->email }}</td>
                    <td>{{ $item->address }}</td>
                    <td>{{ $item->phone }}</td>
                    <td>{{ $item->total }}</td>
                    <td>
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
                    <td>
                        @if ($item->status == 0)
                        <a style="color:white; font-size: 14px; padding: 4px 10px; background-color:darkblue; border-radius:5px;text-decoration:none;"
                        {{-- href="/sconfirm/{{ $item->id }}">seller-confirm</a> --}} @endif
                        @if ($item->status == 1) {{-- <a style="color:white; font-size: 14px; padding: 4px 10px; background-color:darkblue; border-radius:5px;text-decoration:none;" href="/driverconfirm/{{$item->id}}">confirm-driver-order</a> --}} @endif
                        @if ($item->status == 2) <a style="color:white; font-size: 14px; padding: 4px 10px; background-color:darkblue; border-radius:5px;text-decoration:none;" href="/costemerconfirm/{{ $item->id }}">costumer-confirm</a> @endif
                        @if ($item->status == 3) {{-- <a style="color:white; font-size: 14px; padding: 4px 10px; background-color:darkblue; border-radius:5px;text-decoration:none;" href="/costemerconfirm/{{$item->id}}">finishorder</a> --}} @endif
                    </td>
                    <td>
                        @foreach ($orderps as $it)
                        @if ($it->order_id == $item->id)
                        <p style="margin-bottom:4px; margin-top:2px; font-size: 13px; padding: 0px 5px; background-color:rgb(110 110 110 / 36%);">
                            #seller:{{ $it->seller->name }}
                        </p>
                        @foreach ($orderds as $value)
                        @if ($it->id == $value->orderpart_id)
                        <p style=" margin-bottom:2px; font-size: 11px; padding: 4px 14px; background-color: bisque;">
                            N:{{ $value->product->name }}, Q:{{ $value->quantity }},
                            P:{{ $value->price }}
                        </p>
                        @endif
                        @endforeach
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
        {{ $userorders->links() }}
    </div>

    <style>
        th,
        td {
            padding-left: 10px;
            border-right: 1px solid #eee;
            border-left: 1px solid #eee;
        }

        td {
            background-color: white;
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
