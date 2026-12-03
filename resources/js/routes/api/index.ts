import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see routes/web.php:54
* @route '/api/v1/ping'
*/
export const ping = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ping.url(options),
    method: 'get',
})

ping.definition = {
    methods: ["get","head"],
    url: '/api/v1/ping',
} satisfies RouteDefinition<["get","head"]>

/**
* @see routes/web.php:54
* @route '/api/v1/ping'
*/
ping.url = (options?: RouteQueryOptions) => {
    return ping.definition.url + queryParams(options)
}

/**
* @see routes/web.php:54
* @route '/api/v1/ping'
*/
ping.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ping.url(options),
    method: 'get',
})

/**
* @see routes/web.php:54
* @route '/api/v1/ping'
*/
ping.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ping.url(options),
    method: 'head',
})

/**
* @see routes/web.php:54
* @route '/api/v1/ping'
*/
const pingForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ping.url(options),
    method: 'get',
})

/**
* @see routes/web.php:54
* @route '/api/v1/ping'
*/
pingForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ping.url(options),
    method: 'get',
})

/**
* @see routes/web.php:54
* @route '/api/v1/ping'
*/
pingForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ping.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ping.form = pingForm

const api = {
    ping: Object.assign(ping, ping),
}

export default api