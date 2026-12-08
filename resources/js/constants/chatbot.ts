// ─────────────────────────────────────────────────────────────
//  POS1 Chatbot Constants
//  Rule-based FAQ chatbot for the Welcome / landing page.
//  Used by: resources/js/components/WelcomeChatbot.vue
// ─────────────────────────────────────────────────────────────

// ── Company contact info ──────────────────────────────────────
export const COMPANY_INFO = {
    name: 'POS1',
    tagline: 'No.1 POS Software for Philippine Retail',
    email: 'sales@pos1.ph',
    support_email: 'support@pos1.ph',
    phone: '+63 912 345 6789',
    powered_by: 'Melonz IT Solutions',
} as const;

// ── Types ─────────────────────────────────────────────────────
export interface FaqItem {
    /** Unique slug used for quick-reply references */
    id: string;
    /** Display text shown as the user-side question */
    question: string;
    /** Bot reply text — may contain \n for line breaks */
    answer: string;
    /** Words/phrases used for free-text keyword matching */
    keywords: string[];
    /**
     * IDs of quick-reply buttons to show after this answer.
     * Special values: 'lead-capture', 'open-trial', 'open-demo'
     */
    followUpIds: string[];
}

export interface QuickReplyButton {
    id: string;
    label: string;
}

// ── FAQ items ─────────────────────────────────────────────────
export const FAQ_ITEMS: FaqItem[] = [
    {
        id: 'what-is-pos1',
        question: 'What is your POS system?',
        keywords: ['what', 'pos1', 'system', 'about', 'tell me', 'is it', 'what is'],
        answer:
            'POS1 is a point-of-sale system built specifically for Philippine retail.\n\n' +
            'It handles fast sales checkout, real-time inventory, customer loyalty, BIR-compliant receipts, ' +
            'and powerful business reports — all in one simple platform your cashiers will learn in minutes.',
        followUpIds: ['features', 'pricing', 'free-trial'],
    },
    {
        id: 'features',
        question: 'What are the features?',
        keywords: ['features', 'feature', 'what can', 'capabilities', 'does it do', 'include', 'function'],
        answer:
            'POS1 is packed with everything a Philippine store needs:\n\n' +
            '• Fast barcode checkout with split payment (Cash, GCash, Card, Maya)\n' +
            '• Real-time inventory tracking & low-stock reorder alerts\n' +
            '• Customer loyalty points & full purchase history\n' +
            '• BIR-compliant receipts (12% VAT, SC/PWD 20% discount)\n' +
            '• Sales, P&L, Cashier, VAT & BIR Export reports\n' +
            '• Shift management & Z-Reading\n' +
            '• Gift cards, layaway / deposits\n' +
            '• Purchase orders, supplier management & expense tracking',
        followUpIds: ['pricing', 'barcode', 'inventory'],
    },
    {
        id: 'pricing',
        question: 'How much does the POS system cost?',
        keywords: ['price', 'cost', 'how much', 'pricing', 'plan', 'subscription', 'monthly', 'fee', 'peso', 'bayad'],
        answer:
            'POS1 has three simple plans:\n\n' +
            'Free — P0/mo\nUp to 5 products, 1 user\n\n' +
            'Pro — P949/mo\nUp to 1,000 products, 3 users\nFull inventory, reports & loyalty\n\n' +
            'Pro MAX — P1,449/mo\nUnlimited products & users\nGift cards, bundles, audit log & priority support\n\n' +
            'All billed monthly in Philippine Peso. No setup fees, cancel anytime.',
        followUpIds: ['free-trial', 'contact-sales', 'features'],
    },
    {
        id: 'free-trial',
        question: 'Do you offer a free trial?',
        keywords: ['free', 'trial', 'try', 'test', 'sample', 'libre', 'no charge'],
        answer:
            'Yes! We offer a free 2-week trial with the full hardware setup included:\n\n' +
            '• POS PC (pre-installed with POS1)\n' +
            '• Barcode Scanner (plug-and-scan ready)\n' +
            '• Cash Drawer (opens on every cash sale)\n' +
            '• Thermal Printer (prints BIR-ready receipts)\n\n' +
            'We deliver and install everything at your store.\n' +
            'Your cost during the trial: P0. No credit card required.',
        followUpIds: ['open-trial', 'contact-sales', 'pricing'],
    },
    {
        id: 'barcode',
        question: 'Is it compatible with barcode scanners?',
        keywords: ['barcode', 'scanner', 'scan', 'compatible', 'hardware', 'plug', 'usb', 'scanning'],
        answer:
            'Yes! POS1 works with any standard USB barcode scanner — just plug it in and start scanning.\n\n' +
            'You can also search for products by name or SKU using the F2 keyboard shortcut for super-fast checkout.\n\n' +
            'A barcode scanner is included in the free 2-week hardware trial.',
        followUpIds: ['features', 'free-trial', 'pricing'],
    },
    {
        id: 'inventory',
        question: 'Does it support inventory management?',
        keywords: ['inventory', 'stock', 'reorder', 'warehouse', 'tracking', 'products', 'items', 'stocking'],
        answer:
            'Absolutely! POS1 gives you full inventory control:\n\n' +
            '• Real-time stock deductions on every sale\n' +
            '• Low-stock and out-of-stock alerts\n' +
            '• Reorder Dashboard grouped by supplier\n' +
            '• Create purchase orders & receive goods in a few clicks\n' +
            '• Inventory valuation with cost and margin\n' +
            '• Physical stock count / stock takes',
        followUpIds: ['features', 'pricing', 'free-trial'],
    },
    {
        id: 'contact-sales',
        question: 'How can I contact your sales team?',
        keywords: ['contact', 'sales', 'reach', 'talk', 'email', 'phone', 'number', 'get in touch', 'message', 'connect'],
        answer:
            'You can reach our sales team directly:\n\n' +
            `Email: ${COMPANY_INFO.email}\n` +
            `Phone: ${COMPANY_INFO.phone}\n\n` +
            "Or leave your contact details and we'll get back to you within 1 business day!",
        followUpIds: ['lead-capture', 'request-demo', 'pricing'],
    },
    {
        id: 'request-demo',
        question: 'How can I request a demo?',
        keywords: ['demo', 'demonstration', 'show', 'see', 'live demo', 'walkthrough', 'preview', 'show me'],
        answer:
            'You have two great options:\n\n' +
            '1. Try the interactive demo instantly — no sign-up required, with simulated store data tailored to your business type.\n\n' +
            '2. Book a free 2-week trial with actual POS hardware delivered and set up at your store.\n\n' +
            'Which would you prefer?',
        followUpIds: ['open-demo', 'open-trial', 'lead-capture'],
    },
];

// ── Initial quick-reply buttons (shown on first open) ─────────
export const INITIAL_QUICK_REPLIES: QuickReplyButton[] = [
    { id: 'what-is-pos1',   label: 'What is POS1?' },
    { id: 'features',       label: 'What are the features?' },
    { id: 'pricing',        label: 'How much does it cost?' },
    { id: 'free-trial',     label: 'Free trial?' },
    { id: 'barcode',        label: 'Barcode scanner?' },
    { id: 'inventory',      label: 'Inventory management?' },
    { id: 'contact-sales',  label: 'Contact sales' },
    { id: 'request-demo',   label: 'Request a demo' },
];

// ── Label map for all button IDs (including special actions) ──
export const QUICK_REPLY_LABELS: Record<string, string> = {
    'what-is-pos1':  'What is POS1?',
    features:        'What are the features?',
    pricing:         'How much does it cost?',
    'free-trial':    'Free trial?',
    barcode:         'Barcode scanner?',
    inventory:       'Inventory management?',
    'contact-sales': 'Contact sales',
    'request-demo':  'Request a demo',
    'lead-capture':  'Leave my details',
    'open-trial':    'Book a free trial',
    'open-demo':     'Try live demo',
};

// ── Lead collection steps ─────────────────────────────────────
export type LeadStep = 'idle' | 'name' | 'email' | 'phone' | 'done';

// ── Validation helpers ────────────────────────────────────────
export function isValidEmail(value: string): boolean {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value);
}

export function isValidPhone(value: string): boolean {
    // Accept Philippine mobile / landline formats loosely
    return /^[\d\s\-+()]{7,15}$/.test(value);
}
