<?php

namespace App\Mail;

use App\Models\LeaderboardReward;
use App\Services\User\LeaderboardRules;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LeaderboardRewardMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public LeaderboardReward $reward)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Selamat! Peringkat {$this->reward->rank} Leaderboard BioNusantara "
                . LeaderboardRules::label($this->reward->period),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.leaderboard-reward',
            with: ['periodLabel' => LeaderboardRules::label($this->reward->period)],
        );
    }
}
