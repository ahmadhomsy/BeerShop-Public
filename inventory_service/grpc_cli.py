import sys
import json
import os
import grpc

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import inventory_pb2
import inventory_pb2_grpc

def get_channel():
    host = os.getenv("INVENTORY_GRPC_HOST", "127.0.0.1")
    port = os.getenv("INVENTORY_GRPC_PORT", "50051")
    return grpc.insecure_channel(f"{host}:{port}")

def main():
    if len(sys.argv) < 2:
        print(json.dumps({"success": False, "message": "Missing command"}))
        sys.exit(1)

    cmd = sys.argv[1]
    timeout = float(os.getenv("INVENTORY_GRPC_TIMEOUT", "2.0"))

    try:
        channel = get_channel()
        stub = inventory_pb2_grpc.InventoryServiceStub(channel)

        if cmd == "get_stock":
            if len(sys.argv) > 2:
                product_id = int(sys.argv[2])
            else:
                data = json.loads(sys.stdin.read())
                product_id = int(data.get("product_id", 0))
            req = inventory_pb2.GetStockRequest(product_id=product_id)
            res = stub.GetStock(req, timeout=timeout)
            out = {
                "product_id": res.product_id,
                "total_stock": res.total_stock,
                "reserved_stock": res.reserved_stock,
                "available_stock": res.available_stock,
            }
            print(json.dumps(out))

        elif cmd == "reserve_stock":
            raw_data = sys.argv[2] if len(sys.argv) > 2 else sys.stdin.read()
            data = json.loads(raw_data)
            items = [
                inventory_pb2.StockItem(product_id=int(it["product_id"]), quantity=int(it["quantity"]))
                for it in data.get("items", [])
            ]
            req = inventory_pb2.ReserveStockRequest(
                order_ref=str(data.get("order_ref", "")),
                items=items,
                ttl_seconds=int(data.get("ttl_seconds", 300))
            )
            res = stub.ReserveStock(req, timeout=timeout)
            out = {
                "success": bool(res.success),
                "reservation_id": str(res.reservation_id),
                "message": str(res.message),
                "failed_items": list(res.failed_product_ids),
            }
            print(json.dumps(out))

        elif cmd == "release_stock":
            raw_data = sys.argv[2] if len(sys.argv) > 2 else sys.stdin.read()
            data = json.loads(raw_data)
            req = inventory_pb2.ReleaseStockRequest(
                reservation_id=str(data.get("reservation_id", "")),
                order_ref=str(data.get("order_ref", ""))
            )
            res = stub.ReleaseStock(req, timeout=timeout)
            out = {
                "success": bool(res.success),
                "message": str(res.message),
            }
            print(json.dumps(out))

        elif cmd == "confirm_stock":
            raw_data = sys.argv[2] if len(sys.argv) > 2 else sys.stdin.read()
            data = json.loads(raw_data)
            req = inventory_pb2.ConfirmStockRequest(
                reservation_id=str(data.get("reservation_id", "")),
                order_ref=str(data.get("order_ref", ""))
            )
            res = stub.ConfirmStock(req, timeout=timeout)
            out = {
                "success": bool(res.success),
                "message": str(res.message),
            }
            print(json.dumps(out))

        else:
            print(json.dumps({"success": False, "message": f"Unknown command: {cmd}"}))
            sys.exit(1)

    except grpc.RpcError as rpc_err:
        print(json.dumps({"success": False, "error_type": "UNAVAILABLE", "message": str(rpc_err.details())}))
        sys.exit(2)
    except Exception as e:
        print(json.dumps({"success": False, "error_type": "EXCEPTION", "message": str(e)}))
        sys.exit(1)

if __name__ == "__main__":
    main()
