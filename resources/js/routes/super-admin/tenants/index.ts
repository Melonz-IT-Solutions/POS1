import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
import notes from './notes'
/**
* @see \App\Http\Controllers\SuperAdmin\TenantController::index
* @see app/Http/Controllers/SuperAdmin/TenantController.php:20
* @route '/super-admin/tenants'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/super-admin/tenants',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\SuperAdmin\TenantController::index
* @see app/Http/Controllers/SuperAdmin/TenantController.php:20
* @route '/super-admin/tenants'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SuperAdmin\TenantController::index
* @see app/Http/Controllers/SuperAdmin/TenantController.php:20
* @route '/super-admin/tenants'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SuperAdmin\TenantController::index
* @see app/Http/Controllers/SuperAdmin/TenantController.php:20
* @route '/super-admin/tenants'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\SuperAdmin\TenantController::index
* @see app/Http/Controllers/SuperAdmin/TenantController.php:20
* @route '/super-admin/tenants'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SuperAdmin\TenantController::index
* @see app/Http/Controllers/SuperAdmin/TenantController.php:20
* @route '/super-admin/tenants'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SuperAdmin\TenantController::index
* @see app/Http/Controllers/SuperAdmin/TenantController.php:20
* @route '/super-admin/tenants'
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
* @see \App\Http\Controllers\SuperAdmin\TenantController::show
* @see app/Http/Controllers/SuperAdmin/TenantController.php:48
* @route '/super-admin/tenants/{tenant}'
*/
export const show = (args: { tenant: number | { id: number } } | [tenant: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/super-admin/tenants/{tenant}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\SuperAdmin\TenantController::show
* @see app/Http/Controllers/SuperAdmin/TenantController.php:48
* @route '/super-admin/tenants/{tenant}'
*/
show.url = (args: { tenant: number | { id: number } } | [tenant: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return show.definition.url
            .replace('{tenant}', parsedArgs.tenant.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\SuperAdmin\TenantController::show
* @see app/Http/Controllers/SuperAdmin/TenantController.php:48
* @route '/super-admin/tenants/{tenant}'
*/
show.get = (args: { tenant: number | { id: number } } | [tenant: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SuperAdmin\TenantController::show
* @see app/Http/Controllers/SuperAdmin/TenantController.php:48
* @route '/super-admin/tenants/{tenant}'
*/
show.head = (args: { tenant: number | { id: number } } | [tenant: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\SuperAdmin\TenantController::show
* @see app/Http/Controllers/SuperAdmin/TenantController.php:48
* @route '/super-admin/tenants/{tenant}'
*/
const showForm = (args: { tenant: number | { id: number } } | [tenant: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SuperAdmin\TenantController::show
* @see app/Http/Controllers/SuperAdmin/TenantController.php:48
* @route '/super-admin/tenants/{tenant}'
*/
showForm.get = (args: { tenant: number | { id: number } } | [tenant: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SuperAdmin\TenantController::show
* @see app/Http/Controllers/SuperAdmin/TenantController.php:48
* @route '/super-admin/tenants/{tenant}'
*/
showForm.head = (args: { tenant: number | { id: number } } | [tenant: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show.form = showForm

/**
* @see \App\Http\Controllers\SuperAdmin\TenantController::changePlan
* @see app/Http/Controllers/SuperAdmin/TenantController.php:89
* @route '/super-admin/tenants/{tenant}/plan'
*/
export const changePlan = (args: { tenant: number | { id: number } } | [tenant: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: changePlan.url(args, options),
    method: 'post',
})

changePlan.definition = {
    methods: ["post"],
    url: '/super-admin/tenants/{tenant}/plan',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\SuperAdmin\TenantController::changePlan
* @see app/Http/Controllers/SuperAdmin/TenantController.php:89
* @route '/super-admin/tenants/{tenant}/plan'
*/
changePlan.url = (args: { tenant: number | { id: number } } | [tenant: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return changePlan.definition.url
            .replace('{tenant}', parsedArgs.tenant.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\SuperAdmin\TenantController::changePlan
* @see app/Http/Controllers/SuperAdmin/TenantController.php:89
* @route '/super-admin/tenants/{tenant}/plan'
*/
changePlan.post = (args: { tenant: number | { id: number } } | [tenant: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: changePlan.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SuperAdmin\TenantController::changePlan
* @see app/Http/Controllers/SuperAdmin/TenantController.php:89
* @route '/super-admin/tenants/{tenant}/plan'
*/
const changePlanForm = (args: { tenant: number | { id: number } } | [tenant: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: changePlan.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SuperAdmin\TenantController::changePlan
* @see app/Http/Controllers/SuperAdmin/TenantController.php:89
* @route '/super-admin/tenants/{tenant}/plan'
*/
changePlanForm.post = (args: { tenant: number | { id: number } } | [tenant: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: changePlan.url(args, options),
    method: 'post',
})

changePlan.form = changePlanForm

/**
* @see \App\Http\Controllers\SuperAdmin\TenantController::toggleStatus
* @see app/Http/Controllers/SuperAdmin/TenantController.php:117
* @route '/super-admin/tenants/{tenant}/toggle-status'
*/
export const toggleStatus = (args: { tenant: number | { id: number } } | [tenant: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: toggleStatus.url(args, options),
    method: 'post',
})

toggleStatus.definition = {
    methods: ["post"],
    url: '/super-admin/tenants/{tenant}/toggle-status',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\SuperAdmin\TenantController::toggleStatus
* @see app/Http/Controllers/SuperAdmin/TenantController.php:117
* @route '/super-admin/tenants/{tenant}/toggle-status'
*/
toggleStatus.url = (args: { tenant: number | { id: number } } | [tenant: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return toggleStatus.definition.url
            .replace('{tenant}', parsedArgs.tenant.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\SuperAdmin\TenantController::toggleStatus
* @see app/Http/Controllers/SuperAdmin/TenantController.php:117
* @route '/super-admin/tenants/{tenant}/toggle-status'
*/
toggleStatus.post = (args: { tenant: number | { id: number } } | [tenant: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: toggleStatus.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SuperAdmin\TenantController::toggleStatus
* @see app/Http/Controllers/SuperAdmin/TenantController.php:117
* @route '/super-admin/tenants/{tenant}/toggle-status'
*/
const toggleStatusForm = (args: { tenant: number | { id: number } } | [tenant: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: toggleStatus.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SuperAdmin\TenantController::toggleStatus
* @see app/Http/Controllers/SuperAdmin/TenantController.php:117
* @route '/super-admin/tenants/{tenant}/toggle-status'
*/
toggleStatusForm.post = (args: { tenant: number | { id: number } } | [tenant: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: toggleStatus.url(args, options),
    method: 'post',
})

toggleStatus.form = toggleStatusForm

/**
* @see \App\Http\Controllers\SuperAdmin\TenantController::extendTrial
* @see app/Http/Controllers/SuperAdmin/TenantController.php:144
* @route '/super-admin/tenants/{tenant}/extend-trial'
*/
export const extendTrial = (args: { tenant: number | { id: number } } | [tenant: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: extendTrial.url(args, options),
    method: 'post',
})

extendTrial.definition = {
    methods: ["post"],
    url: '/super-admin/tenants/{tenant}/extend-trial',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\SuperAdmin\TenantController::extendTrial
* @see app/Http/Controllers/SuperAdmin/TenantController.php:144
* @route '/super-admin/tenants/{tenant}/extend-trial'
*/
extendTrial.url = (args: { tenant: number | { id: number } } | [tenant: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return extendTrial.definition.url
            .replace('{tenant}', parsedArgs.tenant.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\SuperAdmin\TenantController::extendTrial
* @see app/Http/Controllers/SuperAdmin/TenantController.php:144
* @route '/super-admin/tenants/{tenant}/extend-trial'
*/
extendTrial.post = (args: { tenant: number | { id: number } } | [tenant: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: extendTrial.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SuperAdmin\TenantController::extendTrial
* @see app/Http/Controllers/SuperAdmin/TenantController.php:144
* @route '/super-admin/tenants/{tenant}/extend-trial'
*/
const extendTrialForm = (args: { tenant: number | { id: number } } | [tenant: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: extendTrial.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SuperAdmin\TenantController::extendTrial
* @see app/Http/Controllers/SuperAdmin/TenantController.php:144
* @route '/super-admin/tenants/{tenant}/extend-trial'
*/
extendTrialForm.post = (args: { tenant: number | { id: number } } | [tenant: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: extendTrial.url(args, options),
    method: 'post',
})

extendTrial.form = extendTrialForm

/**
* @see \App\Http\Controllers\SuperAdmin\TenantController::compMonths
* @see app/Http/Controllers/SuperAdmin/TenantController.php:176
* @route '/super-admin/tenants/{tenant}/comp-months'
*/
export const compMonths = (args: { tenant: number | { id: number } } | [tenant: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: compMonths.url(args, options),
    method: 'post',
})

compMonths.definition = {
    methods: ["post"],
    url: '/super-admin/tenants/{tenant}/comp-months',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\SuperAdmin\TenantController::compMonths
* @see app/Http/Controllers/SuperAdmin/TenantController.php:176
* @route '/super-admin/tenants/{tenant}/comp-months'
*/
compMonths.url = (args: { tenant: number | { id: number } } | [tenant: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return compMonths.definition.url
            .replace('{tenant}', parsedArgs.tenant.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\SuperAdmin\TenantController::compMonths
* @see app/Http/Controllers/SuperAdmin/TenantController.php:176
* @route '/super-admin/tenants/{tenant}/comp-months'
*/
compMonths.post = (args: { tenant: number | { id: number } } | [tenant: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: compMonths.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SuperAdmin\TenantController::compMonths
* @see app/Http/Controllers/SuperAdmin/TenantController.php:176
* @route '/super-admin/tenants/{tenant}/comp-months'
*/
const compMonthsForm = (args: { tenant: number | { id: number } } | [tenant: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: compMonths.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SuperAdmin\TenantController::compMonths
* @see app/Http/Controllers/SuperAdmin/TenantController.php:176
* @route '/super-admin/tenants/{tenant}/comp-months'
*/
compMonthsForm.post = (args: { tenant: number | { id: number } } | [tenant: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: compMonths.url(args, options),
    method: 'post',
})

compMonths.form = compMonthsForm

const tenants = {
    index: Object.assign(index, index),
    show: Object.assign(show, show),
    changePlan: Object.assign(changePlan, changePlan),
    toggleStatus: Object.assign(toggleStatus, toggleStatus),
    extendTrial: Object.assign(extendTrial, extendTrial),
    compMonths: Object.assign(compMonths, compMonths),
    notes: Object.assign(notes, notes),
}

export default tenants