import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\CashierGoalController::index
* @see app/Http/Controllers/Admin/CashierGoalController.php:17
* @route '/admin/cashier-goals'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/admin/cashier-goals',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\CashierGoalController::index
* @see app/Http/Controllers/Admin/CashierGoalController.php:17
* @route '/admin/cashier-goals'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\CashierGoalController::index
* @see app/Http/Controllers/Admin/CashierGoalController.php:17
* @route '/admin/cashier-goals'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\CashierGoalController::index
* @see app/Http/Controllers/Admin/CashierGoalController.php:17
* @route '/admin/cashier-goals'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\CashierGoalController::index
* @see app/Http/Controllers/Admin/CashierGoalController.php:17
* @route '/admin/cashier-goals'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\CashierGoalController::index
* @see app/Http/Controllers/Admin/CashierGoalController.php:17
* @route '/admin/cashier-goals'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\CashierGoalController::index
* @see app/Http/Controllers/Admin/CashierGoalController.php:17
* @route '/admin/cashier-goals'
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
* @see \App\Http\Controllers\Admin\CashierGoalController::upsert
* @see app/Http/Controllers/Admin/CashierGoalController.php:59
* @route '/admin/cashier-goals'
*/
export const upsert = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: upsert.url(options),
    method: 'post',
})

upsert.definition = {
    methods: ["post"],
    url: '/admin/cashier-goals',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\CashierGoalController::upsert
* @see app/Http/Controllers/Admin/CashierGoalController.php:59
* @route '/admin/cashier-goals'
*/
upsert.url = (options?: RouteQueryOptions) => {
    return upsert.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\CashierGoalController::upsert
* @see app/Http/Controllers/Admin/CashierGoalController.php:59
* @route '/admin/cashier-goals'
*/
upsert.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: upsert.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\CashierGoalController::upsert
* @see app/Http/Controllers/Admin/CashierGoalController.php:59
* @route '/admin/cashier-goals'
*/
const upsertForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: upsert.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\CashierGoalController::upsert
* @see app/Http/Controllers/Admin/CashierGoalController.php:59
* @route '/admin/cashier-goals'
*/
upsertForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: upsert.url(options),
    method: 'post',
})

upsert.form = upsertForm

const cashierGoals = {
    index: Object.assign(index, index),
    upsert: Object.assign(upsert, upsert),
}

export default cashierGoals