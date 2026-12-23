const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

const source = fs.readFileSync(require.resolve('../assets/js/tp-gcr.js'), 'utf8');

function run(config, alreadyLoaded = false) {
    const scripts = [];
    const elements = [];
    const surveys = [];
    const badges = [];
    const gapi = {
        load(name, done) { done(); },
        surveyoptin: { render(data) { surveys.push(data); } },
        ratingbadge: { render(element, data) { badges.push({ element, data }); } }
    };
    const window = {
        ___gcfg: { existing: true },
        tpGcrConfig: { merchantId: 123, lang: 'pl', ...config },
        gapi: alreadyLoaded ? gapi : undefined
    };
    const document = {
        createElement(tag) { return { tag }; },
        head: { appendChild(script) { scripts.push(script); } },
        body: { appendChild(element) { elements.push(element); } }
    };
    vm.runInNewContext(source, { window, document });
    if (!alreadyLoaded) {
        assert.equal(scripts.length, 1);
        assert.equal(scripts[0].async, true);
        assert.equal(scripts[0].src, 'https://apis.google.com/js/platform.js?onload=tpGcrRunCallbacks');
        assert.equal(surveys.length + badges.length, 0);
        window.gapi = gapi;
        window.tpGcrRunCallbacks();
    }
    assert.equal(window.tpGcrRunCallbacks, undefined);
    assert.equal(window.tpGcrConfig, undefined);
    assert.deepEqual(window.___gcfg, { existing: true, lang: 'pl' });
    return { scripts, elements, surveys, badges };
}

test('survey and badge share the same platform script', () => {
    const result = run({ survey: { order_id: '42' }, badge: 'BOTTOM_LEFT' });
    assert.deepEqual(result.surveys, [{ order_id: '42', merchant_id: 123 }]);
    assert.equal(result.badges.length, 1);
    assert.equal(result.elements.length, 1);
    assert.equal(result.badges[0].element, result.elements[0]);
    assert.equal(result.badges[0].data.merchant_id, 123);
    assert.equal(result.badges[0].data.position, 'BOTTOM_LEFT');
});

test('badge alone does not render a survey', () => {
    const result = run({ badge: 'BOTTOM_RIGHT' });
    assert.equal(result.surveys.length, 0);
    assert.equal(result.badges.length, 1);
});

test('survey alone reuses an existing Google library', () => {
    const result = run({ survey: { order_id: '7' } }, true);
    assert.equal(result.scripts.length, 0);
    assert.equal(result.surveys.length, 1);
    assert.equal(result.elements.length, 0);
});
