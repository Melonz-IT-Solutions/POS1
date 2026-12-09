import CaddyTlsController from './CaddyTlsController'
import DemoController from './DemoController'
import TrialBookingController from './TrialBookingController'
import InvitationController from './InvitationController'
import DashboardController from './DashboardController'
import OnboardingController from './OnboardingController'
import Settings from './Settings'
import Billing from './Billing'
import Webhooks from './Webhooks'
import SuperAdmin from './SuperAdmin'
import POS from './POS'
import Admin from './Admin'

const Controllers = {
    CaddyTlsController: Object.assign(CaddyTlsController, CaddyTlsController),
    DemoController: Object.assign(DemoController, DemoController),
    TrialBookingController: Object.assign(TrialBookingController, TrialBookingController),
    InvitationController: Object.assign(InvitationController, InvitationController),
    DashboardController: Object.assign(DashboardController, DashboardController),
    OnboardingController: Object.assign(OnboardingController, OnboardingController),
    Settings: Object.assign(Settings, Settings),
    Billing: Object.assign(Billing, Billing),
    Webhooks: Object.assign(Webhooks, Webhooks),
    SuperAdmin: Object.assign(SuperAdmin, SuperAdmin),
    POS: Object.assign(POS, POS),
    Admin: Object.assign(Admin, Admin),
}

export default Controllers