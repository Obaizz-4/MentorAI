<?php

namespace App\Mail;

use App\Models\Complaint;
use App\Models\Userr;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ComplaintMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * $type: filed_confirmation | filed_against | admin_new | status_update | party_reply
     */
    public function __construct(
        public Complaint $complaint,
        public string $type,
        public Userr $recipient,
        public ?string $note = null
    ) {
    }

    public function build()
    {
        $no = $this->complaint->complaint_no;

        $subjects = [
            'filed_confirmation' => "Complaint {$no} received - MentorAI",
            'filed_against'      => "A complaint has been filed against you ({$no}) - MentorAI",
            'admin_new'          => "New complaint {$no} needs review - MentorAI",
            'status_update'      => "Complaint {$no} status: " . $this->complaint->statusMeta()['label'] . ' - MentorAI',
            'party_reply'        => "New reply on complaint {$no} - MentorAI",
        ];

        $url = $this->recipient->role === 'admin'
            ? route('admin.complaints.show', $this->complaint->id)
            : route('complaints.show', $this->complaint->id);

        return $this->subject($subjects[$this->type] ?? "Complaint {$no} - MentorAI")
            ->view('emails.complaint')
            ->with([
                'complaint' => $this->complaint,
                'type'      => $this->type,
                'recipient' => $this->recipient,
                'note'      => $this->note,
                'url'       => $url,
            ]);
    }
}