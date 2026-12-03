import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see \App\Http\Controllers\OnboardingController::show
* @see app/Http/Controllers/OnboardingController.php:19
* @route '/onboarding'
*/
export const show = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/onboarding',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\OnboardingController::show
* @see app/Http/Controllers/OnboardingController.php:19
* @route '/onboarding'
*/
show.url = (options?: RouteQueryOptions) => {
    return show.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\OnboardingController::show
* @see app/Http/Controllers/OnboardingController.php:19
* @route '/onboarding'
*/
show.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\OnboardingController::show
* @see app/Http/Controllers/OnboardingController.php:19
* @route '/onboarding'
*/
show.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\OnboardingController::show
* @see app/Http/Controllers/OnboardingController.php:19
* @route '/onboarding'
*/
const showForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\OnboardingController::show
* @see app/Http/Controllers/OnboardingController.php:19
* @route '/onboarding'
*/
showForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\OnboardingController::show
* @see app/Http/Controllers/OnboardingController.php:19
* @route '/onboarding'
*/
showForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show.form = showForm

/**
* @see \App\Http\Controllers\OnboardingController::dismiss
* @see app/Http/Controllers/OnboardingController.php:29
* @route '/onboarding/dismiss'
*/
export const dismiss = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: dismiss.url(options),
    method: 'post',
})

dismiss.definition = {
    methods: ["post"],
    url: '/onboarding/dismiss',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\OnboardingController::dismiss
* @see app/Http/Controllers/OnboardingController.php:29
* @route '/onboarding/dismiss'
*/
dismiss.url = (options?: RouteQueryOptions) => {
    return dismiss.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\OnboardingController::dismiss
* @see app/Http/Controllers/OnboardingController.php:29
* @route '/onboarding/dismiss'
*/
dismiss.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: dismiss.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\OnboardingController::dismiss
* @see app/Http/Controllers/OnboardingController.php:29
* @route '/onboarding/dismiss'
*/
const dismissForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: dismiss.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\OnboardingController::dismiss
* @see app/Http/Controllers/OnboardingController.php:29
* @route '/onboarding/dismiss'
*/
dismissForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: dismiss.url(options),
    method: 'post',
})

dismiss.form = dismissForm

const onboarding = {
    show: Object.assign(show, show),
    dismiss: Object.assign(dismiss, dismiss),
}

export default onboarding