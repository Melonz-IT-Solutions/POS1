import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\StockTakeController::upsert
* @see app/Http/Controllers/Admin/StockTakeController.php:68
* @route '/admin/stock-takes/{stockTake}/items'
*/
export const upsert = (args: { stockTake: number | { id: number } } | [stockTake: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: upsert.url(args, options),
    method: 'post',
})

upsert.definition = {
    methods: ["post"],
    url: '/admin/stock-takes/{stockTake}/items',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\StockTakeController::upsert
* @see app/Http/Controllers/Admin/StockTakeController.php:68
* @route '/admin/stock-takes/{stockTake}/items'
*/
upsert.url = (args: { stockTake: number | { id: number } } | [stockTake: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return upsert.definition.url
            .replace('{stockTake}', parsedArgs.stockTake.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\StockTakeController::upsert
* @see app/Http/Controllers/Admin/StockTakeController.php:68
* @route '/admin/stock-takes/{stockTake}/items'
*/
upsert.post = (args: { stockTake: number | { id: number } } | [stockTake: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: upsert.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\StockTakeController::upsert
* @see app/Http/Controllers/Admin/StockTakeController.php:68
* @route '/admin/stock-takes/{stockTake}/items'
*/
const upsertForm = (args: { stockTake: number | { id: number } } | [stockTake: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: upsert.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\StockTakeController::upsert
* @see app/Http/Controllers/Admin/StockTakeController.php:68
* @route '/admin/stock-takes/{stockTake}/items'
*/
upsertForm.post = (args: { stockTake: number | { id: number } } | [stockTake: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: upsert.url(args, options),
    method: 'post',
})

upsert.form = upsertForm

const items = {
    upsert: Object.assign(upsert, upsert),
}

export default items