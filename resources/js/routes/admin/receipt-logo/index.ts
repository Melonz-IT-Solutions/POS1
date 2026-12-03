import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\ReceiptLogoController::show
* @see app/Http/Controllers/Admin/ReceiptLogoController.php:17
* @route '/admin/receipt-logo'
*/
export const show = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/admin/receipt-logo',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\ReceiptLogoController::show
* @see app/Http/Controllers/Admin/ReceiptLogoController.php:17
* @route '/admin/receipt-logo'
*/
show.url = (options?: RouteQueryOptions) => {
    return show.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\ReceiptLogoController::show
* @see app/Http/Controllers/Admin/ReceiptLogoController.php:17
* @route '/admin/receipt-logo'
*/
show.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\ReceiptLogoController::show
* @see app/Http/Controllers/Admin/ReceiptLogoController.php:17
* @route '/admin/receipt-logo'
*/
show.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\ReceiptLogoController::show
* @see app/Http/Controllers/Admin/ReceiptLogoController.php:17
* @route '/admin/receipt-logo'
*/
const showForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\ReceiptLogoController::show
* @see app/Http/Controllers/Admin/ReceiptLogoController.php:17
* @route '/admin/receipt-logo'
*/
showForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\ReceiptLogoController::show
* @see app/Http/Controllers/Admin/ReceiptLogoController.php:17
* @route '/admin/receipt-logo'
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
* @see \App\Http\Controllers\Admin\ReceiptLogoController::store
* @see app/Http/Controllers/Admin/ReceiptLogoController.php:29
* @route '/admin/receipt-logo'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/admin/receipt-logo',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\ReceiptLogoController::store
* @see app/Http/Controllers/Admin/ReceiptLogoController.php:29
* @route '/admin/receipt-logo'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\ReceiptLogoController::store
* @see app/Http/Controllers/Admin/ReceiptLogoController.php:29
* @route '/admin/receipt-logo'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\ReceiptLogoController::store
* @see app/Http/Controllers/Admin/ReceiptLogoController.php:29
* @route '/admin/receipt-logo'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\ReceiptLogoController::store
* @see app/Http/Controllers/Admin/ReceiptLogoController.php:29
* @route '/admin/receipt-logo'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\Admin\ReceiptLogoController::destroy
* @see app/Http/Controllers/Admin/ReceiptLogoController.php:57
* @route '/admin/receipt-logo'
*/
export const destroy = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/admin/receipt-logo',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Admin\ReceiptLogoController::destroy
* @see app/Http/Controllers/Admin/ReceiptLogoController.php:57
* @route '/admin/receipt-logo'
*/
destroy.url = (options?: RouteQueryOptions) => {
    return destroy.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\ReceiptLogoController::destroy
* @see app/Http/Controllers/Admin/ReceiptLogoController.php:57
* @route '/admin/receipt-logo'
*/
destroy.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Admin\ReceiptLogoController::destroy
* @see app/Http/Controllers/Admin/ReceiptLogoController.php:57
* @route '/admin/receipt-logo'
*/
const destroyForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\ReceiptLogoController::destroy
* @see app/Http/Controllers/Admin/ReceiptLogoController.php:57
* @route '/admin/receipt-logo'
*/
destroyForm.delete = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy.form = destroyForm

const receiptLogo = {
    show: Object.assign(show, show),
    store: Object.assign(store, store),
    destroy: Object.assign(destroy, destroy),
}

export default receiptLogo