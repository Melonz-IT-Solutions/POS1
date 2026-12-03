import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see \App\Http\Controllers\Settings\AccountController::show
* @see app/Http/Controllers/Settings/AccountController.php:22
* @route '/settings/account'
*/
export const show = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/settings/account',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Settings\AccountController::show
* @see app/Http/Controllers/Settings/AccountController.php:22
* @route '/settings/account'
*/
show.url = (options?: RouteQueryOptions) => {
    return show.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\AccountController::show
* @see app/Http/Controllers/Settings/AccountController.php:22
* @route '/settings/account'
*/
show.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Settings\AccountController::show
* @see app/Http/Controllers/Settings/AccountController.php:22
* @route '/settings/account'
*/
show.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Settings\AccountController::show
* @see app/Http/Controllers/Settings/AccountController.php:22
* @route '/settings/account'
*/
const showForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Settings\AccountController::show
* @see app/Http/Controllers/Settings/AccountController.php:22
* @route '/settings/account'
*/
showForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Settings\AccountController::show
* @see app/Http/Controllers/Settings/AccountController.php:22
* @route '/settings/account'
*/
showForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show.form = showForm

/**
* @see \App\Http\Controllers\Settings\AccountController::update
* @see app/Http/Controllers/Settings/AccountController.php:56
* @route '/settings/account'
*/
export const update = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(options),
    method: 'patch',
})

update.definition = {
    methods: ["patch"],
    url: '/settings/account',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\Settings\AccountController::update
* @see app/Http/Controllers/Settings/AccountController.php:56
* @route '/settings/account'
*/
update.url = (options?: RouteQueryOptions) => {
    return update.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\AccountController::update
* @see app/Http/Controllers/Settings/AccountController.php:56
* @route '/settings/account'
*/
update.patch = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(options),
    method: 'patch',
})

/**
* @see \App\Http\Controllers\Settings\AccountController::update
* @see app/Http/Controllers/Settings/AccountController.php:56
* @route '/settings/account'
*/
const updateForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Settings\AccountController::update
* @see app/Http/Controllers/Settings/AccountController.php:56
* @route '/settings/account'
*/
updateForm.patch = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update.form = updateForm

const account = {
    show: Object.assign(show, show),
    update: Object.assign(update, update),
}

export default account