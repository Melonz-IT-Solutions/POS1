import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\DataExportController::index
* @see app/Http/Controllers/Admin/DataExportController.php:18
* @route '/admin/exports'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/admin/exports',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\DataExportController::index
* @see app/Http/Controllers/Admin/DataExportController.php:18
* @route '/admin/exports'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\DataExportController::index
* @see app/Http/Controllers/Admin/DataExportController.php:18
* @route '/admin/exports'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\DataExportController::index
* @see app/Http/Controllers/Admin/DataExportController.php:18
* @route '/admin/exports'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\DataExportController::index
* @see app/Http/Controllers/Admin/DataExportController.php:18
* @route '/admin/exports'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\DataExportController::index
* @see app/Http/Controllers/Admin/DataExportController.php:18
* @route '/admin/exports'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\DataExportController::index
* @see app/Http/Controllers/Admin/DataExportController.php:18
* @route '/admin/exports'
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
* @see \App\Http\Controllers\Admin\DataExportController::products
* @see app/Http/Controllers/Admin/DataExportController.php:25
* @route '/admin/exports/products'
*/
export const products = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: products.url(options),
    method: 'get',
})

products.definition = {
    methods: ["get","head"],
    url: '/admin/exports/products',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\DataExportController::products
* @see app/Http/Controllers/Admin/DataExportController.php:25
* @route '/admin/exports/products'
*/
products.url = (options?: RouteQueryOptions) => {
    return products.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\DataExportController::products
* @see app/Http/Controllers/Admin/DataExportController.php:25
* @route '/admin/exports/products'
*/
products.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: products.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\DataExportController::products
* @see app/Http/Controllers/Admin/DataExportController.php:25
* @route '/admin/exports/products'
*/
products.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: products.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\DataExportController::products
* @see app/Http/Controllers/Admin/DataExportController.php:25
* @route '/admin/exports/products'
*/
const productsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: products.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\DataExportController::products
* @see app/Http/Controllers/Admin/DataExportController.php:25
* @route '/admin/exports/products'
*/
productsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: products.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\DataExportController::products
* @see app/Http/Controllers/Admin/DataExportController.php:25
* @route '/admin/exports/products'
*/
productsForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: products.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

products.form = productsForm

/**
* @see \App\Http\Controllers\Admin\DataExportController::customers
* @see app/Http/Controllers/Admin/DataExportController.php:72
* @route '/admin/exports/customers'
*/
export const customers = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: customers.url(options),
    method: 'get',
})

customers.definition = {
    methods: ["get","head"],
    url: '/admin/exports/customers',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\DataExportController::customers
* @see app/Http/Controllers/Admin/DataExportController.php:72
* @route '/admin/exports/customers'
*/
customers.url = (options?: RouteQueryOptions) => {
    return customers.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\DataExportController::customers
* @see app/Http/Controllers/Admin/DataExportController.php:72
* @route '/admin/exports/customers'
*/
customers.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: customers.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\DataExportController::customers
* @see app/Http/Controllers/Admin/DataExportController.php:72
* @route '/admin/exports/customers'
*/
customers.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: customers.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\DataExportController::customers
* @see app/Http/Controllers/Admin/DataExportController.php:72
* @route '/admin/exports/customers'
*/
const customersForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: customers.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\DataExportController::customers
* @see app/Http/Controllers/Admin/DataExportController.php:72
* @route '/admin/exports/customers'
*/
customersForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: customers.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\DataExportController::customers
* @see app/Http/Controllers/Admin/DataExportController.php:72
* @route '/admin/exports/customers'
*/
customersForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: customers.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

customers.form = customersForm

/**
* @see \App\Http\Controllers\Admin\DataExportController::sales
* @see app/Http/Controllers/Admin/DataExportController.php:113
* @route '/admin/exports/sales'
*/
export const sales = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: sales.url(options),
    method: 'get',
})

sales.definition = {
    methods: ["get","head"],
    url: '/admin/exports/sales',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\DataExportController::sales
* @see app/Http/Controllers/Admin/DataExportController.php:113
* @route '/admin/exports/sales'
*/
sales.url = (options?: RouteQueryOptions) => {
    return sales.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\DataExportController::sales
* @see app/Http/Controllers/Admin/DataExportController.php:113
* @route '/admin/exports/sales'
*/
sales.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: sales.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\DataExportController::sales
* @see app/Http/Controllers/Admin/DataExportController.php:113
* @route '/admin/exports/sales'
*/
sales.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: sales.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\DataExportController::sales
* @see app/Http/Controllers/Admin/DataExportController.php:113
* @route '/admin/exports/sales'
*/
const salesForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: sales.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\DataExportController::sales
* @see app/Http/Controllers/Admin/DataExportController.php:113
* @route '/admin/exports/sales'
*/
salesForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: sales.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\DataExportController::sales
* @see app/Http/Controllers/Admin/DataExportController.php:113
* @route '/admin/exports/sales'
*/
salesForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: sales.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

sales.form = salesForm

const exports = {
    index: Object.assign(index, index),
    products: Object.assign(products, products),
    customers: Object.assign(customers, customers),
    sales: Object.assign(sales, sales),
}

export default exports