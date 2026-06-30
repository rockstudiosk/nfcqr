<?php

declare(strict_types=1);

namespace App\Service\Mail;

use App\Entity\Customer;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Contracts\Translation\TranslatorInterface;

class ActivationCodeMailer
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function send(Customer $customer, string $code): void
    {
        $locale = $customer->preferredLocale() ?? 'en';

        $email = (new TemplatedEmail())
            ->to(new Address($customer->getEmail(), $customer->getName() ?? ''))
            ->bcc('info@demo.com')
            ->subject($this->translator->trans('mail.activation_code.subject', [], 'messages', $locale))
            ->htmlTemplate('emails/activation_code.html.twig')
            ->context([
                'customer' => $customer,
                'code' => $code,
                'locale' => $locale,
            ]);

        $this->mailer->send($email);
    }
}
