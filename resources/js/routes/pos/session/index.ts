import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\POS\SessionPinController::verifyPin
* @see app/Http/Controllers/POS/SessionPinController.php:12
* @route '/pos/session/verify-pin'
*/
export const verifyPin = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: verifyPin.url(options),
    method: 'post',
})

verifyPin.definition = {
    methods: ["post"],
    url: '/pos/session/verify-pin',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\POS\SessionPinController::verifyPin
* @see app/Http/Controllers/POS/SessionPinController.php:12
* @route '/pos/session/verify-pin'
*/
verifyPin.url = (options?: RouteQueryOptions) => {
    return verifyPin.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\POS\SessionPinController::verifyPin
* @see app/Http/Controllers/POS/SessionPinController.php:12
* @route '/pos/session/verify-pin'
*/
verifyPin.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: verifyPin.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\POS\SessionPinController::verifyPin
* @see app/Http/Controllers/POS/SessionPinController.php:12
* @route '/pos/session/verify-pin'
*/
const verifyPinForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: verifyPin.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\POS\SessionPinController::verifyPin
* @see app/Http/Controllers/POS/SessionPinController.php:12
* @route '/pos/session/verify-pin'
*/
verifyPinForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: verifyPin.url(options),
    method: 'post',
})

verifyPin.form = verifyPinForm

const session = {
    verifyPin: Object.assign(verifyPin, verifyPin),
}

export default session