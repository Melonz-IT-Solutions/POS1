import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
import profile from './profile'
import tenants from './tenants'
import impersonate from './impersonate'
import plans from './plans'
import announcements from './announcements'
import webhookLogs from './webhook-logs'
import bookings from './bookings'
/**
* @see \App\Http\Controllers\SuperAdmin\DashboardController::__invoke
* @see app/Http/Controllers/SuperAdmin/DashboardController.php:19
* @route '/super-admin'
*/
export const dashboard = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: dashboard.url(options),
    method: 'get',
})

dashboard.definition = {
    methods: ["get","head"],
    url: '/super-admin',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\SuperAdmin\DashboardController::__invoke
* @see app/Http/Controllers/SuperAdmin/DashboardController.php:19
* @route '/super-admin'
*/
dashboard.url = (options?: RouteQueryOptions) => {
    return dashboard.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SuperAdmin\DashboardController::__invoke
* @see app/Http/Controllers/SuperAdmin/DashboardController.php:19
* @route '/super-admin'
*/
dashboard.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: dashboard.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SuperAdmin\DashboardController::__invoke
* @see app/Http/Controllers/SuperAdmin/DashboardController.php:19
* @route '/super-admin'
*/
dashboard.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: dashboard.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\SuperAdmin\DashboardController::__invoke
* @see app/Http/Controllers/SuperAdmin/DashboardController.php:19
* @route '/super-admin'
*/
const dashboardForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: dashboard.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SuperAdmin\DashboardController::__invoke
* @see app/Http/Controllers/SuperAdmin/DashboardController.php:19
* @route '/super-admin'
*/
dashboardForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: dashboard.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SuperAdmin\DashboardController::__invoke
* @see app/Http/Controllers/SuperAdmin/DashboardController.php:19
* @route '/super-admin'
*/
dashboardForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: dashboard.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

dashboard.form = dashboardForm

const superAdmin = {
    dashboard: Object.assign(dashboard, dashboard),
    profile: Object.assign(profile, profile),
    tenants: Object.assign(tenants, tenants),
    impersonate: Object.assign(impersonate, impersonate),
    plans: Object.assign(plans, plans),
    announcements: Object.assign(announcements, announcements),
    webhookLogs: Object.assign(webhookLogs, webhookLogs),
    bookings: Object.assign(bookings, bookings),
}

export default superAdmin