import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\DomainController::index
* @see app/Http/Controllers/Admin/DomainController.php:21
* @route '/admin/domains'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/admin/domains',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\DomainController::index
* @see app/Http/Controllers/Admin/DomainController.php:21
* @route '/admin/domains'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\DomainController::index
* @see app/Http/Controllers/Admin/DomainController.php:21
* @route '/admin/domains'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\DomainController::index
* @see app/Http/Controllers/Admin/DomainController.php:21
* @route '/admin/domains'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\DomainController::index
* @see app/Http/Controllers/Admin/DomainController.php:21
* @route '/admin/domains'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\DomainController::index
* @see app/Http/Controllers/Admin/DomainController.php:21
* @route '/admin/domains'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\DomainController::index
* @see app/Http/Controllers/Admin/DomainController.php:21
* @route '/admin/domains'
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
* @see \App\Http\Controllers\Admin\DomainController::store
* @see app/Http/Controllers/Admin/DomainController.php:52
* @route '/admin/domains'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/admin/domains',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\DomainController::store
* @see app/Http/Controllers/Admin/DomainController.php:52
* @route '/admin/domains'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\DomainController::store
* @see app/Http/Controllers/Admin/DomainController.php:52
* @route '/admin/domains'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\DomainController::store
* @see app/Http/Controllers/Admin/DomainController.php:52
* @route '/admin/domains'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\DomainController::store
* @see app/Http/Controllers/Admin/DomainController.php:52
* @route '/admin/domains'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\Admin\DomainController::verify
* @see app/Http/Controllers/Admin/DomainController.php:100
* @route '/admin/domains/{domain}/verify'
*/
export const verify = (args: { domain: number | { id: number } } | [domain: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: verify.url(args, options),
    method: 'post',
})

verify.definition = {
    methods: ["post"],
    url: '/admin/domains/{domain}/verify',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\DomainController::verify
* @see app/Http/Controllers/Admin/DomainController.php:100
* @route '/admin/domains/{domain}/verify'
*/
verify.url = (args: { domain: number | { id: number } } | [domain: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { domain: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { domain: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            domain: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        domain: typeof args.domain === 'object'
        ? args.domain.id
        : args.domain,
    }

    return verify.definition.url
            .replace('{domain}', parsedArgs.domain.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\DomainController::verify
* @see app/Http/Controllers/Admin/DomainController.php:100
* @route '/admin/domains/{domain}/verify'
*/
verify.post = (args: { domain: number | { id: number } } | [domain: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: verify.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\DomainController::verify
* @see app/Http/Controllers/Admin/DomainController.php:100
* @route '/admin/domains/{domain}/verify'
*/
const verifyForm = (args: { domain: number | { id: number } } | [domain: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: verify.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\DomainController::verify
* @see app/Http/Controllers/Admin/DomainController.php:100
* @route '/admin/domains/{domain}/verify'
*/
verifyForm.post = (args: { domain: number | { id: number } } | [domain: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: verify.url(args, options),
    method: 'post',
})

verify.form = verifyForm

/**
* @see \App\Http\Controllers\Admin\DomainController::setPrimary
* @see app/Http/Controllers/Admin/DomainController.php:122
* @route '/admin/domains/{domain}/set-primary'
*/
export const setPrimary = (args: { domain: number | { id: number } } | [domain: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: setPrimary.url(args, options),
    method: 'post',
})

setPrimary.definition = {
    methods: ["post"],
    url: '/admin/domains/{domain}/set-primary',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\DomainController::setPrimary
* @see app/Http/Controllers/Admin/DomainController.php:122
* @route '/admin/domains/{domain}/set-primary'
*/
setPrimary.url = (args: { domain: number | { id: number } } | [domain: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { domain: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { domain: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            domain: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        domain: typeof args.domain === 'object'
        ? args.domain.id
        : args.domain,
    }

    return setPrimary.definition.url
            .replace('{domain}', parsedArgs.domain.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\DomainController::setPrimary
* @see app/Http/Controllers/Admin/DomainController.php:122
* @route '/admin/domains/{domain}/set-primary'
*/
setPrimary.post = (args: { domain: number | { id: number } } | [domain: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: setPrimary.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\DomainController::setPrimary
* @see app/Http/Controllers/Admin/DomainController.php:122
* @route '/admin/domains/{domain}/set-primary'
*/
const setPrimaryForm = (args: { domain: number | { id: number } } | [domain: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: setPrimary.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\DomainController::setPrimary
* @see app/Http/Controllers/Admin/DomainController.php:122
* @route '/admin/domains/{domain}/set-primary'
*/
setPrimaryForm.post = (args: { domain: number | { id: number } } | [domain: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: setPrimary.url(args, options),
    method: 'post',
})

setPrimary.form = setPrimaryForm

/**
* @see \App\Http\Controllers\Admin\DomainController::destroy
* @see app/Http/Controllers/Admin/DomainController.php:144
* @route '/admin/domains/{domain}'
*/
export const destroy = (args: { domain: number | { id: number } } | [domain: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/admin/domains/{domain}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Admin\DomainController::destroy
* @see app/Http/Controllers/Admin/DomainController.php:144
* @route '/admin/domains/{domain}'
*/
destroy.url = (args: { domain: number | { id: number } } | [domain: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { domain: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { domain: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            domain: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        domain: typeof args.domain === 'object'
        ? args.domain.id
        : args.domain,
    }

    return destroy.definition.url
            .replace('{domain}', parsedArgs.domain.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\DomainController::destroy
* @see app/Http/Controllers/Admin/DomainController.php:144
* @route '/admin/domains/{domain}'
*/
destroy.delete = (args: { domain: number | { id: number } } | [domain: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Admin\DomainController::destroy
* @see app/Http/Controllers/Admin/DomainController.php:144
* @route '/admin/domains/{domain}'
*/
const destroyForm = (args: { domain: number | { id: number } } | [domain: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\DomainController::destroy
* @see app/Http/Controllers/Admin/DomainController.php:144
* @route '/admin/domains/{domain}'
*/
destroyForm.delete = (args: { domain: number | { id: number } } | [domain: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy.form = destroyForm

const domains = {
    index: Object.assign(index, index),
    store: Object.assign(store, store),
    verify: Object.assign(verify, verify),
    setPrimary: Object.assign(setPrimary, setPrimary),
    destroy: Object.assign(destroy, destroy),
}

export default domains