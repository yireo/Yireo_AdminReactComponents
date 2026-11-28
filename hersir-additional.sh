#!/bin/bash
# Install the fixture module Yireo_AdminReactComponentsTestFixture, needed by the Playwright tests (never in production)
set -e
MODULE_DIR=$(cd "$(dirname "$(readlink -f "$0")")" && pwd)

composer config repositories.yireo-admin-react-components-test-fixture path "$MODULE_DIR/Fixture/AdminReactComponentsTestFixture"
composer show yireo/magento2-admin-react-components-test-fixture >/dev/null 2>&1 \
  || composer require -n -- yireo/magento2-admin-react-components-test-fixture:@dev
bin/magento module:enable Yireo_AdminReactComponentsTestFixture
