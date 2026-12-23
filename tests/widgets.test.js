const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

const source = fs.readFileSync(require.resolve('../assets/js/tp-gcr.js'), 'utf8');

function run(config, { platformLoaded = false, badgeLoaded = false } = {}) {
    const scripts = [];
    const surveys = [];
    const badges = [];
    const gapi = {
        load(name, done) { assert.equal(name, 'surveyoptin'); done(); },
        surveyoptin: { render(data) { surveys.push(data); } }
    };
    const window = {
        ___gcfg: { existing: true },
        tpGcrConfig: { merchantId: 123, lang: 'pl', ...config },
        gapi: platformLoaded ? gapi : undefined
    };
    const document = {
        getElementById(id) { return badgeLoaded && id === 'merchantWidgetScript'; },
        createElement(tag) {
            assert.equal(tag, 'script');
            return { addEventListener(event, callback) { this[event] = callback; } };
        },
        head: { appendChild(script) { scripts.push(script); } }
    };
    vm.runInNewContext(source, { window, document });
    for (const script of scripts) {
        assert.equal(script.async, true);
        if (script.id === 'merchantWidgetScript') {
            assert.equal(script.src, 'https://www.gstatic.com/shopping/merchant/merchantwidget.js');
            window.merchantwidget = { start(data) { badges.push({ ...data }); } };
            script.load();
        } else {
            assert.equal(script.src, 'https://apis.google.com/js/platform.js?onload=tpGcrRunCallbacks');
            window.gapi = gapi;
            window.tpGcrRunCallbacks();
        }
    }
    assert.equal(window.tpGcrRunCallbacks, undefined);
    assert.equal(window.tpGcrConfig, undefined);
    return { scripts, surveys, badges, language: window.___gcfg };
}

test('survey data does not reach the store widget', () => {
    const survey = { order_id: '42', email: 'tester@example.test' };
    const result = run({ survey, badge: 'LEFT_BOTTOM' });
    assert.equal(result.scripts.length, 2);
    assert.deepEqual(result.surveys, [{ order_id: '42', email: 'tester@example.test', merchant_id: 123 }]);
    assert.deepEqual(result.badges, [{ merchant_id: 123, position: 'LEFT_BOTTOM' }]);
    assert.deepEqual(result.language, { existing: true, lang: 'pl' });
});

test('badge alone loads no survey platform or survey language configuration', () => {
    const result = run({ badge: 'RIGHT_BOTTOM' });
    assert.equal(result.scripts.length, 1);
    assert.deepEqual(result.badges, [{ merchant_id: 123, position: 'RIGHT_BOTTOM' }]);
    assert.equal(result.surveys.length, 0);
    assert.deepEqual(result.language, { existing: true });
});

test('survey alone reuses an existing Google library', () => {
    const result = run({ survey: { order_id: '7' } }, { platformLoaded: true });
    assert.equal(result.scripts.length, 0);
    assert.equal(result.surveys.length, 1);
    assert.equal(result.badges.length, 0);
});

test('existing badge script is not injected twice', () => {
    assert.equal(run({ badge: 'LEFT_BOTTOM' }, { badgeLoaded: true }).scripts.length, 0);
});

test('automatic language leaves the existing configuration intact', () => {
    const result = run({ survey: { order_id: '9' }, lang: '' });
    assert.deepEqual(result.language, { existing: true });
    assert.equal(result.surveys.length, 1);
});
