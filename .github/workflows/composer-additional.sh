# The Playwright tests need the fixture module Yireo_AdminReactComponentsTestFixture, which adds an admin test page and test data
case "${GITHUB_JOB:-$CI_JOB_NAME}" in playwright*)
  composer config repositories.local-source path /tmp/magento/package-source
  composer config repositories.local-source-fixture path /tmp/magento/package-source/Fixture/AdminReactComponentsTestFixture
  composer require -n -- yireo/magento2-admin-react-components:@dev yireo/magento2-admin-react-components-test-fixture:@dev
  ;;
esac
