import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\SuperAdmin\ImpersonateController::start
* @see app/Http/Controllers/SuperAdmin/ImpersonateController.php:29
* @route '/super-admin/impersonate/{tenant}'
*/
export const start = (args: { tenant: number | { id: number } } | [tenant: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: start.url(args, options),
    method: 'post',
})

start.definition = {
    methods: ["post"],
    url: '/super-admin/impersonate/{tenant}',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\SuperAdmin\ImpersonateController::start
* @see app/Http/Controllers/SuperAdmin/ImpersonateController.php:29
* @route '/super-admin/impersonate/{tenant}'
*/
start.url = (args: { tenant: number | { id: number } } | [tenant: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return start.definition.url
            .replace('{tenant}', parsedArgs.tenant.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\SuperAdmin\ImpersonateController::start
* @see app/Http/Controllers/SuperAdmin/ImpersonateController.php:29
* @route '/super-admin/impersonate/{tenant}'
*/
start.post = (args: { tenant: number | { id: number } } | [tenant: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: start.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SuperAdmin\ImpersonateController::start
* @see app/Http/Controllers/SuperAdmin/ImpersonateController.php:29
* @route '/super-admin/impersonate/{tenant}'
*/
const startForm = (args: { tenant: number | { id: number } } | [tenant: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: start.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SuperAdmin\ImpersonateController::start
* @see app/Http/Controllers/SuperAdmin/ImpersonateController.php:29
* @route '/super-admin/impersonate/{tenant}'
*/
startForm.post = (args: { tenant: number | { id: number } } | [tenant: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: start.url(args, options),
    method: 'post',
})

start.form = startForm

const impersonate = {
    start: Object.assign(start, start),
}

export default impersonate