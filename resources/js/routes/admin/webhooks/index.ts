import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\WebhookEndpointController::index
* @see app/Http/Controllers/Admin/WebhookEndpointController.php:16
* @route '/admin/webhooks'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/admin/webhooks',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\WebhookEndpointController::index
* @see app/Http/Controllers/Admin/WebhookEndpointController.php:16
* @route '/admin/webhooks'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\WebhookEndpointController::index
* @see app/Http/Controllers/Admin/WebhookEndpointController.php:16
* @route '/admin/webhooks'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\WebhookEndpointController::index
* @see app/Http/Controllers/Admin/WebhookEndpointController.php:16
* @route '/admin/webhooks'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\WebhookEndpointController::index
* @see app/Http/Controllers/Admin/WebhookEndpointController.php:16
* @route '/admin/webhooks'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\WebhookEndpointController::index
* @see app/Http/Controllers/Admin/WebhookEndpointController.php:16
* @route '/admin/webhooks'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\WebhookEndpointController::index
* @see app/Http/Controllers/Admin/WebhookEndpointController.php:16
* @route '/admin/webhooks'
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
* @see \App\Http\Controllers\Admin\WebhookEndpointController::store
* @see app/Http/Controllers/Admin/WebhookEndpointController.php:28
* @route '/admin/webhooks'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/admin/webhooks',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\WebhookEndpointController::store
* @see app/Http/Controllers/Admin/WebhookEndpointController.php:28
* @route '/admin/webhooks'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\WebhookEndpointController::store
* @see app/Http/Controllers/Admin/WebhookEndpointController.php:28
* @route '/admin/webhooks'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\WebhookEndpointController::store
* @see app/Http/Controllers/Admin/WebhookEndpointController.php:28
* @route '/admin/webhooks'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\WebhookEndpointController::store
* @see app/Http/Controllers/Admin/WebhookEndpointController.php:28
* @route '/admin/webhooks'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\Admin\WebhookEndpointController::update
* @see app/Http/Controllers/Admin/WebhookEndpointController.php:54
* @route '/admin/webhooks/{webhookEndpoint}'
*/
export const update = (args: { webhookEndpoint: number | { id: number } } | [webhookEndpoint: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

update.definition = {
    methods: ["put"],
    url: '/admin/webhooks/{webhookEndpoint}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Admin\WebhookEndpointController::update
* @see app/Http/Controllers/Admin/WebhookEndpointController.php:54
* @route '/admin/webhooks/{webhookEndpoint}'
*/
update.url = (args: { webhookEndpoint: number | { id: number } } | [webhookEndpoint: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { webhookEndpoint: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { webhookEndpoint: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            webhookEndpoint: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        webhookEndpoint: typeof args.webhookEndpoint === 'object'
        ? args.webhookEndpoint.id
        : args.webhookEndpoint,
    }

    return update.definition.url
            .replace('{webhookEndpoint}', parsedArgs.webhookEndpoint.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\WebhookEndpointController::update
* @see app/Http/Controllers/Admin/WebhookEndpointController.php:54
* @route '/admin/webhooks/{webhookEndpoint}'
*/
update.put = (args: { webhookEndpoint: number | { id: number } } | [webhookEndpoint: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Admin\WebhookEndpointController::update
* @see app/Http/Controllers/Admin/WebhookEndpointController.php:54
* @route '/admin/webhooks/{webhookEndpoint}'
*/
const updateForm = (args: { webhookEndpoint: number | { id: number } } | [webhookEndpoint: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\WebhookEndpointController::update
* @see app/Http/Controllers/Admin/WebhookEndpointController.php:54
* @route '/admin/webhooks/{webhookEndpoint}'
*/
updateForm.put = (args: { webhookEndpoint: number | { id: number } } | [webhookEndpoint: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update.form = updateForm

/**
* @see \App\Http\Controllers\Admin\WebhookEndpointController::destroy
* @see app/Http/Controllers/Admin/WebhookEndpointController.php:71
* @route '/admin/webhooks/{webhookEndpoint}'
*/
export const destroy = (args: { webhookEndpoint: number | { id: number } } | [webhookEndpoint: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/admin/webhooks/{webhookEndpoint}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Admin\WebhookEndpointController::destroy
* @see app/Http/Controllers/Admin/WebhookEndpointController.php:71
* @route '/admin/webhooks/{webhookEndpoint}'
*/
destroy.url = (args: { webhookEndpoint: number | { id: number } } | [webhookEndpoint: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { webhookEndpoint: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { webhookEndpoint: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            webhookEndpoint: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        webhookEndpoint: typeof args.webhookEndpoint === 'object'
        ? args.webhookEndpoint.id
        : args.webhookEndpoint,
    }

    return destroy.definition.url
            .replace('{webhookEndpoint}', parsedArgs.webhookEndpoint.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\WebhookEndpointController::destroy
* @see app/Http/Controllers/Admin/WebhookEndpointController.php:71
* @route '/admin/webhooks/{webhookEndpoint}'
*/
destroy.delete = (args: { webhookEndpoint: number | { id: number } } | [webhookEndpoint: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Admin\WebhookEndpointController::destroy
* @see app/Http/Controllers/Admin/WebhookEndpointController.php:71
* @route '/admin/webhooks/{webhookEndpoint}'
*/
const destroyForm = (args: { webhookEndpoint: number | { id: number } } | [webhookEndpoint: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\WebhookEndpointController::destroy
* @see app/Http/Controllers/Admin/WebhookEndpointController.php:71
* @route '/admin/webhooks/{webhookEndpoint}'
*/
destroyForm.delete = (args: { webhookEndpoint: number | { id: number } } | [webhookEndpoint: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy.form = destroyForm

/**
* @see \App\Http\Controllers\Admin\WebhookEndpointController::rotateSecret
* @see app/Http/Controllers/Admin/WebhookEndpointController.php:80
* @route '/admin/webhooks/{webhookEndpoint}/rotate-secret'
*/
export const rotateSecret = (args: { webhookEndpoint: number | { id: number } } | [webhookEndpoint: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: rotateSecret.url(args, options),
    method: 'post',
})

rotateSecret.definition = {
    methods: ["post"],
    url: '/admin/webhooks/{webhookEndpoint}/rotate-secret',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\WebhookEndpointController::rotateSecret
* @see app/Http/Controllers/Admin/WebhookEndpointController.php:80
* @route '/admin/webhooks/{webhookEndpoint}/rotate-secret'
*/
rotateSecret.url = (args: { webhookEndpoint: number | { id: number } } | [webhookEndpoint: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { webhookEndpoint: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { webhookEndpoint: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            webhookEndpoint: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        webhookEndpoint: typeof args.webhookEndpoint === 'object'
        ? args.webhookEndpoint.id
        : args.webhookEndpoint,
    }

    return rotateSecret.definition.url
            .replace('{webhookEndpoint}', parsedArgs.webhookEndpoint.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\WebhookEndpointController::rotateSecret
* @see app/Http/Controllers/Admin/WebhookEndpointController.php:80
* @route '/admin/webhooks/{webhookEndpoint}/rotate-secret'
*/
rotateSecret.post = (args: { webhookEndpoint: number | { id: number } } | [webhookEndpoint: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: rotateSecret.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\WebhookEndpointController::rotateSecret
* @see app/Http/Controllers/Admin/WebhookEndpointController.php:80
* @route '/admin/webhooks/{webhookEndpoint}/rotate-secret'
*/
const rotateSecretForm = (args: { webhookEndpoint: number | { id: number } } | [webhookEndpoint: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: rotateSecret.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\WebhookEndpointController::rotateSecret
* @see app/Http/Controllers/Admin/WebhookEndpointController.php:80
* @route '/admin/webhooks/{webhookEndpoint}/rotate-secret'
*/
rotateSecretForm.post = (args: { webhookEndpoint: number | { id: number } } | [webhookEndpoint: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: rotateSecret.url(args, options),
    method: 'post',
})

rotateSecret.form = rotateSecretForm

const webhooks = {
    index: Object.assign(index, index),
    store: Object.assign(store, store),
    update: Object.assign(update, update),
    destroy: Object.assign(destroy, destroy),
    rotateSecret: Object.assign(rotateSecret, rotateSecret),
}

export default webhooks