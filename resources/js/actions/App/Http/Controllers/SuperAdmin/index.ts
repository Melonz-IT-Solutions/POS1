import DashboardController from './DashboardController'
import ProfileController from './ProfileController'
import TenantController from './TenantController'
import ImpersonateController from './ImpersonateController'
import PlanController from './PlanController'
import AnnouncementController from './AnnouncementController'
import WebhookLogController from './WebhookLogController'
import BookingController from './BookingController'

const SuperAdmin = {
    DashboardController: Object.assign(DashboardController, DashboardController),
    ProfileController: Object.assign(ProfileController, ProfileController),
    TenantController: Object.assign(TenantController, TenantController),
    ImpersonateController: Object.assign(ImpersonateController, ImpersonateController),
    PlanController: Object.assign(PlanController, PlanController),
    AnnouncementController: Object.assign(AnnouncementController, AnnouncementController),
    WebhookLogController: Object.assign(WebhookLogController, WebhookLogController),
    BookingController: Object.assign(BookingController, BookingController),
}

export default SuperAdmin