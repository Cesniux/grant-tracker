<?php

namespace App\Mail;

use App\Models\Call;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * "N days left" email for one call. Always sent through the queue.
 */
class DeadlineReminder extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * If the call is deleted before the worker gets to it, drop the email quietly.
     */
    public bool $deleteWhenMissingModels = true;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [60, 300];

    public function __construct(public Call $call, public int $daysLeft) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "{$this->daysLeft} days left: {$this->call->title}",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.deadline-reminder',
        );
    }
}
