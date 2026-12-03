import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\CaddyTlsController::__invoke
* @see app/Http/Controllers/CaddyTlsController.php:26
* @route '/caddy/ask-tls'
*/
const CaddyTlsController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: CaddyTlsController.url(options),
    method: 'get',
})

CaddyTlsController.definition = {
    methods: ["get","head"],
    url: '/caddy/ask-tls',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\CaddyTlsController::__invoke
* @see app/Http/Controllers/CaddyTlsController.php:26
* @route '/caddy/ask-tls'
*/
CaddyTlsController.url = (options?: RouteQueryOptions) => {
    return CaddyTlsController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\CaddyTlsController::__invoke
* @see app/Http/Controllers/CaddyTlsController.php:26
* @route '/caddy/ask-tls'
*/
CaddyTlsController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: CaddyTlsController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CaddyTlsController::__invoke
* @see app/Http/Controllers/CaddyTlsController.php:26
* @route '/caddy/ask-tls'
*/
CaddyTlsController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: CaddyTlsController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\CaddyTlsController::__invoke
* @see app/Http/Controllers/CaddyTlsController.php:26
* @route '/caddy/ask-tls'
*/
const CaddyTlsControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: CaddyTlsController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CaddyTlsController::__invoke
* @see app/Http/Controllers/CaddyTlsController.php:26
* @route '/caddy/ask-tls'
*/
CaddyTlsControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: CaddyTlsController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CaddyTlsController::__invoke
* @see app/Http/Controllers/CaddyTlsController.php:26
* @route '/caddy/ask-tls'
*/
CaddyTlsControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: CaddyTlsController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

CaddyTlsController.form = CaddyTlsControllerForm

export default CaddyTlsController