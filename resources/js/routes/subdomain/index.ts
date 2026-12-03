import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/subdomain-not-found'
*/
export const notFound = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: notFound.url(options),
    method: 'get',
})

notFound.definition = {
    methods: ["get","head"],
    url: '/subdomain-not-found',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/subdomain-not-found'
*/
notFound.url = (options?: RouteQueryOptions) => {
    return notFound.definition.url + queryParams(options)
}

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/subdomain-not-found'
*/
notFound.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: notFound.url(options),
    method: 'get',
})

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/subdomain-not-found'
*/
notFound.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: notFound.url(options),
    method: 'head',
})

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/subdomain-not-found'
*/
const notFoundForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: notFound.url(options),
    method: 'get',
})

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/subdomain-not-found'
*/
notFoundForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: notFound.url(options),
    method: 'get',
})

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/subdomain-not-found'
*/
notFoundForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: notFound.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

notFound.form = notFoundForm

const subdomain = {
    notFound: Object.assign(notFound, notFound),
}

export default subdomain