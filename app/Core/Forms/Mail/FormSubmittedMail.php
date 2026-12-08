<?php

declare(strict_types=1);

namespace App\Core\Forms\Mail;

use App\Core\Forms\Models\FormSubmission;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Tells the form's recipients that something arrived. Headers never carry what the visitor typed
 * (docs/07): the subject holds the form's name, and Reply-To only a validated email field.
 * Attachments are not mailed; they are downloaded from the admin.
 */
final class FormSubmittedMail extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    /** A message deleted before the queue ran needs no email. */
    public bool $deleteWhenMissingModels = true;

    public function __construct(public readonly FormSubmission $submission) {}

    public function envelope(): Envelope
    {
        $replyTo = [];
        foreach ($this->submission->data as $value) {
            if ($value['type'] === 'email' && filter_var($value['value'], FILTER_VALIDATE_EMAIL) !== false) {
                $replyTo = [new Address($value['value'])];
                break;
            }
        }

        return new Envelope(
            replyTo: $replyTo,
            subject: __('New message from the form ":form"', ['form' => $this->submission->form->name]),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'forms.mail',
            with: [
                // Built from APP_URL, never from the request.
                'adminUrl' => rtrim((string) config('app.url'), '/').'/admin/forms/'.$this->submission->form_id.'/messages',
            ],
        );
    }
}
