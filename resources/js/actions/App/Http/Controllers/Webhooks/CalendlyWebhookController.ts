import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Webhooks\CalendlyWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/CalendlyWebhookController.php:17
* @route '/webhooks/calendly'
*/
const CalendlyWebhookController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CalendlyWebhookController.url(options),
    method: 'post',
})

CalendlyWebhookController.definition = {
    methods: ["post"],
    url: '/webhooks/calendly',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Webhooks\CalendlyWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/CalendlyWebhookController.php:17
* @route '/webhooks/calendly'
*/
CalendlyWebhookController.url = (options?: RouteQueryOptions) => {
    return CalendlyWebhookController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Webhooks\CalendlyWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/CalendlyWebhookController.php:17
* @route '/webhooks/calendly'
*/
CalendlyWebhookController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CalendlyWebhookController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Webhooks\CalendlyWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/CalendlyWebhookController.php:17
* @route '/webhooks/calendly'
*/
const CalendlyWebhookControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CalendlyWebhookController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Webhooks\CalendlyWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/CalendlyWebhookController.php:17
* @route '/webhooks/calendly'
*/
CalendlyWebhookControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CalendlyWebhookController.url(options),
    method: 'post',
})

CalendlyWebhookController.form = CalendlyWebhookControllerForm

export default CalendlyWebhookController