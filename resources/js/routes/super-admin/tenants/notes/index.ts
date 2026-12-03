import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\SuperAdmin\TenantController::store
* @see app/Http/Controllers/SuperAdmin/TenantController.php:229
* @route '/super-admin/tenants/{tenant}/notes'
*/
export const store = (args: { tenant: number | { id: number } } | [tenant: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/super-admin/tenants/{tenant}/notes',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\SuperAdmin\TenantController::store
* @see app/Http/Controllers/SuperAdmin/TenantController.php:229
* @route '/super-admin/tenants/{tenant}/notes'
*/
store.url = (args: { tenant: number | { id: number } } | [tenant: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { tenant: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { tenant: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            tenant: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        tenant: typeof args.tenant === 'object'
        ? args.tenant.id
        : args.tenant,
    }

    return store.definition.url
            .replace('{tenant}', parsedArgs.tenant.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\SuperAdmin\TenantController::store
* @see app/Http/Controllers/SuperAdmin/TenantController.php:229
* @route '/super-admin/tenants/{tenant}/notes'
*/
store.post = (args: { tenant: number | { id: number } } | [tenant: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SuperAdmin\TenantController::store
* @see app/Http/Controllers/SuperAdmin/TenantController.php:229
* @route '/super-admin/tenants/{tenant}/notes'
*/
const storeForm = (args: { tenant: number | { id: number } } | [tenant: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SuperAdmin\TenantController::store
* @see app/Http/Controllers/SuperAdmin/TenantController.php:229
* @route '/super-admin/tenants/{tenant}/notes'
*/
storeForm.post = (args: { tenant: number | { id: number } } | [tenant: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(args, options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\SuperAdmin\TenantController::destroy
* @see app/Http/Controllers/SuperAdmin/TenantController.php:245
* @route '/super-admin/tenants/{tenant}/notes/{note}'
*/
export const destroy = (args: { tenant: number | { id: number }, note: number | { id: number } } | [tenant: number | { id: number }, note: number | { id: number } ], options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/super-admin/tenants/{tenant}/notes/{note}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\SuperAdmin\TenantController::destroy
* @see app/Http/Controllers/SuperAdmin/TenantController.php:245
* @route '/super-admin/tenants/{tenant}/notes/{note}'
*/
destroy.url = (args: { tenant: number | { id: number }, note: number | { id: number } } | [tenant: number | { id: number }, note: number | { id: number } ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            tenant: args[0],
            note: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        tenant: typeof args.tenant === 'object'
        ? args.tenant.id
        : args.tenant,
        note: typeof args.note === 'object'
        ? args.note.id
        : args.note,
    }

    return destroy.definition.url
            .replace('{tenant}', parsedArgs.tenant.toString())
            .replace('{note}', parsedArgs.note.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\SuperAdmin\TenantController::destroy
* @see app/Http/Controllers/SuperAdmin/TenantController.php:245
* @route '/super-admin/tenants/{tenant}/notes/{note}'
*/
destroy.delete = (args: { tenant: number | { id: number }, note: number | { id: number } } | [tenant: number | { id: number }, note: number | { id: number } ], options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\SuperAdmin\TenantController::destroy
* @see app/Http/Controllers/SuperAdmin/TenantController.php:245
* @route '/super-admin/tenants/{tenant}/notes/{note}'
*/
const destroyForm = (args: { tenant: number | { id: number }, note: number | { id: number } } | [tenant: number | { id: number }, note: number | { id: number } ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SuperAdmin\TenantController::destroy
* @see app/Http/Controllers/SuperAdmin/TenantController.php:245
* @route '/super-admin/tenants/{tenant}/notes/{note}'
*/
destroyForm.delete = (args: { tenant: number | { id: number }, note: number | { id: number } } | [tenant: number | { id: number }, note: number | { id: number } ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy.form = destroyForm

const notes = {
    store: Object.assign(store, store),
    destroy: Object.assign(destroy, destroy),
}

export default notes