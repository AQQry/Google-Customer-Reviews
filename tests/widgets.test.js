const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

const source = fs.readFileSync(require.resolve('../assets/js/tp-gcr.js'), 'utf8');

function run(config, { platformLoaded = false, badgeLoaded = false, cookie = '', afterLoadCookie, receiptSuccess = true, marketing = true, fail = false, duplicate = false } = {}) {
    const scripts = [];
    const surveys = [];
    const badges = [];
    const receipts = [];
    const warnings = [];
    const gapi = {
        load(name, done) { assert.equal(name, 'surveyoptin'); done(); },
        surveyoptin: { render(data) {
            if (fail) throw new Error(data.email);
            surveys.push(data);
        } }
    };
    const window = {
        wp_has_consent(category) { return category === 'marketing' && marketing; },
        renderOptIn: duplicate ? function () {} : undefined,
        console: { warn(code) { warnings.push(code); } },
        async fetch(url, args) {
            receipts.push({ url, body: Object.fromEntries(args.body) });
            return { ok: true, json: async () => ({ success: receiptSuccess }) };
        },
        ___gcfg: { existing: true },
        tpGcrConfig: { merchantId: 123, lang: 'pl', ...config },
        gapi: platformLoaded ? gapi : undefined
    };
    const document = {
        cookie,
        getElementById(id) { return badgeLoaded && id === 'merchantWidgetScript'; },
        createElement(tag) {
            assert.equal(tag, 'script');
            return { addEventListener(event, callback) { this[event] = callback; } };
        },
        head: { appendChild(script) { scripts.push(script); } }
    };
    vm.runInNewContext(source, { window, document, URLSearchParams });
    if (afterLoadCookie !== undefined) document.cookie = afterLoadCookie;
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
    return { scripts, surveys, badges, receipts, warnings, language: window.___gcfg };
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

test('denial in a cached page prevents both external scripts', () => {
    const widgets = { survey: { order_id: '42' }, badge: 'LEFT_BOTTOM' };
    for (const [source, options] of [
        ['wp', { marketing: false }],
        ['complianz', { cookie: 'cmplz_marketing=deny' }],
        ['cookieyes', { cookie: 'cookieyes-consent=consent:yes,advertisement:no' }],
        ['cookieyes', { cookie: 'cookieyes-consent=%zz' }]
    ]) {
        assert.equal(run({ ...widgets, consent: [source] }, options).scripts.length, 0);
    }
});

test('CookieYes, Complianz and WP Consent API all allow the survey', () => {
    const result = run({ survey: { order_id: '42' }, consent: ['cookieyes', 'complianz', 'wp'] }, {
        cookie: 'cmplz_marketing=allow; cookieyes-consent=consent%3Ayes%2Cadvertisement%3Ayes'
    });
    assert.equal(result.surveys.length, 1);
});

test('receipt is separate from survey and sent only after a successful call', () => {
    const receipt = { order: 11, nonce: 'example', url: '/wp-admin/admin-ajax.php' };
    const survey = { order_id: 'ABC', email: 'tester@example.test' };
    const result = run({ receipt, survey, debug: true });
    assert.deepEqual(result.receipts, [{ url: receipt.url, body: { action: 'tp_gcr_rendered', order: '11', nonce: 'example' } }]);
    assert.equal(result.surveys[0].nonce, undefined);
    const failed = run({ receipt, survey, debug: true }, { fail: true });
    assert.equal(failed.receipts.length, 0);
    assert.deepEqual(failed.warnings, ['[TP GCR] survey_render_failed']);
});

test('existing opt-in callback suppresses conflicting survey only', () => {
    const result = run({ survey: { order_id: '42' }, badge: 'LEFT_BOTTOM', debug: true }, { duplicate: true });
    assert.equal(result.surveys.length, 0);
    assert.equal(result.badges.length, 1);
    assert.deepEqual(result.warnings, ['[TP GCR] duplicate_survey']);
});

test('auto mode notices external consent cookies even when the cached source list is empty', () => {
    const widgets = { survey: { order_id: '42' }, badge: 'LEFT_BOTTOM' };
    for (const cookie of [
        'cmplz_marketing=deny',
        'cmplz_marketing=allow; cmplz_marketing=deny',
        'cookieyes-consent=consent:no,advertisement:yes',
        'cookieyes-consent=consent:yes,advertisement:yes,advertisement:no',
        'cookieyes-consent=action:no,consent:yes,advertisement:yes',
        'cookieyes-consent=advertisement:yes'
    ]) {
        assert.equal(run(widgets, { cookie }).scripts.length, 0);
    }
    assert.equal(run(widgets, { cookie: 'cookieyes-consent=action:yes,consent:yes,advertisement:yes' }).scripts.length, 2);
});

test('withdrawal during script loading prevents rendering and receipt', () => {
    const result = run({
        consent: ['complianz'], survey: { order_id: '42' }, badge: 'LEFT_BOTTOM',
        receipt: { order: 42, nonce: 'example', url: '/wp-admin/admin-ajax.php' }
    }, { cookie: 'cmplz_marketing=allow', afterLoadCookie: 'cmplz_marketing=deny' });
    assert.equal(result.scripts.length, 2);
    assert.equal(result.badges.length + result.surveys.length + result.receipts.length, 0);
});

test('a failed AJAX receipt is reported even on HTTP 200 without logging personal data', async () => {
    const result = run({
        survey: { order_id: '42', email: 'tester@example.test' }, debug: true,
        receipt: { order: 42, nonce: 'example', url: '/wp-admin/admin-ajax.php' }
    }, { receiptSuccess: false });
    await new Promise(resolve => setImmediate(resolve));
    assert.deepEqual(result.warnings, ['[TP GCR] receipt_failed']);
});
