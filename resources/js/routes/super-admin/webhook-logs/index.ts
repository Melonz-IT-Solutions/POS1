import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\SuperAdmin\WebhookLogController::index
* @see app/Http/Controllers/SuperAdmin/WebhookLogController.php:13
* @route '/super-admin/webhook-logs'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/super-admin/webhook-logs',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\SuperAdmin\WebhookLogController::index
* @see app/Http/Controllers/SuperAdmin/WebhookLogController.php:13
* @route '/super-admin/webhook-logs'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SuperAdmin\WebhookLogController::index
* @see app/Http/Controllers/SuperAdmin/WebhookLogController.php:13
* @route '/super-admin/webhook-logs'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SuperAdmin\WebhookLogController::index
* @see app/Http/Controllers/SuperAdmin/WebhookLogController.php:13
* @route '/super-admin/webhook-logs'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\SuperAdmin\WebhookLogController::index
* @see app/Http/Controllers/SuperAdmin/WebhookLogController.php:13
* @route '/super-admin/webhook-logs'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SuperAdmin\WebhookLogController::index
* @see app/Http/Controllers/SuperAdmin/WebhookLogController.php:13
* @route '/super-admin/webhook-logs'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SuperAdmin\WebhookLogController::index
* @see app/Http/Controllers/SuperAdmin/WebhookLogController.php:13
* @route '/super-admin/webhook-logs'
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
* @see \App\Http\Controllers\SuperAdmin\WebhookLogController::show
* @see app/Http/Controllers/SuperAdmin/WebhookLogController.php:37
* @route '/super-admin/webhook-logs/{webhookLog}'
*/
export const show = (args: { webhookLog: number | { id: number } } | [webhookLog: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/super-admin/webhook-logs/{webhookLog}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\SuperAdmin\WebhookLogController::show
* @see app/Http/Controllers/SuperAdmin/WebhookLogController.php:37
* @route '/super-admin/webhook-logs/{webhookLog}'
*/
show.url = (args: { webhookLog: number | { id: number } } | [webhookLog: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { webhookLog: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { webhookLog: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            webhookLog: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        webhookLog: typeof args.webhookLog === 'object'
        ? args.webhookLog.id
        : args.webhookLog,
    }

    return show.definition.url
            .replace('{webhookLog}', parsedArgs.webhookLog.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\SuperAdmin\WebhookLogController::show
* @see app/Http/Controllers/SuperAdmin/WebhookLogController.php:37
* @route '/super-admin/webhook-logs/{webhookLog}'
*/
show.get = (args: { webhookLog: number | { id: number } } | [webhookLog: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SuperAdmin\WebhookLogController::show
* @see app/Http/Controllers/SuperAdmin/WebhookLogController.php:37
* @route '/super-admin/webhook-logs/{webhookLog}'
*/
show.head = (args: { webhookLog: number | { id: number } } | [webhookLog: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\SuperAdmin\WebhookLogController::show
* @see app/Http/Controllers/SuperAdmin/WebhookLogController.php:37
* @route '/super-admin/webhook-logs/{webhookLog}'
*/
const showForm = (args: { webhookLog: number | { id: number } } | [webhookLog: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SuperAdmin\WebhookLogController::show
* @see app/Http/Controllers/SuperAdmin/WebhookLogController.php:37
* @route '/super-admin/webhook-logs/{webhookLog}'
*/
showForm.get = (args: { webhookLog: number | { id: number } } | [webhookLog: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SuperAdmin\WebhookLogController::show
* @see app/Http/Controllers/SuperAdmin/WebhookLogController.php:37
* @route '/super-admin/webhook-logs/{webhookLog}'
*/
showForm.head = (args: { webhookLog: number | { id: number } } | [webhookLog: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show.form = showForm

const webhookLogs = {
    index: Object.assign(index, index),
    show: Object.assign(show, show),
}

export default webhookLogs