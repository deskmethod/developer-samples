<?php

namespace Modules\Acme\Survey;

use App\Domain\Billing\Events\CheckoutValidating;
use App\Domain\Billing\Models\Cart;
use App\Platform\Modules\Module;
use App\Platform\Storefronts\CheckoutStep;
use App\Platform\Storefronts\CheckoutStepRegistry;

/**
 * Adds a "How did you hear about us?" step to the checkout. DeskMethod
 * validates the answers with the rules below and stores them on the order
 * ($order->checkout_steps['acme-survey']), where staff see them.
 */
class SurveyModule extends Module
{
    public const SOURCES = ['search', 'friend', 'social', 'other'];

    public function boot(): void
    {
        app(CheckoutStepRegistry::class)->register(new CheckoutStep(
            key: 'acme-survey',
            module: 'acme/survey',
            view: 'panels/client/SurveyStep',
            position: 50,
            rules: [
                'source' => ['required', 'in:'.implode(',', self::SOURCES)],
                'details' => ['nullable', 'string', 'max:300'],
            ],
            // Only for carts with a product: a domain renewal needs no survey.
            when: fn (Cart $cart): bool => $cart->items->contains('kind', 'product'),
            title: fn (): string => t('module:acme/survey.title'),
            data: ['sources' => self::SOURCES],
        ));

        // A rule the validation rules cannot express: "other" needs details.
        $this->on(CheckoutValidating::class, function (CheckoutValidating $hook): void {
            $answers = $hook->step('acme-survey');

            if (($answers['source'] ?? null) === 'other' && blank($answers['details'] ?? null)) {
                $hook->veto(t('module:acme/survey.details_required'), 'checkout_steps.acme-survey.details');
            }
        });
    }
}
