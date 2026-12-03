import XenditWebhookController from './XenditWebhookController'
import BillingController from './BillingController'

const Billing = {
    XenditWebhookController: Object.assign(XenditWebhookController, XenditWebhookController),
    BillingController: Object.assign(BillingController, BillingController),
}

export default Billing