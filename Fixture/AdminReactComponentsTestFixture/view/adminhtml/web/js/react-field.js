define(['uiElement'], function (Element) {
    'use strict';

    return Element.extend({
        defaults: {
            template: 'Yireo_AdminReactComponents/react_loader',
            value: '',
            elementId: '',
            reactComponentPath: '',
            reactProps: {}
        },

        initObservable: function () {
            this._super().observe(['value']);

            return this;
        }
    });
});
