import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see \App\Http\Controllers\Billing\BillingController::index
* @see app/Http/Controllers/Billing/BillingController.php:24
* @route '/billing'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/billing',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Billing\BillingController::index
* @see app/Http/Controllers/Billing/BillingController.php:24
* @route '/billing'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Billing\BillingController::index
* @see app/Http/Controllers/Billing/BillingController.php:24
* @route '/billing'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Billing\BillingController::index
* @see app/Http/Controllers/Billing/BillingController.php:24
* @route '/billing'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Billing\BillingController::index
* @see app/Http/Controllers/Billing/BillingController.php:24
* @route '/billing'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Billing\BillingController::index
* @see app/Http/Controllers/Billing/BillingController.php:24
* @route '/billing'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Billing\BillingController::index
* @see app/Http/Controllers/Billing/BillingController.php:24
* @route '/billing'
*/
indexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index.form = indexForm

/**
* @see \App\Http\Controllers\Billing\BillingController::checkout
* @see app/Http/Controllers/Billing/BillingController.php:54
* @route '/billing/checkout'
*/
export const checkout = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: checkout.url(options),
    method: 'post',
})

checkout.definition = {
    methods: ["post"],
    url: '/billing/checkout',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Billing\BillingController::checkout
* @see app/Http/Controllers/Billing/BillingController.php:54
* @route '/billing/checkout'
*/
checkout.url = (options?: RouteQueryOptions) => {
    return checkout.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Billing\BillingController::checkout
* @see app/Http/Controllers/Billing/BillingController.php:54
* @route '/billing/checkout'
*/
checkout.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: checkout.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Billing\BillingController::checkout
* @see app/Http/Controllers/Billing/BillingController.php:54
* @route '/billing/checkout'
*/
const checkoutForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: checkout.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Billing\BillingController::checkout
* @see app/Http/Controllers/Billing/BillingController.php:54
* @route '/billing/checkout'
*/
checkoutForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: checkout.url(options),
    method: 'post',
})

checkout.form = checkoutForm

/**
* @see \App\Http\Controllers\Billing\BillingController::success
* @see app/Http/Controllers/Billing/BillingController.php:82
* @route '/billing/success'
*/
export const success = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: success.url(options),
    method: 'get',
})

success.definition = {
    methods: ["get","head"],
    url: '/billing/success',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Billing\BillingController::success
* @see app/Http/Controllers/Billing/BillingController.php:82
* @route '/billing/success'
*/
success.url = (options?: RouteQueryOptions) => {
    return success.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Billing\BillingController::success
* @see app/Http/Controllers/Billing/BillingController.php:82
* @route '/billing/success'
*/
success.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: success.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Billing\BillingController::success
* @see app/Http/Controllers/Billing/BillingController.php:82
* @route '/billing/success'
*/
success.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: success.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Billing\BillingController::success
* @see app/Http/Controllers/Billing/BillingController.php:82
* @route '/billing/success'
*/
const successForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: success.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Billing\BillingController::success
* @see app/Http/Controllers/Billing/BillingController.php:82
* @route '/billing/success'
*/
successForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: success.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Billing\BillingController::success
* @see app/Http/Controllers/Billing/BillingController.php:82
* @route '/billing/success'
*/
successForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: success.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

success.form = successForm

/**
* @see \App\Http\Controllers\Billing\BillingController::cancel
* @see app/Http/Controllers/Billing/BillingController.php:89
* @route '/billing/cancel'
*/
export const cancel = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: cancel.url(options),
    method: 'get',
})

cancel.definition = {
    methods: ["get","head"],
    url: '/billing/cancel',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Billing\BillingController::cancel
* @see app/Http/Controllers/Billing/BillingController.php:89
* @route '/billing/cancel'
*/
cancel.url = (options?: RouteQueryOptions) => {
    return cancel.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Billing\BillingController::cancel
* @see app/Http/Controllers/Billing/BillingController.php:89
* @route '/billing/cancel'
*/
cancel.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: cancel.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Billing\BillingController::cancel
* @see app/Http/Controllers/Billing/BillingController.php:89
* @route '/billing/cancel'
*/
cancel.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: cancel.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Billing\BillingController::cancel
* @see app/Http/Controllers/Billing/BillingController.php:89
* @route '/billing/cancel'
*/
const cancelForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: cancel.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Billing\BillingController::cancel
* @see app/Http/Controllers/Billing/BillingController.php:89
* @route '/billing/cancel'
*/
cancelForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: cancel.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Billing\BillingController::cancel
* @see app/Http/Controllers/Billing/BillingController.php:89
* @route '/billing/cancel'
*/
cancelForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: cancel.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

cancel.form = cancelForm

/**
* @see \App\Http\Controllers\Billing\BillingController::cancelSubscription
* @see app/Http/Controllers/Billing/BillingController.php:95
* @route '/billing/cancel-subscription'
*/
export const cancelSubscription = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: cancelSubscription.url(options),
    method: 'post',
})

cancelSubscription.definition = {
    methods: ["post"],
    url: '/billing/cancel-subscription',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Billing\BillingController::cancelSubscription
* @see app/Http/Controllers/Billing/BillingController.php:95
* @route '/billing/cancel-subscription'
*/
cancelSubscription.url = (options?: RouteQueryOptions) => {
    return cancelSubscription.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Billing\BillingController::cancelSubscription
* @see app/Http/Controllers/Billing/BillingController.php:95
* @route '/billing/cancel-subscription'
*/
cancelSubscription.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: cancelSubscription.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Billing\BillingController::cancelSubscription
* @see app/Http/Controllers/Billing/BillingController.php:95
* @route '/billing/cancel-subscription'
*/
const cancelSubscriptionForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: cancelSubscription.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Billing\BillingController::cancelSubscription
* @see app/Http/Controllers/Billing/BillingController.php:95
* @route '/billing/cancel-subscription'
*/
cancelSubscriptionForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: cancelSubscription.url(options),
    method: 'post',
})

cancelSubscription.form = cancelSubscriptionForm

const billing = {
    index: Object.assign(index, index),
    checkout: Object.assign(checkout, checkout),
    success: Object.assign(success, success),
    cancel: Object.assign(cancel, cancel),
    cancelSubscription: Object.assign(cancelSubscription, cancelSubscription),
}

export default billing