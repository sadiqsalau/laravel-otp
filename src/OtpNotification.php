<?php

namespace SadiqSalau\LaravelOtp;

use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The default notification that sends an OTP code by mail.
 */
class OtpNotification extends Notification
{
    use Queueable;

    /**
     * Create the notification.
     *
     * @param  array<string, mixed>  $data  The OTP data: otp, notifiable, code and expires
     */
    public function __construct(protected array $data) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        /* The time left before the code expires */
        $time = $this->data['expires']->diffForHumans(['options' => CarbonInterface::ROUND]);

        return (new MailMessage)
            ->subject(__('OTP Verification Code'))
            ->line(__('Your OTP verification code is: :code', ['code' => $this->data['code']]))
            ->line(__('This code expires :time.', ['time' => $time]))
            ->line(__('Thank you for using our application!'));
    }
}
