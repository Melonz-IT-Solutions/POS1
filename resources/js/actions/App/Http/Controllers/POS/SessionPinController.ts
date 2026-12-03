import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\POS\SessionPinController::verify
* @see app/Http/Controllers/POS/SessionPinController.php:12
* @route '/pos/session/verify-pin'
*/
export const verify = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: verify.url(options),
    method: 'post',
})

verify.definition = {
    methods: ["post"],
    url: '/pos/session/verify-pin',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\POS\SessionPinController::verify
* @see app/Http/Controllers/POS/SessionPinController.php:12
* @route '/pos/session/verify-pin'
*/
verify.url = (options?: RouteQueryOptions) => {
    return verify.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\POS\SessionPinController::verify
* @see app/Http/Controllers/POS/SessionPinController.php:12
* @route '/pos/session/verify-pin'
*/
verify.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: verify.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\POS\SessionPinController::verify
* @see app/Http/Controllers/POS/SessionPinController.php:12
* @route '/pos/session/verify-pin'
*/
const verifyForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: verify.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\POS\SessionPinController::verify
* @see app/Http/Controllers/POS/SessionPinController.php:12
* @route '/pos/session/verify-pin'
*/
verifyForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: verify.url(options),
    method: 'post',
})

verify.form = verifyForm

const SessionPinController = { verify }

export default SessionPinController