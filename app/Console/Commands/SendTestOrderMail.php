<?php

namespace App\Console\Commands;

use App\Enums\OrderType;
use App\Models\Domain;
use App\Models\Order;
use App\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * Sends the order confirmation e-mail to yourself so the design can be checked
 * in a real mail client (Gmail app, Apple Mail, Outlook).
 *
 *   php artisan mail:test-order me@example.com
 *   php artisan mail:test-order me@example.com --variant=pickup
 *   php artisan mail:test-order me@example.com --tenant=3 --order=1042
 */
class SendTestOrderMail extends Command
{
    protected $signature = 'mail:test-order
                            {email : Recipient address}
                            {--tenant= : Tenant id or domain (required when there is more than one tenant)}
                            {--order= : Order id, defaults to the most recent order}
                            {--variant=both : delivery, pickup or both}';

    protected $description = 'Send the order confirmation e-mail (delivery and/or pickup) to a test address';

    public function handle(): int
    {
        $variant = $this->option('variant');
        if (!in_array($variant, ['delivery', 'pickup', 'both'], true)) {
            $this->error('--variant must be delivery, pickup or both.');
            return self::FAILURE;
        }

        if (!$this->initialiseTenant()) {
            return self::FAILURE;
        }

        $order = $this->option('order')
            ? Order::find($this->option('order'))
            : Order::latest('id')->first();

        if (!$order) {
            $this->error('No order found in this tenant. Place an order first, or pass --order=<id>.');
            return self::FAILURE;
        }

        $email    = $this->argument('email');
        $variants = $variant === 'both' ? ['delivery', 'pickup'] : [$variant];

        $this->line("Order #{$order->order_number} (id {$order->id}) - mailer: " . config('mail.default'));

        foreach ($variants as $v) {
            $subject = trans("email.order_confirmed.subject_{$v}", ['order_no' => $order->order_number]);

            Mail::send("user.emails.order-confirmed-{$v}", ['order' => $order], function ($message) use ($email, $subject) {
                $message->to($email)->subject($subject);
                $message->from(config('mail.from.address'), config('mail.from.name'));
            });

            $this->info("Sent [{$v}] to {$email} - {$subject}");
        }

        if (config('mail.default') === 'log') {
            $this->warn('MAIL_MAILER=log - the mail was written to storage/logs/laravel.log, not delivered.');
        }

        return self::SUCCESS;
    }

    /**
     * Orders live in the tenant database, so tenancy has to be initialised first.
     */
    private function initialiseTenant(): bool
    {
        $identifier = $this->option('tenant');

        if ($identifier) {
            $tenant = Tenant::find($identifier)
                ?? optional(Domain::where('domain', $identifier)->first())->tenant;

            if (!$tenant) {
                $this->error("Tenant [{$identifier}] not found.");
                return false;
            }
        } else {
            $tenants = Tenant::all();

            if ($tenants->count() !== 1) {
                $this->error('Pass --tenant=<id|domain>. Available tenants:');
                foreach ($tenants as $t) {
                    $this->line('  ' . $t->getTenantKey() . '  ' . $t->domains->pluck('domain')->implode(', '));
                }
                return false;
            }

            $tenant = $tenants->first();
        }

        tenancy()->initialize($tenant);
        $this->line('Tenant: ' . $tenant->getTenantKey());

        return true;
    }
}
