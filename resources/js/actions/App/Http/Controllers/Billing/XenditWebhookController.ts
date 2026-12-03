import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Billing\XenditWebhookController::__invoke
* @see app/Http/Controllers/Billing/XenditWebhookController.php:21
* @route '/webhooks/xendit'
*/
const XenditWebhookController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: XenditWebhookController.url(options),
    method: 'post',
})

XenditWebhookController.definition = {
    methods: ["post"],
    url: '/webhooks/xendit',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Billing\XenditWebhookController::__invoke
* @see app/Http/Controllers/Billing/XenditWebhookController.php:21
* @route '/webhooks/xendit'
*/
XenditWebhookController.url = (options?: RouteQueryOptions) => {
    return XenditWebhookController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Billing\XenditWebhookController::__invoke
* @see app/Http/Controllers/Billing/XenditWebhookController.php:21
* @route '/webhooks/xendit'
*/
XenditWebhookController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: XenditWebhookController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Billing\XenditWebhookController::__invoke
* @see app/Http/Controllers/Billing/XenditWebhookController.php:21
* @route '/webhooks/xendit'
*/
const XenditWebhookControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: XenditWebhookController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Billing\XenditWebhookController::__invoke
* @see app/Http/Controllers/Billing/XenditWebhookController.php:21
* @route '/webhooks/xendit'
*/
XenditWebhookControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: XenditWebhookController.url(options),
    method: 'post',
})

XenditWebhookController.form = XenditWebhookControllerForm

export default XenditWebhookController