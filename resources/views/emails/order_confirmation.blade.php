<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation #{{ $order->id }}</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background-color: #f8fafc;
            color: #334155;
            margin: 0;
            padding: 24px;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            background-color: #ffffff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }
        .header {
            background-color: #f59e0b;
            color: #ffffff;
            padding: 24px;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            font-size: 24px;
            font-weight: 700;
        }
        .content {
            padding: 24px;
        }
        .order-meta {
            background-color: #f1f5f9;
            padding: 16px;
            border-radius: 6px;
            margin-bottom: 20px;
        }
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 16px;
            margin-bottom: 20px;
        }
        .table th, .table td {
            padding: 10px 12px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }
        .table th {
            background-color: #f8fafc;
            color: #64748b;
            font-size: 13px;
            text-transform: uppercase;
        }
        .total-row {
            font-weight: 700;
            font-size: 16px;
        }
        .footer {
            background-color: #f8fafc;
            padding: 16px 24px;
            text-align: center;
            font-size: 13px;
            color: #94a3b8;
            border-top: 1px solid #e2e8f0;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>BeerShop - Order Confirmation</h1>
        </div>
        <div class="content">
            <p>Dear <strong>{{ $order->name }}</strong>,</p>
            <p>Thank you for your order! We have received your order and it is currently being processed.</p>

            <div class="order-meta">
                <div><strong>Order ID:</strong> #{{ $order->id }}</div>
                <div><strong>Email:</strong> {{ $order->email }}</div>
                <div><strong>Delivery Address:</strong> {{ $order->address }}</div>
                <div><strong>Phone:</strong> {{ $order->phone }}</div>
                @if($order->note)
                    <div><strong>Note:</strong> {{ $order->note }}</div>
                @endif
                <div><strong>Date:</strong> {{ $order->created_at ? $order->created_at->format('M d, Y H:i:s') : now()->format('M d, Y H:i:s') }}</div>
            </div>

            <h3>Order Summary</h3>
            <table class="table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th style="text-align: center;">Qty</th>
                        <th style="text-align: right;">Price</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->orderParts as $part)
                        @foreach($part->orderDetails as $detail)
                            <tr>
                                <td>{{ $detail->product->name ?? 'Beer Product' }}</td>
                                <td style="text-align: center;">{{ $detail->quantity }}</td>
                                <td style="text-align: right;">${{ number_format($detail->price, 2) }}</td>
                            </tr>
                        @endforeach
                    @endforeach
                    <tr>
                        <td colspan="2" style="text-align: right;"><strong>Shipping Fee:</strong></td>
                        <td style="text-align: right;">$15.00</td>
                    </tr>
                    <tr class="total-row">
                        <td colspan="2" style="text-align: right;">Total Amount:</td>
                        <td style="text-align: right; color: #d97706;">${{ number_format($order->total, 2) }}</td>
                    </tr>
                </tbody>
            </table>

            <p style="margin-top: 24px;">You can track the live status of your order anytime in your account history at <a href="{{ config('app.url') }}/showuserorders">My Orders</a>.</p>
        </div>
        <div class="footer">
            &copy; {{ date('Y') }} BeerShop. All rights reserved.
        </div>
    </div>
</body>
</html>

