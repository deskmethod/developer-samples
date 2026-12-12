# Checkout survey

Sample DeskMethod module `acme/survey`: a "How did you hear about us?" step in the checkout. DeskMethod validates the answers, a `CheckoutValidating` listener adds a rule of its own, and the answers are stored on the order, where staff see them.

Copy this folder to `modules/addons/acme-survey` in your installation, then run `php artisan platform:install-module acme/survey`.

See [Order forms](https://developers.deskmethod.com/hooks/order-forms#add-a-checkout-step), the [main README](../../README.md) and [developers.deskmethod.com](https://developers.deskmethod.com).
