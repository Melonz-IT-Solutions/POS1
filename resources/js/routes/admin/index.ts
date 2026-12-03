import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
import categories from './categories'
import products from './products'
import customers from './customers'
import users from './users'
import apiKeys from './api-keys'
import webhooks from './webhooks'
import invitations from './invitations'
import discounts from './discounts'
import priceHistory from './price-history'
import paymentMethods from './payment-methods'
import usage from './usage'
import settings from './settings'
import exports from './exports'
import receiptLogo from './receipt-logo'
import suppliers from './suppliers'
import purchases from './purchases'
import inventory from './inventory'
import cashierGoals from './cashier-goals'
import stockTakes from './stock-takes'
import expenses from './expenses'
import layaway from './layaway'
import giftCards from './gift-cards'
import shifts from './shifts'
import audit from './audit'
import reports from './reports'
import domains from './domains'
/**
* @see \App\Http\Controllers\Admin\SearchController::__invoke
* @see app/Http/Controllers/Admin/SearchController.php:14
* @route '/admin/search'
*/
export const search = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: search.url(options),
    method: 'get',
})

search.definition = {
    methods: ["get","head"],
    url: '/admin/search',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\SearchController::__invoke
* @see app/Http/Controllers/Admin/SearchController.php:14
* @route '/admin/search'
*/
search.url = (options?: RouteQueryOptions) => {
    return search.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\SearchController::__invoke
* @see app/Http/Controllers/Admin/SearchController.php:14
* @route '/admin/search'
*/
search.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: search.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\SearchController::__invoke
* @see app/Http/Controllers/Admin/SearchController.php:14
* @route '/admin/search'
*/
search.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: search.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\SearchController::__invoke
* @see app/Http/Controllers/Admin/SearchController.php:14
* @route '/admin/search'
*/
const searchForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: search.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\SearchController::__invoke
* @see app/Http/Controllers/Admin/SearchController.php:14
* @route '/admin/search'
*/
searchForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: search.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\SearchController::__invoke
* @see app/Http/Controllers/Admin/SearchController.php:14
* @route '/admin/search'
*/
searchForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: search.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

search.form = searchForm

const admin = {
    categories: Object.assign(categories, categories),
    products: Object.assign(products, products),
    customers: Object.assign(customers, customers),
    users: Object.assign(users, users),
    apiKeys: Object.assign(apiKeys, apiKeys),
    webhooks: Object.assign(webhooks, webhooks),
    invitations: Object.assign(invitations, invitations),
    discounts: Object.assign(discounts, discounts),
    priceHistory: Object.assign(priceHistory, priceHistory),
    paymentMethods: Object.assign(paymentMethods, paymentMethods),
    search: Object.assign(search, search),
    usage: Object.assign(usage, usage),
    settings: Object.assign(settings, settings),
    exports: Object.assign(exports, exports),
    receiptLogo: Object.assign(receiptLogo, receiptLogo),
    suppliers: Object.assign(suppliers, suppliers),
    purchases: Object.assign(purchases, purchases),
    inventory: Object.assign(inventory, inventory),
    cashierGoals: Object.assign(cashierGoals, cashierGoals),
    stockTakes: Object.assign(stockTakes, stockTakes),
    expenses: Object.assign(expenses, expenses),
    layaway: Object.assign(layaway, layaway),
    giftCards: Object.assign(giftCards, giftCards),
    shifts: Object.assign(shifts, shifts),
    audit: Object.assign(audit, audit),
    reports: Object.assign(reports, reports),
    domains: Object.assign(domains, domains),
}

export default admin