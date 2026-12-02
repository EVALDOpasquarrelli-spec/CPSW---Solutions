#!/usr/bin/env python3
"""HTTP integration checks; run only against tests/integration.sh's disposable local DB."""
import http.cookiejar
import json
import os
import re
import sys
from html.parser import HTMLParser
from urllib.error import HTTPError
from urllib.parse import urlencode
from urllib.request import HTTPCookieProcessor, HTTPRedirectHandler, Request, build_opener

BASE = os.environ['IT_BASE_URL'].rstrip('/')
FIXTURE = json.load(open(os.environ['IT_FIXTURE_JSON'], encoding='utf-8'))
PASSWORD = 'it-test-only-password'

class NoRedirect(HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        return None

class FormParser(HTMLParser):
    def __init__(self):
        super().__init__()
        self.inputs = []
    def handle_starttag(self, tag, attrs):
        if tag == 'input':
            self.inputs.append(dict(attrs))
    def token(self):
        for item in self.inputs:
            if item.get('name') == '_csrf':
                return item.get('value', '')
        raise AssertionError('CSRF form token not found')

class Browser:
    def __init__(self):
        self.opener = build_opener(HTTPCookieProcessor(http.cookiejar.CookieJar()), NoRedirect())
    def request(self, path, data=None):
        body = urlencode(data).encode() if data is not None else None
        req = Request(BASE + path, data=body, headers={'Content-Type': 'application/x-www-form-urlencoded'} if body is not None else {})
        try:
            with self.opener.open(req, timeout=8) as resp:
                return resp.status, resp.headers, resp.read()
        except HTTPError as exc:
            return exc.code, exc.headers, exc.read()
    def get(self, path):
        return self.request(path)
    def post(self, path, data):
        return self.request(path, data)
    def login(self, email):
        status, _, body = self.get('/login')
        assert status == 200, f'login form status {status}'
        parser = FormParser(); parser.feed(body.decode('utf-8', 'replace'))
        status, headers, _ = self.post('/login', {'_csrf': parser.token(), 'email': email, 'password': PASSWORD})
        assert status == 303 and headers.get('Location') in ('/admin', '/fornecedor/painel'), f'login failed: {status} {headers.get("Location")}'

checks = []
def check(name, fn):
    fn()
    checks.append(name)

# Public directory/profile must not leak contacts or render legacy unsafe text.
def public_filter():
    b = Browser()
    status, _, body = b.get('/fornecedores')
    text = body.decode('utf-8', 'replace')
    assert status == 200, f'public directory returned {status}'
    assert 'Studio Alpha Synthetic' in text
    assert 'Studio Legacy Contact Synthetic' not in text, 'legacy URL-bearing provider appeared publicly'
    assert 'provider-alpha-private@invalid.example' not in text
    assert '+258 84 911 1001' not in text
    status, _, body = b.get('/fornecedores/it-studio-alpha')
    text = body.decode('utf-8', 'replace')
    assert status == 200
    assert 'SYNTHETIC LEGACY SERVICE LEAK' not in text
    assert 'service-leak@invalid.example' not in text
    assert 'SYNTHETIC LEGACY PORTFOLIO LEAK' not in text
    assert 'portfolio-leak@invalid.example' not in text
check('public directory and profile filter unsafe legacy content and private contacts', public_filter)

# Provider B may only see assignment B; both URLs are tried directly, not through navigation.
def provider_isolation():
    b = Browser(); b.login(FIXTURE['provider_b_email'])
    own = b.get('/fornecedor/pedidos/' + str(FIXTURE['assignment_beta_id']))
    own_text = own[2].decode('utf-8', 'replace')
    assert own[0] == 200, f'provider could not load own assignment: {own[0]}'
    assert 'PRIVATE CUSTOMER BETA ADDRESS 505' not in own_text
    assert 'customer-beta-private@invalid.example' not in own_text
    assert '+258 84 922 2002' not in own_text
    assert 'provider-beta-private@invalid.example' not in own_text
    other = b.get('/fornecedor/pedidos/' + str(FIXTURE['assignment_alpha_id']))
    assert other[0] == 404, f'cross-provider assignment URL returned {other[0]}'
    other_text = other[2].decode('utf-8', 'replace')
    assert 'SYNTHETIC CUSTOMER ALPHA NAME' not in other_text
    assert 'customer-alpha-private@invalid.example' not in other_text
    assert b.get('/fornecedor/pedidos/0')[0] == 404
    assert b.get('/admin/pedidos/' + str(FIXTURE['request_alpha_id']))[0] == 403
    assert b.get('/admin/anexos/' + str(FIXTURE['request_attachment_id']))[0] == 403
    assert b.get('/admin/documentos/' + str(FIXTURE['provider_document_id']))[0] == 403
check('provider can access own assignment only; foreign assignment and admin routes are denied', provider_isolation)

# Legacy unsafe service-description/message data must not be shown in provider-facing reads.
def provider_legacy_redaction():
    b = Browser(); b.login('it-provider-a@invalid.example')
    status, _, body = b.get('/fornecedor/pedidos/' + str(FIXTURE['assignment_alpha_id']))
    text = body.decode('utf-8', 'replace')
    assert status == 200
    for value in ('alpha-contact@invalid.example', 'customer-alpha-private@invalid.example', 'PRIVATE CUSTOMER ALPHA ADDRESS 404', 'Mensagem legada com contacto'):
        assert value not in text, f'provider page exposed legacy/private string: {value}'
    assert 'A descrição foi encaminhada à equipa LIRANDZU para revisão de privacidade.' in text
check('provider page redacts legacy contact-bearing description and messages', provider_legacy_redaction)

# Direct customer reference URL is gated by a valid reference + PIN, and customer output filters historic contact text.
def customer_pin_gate():
    b = Browser()
    ref = FIXTURE['customer_alpha_reference']
    status, headers, body = b.get('/acompanhar/' + ref)
    assert status == 303 and headers.get('Location') == '/acompanhar', f'unverified direct URL returned {status}'
    assert 'SYNTHETIC CUSTOMER ALPHA NAME' not in body.decode('utf-8', 'replace')
    status, _, body = b.get('/acompanhar')
    parser = FormParser(); parser.feed(body.decode('utf-8', 'replace'))
    token = parser.token()
    status, headers, _ = b.post('/acompanhar', {'_csrf': token, 'reference': ref, 'pin': FIXTURE['customer_alpha_pin']})
    assert status == 303 and headers.get('Location') == '/acompanhar/' + ref, 'valid reference/PIN did not authorize tracking'
    status, _, body = b.get('/acompanhar/' + ref)
    text = body.decode('utf-8', 'replace')
    assert status == 200
    assert 'Pedido ' + ref in text
    assert 'Proposta sintética segura' in text
    assert 'provider-alpha-private@invalid.example' not in text
    assert 'Mensagem legada com contacto' not in text
    assert 'provider-beta-private@invalid.example' not in text
    # The same session cannot use the other customer's reference without its PIN.
    status, headers, _ = b.get('/acompanhar/' + FIXTURE['customer_beta_reference'])
    assert status == 303 and headers.get('Location') == '/acompanhar'
check('customer requires the matching reference/PIN and sees no legacy direct-contact channel', customer_pin_gate)

# POST actions without a valid CSRF token are rejected before mutations.
def csrf_checks():
    anon = Browser()
    status, _, _ = anon.post('/pedido', {'name': 'Synthetic', 'email': 'synthetic@invalid.example'})
    assert status == 419, f'public POST without CSRF returned {status}'
    provider = Browser(); provider.login(FIXTURE['provider_b_email'])
    status, _, _ = provider.post('/fornecedor/perfil', {'business_name': 'tampered'})
    assert status == 419, f'authenticated provider POST without CSRF returned {status}'
    status, _, _ = provider.post('/fornecedor/perfil', {'_csrf': 'invalid-token', 'business_name': 'tampered'})
    assert status == 419, f'authenticated provider POST with forged CSRF returned {status}'
check('public and authenticated POST actions reject missing or forged CSRF tokens', csrf_checks)

# Private files are neither web-root accessible nor provider-accessible; admin can retrieve only authorized files.
def private_attachments():
    b = Browser()
    rel = FIXTURE['attachment_relative_path']
    status, _, body = b.get('/storage/private/' + rel)
    assert status == 404, f'private path directly served with HTTP {status}'
    status, headers, _ = b.get('/admin/anexos/' + str(FIXTURE['request_attachment_id']))
    assert status == 303 and headers.get('Location') == '/login', f'logged-out attachment route returned {status}'
    admin = Browser(); admin.login(FIXTURE['admin_email'])
    status, headers, body = admin.get('/admin/anexos/' + str(FIXTURE['request_attachment_id']))
    assert status == 200 and body.startswith(b'SYNTHETIC LOCAL PRIVATE ATTACHMENT'), f'admin attachment read failed: {status}'
    assert headers.get('Content-Type', '').startswith('application/octet-stream')
    status, _, body = admin.get('/admin/documentos/' + str(FIXTURE['provider_document_id']))
    assert status == 200 and body.startswith(b'SYNTHETIC LOCAL PRIVATE ATTACHMENT'), f'admin provider-document read failed: {status}'
check('private files are blocked from static access and providers; authorized admin retrieval works', private_attachments)

# Admin is intentionally authorized to see customer contact information for mediation.
def admin_mediation_access():
    b = Browser(); b.login(FIXTURE['admin_email'])
    status, _, body = b.get('/admin/pedidos/' + str(FIXTURE['request_alpha_id']))
    text = body.decode('utf-8', 'replace')
    assert status == 200
    assert 'customer-alpha-private@invalid.example' in text
    assert '+258 84 922 2001' in text
    assert 'PRIVATE CUSTOMER ALPHA ADDRESS 404' in text
    assert 'SYNTHETIC INTERNAL NOTE ALPHA' in text
check('admin request view retains authorized mediation access', admin_mediation_access)

print(f'HTTP integration suite: {len(checks)} checks passed')
for name in checks:
    print('PASS:', name)
