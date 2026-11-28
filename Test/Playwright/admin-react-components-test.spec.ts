import {test, LUMA_THEME} from './lib/admin-react-components';
import {defineAdminReactComponentsTests} from './lib/admin-react-components-tests';

test.describe('Admin React Components (Luma)', function () {
    defineAdminReactComponentsTests(LUMA_THEME);
});
