<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\SecondCategory;
use App\Models\Product;
use App\Models\Image;
use App\Models\User;
use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderPart;
use App\Models\OrderDetail;
use App\Modules\Orders\Contracts\OrderCatalogInterface;
use App\Modules\Orders\Services\OrderService;
use App\Modules\Products\Contracts\ProductCatalogInterface;
use App\Modules\Users\Contracts\UserProviderInterface;
use App\Services\Inventory\InventoryClient;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class MainController extends Controller
{
    protected OrderService $orderService;
    protected InventoryClient $inventoryClient;
    protected ProductCatalogInterface $productCatalog;
    protected OrderCatalogInterface $orderCatalog;
    protected UserProviderInterface $userProvider;

    public function __construct(
        OrderService $orderService,
        InventoryClient $inventoryClient,
        ProductCatalogInterface $productCatalog,
        OrderCatalogInterface $orderCatalog,
        UserProviderInterface $userProvider
    ) {
        $this->orderService = $orderService;
        $this->inventoryClient = $inventoryClient;
        $this->productCatalog = $productCatalog;
        $this->orderCatalog = $orderCatalog;
        $this->userProvider = $userProvider;
    }

    public function ShowMain() {
        $allcategories = $this->productCatalog->getAllCategories();
        $allsecondcategories = $this->productCatalog->getAllSecondCategories();
        $products = Product::all();
        if (auth()->user()) {
            $user_id = auth()->user()->id;
            $cartcount = Cart::where('user_id', $user_id)->count();
        }
        else{
            $cartcount = null;
        }

        $lastproducts = Product::orderBy('created_at', 'desc')->take(10)->get();
        //or $products = Product::latest()->take(10)->get();
        $sliderimage = Image::with('slider')->where('slider_id', 1)->get();


        return view('main',
        ['allcategories' => $allcategories, 'allsecondcategories' => $allsecondcategories,
        'products' => $products, 'lastproducts' => $lastproducts,
        'sliderimage' => $sliderimage, 'cartcount'=>$cartcount ]);
    }

    public function ShowCart() {
        $allcategories = $this->productCatalog->getAllCategories();
        $allsecondcategories = $this->productCatalog->getAllSecondCategories();
        $products = Product::all();
        if(auth()->user()){
            $user_id = auth()->user()->id;
            $usercart = Cart::where('user_id', $user_id)->get();
            $cartcount  = $usercart->sum(function($item) {
                return $item->quantity;
            });
        }

        $user_id = auth()->user()->id;
        $usercart = Cart::where('user_id', $user_id)->get();

        $mess = '';
        foreach ($usercart as $value) {
            if ($value->available === false) {
                $mess = $value->name . 'product unavailable';
            }
        }

        //total of products price in cart
        $total  = $usercart->sum(function($item){
            return $item->product->price * $item->quantity;
        });

        //relative products
        if($total >= 1){
        $fid = $usercart->random()->product->category_id;
        $productcat = Product::where('category_id', $fid)->get();
        $sid = $usercart->random()->product->second_category_id;
        $productsecondcat = Product::where('second_category_id', $sid)->get();
        }
        else {
            $productcat = Product::inRandomOrder()->take(10)->get();
            $productsecondcat = Product::inRandomOrder()->take(10)->get();
        }
        return view('/cart',
        ['allcategories' => $allcategories, 'allsecondcategories' => $allsecondcategories,
        'products' => $products, 'cartcount'=>$cartcount,
        'usercart'=>$usercart, 'total'=>$total,
        'productcat'=>$productcat, 'productsecondcat'=>$productsecondcat, 'mess'=>$mess]);
    }


    public function AddCart($productid) {
        $user_id = auth()->user()->id;
        $oldCart = Cart::with('product')->where('user_id', $user_id)->where("product_id", $productid)->first();
        $product = Product::find($productid);

        if (!$product) {
            return redirect()->back()->with('error', 'Product not found.');
        }

        try {
            $stock = $this->inventoryClient->getStock((int) $productid);
            $available = $stock['available_stock'] ?? 0;
        } catch (\Throwable $e) {
            $available = 99;
        }

        if ($oldCart) {
            if ($available > $oldCart->quantity) {
                $oldCart->quantity += 1;
                $oldCart->save();
            } else {
                return redirect('/showcart')->with('error', 'Cannot add more quantity than available in stock.');
            }
        } else {
            if ($available < 1) {
                return redirect()->back()->with('error', 'Product is currently out of stock.');
            }
            $newCart = new Cart();
            $newCart->product_id = $productid;
            $newCart->user_id = $user_id;
            $newCart->quantity = 1;
            $newCart->save();
        }

        return redirect('/showcart');
    }

    public function AddCartQ(Request $request) {
        $user_id = auth()->user()->id;
        $productid = (int) $request->productid;
        $requestedQty = (int) $request->quantity;
        $oldCart = Cart::with('product')->where('user_id', $user_id)->where("product_id", $productid)->first();
        $product = Product::find($productid);

        if (!$product) {
            return redirect()->back()->with('error', 'Product not found.');
        }

        try {
            $stock = $this->inventoryClient->getStock($productid);
            $available = $stock['available_stock'] ?? 0;
        } catch (\Throwable $e) {
            $available = 99;
        }

        $currentInCart = $oldCart ? $oldCart->quantity : 0;
        if (($requestedQty + $currentInCart) > $available) {
            return redirect('/showcart')->with('error', 'Cannot add more quantity than available in stock.');
        }

        if ($oldCart) {
            $oldCart->quantity += $requestedQty;
            $oldCart->save();
        } else {
            $newCart = new Cart();
            $newCart->product_id = $productid;
            $newCart->user_id = $user_id;
            $newCart->quantity = $requestedQty;
            $newCart->save();
        }

        return redirect('/showcart');
    }


    public function deleteOneCart($productid) {
        $user_id = auth()->user()->id;
        $oldCart = Cart::where('user_id', $user_id)->where("product_id", $productid)->first();

        if($oldCart->quantity > 1){
            $oldCart->quantity -=1;
            $oldCart->save();
        }
        else{
            $oldCart->delete();
        }

        return redirect('/showcart');
    }
    public function deleteCart($productid) {
        $user_id = auth()->user()->id;
        $oldCart = Cart::where('user_id', $user_id)->where("product_id", $productid)->delete();

        return redirect('/showcart');
    }


    public function ClearAllCart() {
        $user_id = auth()->user()->id;
        Cart::where('user_id', $user_id)->delete();

        return redirect('/showcart');
    }


    public function CheckOut() {
        $user_id = auth()->user()->id;
        $usercart = Cart::with('product')->where('user_id', $user_id)->get();

        if ($usercart->isEmpty()) {
            return redirect('/showcart')->with('error', session('locale') === 'en' ? 'Your cart is empty' : 'سلة التسوق فارغة');
        }

        // Total of products price in cart
        $total = $usercart->sum(function($item) {
            return $item->product ? ($item->product->price * $item->quantity) : 0;
        });

        // Verify live stock from Inventory Microservice via gRPC
        foreach ($usercart as $cartItem) {
            if (!$cartItem->product) {
                continue;
            }
            try {
                $stock = $this->inventoryClient->getStock((int) $cartItem->product_id);
                $available = $stock['available_stock'] ?? 0;
                if ($available < $cartItem->quantity) {
                    $prodName = session('locale') === 'en' ? $cartItem->product->name : ($cartItem->product->namear ?? $cartItem->product->name);
                    $msg = session('locale') === 'en'
                        ? "Product '{$prodName}' only has {$available} item(s) in stock."
                        : "المنتج '{$prodName}' يتوفر منه {$available} فقط في المستودع.";
                    return redirect('/showcart')->with('error', $msg);
                }
            } catch (\Throwable $e) {
                // If inventory service is unreachable, let them proceed; StoreOrder handles the graceful 503 fallback
            }
        }

        return view('checkout', ['usercart' => $usercart, 'total' => $total]);
    }

    public function StoreOrder(Request $request) {
        $request->validate([
            'name' => ['required', 'string'],
            'email' => 'required|email',
            'address' => 'required',
            'phone' => 'required',
        ]);

        $user = auth()->user();
        $user_id = $user->id;

        $cartProducts = Cart::with('product')->where('user_id', $user_id)->get();
        if ($cartProducts->isEmpty()) {
            return redirect('/showcart')->with('error', 'Your cart is empty.');
        }

        $items = $cartProducts->map(function ($item) {
            return [
                'product_id' => $item->product_id,
                'quantity'   => (int) $item->quantity,
            ];
        })->values()->all();

        $orderData = [
            'name'    => $request->name,
            'email'   => $request->email,
            'address' => $request->address,
            'phone'   => (string) $request->phone,
            'note'    => $request->note ?? '',
            'items'   => $items,
        ];

        try {
            $this->orderService->create($user, $orderData);

            // Clear all user cart upon successful order
            Cart::where('user_id', $user_id)->delete();

            return redirect('/')->with('success', 'Order created successfully!');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $msg = collect($e->errors())->flatten()->first() ?? 'Insufficient stock for one or more items.';
            return redirect('/checkout')->with('error', $msg)->withInput();
        } catch (\App\Exceptions\InventoryServiceUnavailableException $e) {
            return redirect('/checkout')->with('error', 'Inventory service temporarily unavailable. Please try again later.')->withInput();
        } catch (\Throwable $e) {
            return redirect('/checkout')->with('error', 'Failed to place order: ' . $e->getMessage())->withInput();
        }
    }


    public function ShowOrders() {
        $user_id = auth()->user()->id;
        $orderparts = $this->orderCatalog->getSellerOrderParts($user_id, 10);
        $orderpartIds = $orderparts->pluck('id');
        $orderdetails = OrderDetail::with(['product', 'orderpart'])->whereIn('orderpart_id', $orderpartIds)->get();

        return view('seller.orders', [ 'orderparts' => $orderparts, 'orderdetails' => $orderdetails ]);
    }



    public function SellerConfirm($orderpartid) {
        $orderpart = OrderPart::find($orderpartid);
        if (!$orderpart) {
            return redirect('/showorders');
        }

        $order = Order::find($orderpart->order_id);

        // Change orderpart status
        $orderpart->status = '1';
        $orderpart->save();

        // Change order status if all order parts are confirmed
        $allpartsCount = OrderPart::where('order_id', $orderpart->order_id)->count();
        $confirmedPartsCount = OrderPart::where('order_id', $orderpart->order_id)->where('status', '1')->count();
        if ($order) {
            if ($allpartsCount > 0 && $allpartsCount === $confirmedPartsCount) {
                $order->status = '1';
                $order->save();
            }
            try {
                broadcast(new \App\Modules\Orders\Events\OrderStatusUpdatedRealtimeEvent($order, (string) $order->status));
            } catch (\Throwable $e) {}
        }

        return redirect('/showorders');
    }




    public function Showdash() {
        $completedordersCount = Order::where('status', '3')->count();
        $uncompletedordersCount = Order::whereIn('status', ['0', '1', '2'])->count();
        $allordersCount = Order::count();

        $productsinusercarts = (int) Cart::sum('quantity');

        $products = Product::count();
        if ($products > 0) {
            $cartspercnum = $productsinusercarts / $products;
            $numberString = strval($cartspercnum);
            $decimalPosition = strpos($numberString, '.');
            if ($decimalPosition !== false) {
                $bcartsperc = substr($numberString, 0, $decimalPosition);
                $acartsperc = substr($numberString, $decimalPosition + 1, 5);
            } else {
                $bcartsperc = $numberString;
                $acartsperc = '0';
            }
        } else {
            $bcartsperc = '0';
            $acartsperc = '0';
        }

        $completedOrdersTotalSum = (float) Order::where('status', '3')->sum('total');
        $totalpriceordersdrive = $completedordersCount * 15;
        $totalpriceorders = max(0, $completedOrdersTotalSum - $totalpriceordersdrive);

        $sellersCount = User::where('role', 'seller')->count();
        $costemersCount = User::where('role', 'user')->count();

        $categoriesCount = Category::count();
        $productsCount = Product::count();

        $completeper = ($allordersCount > 0) ? round(($completedordersCount / $allordersCount) * 100, 2) : 0;

        $lastuserordered = Order::orderByDesc('created_at')->take(10)->get();

        // Wrap counts in lightweight Countable objects so blade expressions like $completedorders->count() work without loading thousands of records
        $completedorders = new class($completedordersCount) implements \Countable {
            private int $c;
            public function __construct(int $c) { $this->c = $c; }
            public function count(): int { return $this->c; }
        };
        $uncompletedorders = new class($uncompletedordersCount) implements \Countable {
            private int $c;
            public function __construct(int $c) { $this->c = $c; }
            public function count(): int { return $this->c; }
        };
        $sellers = new class($sellersCount) implements \Countable {
            private int $c;
            public function __construct(int $c) { $this->c = $c; }
            public function count(): int { return $this->c; }
        };
        $costemers = new class($costemersCount) implements \Countable {
            private int $c;
            public function __construct(int $c) { $this->c = $c; }
            public function count(): int { return $this->c; }
        };
        $allcategories = new class($categoriesCount) implements \Countable {
            private int $c;
            public function __construct(int $c) { $this->c = $c; }
            public function count(): int { return $this->c; }
        };
        $allproducts = new class($productsCount) implements \Countable {
            private int $c;
            public function __construct(int $c) { $this->c = $c; }
            public function count(): int { return $this->c; }
        };

        return view('admin.dashboard', [
            'completedorders'       => $completedorders,
            'completeper'           => $completeper,
            'uncompletedorders'     => $uncompletedorders,
            'productsinusercarts'   => $productsinusercarts,
            'totalpriceorders'      => $totalpriceorders,
            'totalpriceordersdrive' => $totalpriceordersdrive,
            'bcartsperc'            => $bcartsperc,
            'acartsperc'            => $acartsperc,
            'sellers'               => $sellers,
            'costemers'             => $costemers,
            'allcategories'         => $allcategories,
            'allproducts'           => $allproducts,
            'lastuserordered'       => $lastuserordered,
        ]);
    }


    public function ShowUsers($roleid) {
        $users = collect();
        if ($roleid == 2) {
            $users = User::where('role', 'seller')->get();
        }
        if ($roleid == 3) {
            $users = User::where('role', 'user')->get();
        }
        return view('admin.users', ['users'=>$users ]);
    }

    public function MainOrders() {
        $orders = Order::latest()->paginate(10);
        $orderIds = $orders->pluck('id');
        $orderparts = OrderPart::with('seller')->whereIn('order_id', $orderIds)->get();
        return view('admin.orders', ['orders' => $orders, 'orderparts' => $orderparts]);
    }

    public function SellerOrders() {
        $orderparts = OrderPart::with(['order', 'seller'])->latest()->paginate(10);
        $orderpartIds = $orderparts->pluck('id');
        $orderdetails = OrderDetail::with('product')->whereIn('orderpart_id', $orderpartIds)->get();

        return view('admin.orderparts', ['orderparts' => $orderparts, 'orderdetails' => $orderdetails]);
    }

    public function FinishedOrders() {
        $orders = Order::where('status', '3')->latest()->paginate(10);
        $orderIds = $orders->pluck('id');
        $orderparts = OrderPart::with('seller')->whereIn('order_id', $orderIds)->get();
        $orderpartIds = $orderparts->pluck('id');
        $orderdetails = OrderDetail::with('product')->whereIn('orderpart_id', $orderpartIds)->get();

        return view('admin.finishedorders', ['orders' => $orders, 'orderparts' => $orderparts, 'orderdetails' => $orderdetails]);
    }


    public function SConfirm($orderpartid) {
        $orderpart = OrderPart::find($orderpartid);
        if (!$orderpart) {
            return redirect('/sellerorders');
        }

        $order = Order::find($orderpart->order_id);

        // Change orderpart status
        $orderpart->status = '1';
        $orderpart->save();

        // Change order status if all order parts are confirmed
        $allpartsCount = OrderPart::where('order_id', $orderpart->order_id)->count();
        $confirmedPartsCount = OrderPart::where('order_id', $orderpart->order_id)->where('status', '1')->count();
        if ($order) {
            if ($allpartsCount > 0 && $allpartsCount === $confirmedPartsCount) {
                $order->status = '1';
                $order->save();
            }
            try {
                broadcast(new \App\Modules\Orders\Events\OrderStatusUpdatedRealtimeEvent($order, (string) $order->status));
            } catch (\Throwable $e) {}
        }

        return redirect('/sellerorders');
    }

    public function DConfirm($orderid) {
        $order = Order::find($orderid);
        if ($order) {
            $order->status = '2';
            $order->save();
            OrderPart::where('order_id', $orderid)->update(['status' => '2']);
            try {
                broadcast(new \App\Modules\Orders\Events\OrderStatusUpdatedRealtimeEvent($order, '2'));
            } catch (\Throwable $e) {}
        }
        return redirect('/mainorders');
    }

    public function CConfirm($orderid) {
        $order = Order::find($orderid);
        if ($order) {
            $order->status = '3';
            $order->save();
            OrderPart::where('order_id', $orderid)->update(['status' => '3']);
            try {
                broadcast(new \App\Modules\Orders\Events\OrderStatusUpdatedRealtimeEvent($order, '3'));
            } catch (\Throwable $e) {}
        }
        return redirect('/finishedorders');
    }


    public function AdminGetCostemerCarts() {
        $products = Product::all();
        $users = User::where('role', 'user')->paginate(10);
        $userIds = $users->pluck('id');
        $carts = Cart::whereIn('user_id', $userIds)->with('product')->get();

        return view('admin.adminshowcostemercart', [
            'carts'    => $carts,
            'products' => $products,
            'users'    => $users,
        ]);
    }

    public function AdminGetSellerCarts() {
        $products = Product::all();
        $sellers = User::where('role', 'seller')->paginate(10);
        $sellerIds = $sellers->pluck('id');
        $carts = Cart::whereIn('user_id', $sellerIds)->with('product')->get();

        return view('admin.adminshowsellercart', [
            'carts'    => $carts,
            'products' => $products,
            'sellers'  => $sellers,
        ]);
    }

    public function ShowUsersOrders() {
        $allcategories = Category::all();
        $allsecondcategories = SecondCategory::all();
        $products = Product::all();
        $cartcount = 0;
        if (auth()->check()) {
            $user_id = auth()->user()->id;
            $cartcount = (int) Cart::where('user_id', $user_id)->sum('quantity');
        }

        $user_id = auth()->user()->id;
        $userorders = Order::where('user_id', $user_id)->latest()->paginate(10);
        $orderIds = $userorders->pluck('id');
        $orderps = OrderPart::with('seller')->whereIn('order_id', $orderIds)->get();
        $orderds = OrderDetail::with('product')->whereIn('orderpart_id', $orderps->pluck('id'))->get();

        return view('orders', [
            'userorders'          => $userorders,
            'allcategories'       => $allcategories,
            'allsecondcategories' => $allsecondcategories,
            'products'            => $products,
            'cartcount'           => $cartcount,
            'orderps'             => $orderps,
            'orderds'             => $orderds,
        ]);
    }

    public function ConfirmFinishedOrders($orderid) {
        $order = Order::find($orderid);
        if ($order) {
            $order->status = '3';
            $order->save();
            OrderPart::where('order_id', $orderid)->update(['status' => '3']);
            try {
                broadcast(new \App\Modules\Orders\Events\OrderStatusUpdatedRealtimeEvent($order, '3'));
            } catch (\Throwable $e) {}
        }
        return redirect('/showuserorders');
    }

}





