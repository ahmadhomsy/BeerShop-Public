<?php

namespace App\Services\Inventory;

use App\Exceptions\InventoryServiceUnavailableException;
use Exception;
use Illuminate\Support\Facades\Log;

class InventoryClient
{
    protected string $host;
    protected int $port;
    protected float $timeoutSeconds;
    protected $client = null;

    public function __construct($client = null)
    {
        $this->host = env('INVENTORY_GRPC_HOST', '127.0.0.1');
        $this->port = (int) env('INVENTORY_GRPC_PORT', 50051);
        $this->timeoutSeconds = (float) env('INVENTORY_GRPC_TIMEOUT', 2.0);
        $this->client = $client;
    }

    /**
     * Check if native PHP gRPC extension and classes are available.
     */
    protected function hasNativeGrpc(): bool
    {
        return class_exists(\Grpc\ChannelCredentials::class) && class_exists(\Inventory\InventoryServiceClient::class);
    }

    /**
     * Get or initialize native gRPC Service Client.
     */
    protected function getClient()
    {
        if ($this->client === null) {
            $target = "{$this->host}:{$this->port}";
            $clientClass = '\Inventory\InventoryServiceClient';
            $credsClass = '\Grpc\ChannelCredentials';
            $this->client = new $clientClass($target, [
                'credentials' => $credsClass::createInsecure(),
            ]);
        }
        return $this->client;
    }

    /**
     * Resolve the Python binary path for CLI execution.
     */
    protected function getPythonBinary(): string
    {
        if ($custom = env('PYTHON_PATH')) {
            return $custom;
        }

        $candidates = [
            'C:\\Users\\abdul\\AppData\\Local\\Programs\\Python\\Python312\\python.exe',
            'C:\\Python312\\python.exe',
            'C:\\Python311\\python.exe',
            'C:\\Python310\\python.exe',
        ];

        foreach ($candidates as $candidate) {
            if (file_exists($candidate)) {
                return $candidate;
            }
        }

        return 'python';
    }

    /**
     * Fallback gRPC caller using python grpc client when PHP grpc extension is absent.
     */
    protected function runCli(string $command, array $data = []): array
    {
        $scriptPath = base_path('inventory_service/grpc_cli.py');
        $python = $this->getPythonBinary();

        $cmd = "\"{$python}\" \"{$scriptPath}\" {$command}";

        $descriptorSpec = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        putenv("INVENTORY_GRPC_HOST={$this->host}");
        putenv("INVENTORY_GRPC_PORT={$this->port}");
        putenv("INVENTORY_GRPC_TIMEOUT={$this->timeoutSeconds}");

        $process = proc_open($cmd, $descriptorSpec, $pipes, base_path(), null);

        if (!is_resource($process)) {
            Log::error("[gRPC Fallback CLI] proc_open failed to execute {$cmd}");
            throw new InventoryServiceUnavailableException('Inventory service temporarily unavailable');
        }

        if (!empty($data)) {
            fwrite($pipes[0], json_encode($data));
        }
        fclose($pipes[0]);

        $stdout = stream_get_contents($pipes[1]);
        fclose($pipes[1]);

        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[2]);

        $exitCode = proc_close($process);

        if ($exitCode === 2) {
            Log::error("[gRPC Fallback CLI] service error code 2: {$stdout} | {$stderr}");
            throw new InventoryServiceUnavailableException('Inventory service temporarily unavailable');
        }

        $result = json_decode($stdout, true);
        if (!is_array($result)) {
            Log::error("[gRPC Fallback CLI] invalid json response: {$stdout} | stderr: {$stderr}");
            throw new InventoryServiceUnavailableException('Inventory service temporarily unavailable');
        }

        return $result;
    }

    /**
     * Helper to get call options with deadline.
     */
    protected function getCallOptions(): array
    {
        return [
            'timeout' => (int) ($this->timeoutSeconds * 1000000), // timeout in microseconds
        ];
    }

    /**
     * Check gRPC call status and map DEADLINE_EXCEEDED / UNAVAILABLE to 503.
     */
    protected function handleStatus($status, string $operation): void
    {
        if (!isset($status->code) || $status->code === \Grpc\STATUS_OK) {
            return;
        }

        Log::error("[Native gRPC] {$operation} failed: target={$this->host}:{$this->port}, code={$status->code}, details={$status->details}");

        throw new InventoryServiceUnavailableException('Inventory service temporarily unavailable');
    }

    /**
     * RPC: GetStock
     */
    public function getStock(int $productId): array
    {
        if (!$this->hasNativeGrpc()) {
            return $this->runCli('get_stock', ['product_id' => $productId]);
        }

        $reqClass = '\Inventory\GetStockRequest';
        $request = new $reqClass();
        $request->setProductId($productId);

        $call = $this->getClient()->GetStock($request, [], $this->getCallOptions());
        [$response, $status] = $call->wait();

        $this->handleStatus($status, 'GetStock');

        if (!$response) {
            Log::error("[Native gRPC] GetStock empty response/timeout from {$this->host}:{$this->port}");
            throw new InventoryServiceUnavailableException('Inventory service temporarily unavailable');
        }

        return [
            'product_id'      => $response->getProductId(),
            'total_stock'     => $response->getTotalStock(),
            'reserved_stock'  => $response->getReservedStock(),
            'available_stock' => $response->getAvailableStock(),
        ];
    }

    /**
     * RPC: ReserveStock (All-or-Nothing, Idempotent by order_ref)
     */
    public function reserveStock(string $orderRef, array $items, int $ttlSeconds = 300): array
    {
        if (!$this->hasNativeGrpc()) {
            return $this->runCli('reserve_stock', [
                'order_ref'   => $orderRef,
                'items'       => $items,
                'ttl_seconds' => $ttlSeconds,
            ]);
        }

        $reqClass = '\Inventory\ReserveStockRequest';
        $itemClass = '\Inventory\StockItem';

        $request = new $reqClass();
        $request->setOrderRef($orderRef);
        $request->setTtlSeconds($ttlSeconds);

        $protoItems = [];
        foreach ($items as $item) {
            $stockItem = new $itemClass();
            $stockItem->setProductId((int) $item['product_id']);
            $stockItem->setQuantity((int) $item['quantity']);
            $protoItems[] = $stockItem;
        }
        $request->setItems($protoItems);

        $call = $this->getClient()->ReserveStock($request, [], $this->getCallOptions());
        [$response, $status] = $call->wait();

        $this->handleStatus($status, 'ReserveStock');

        if (!$response) {
            Log::error("[Native gRPC] ReserveStock empty response/timeout from {$this->host}:{$this->port}");
            throw new InventoryServiceUnavailableException('Inventory service temporarily unavailable');
        }

        $failedItems = [];
        if ($response->getFailedProductIds()) {
            foreach ($response->getFailedProductIds() as $failedId) {
                $failedItems[] = $failedId;
            }
        }

        return [
            'success'        => $response->getSuccess(),
            'reservation_id' => $response->getReservationId(),
            'message'        => $response->getMessage(),
            'failed_items'   => $failedItems,
        ];
    }

    /**
     * RPC: ReleaseStock (Compensating action)
     */
    public function releaseStock(string $reservationId, string $orderRef): array
    {
        if (!$this->hasNativeGrpc()) {
            return $this->runCli('release_stock', [
                'reservation_id' => $reservationId,
                'order_ref'      => $orderRef,
            ]);
        }

        $reqClass = '\Inventory\ReleaseStockRequest';
        $request = new $reqClass();
        $request->setReservationId($reservationId);
        $request->setOrderRef($orderRef);

        $call = $this->getClient()->ReleaseStock($request, [], $this->getCallOptions());
        [$response, $status] = $call->wait();

        if (isset($status->code) && $status->code !== \Grpc\STATUS_OK) {
            Log::warning("[gRPC ReleaseStock] failed: code {$status->code}, details: {$status->details}");
            return ['success' => false, 'message' => $status->details ?? 'Timeout releasing stock.'];
        }

        return [
            'success' => $response ? $response->getSuccess() : false,
            'message' => $response ? $response->getMessage() : 'No response from inventory service.',
        ];
    }

    /**
     * RPC: ConfirmStock (Confirms reservation after order is saved)
     */
    public function confirmStock(string $reservationId, string $orderRef): array
    {
        if (!$this->hasNativeGrpc()) {
            return $this->runCli('confirm_stock', [
                'reservation_id' => $reservationId,
                'order_ref'      => $orderRef,
            ]);
        }

        $reqClass = '\Inventory\ConfirmStockRequest';
        $request = new $reqClass();
        $request->setReservationId($reservationId);
        $request->setOrderRef($orderRef);

        $call = $this->getClient()->ConfirmStock($request, [], $this->getCallOptions());
        [$response, $status] = $call->wait();

        if (isset($status->code) && $status->code !== \Grpc\STATUS_OK) {
            Log::warning("[gRPC ConfirmStock] failed: code {$status->code}, details: {$status->details}");
            return ['success' => false, 'message' => $status->details ?? 'Timeout confirming stock.'];
        }

        return [
            'success' => $response ? $response->getSuccess() : false,
            'message' => $response ? $response->getMessage() : 'No response from inventory service.',
        ];
    }
}
