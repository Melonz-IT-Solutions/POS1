import ProfileController from './ProfileController'
import SecurityController from './SecurityController'
import AccountController from './AccountController'

const Settings = {
    ProfileController: Object.assign(ProfileController, ProfileController),
    SecurityController: Object.assign(SecurityController, SecurityController),
    AccountController: Object.assign(AccountController, AccountController),
}

export default Settings