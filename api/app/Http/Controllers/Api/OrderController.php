<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CompleteOrderRequest;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\UpdateOrderRequest;
use App\Http\Resources\OrderResource;
use App\Mail\OrderCompletedMail;
use App\Mail\OrderCreatedMail;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $orders = Order::query()
            ->with(['user', 'orderedItems.price.subscription.service', 'accounts'])
            ->when($request->user()?->role !== 'admin', function ($query) use ($request) {
                $query->where('user_id', $request->user()->id);
            })
            ->latest()
            ->get();

        return OrderResource::collection($orders);
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $user = $request->user();
        $basketItems = $user->baskets()->with('price')->get();

        if ($basketItems->isEmpty()) {
            throw ValidationException::withMessages([
                'basket' => 'The basket is empty.',
            ]);
        }

        /** @var Order $order */
        $order = DB::transaction(function () use ($basketItems, $user): Order {
            $order = Order::query()->create([
                'order_num' => $this->generateOrderNumber(),
                'user_id' => $user->id,
                'status' => 'pending',
            ]);

            foreach ($basketItems as $basketItem) {
                $order->orderedItems()->create([
                    'price_id' => $basketItem->price_id,
                    'quantity' => $basketItem->quantity,
                ]);
            }

            $user->baskets()->delete();

            return $order;
        });

        $order->load(['user', 'orderedItems.price.subscription.service', 'accounts']);
        Mail::to($user->email)->send(new OrderCreatedMail($order));

        return (new OrderResource($order))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Order $order): OrderResource
    {
        $this->ensureOrderOwnerOrAdmin($request, $order);

        $order->load(['user', 'orderedItems.price.subscription.service', 'accounts']);

        return new OrderResource($order);
    }

    public function update(UpdateOrderRequest $request, Order $order): OrderResource
    {
        $this->ensureAdmin($request);

        $order->update($request->validated());
        $order->load(['user', 'orderedItems.price.subscription.service', 'accounts']);

        return new OrderResource($order);
    }

    public function complete(CompleteOrderRequest $request, Order $order): OrderResource
    {
        $this->ensureAdmin($request);

        $data = $request->validated();

        DB::transaction(function () use ($data, $order): void {
            $order->accounts()->createMany($data['accounts']);

            $order->update([
                'status' => 'finished',
            ]);
        });

        $order->load(['user', 'orderedItems.price.subscription.service', 'accounts']);
        Mail::to($order->user->email)->send(new OrderCompletedMail($order));

        return new OrderResource($order);
    }

    public function destroy(Request $request, Order $order): Response
    {
        $this->ensureAdmin($request);
        $order->delete();

        return response()->noContent();
    }

    private function ensureAdmin(Request $request): void
    {
        abort_unless($request->user()?->role === 'admin', 403);
    }

    private function ensureOrderOwnerOrAdmin(Request $request, Order $order): void
    {
        abort_unless($request->user()?->role === 'admin' || $order->user_id === $request->user()?->id, 403);
    }

    private function generateOrderNumber(): string
    {
        do {
            $orderNum = 'ORD-'.now()->format('YmdHis').'-'.random_int(1000, 9999);
        } while (Order::query()->where('order_num', $orderNum)->exists());

        return $orderNum;
    }
}
