import 'vanilla-cookieconsent/dist/cookieconsent.css';
import '../../css/cookieconsent-funky.css';
import * as CookieConsent from 'vanilla-cookieconsent';
import type { App, Plugin } from 'vue';
import type { CookieConsentConfig } from 'vanilla-cookieconsent';

const config: CookieConsentConfig = {
    guiOptions: {
        consentModal: {
            layout: 'box',
            position: 'bottom right',
        },
        preferencesModal: {
            layout: 'box',
        },
    },

    categories: {
        necessary: {
            enabled: true,
            readOnly: true,
        },
        analytics: {
            autoClear: {
                cookies: [
                    { name: /^(_ga|_gid|_gat)/ },
                ],
            },
        },
        marketing: {},
    },

    language: {
        default: 'en',
        translations: {
            en: {
                consentModal: {
                    title: 'We use cookies',
                    description:
                        'We use cookies to enhance your browsing experience, serve personalised ads or content, and analyse our traffic. By clicking "Accept All", you consent to our use of cookies.',
                    acceptAllBtn: 'Accept All',
                    acceptNecessaryBtn: 'Reject All',
                    showPreferencesBtn: 'Manage Preferences',
                    footer:
                        '<a href="/privacy-policy">Privacy Policy</a>',
                },
                preferencesModal: {
                    title: 'Cookie Preferences',
                    acceptAllBtn: 'Accept All',
                    acceptNecessaryBtn: 'Reject All',
                    savePreferencesBtn: 'Save Preferences',
                    closeIconLabel: 'Close',
                    serviceCounterLabel: 'Service|Services',
                    sections: [
                        {
                            title: 'Your Privacy Choices',
                            description:
                                'You can control how we use cookies by toggling the categories below. Necessary cookies cannot be disabled as they are required for the site to function properly.',
                        },
                        {
                            title: 'Strictly Necessary',
                            description:
                                'These cookies are essential for the website to function and cannot be switched off. They are usually set in response to actions you take such as logging in or filling in forms.',
                            linkedCategory: 'necessary',
                        },
                        {
                            title: 'Analytics',
                            description:
                                'These cookies allow us to count visits and traffic sources so we can measure and improve the performance of our site. All information these cookies collect is aggregated and therefore anonymous.',
                            linkedCategory: 'analytics',
                        },
                        {
                            title: 'Marketing',
                            description:
                                'These cookies may be set through our site by our advertising partners. They may be used by those companies to build a profile of your interests and show you relevant adverts on other sites.',
                            linkedCategory: 'marketing',
                        },
                    ],
                },
            },
        },
    },
};

const CookieConsentPlugin: Plugin = {
    install(app: App) {
        app.config.globalProperties.$CookieConsent = CookieConsent;

        document.documentElement.classList.add('cc--light-funky');

        void CookieConsent.run(config);
    },
};

export default CookieConsentPlugin;
export { CookieConsent };
