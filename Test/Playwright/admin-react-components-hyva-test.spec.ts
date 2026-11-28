import {test, HYVA_THEME} from './lib/admin-react-components';
import {defineAdminReactComponentsTests} from './lib/admin-react-components-tests';

test.describe('Admin React Components (Hyva)', function () {
    defineAdminReactComponentsTests(HYVA_THEME);
});
