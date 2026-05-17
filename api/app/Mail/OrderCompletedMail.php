<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderCompletedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Order {$this->order->order_num} completed",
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
        $accounts = $this->order->accounts
            ->map(function ($account): string {
                return '<li>'
                    .'<strong>Email:</strong> '.e($account->email ?? 'Not provided').'<br>'
                    .'<strong>Password:</strong> '.e($account->password ?? 'Not provided').'<br>'
                    .'<strong>Link:</strong> '.e($account->link ?? 'Not provided').'<br>'
                    .'<strong>Profile:</strong> '.e($account->profile ?? 'Not provided').'<br>'
                    .'<strong>PIN:</strong> '.e($account->pin_code ?? 'Not provided')
                    .'</li>';
            })
            ->implode('');

        return '<h1>Your order is complete</h1>'
            .'<p>Order number: <strong>'.e($this->order->order_num).'</strong></p>'
            .'<h2>Delivered accounts</h2>'
            .'<ul>'.$accounts.'</ul>';
    }
}
