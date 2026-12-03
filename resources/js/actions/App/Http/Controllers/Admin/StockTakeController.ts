import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\StockTakeController::index
* @see app/Http/Controllers/Admin/StockTakeController.php:18
* @route '/admin/stock-takes'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/admin/stock-takes',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\StockTakeController::index
* @see app/Http/Controllers/Admin/StockTakeController.php:18
* @route '/admin/stock-takes'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\StockTakeController::index
* @see app/Http/Controllers/Admin/StockTakeController.php:18
* @route '/admin/stock-takes'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\StockTakeController::index
* @see app/Http/Controllers/Admin/StockTakeController.php:18
* @route '/admin/stock-takes'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\StockTakeController::index
* @see app/Http/Controllers/Admin/StockTakeController.php:18
* @route '/admin/stock-takes'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\StockTakeController::index
* @see app/Http/Controllers/Admin/StockTakeController.php:18
* @route '/admin/stock-takes'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\StockTakeController::index
* @see app/Http/Controllers/Admin/StockTakeController.php:18
* @route '/admin/stock-takes'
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
* @see \App\Http\Controllers\Admin\StockTakeController::store
* @see app/Http/Controllers/Admin/StockTakeController.php:29
* @route '/admin/stock-takes'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/admin/stock-takes',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\StockTakeController::store
* @see app/Http/Controllers/Admin/StockTakeController.php:29
* @route '/admin/stock-takes'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\StockTakeController::store
* @see app/Http/Controllers/Admin/StockTakeController.php:29
* @route '/admin/stock-takes'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\StockTakeController::store
* @see app/Http/Controllers/Admin/StockTakeController.php:29
* @route '/admin/stock-takes'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\StockTakeController::store
* @see app/Http/Controllers/Admin/StockTakeController.php:29
* @route '/admin/stock-takes'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\Admin\StockTakeController::show
* @see app/Http/Controllers/Admin/StockTakeController.php:52
* @route '/admin/stock-takes/{stockTake}'
*/
export const show = (args: { stockTake: number | { id: number } } | [stockTake: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/admin/stock-takes/{stockTake}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\StockTakeController::show
* @see app/Http/Controllers/Admin/StockTakeController.php:52
* @route '/admin/stock-takes/{stockTake}'
*/
show.url = (args: { stockTake: number | { id: number } } | [stockTake: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { stockTake: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { stockTake: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            stockTake: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        stockTake: typeof args.stockTake === 'object'
        ? args.stockTake.id
        : args.stockTake,
    }

    return show.definition.url
            .replace('{stockTake}', parsedArgs.stockTake.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\StockTakeController::show
* @see app/Http/Controllers/Admin/StockTakeController.php:52
* @route '/admin/stock-takes/{stockTake}'
*/
show.get = (args: { stockTake: number | { id: number } } | [stockTake: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\StockTakeController::show
* @see app/Http/Controllers/Admin/StockTakeController.php:52
* @route '/admin/stock-takes/{stockTake}'
*/
show.head = (args: { stockTake: number | { id: number } } | [stockTake: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\StockTakeController::show
* @see app/Http/Controllers/Admin/StockTakeController.php:52
* @route '/admin/stock-takes/{stockTake}'
*/
const showForm = (args: { stockTake: number | { id: number } } | [stockTake: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\StockTakeController::show
* @see app/Http/Controllers/Admin/StockTakeController.php:52
* @route '/admin/stock-takes/{stockTake}'
*/
showForm.get = (args: { stockTake: number | { id: number } } | [stockTake: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\StockTakeController::show
* @see app/Http/Controllers/Admin/StockTakeController.php:52
* @route '/admin/stock-takes/{stockTake}'
*/
showForm.head = (args: { stockTake: number | { id: number } } | [stockTake: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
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
* @see \App\Http\Controllers\Admin\StockTakeController::upsertItem
* @see app/Http/Controllers/Admin/StockTakeController.php:68
* @route '/admin/stock-takes/{stockTake}/items'
*/
export const upsertItem = (args: { stockTake: number | { id: number } } | [stockTake: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: upsertItem.url(args, options),
    method: 'post',
})

upsertItem.definition = {
    methods: ["post"],
    url: '/admin/stock-takes/{stockTake}/items',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\StockTakeController::upsertItem
* @see app/Http/Controllers/Admin/StockTakeController.php:68
* @route '/admin/stock-takes/{stockTake}/items'
*/
upsertItem.url = (args: { stockTake: number | { id: number } } | [stockTake: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { stockTake: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { stockTake: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            stockTake: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        stockTake: typeof args.stockTake === 'object'
        ? args.stockTake.id
        : args.stockTake,
    }

    return upsertItem.definition.url
            .replace('{stockTake}', parsedArgs.stockTake.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\StockTakeController::upsertItem
* @see app/Http/Controllers/Admin/StockTakeController.php:68
* @route '/admin/stock-takes/{stockTake}/items'
*/
upsertItem.post = (args: { stockTake: number | { id: number } } | [stockTake: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: upsertItem.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\StockTakeController::upsertItem
* @see app/Http/Controllers/Admin/StockTakeController.php:68
* @route '/admin/stock-takes/{stockTake}/items'
*/
const upsertItemForm = (args: { stockTake: number | { id: number } } | [stockTake: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: upsertItem.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\StockTakeController::upsertItem
* @see app/Http/Controllers/Admin/StockTakeController.php:68
* @route '/admin/stock-takes/{stockTake}/items'
*/
upsertItemForm.post = (args: { stockTake: number | { id: number } } | [stockTake: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: upsertItem.url(args, options),
    method: 'post',
})

upsertItem.form = upsertItemForm

/**
* @see \App\Http\Controllers\Admin\StockTakeController::close
* @see app/Http/Controllers/Admin/StockTakeController.php:94
* @route '/admin/stock-takes/{stockTake}/close'
*/
export const close = (args: { stockTake: number | { id: number } } | [stockTake: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: close.url(args, options),
    method: 'post',
})

close.definition = {
    methods: ["post"],
    url: '/admin/stock-takes/{stockTake}/close',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\StockTakeController::close
* @see app/Http/Controllers/Admin/StockTakeController.php:94
* @route '/admin/stock-takes/{stockTake}/close'
*/
close.url = (args: { stockTake: number | { id: number } } | [stockTake: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { stockTake: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { stockTake: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            stockTake: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        stockTake: typeof args.stockTake === 'object'
        ? args.stockTake.id
        : args.stockTake,
    }

    return close.definition.url
            .replace('{stockTake}', parsedArgs.stockTake.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\StockTakeController::close
* @see app/Http/Controllers/Admin/StockTakeController.php:94
* @route '/admin/stock-takes/{stockTake}/close'
*/
close.post = (args: { stockTake: number | { id: number } } | [stockTake: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: close.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\StockTakeController::close
* @see app/Http/Controllers/Admin/StockTakeController.php:94
* @route '/admin/stock-takes/{stockTake}/close'
*/
const closeForm = (args: { stockTake: number | { id: number } } | [stockTake: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: close.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\StockTakeController::close
* @see app/Http/Controllers/Admin/StockTakeController.php:94
* @route '/admin/stock-takes/{stockTake}/close'
*/
closeForm.post = (args: { stockTake: number | { id: number } } | [stockTake: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: close.url(args, options),
    method: 'post',
})

close.form = closeForm

const StockTakeController = { index, store, show, upsertItem, close }

export default StockTakeController