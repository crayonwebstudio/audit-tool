<?php

/**
 * Payments were removed on 2026-12-07: the audit tool is internal-only, so
 * there are no payment processors, plans to buy, or checkout. This helper
 * stays because many views call it; it always reports no processors, which
 * makes every payment-gated block render nothing.
 *
 * @return array
 */
function paymentProcessors()
{
    return [];
}
