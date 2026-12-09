import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see \App\Http\Controllers\Billing\XenditWebhookController::__invoke
* @see app/Http/Controllers/Billing/XenditWebhookController.php:21
* @route '/webhooks/xendit'
*/
export const xendit = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: xendit.url(options),
    method: 'post',
})

xendit.definition = {
    methods: ["post"],
    url: '/webhooks/xendit',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Billing\XenditWebhookController::__invoke
* @see app/Http/Controllers/Billing/XenditWebhookController.php:21
* @route '/webhooks/xendit'
*/
xendit.url = (options?: RouteQueryOptions) => {
    return xendit.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Billing\XenditWebhookController::__invoke
* @see app/Http/Controllers/Billing/XenditWebhookController.php:21
* @route '/webhooks/xendit'
*/
xendit.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: xendit.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Billing\XenditWebhookController::__invoke
* @see app/Http/Controllers/Billing/XenditWebhookController.php:21
* @route '/webhooks/xendit'
*/
const xenditForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: xendit.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Billing\XenditWebhookController::__invoke
* @see app/Http/Controllers/Billing/XenditWebhookController.php:21
* @route '/webhooks/xendit'
*/
xenditForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: xendit.url(options),
    method: 'post',
})

xendit.form = xenditForm

/**
* @see \App\Http\Controllers\Webhooks\CalendlyWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/CalendlyWebhookController.php:17
* @route '/webhooks/calendly'
*/
export const calendly = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: calendly.url(options),
    method: 'post',
})

calendly.definition = {
    methods: ["post"],
    url: '/webhooks/calendly',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Webhooks\CalendlyWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/CalendlyWebhookController.php:17
* @route '/webhooks/calendly'
*/
calendly.url = (options?: RouteQueryOptions) => {
    return calendly.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Webhooks\CalendlyWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/CalendlyWebhookController.php:17
* @route '/webhooks/calendly'
*/
calendly.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: calendly.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Webhooks\CalendlyWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/CalendlyWebhookController.php:17
* @route '/webhooks/calendly'
*/
const calendlyForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: calendly.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Webhooks\CalendlyWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/CalendlyWebhookController.php:17
* @route '/webhooks/calendly'
*/
calendlyForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: calendly.url(options),
    method: 'post',
})

calendly.form = calendlyForm

const webhooks = {
    xendit: Object.assign(xendit, xendit),
    calendly: Object.assign(calendly, calendly),
}

export default webhooks