<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderCreatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Order {$this->order->order_num} created",
        );
    }

    public function content(): Content
    {
        return new Content(
            htmlString: $this->htmlBody(),
        );
    }

    private function htmlBody(): string
    {
        $items = $this->order->orderedItems
            ->map(function ($item): string {
                $price = $item->price;
                $subscription = $price?->subscription;
                $service = $subscription?->service;
                $label = collect([$service?->name, $subscription?->name, $price?->duration])
                    ->filter()
                    ->join(' - ');

                return '<li>'.e($label ?: "Price #{$item->price_id}").' &times; '.e((string) $item->quantity).'</li>';
            })
            ->implode('');

        return '<h1>Your order was created</h1>'
            .'<p>Order number: <strong>'.e($this->order->order_num).'</strong></p>'
            .'<p>Status: '.e($this->order->status).'</p>'
            .'<h2>Items</h2>'
            .'<ul>'.$items.'</ul>';
    }
}
