<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdminReplyMail extends Mailable implements ShouldQueue // Added ShouldQueue for background sending
{
    use Queueable, SerializesModels;

    // Make properties public so they are accessible in the view
    public string $emailSubject;
    public string $originalMessage;
    public string $replyMessage;

    /**
     * Create a new message instance.
     *
     * @param string $subject The email subject.
     * @param string $originalMessage The original message from the user.
     * @param string $replyMessage The admin's reply.
     */
    public function __construct(string $subject, string $originalMessage, string $replyMessage)
    {
        $this->emailSubject = $subject;
        $this->originalMessage = $originalMessage;
        $this->replyMessage = $replyMessage;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            // Use the subject passed in from the controller
            subject: $this->emailSubject,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        // Point to the Markdown view we created
        return new Content(
            markdown: 'emails.admin_reply',
            // Pass the public properties to the view
            with: [
                'originalMessage' => $this->originalMessage,
                'replyMessage' => $this->replyMessage,
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}