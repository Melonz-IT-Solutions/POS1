import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\SuperAdmin\BookingController::index
* @see app/Http/Controllers/SuperAdmin/BookingController.php:17
* @route '/super-admin/bookings'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/super-admin/bookings',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\SuperAdmin\BookingController::index
* @see app/Http/Controllers/SuperAdmin/BookingController.php:17
* @route '/super-admin/bookings'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SuperAdmin\BookingController::index
* @see app/Http/Controllers/SuperAdmin/BookingController.php:17
* @route '/super-admin/bookings'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SuperAdmin\BookingController::index
* @see app/Http/Controllers/SuperAdmin/BookingController.php:17
* @route '/super-admin/bookings'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\SuperAdmin\BookingController::index
* @see app/Http/Controllers/SuperAdmin/BookingController.php:17
* @route '/super-admin/bookings'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SuperAdmin\BookingController::index
* @see app/Http/Controllers/SuperAdmin/BookingController.php:17
* @route '/super-admin/bookings'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SuperAdmin\BookingController::index
* @see app/Http/Controllers/SuperAdmin/BookingController.php:17
* @route '/super-admin/bookings'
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
* @see \App\Http\Controllers\SuperAdmin\BookingController::show
* @see app/Http/Controllers/SuperAdmin/BookingController.php:44
* @route '/super-admin/bookings/{booking}'
*/
export const show = (args: { booking: number | { id: number } } | [booking: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/super-admin/bookings/{booking}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\SuperAdmin\BookingController::show
* @see app/Http/Controllers/SuperAdmin/BookingController.php:44
* @route '/super-admin/bookings/{booking}'
*/
show.url = (args: { booking: number | { id: number } } | [booking: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { booking: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { booking: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            booking: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        booking: typeof args.booking === 'object'
        ? args.booking.id
        : args.booking,
    }

    return show.definition.url
            .replace('{booking}', parsedArgs.booking.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\SuperAdmin\BookingController::show
* @see app/Http/Controllers/SuperAdmin/BookingController.php:44
* @route '/super-admin/bookings/{booking}'
*/
show.get = (args: { booking: number | { id: number } } | [booking: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SuperAdmin\BookingController::show
* @see app/Http/Controllers/SuperAdmin/BookingController.php:44
* @route '/super-admin/bookings/{booking}'
*/
show.head = (args: { booking: number | { id: number } } | [booking: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\SuperAdmin\BookingController::show
* @see app/Http/Controllers/SuperAdmin/BookingController.php:44
* @route '/super-admin/bookings/{booking}'
*/
const showForm = (args: { booking: number | { id: number } } | [booking: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SuperAdmin\BookingController::show
* @see app/Http/Controllers/SuperAdmin/BookingController.php:44
* @route '/super-admin/bookings/{booking}'
*/
showForm.get = (args: { booking: number | { id: number } } | [booking: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SuperAdmin\BookingController::show
* @see app/Http/Controllers/SuperAdmin/BookingController.php:44
* @route '/super-admin/bookings/{booking}'
*/
showForm.head = (args: { booking: number | { id: number } } | [booking: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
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
* @see \App\Http\Controllers\SuperAdmin\BookingController::sync
* @see app/Http/Controllers/SuperAdmin/BookingController.php:51
* @route '/super-admin/bookings/sync'
*/
export const sync = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: sync.url(options),
    method: 'post',
})

sync.definition = {
    methods: ["post"],
    url: '/super-admin/bookings/sync',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\SuperAdmin\BookingController::sync
* @see app/Http/Controllers/SuperAdmin/BookingController.php:51
* @route '/super-admin/bookings/sync'
*/
sync.url = (options?: RouteQueryOptions) => {
    return sync.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SuperAdmin\BookingController::sync
* @see app/Http/Controllers/SuperAdmin/BookingController.php:51
* @route '/super-admin/bookings/sync'
*/
sync.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: sync.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SuperAdmin\BookingController::sync
* @see app/Http/Controllers/SuperAdmin/BookingController.php:51
* @route '/super-admin/bookings/sync'
*/
const syncForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: sync.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SuperAdmin\BookingController::sync
* @see app/Http/Controllers/SuperAdmin/BookingController.php:51
* @route '/super-admin/bookings/sync'
*/
syncForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: sync.url(options),
    method: 'post',
})

sync.form = syncForm

const bookings = {
    index: Object.assign(index, index),
    show: Object.assign(show, show),
    sync: Object.assign(sync, sync),
}

export default bookings