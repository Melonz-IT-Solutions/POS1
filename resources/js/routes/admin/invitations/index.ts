import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\TeamInvitationController::index
* @see app/Http/Controllers/Admin/TeamInvitationController.php:18
* @route '/admin/invitations'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/admin/invitations',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\TeamInvitationController::index
* @see app/Http/Controllers/Admin/TeamInvitationController.php:18
* @route '/admin/invitations'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\TeamInvitationController::index
* @see app/Http/Controllers/Admin/TeamInvitationController.php:18
* @route '/admin/invitations'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TeamInvitationController::index
* @see app/Http/Controllers/Admin/TeamInvitationController.php:18
* @route '/admin/invitations'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\TeamInvitationController::index
* @see app/Http/Controllers/Admin/TeamInvitationController.php:18
* @route '/admin/invitations'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TeamInvitationController::index
* @see app/Http/Controllers/Admin/TeamInvitationController.php:18
* @route '/admin/invitations'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TeamInvitationController::index
* @see app/Http/Controllers/Admin/TeamInvitationController.php:18
* @route '/admin/invitations'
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
* @see \App\Http\Controllers\Admin\TeamInvitationController::store
* @see app/Http/Controllers/Admin/TeamInvitationController.php:32
* @route '/admin/invitations'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/admin/invitations',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\TeamInvitationController::store
* @see app/Http/Controllers/Admin/TeamInvitationController.php:32
* @route '/admin/invitations'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\TeamInvitationController::store
* @see app/Http/Controllers/Admin/TeamInvitationController.php:32
* @route '/admin/invitations'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\TeamInvitationController::store
* @see app/Http/Controllers/Admin/TeamInvitationController.php:32
* @route '/admin/invitations'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\TeamInvitationController::store
* @see app/Http/Controllers/Admin/TeamInvitationController.php:32
* @route '/admin/invitations'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\Admin\TeamInvitationController::resend
* @see app/Http/Controllers/Admin/TeamInvitationController.php:66
* @route '/admin/invitations/{teamInvitation}/resend'
*/
export const resend = (args: { teamInvitation: number | { id: number } } | [teamInvitation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: resend.url(args, options),
    method: 'post',
})

resend.definition = {
    methods: ["post"],
    url: '/admin/invitations/{teamInvitation}/resend',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\TeamInvitationController::resend
* @see app/Http/Controllers/Admin/TeamInvitationController.php:66
* @route '/admin/invitations/{teamInvitation}/resend'
*/
resend.url = (args: { teamInvitation: number | { id: number } } | [teamInvitation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { teamInvitation: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { teamInvitation: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            teamInvitation: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        teamInvitation: typeof args.teamInvitation === 'object'
        ? args.teamInvitation.id
        : args.teamInvitation,
    }

    return resend.definition.url
            .replace('{teamInvitation}', parsedArgs.teamInvitation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\TeamInvitationController::resend
* @see app/Http/Controllers/Admin/TeamInvitationController.php:66
* @route '/admin/invitations/{teamInvitation}/resend'
*/
resend.post = (args: { teamInvitation: number | { id: number } } | [teamInvitation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: resend.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\TeamInvitationController::resend
* @see app/Http/Controllers/Admin/TeamInvitationController.php:66
* @route '/admin/invitations/{teamInvitation}/resend'
*/
const resendForm = (args: { teamInvitation: number | { id: number } } | [teamInvitation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: resend.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\TeamInvitationController::resend
* @see app/Http/Controllers/Admin/TeamInvitationController.php:66
* @route '/admin/invitations/{teamInvitation}/resend'
*/
resendForm.post = (args: { teamInvitation: number | { id: number } } | [teamInvitation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: resend.url(args, options),
    method: 'post',
})

resend.form = resendForm

/**
* @see \App\Http\Controllers\Admin\TeamInvitationController::destroy
* @see app/Http/Controllers/Admin/TeamInvitationController.php:84
* @route '/admin/invitations/{teamInvitation}'
*/
export const destroy = (args: { teamInvitation: number | { id: number } } | [teamInvitation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/admin/invitations/{teamInvitation}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Admin\TeamInvitationController::destroy
* @see app/Http/Controllers/Admin/TeamInvitationController.php:84
* @route '/admin/invitations/{teamInvitation}'
*/
destroy.url = (args: { teamInvitation: number | { id: number } } | [teamInvitation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { teamInvitation: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { teamInvitation: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            teamInvitation: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        teamInvitation: typeof args.teamInvitation === 'object'
        ? args.teamInvitation.id
        : args.teamInvitation,
    }

    return destroy.definition.url
            .replace('{teamInvitation}', parsedArgs.teamInvitation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\TeamInvitationController::destroy
* @see app/Http/Controllers/Admin/TeamInvitationController.php:84
* @route '/admin/invitations/{teamInvitation}'
*/
destroy.delete = (args: { teamInvitation: number | { id: number } } | [teamInvitation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Admin\TeamInvitationController::destroy
* @see app/Http/Controllers/Admin/TeamInvitationController.php:84
* @route '/admin/invitations/{teamInvitation}'
*/
const destroyForm = (args: { teamInvitation: number | { id: number } } | [teamInvitation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\TeamInvitationController::destroy
* @see app/Http/Controllers/Admin/TeamInvitationController.php:84
* @route '/admin/invitations/{teamInvitation}'
*/
destroyForm.delete = (args: { teamInvitation: number | { id: number } } | [teamInvitation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy.form = destroyForm

const invitations = {
    index: Object.assign(index, index),
    store: Object.assign(store, store),
    resend: Object.assign(resend, resend),
    destroy: Object.assign(destroy, destroy),
}

export default invitations