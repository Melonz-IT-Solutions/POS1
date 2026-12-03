import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see \App\Http\Controllers\CaddyTlsController::__invoke
* @see app/Http/Controllers/CaddyTlsController.php:26
* @route '/caddy/ask-tls'
*/
export const askTls = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: askTls.url(options),
    method: 'get',
})

askTls.definition = {
    methods: ["get","head"],
    url: '/caddy/ask-tls',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\CaddyTlsController::__invoke
* @see app/Http/Controllers/CaddyTlsController.php:26
* @route '/caddy/ask-tls'
*/
askTls.url = (options?: RouteQueryOptions) => {
    return askTls.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\CaddyTlsController::__invoke
* @see app/Http/Controllers/CaddyTlsController.php:26
* @route '/caddy/ask-tls'
*/
askTls.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: askTls.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CaddyTlsController::__invoke
* @see app/Http/Controllers/CaddyTlsController.php:26
* @route '/caddy/ask-tls'
*/
askTls.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: askTls.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\CaddyTlsController::__invoke
* @see app/Http/Controllers/CaddyTlsController.php:26
* @route '/caddy/ask-tls'
*/
const askTlsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: askTls.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CaddyTlsController::__invoke
* @see app/Http/Controllers/CaddyTlsController.php:26
* @route '/caddy/ask-tls'
*/
askTlsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: askTls.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CaddyTlsController::__invoke
* @see app/Http/Controllers/CaddyTlsController.php:26
* @route '/caddy/ask-tls'
*/
askTlsForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: askTls.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

askTls.form = askTlsForm

const caddy = {
    askTls: Object.assign(askTls, askTls),
}

export default caddy