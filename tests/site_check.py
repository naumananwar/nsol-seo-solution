#!/usr/bin/env python3
"""Reads the pages of a test shop filled by fixtures.php and checks every SEO tag.
Usage: site_check.py fixtures.json [static|posts]   (what the home page shows)"""
import html, json, re, sys, urllib.error, urllib.request
from concurrent.futures import ThreadPoolExecutor
F = json.load(open(sys.argv[1])); MODE = sys.argv[2] if len(sys.argv) > 2 else 'posts'
fails = []; count = 0
def ok(name, cond, got=''):
    global count; count += 1
    if not cond: fails.append(f'{name}: {got!r}')
def get(url):
    try: r = urllib.request.urlopen(urllib.request.Request(url, headers={'User-Agent': 'check'}), timeout=60); return r.status, r.read().decode()
    except urllib.error.HTTPError as e: return e.code, e.read().decode()
def q(u, s): return u + ('&' if '?' in u else '?') + s
P = {k: v for k, v in F.items() if isinstance(v, str)}
P.update(home2=F['home'] + 'page/2/', about2=F['about'] + '2/', cat2=F['cat'] + 'page/2/', search=F['home'] + '?s=suit%22%3E%3Cb%3E', psearch=F['home'] + '?s=suit&post_type=product',
  sorted=q(F['shop'], 'orderby=price'), colour=q(F['cat'], 'filter_colour=red%22x'), onsale=q(F['shop'], 'on_sale=1'), utm=q(F['simple'], 'utm_source=x&orderby=1'),
  missing=F['home'] + 'nothing-here/', dup=q(F['simple'], 'lab_dup=1'), duphome=F['home'] + '?lab_dup=1', dupcart=q(F['about'], 'lab_dup=noindex'),
  sm=F['home'] + 'wp-sitemap.xml', smprod=F['home'] + 'wp-sitemap-posts-product-1.xml', smpage=F['home'] + 'wp-sitemap-posts-page-1.xml',
  smcat=F['home'] + 'wp-sitemap-taxonomies-product_cat-1.xml', robotstxt=F['home'] + 'robots.txt')
if MODE == 'static': P.pop('home2')
else: P.pop('news')
with ThreadPoolExecutor(6) as ex: R = dict(zip(P, ex.map(get, P.values())))
def tags(k):
    s = re.sub(r'<svg.*?</svg>|<!--.*?-->', '', R[k][1], flags=re.S); s = re.sub(r'<script(?![^>]*ld\+json).*?</script>', '', s, flags=re.S)
    d = {'title': re.findall(r'<title>(.*?)</title>', s, re.S), 'canonical': re.findall(r'<link rel=.canonical. href="(.*?)"', s), 'h1': [re.sub('<.*?>', '', x).strip() for x in re.findall(r'<h1.*?>(.*?)</h1>', s, re.S)]}
    for a, n, c in re.findall(r'<meta (name|property)=["\'](.*?)["\'] content=["\'](.*?)["\']\s*/?>', s): d.setdefault(n, []).append(c)
    d['ld'] = [json.loads(x) for x in re.findall(r'<script type="application/ld\+json">(.*?)</script>', s, re.S)]
    return {k: [html.unescape(x) if isinstance(x, str) else x for x in v] for k, v in d.items()}
T = {k: tags(k) for k in R if not k.startswith(('sm', 'robotstxt'))}
one = lambda k, n: (T[k].get(n) or [''])[0]
for k, t in T.items():
    ok(k + ' status', R[k][0] == (404 if k == 'missing' else 200), R[k][0])
    for n in ['title', 'robots'] + ([] if k == 'missing' else ['description', 'canonical', 'og:title', 'og:type', 'og:url', 'og:description', 'twitter:card']):
        ok(f'{k} has one {n}', len(t.get(n, [])) == 1 and t[n][0].strip(), t.get(n))
    ok(k + ' no leftover pattern or tagline', not re.search(r'\{[a-z_]+\}|TAGLINE', one(k, 'description')) and '{' not in one(k, 'title'), one(k, 'description'))
    ok(k + ' no PHP errors', not re.search(r'(Warning|Notice|Fatal error)</b>:', R[k][1]))
hidden = {'cart', 'checkout', 'account', 'search', 'psearch', 'sorted', 'colour', 'onsale', 'emptycat', 'hiddencat', 'hiddenproduct', 'copy', 'dupcart'}
for k in T:
    if k != 'missing': ok(k + ' noindex rule', ('noindex' in one(k, 'robots')) == (k in hidden) and 'nofollow' not in one(k, 'robots'), one(k, 'robots'))
is_ = lambda k, n, v: ok(f'{k} {n}', one(k, n) == v, one(k, n))
is_('simple', 'title', 'Sitara "3 Piece" & Shawl | Lab & Shop'); is_('simple', 'og:type', 'product'); is_('simple', 'canonical', F['simple']); is_('utm', 'canonical', F['simple'])
ok('simple description', '2,500' in one('simple', 'description') and 'Delivery in 5-7 working days, 14-day returns.' in one('simple', 'description'), one('simple', 'description'))
ok('variable description has range', re.search('1,000 - .*7,000', one('variable', 'description')), one('variable', 'description'))
ok('no price: no broken sentence', ' for .' not in one('noprice', 'description'), one('noprice', 'description'))
is_('simple', 'product:price:amount', '2500'); is_('simple', 'product:price:currency', 'PKR')
is_('cat', 'title', 'Dhanak & Wool | Lab & Shop'); is_('owncat', 'title', 'Own "cat" title & more'); is_('owncat', 'description', 'Own  description'.replace('  ', ' '))
for k, h in (('owncat', 'Own cat heading'), ('tag', 'Own tag heading'), ('shop', 'Own shop heading'), ('cat', 'Dhanak & Wool')): ok(k + ' heading', h in T[k]['h1'], T[k]['h1'])
is_('shop', 'title', 'Own shop title'); is_('shop', 'canonical', F['shop']); is_('sorted', 'canonical', q(F['shop'], 'orderby=price'))
is_('copy', 'canonical', 'https://example.test/original/'); is_('copy', 'title', 'Own page & title'); is_('about2', 'canonical', F['about'] + '2/')
is_('post', 'og:type', 'article'); is_('about', 'og:type', 'website'); is_('home', 'canonical', F['home'])
ok('locked page keeps its secret', 'TOPSECRET' not in R['locked'][1])
ok('search text is escaped', '"><b>' not in R['search'][1].split('</head>')[0])
def products(k): return [x for d in T[k]['ld'] for x in (d.get('@graph') or [d]) if x.get('@type') == 'Product']
def home_types(k): return sorted(x.get('@type') for d in T[k]['ld'] for x in (d.get('@graph') or [d]))
for k, fee in (('simple', '300'), ('sale', '0'), ('edge', '300'), ('variable', '300')):
    p = products(k); ok(k + ' one product block', len(p) == 1, len(p))
    if not p: continue
    o = p[0]['offers'][0]; s = o.get('shippingDetails', {}); r = o.get('hasMerchantReturnPolicy', {})
    ok(k + ' brand', p[0].get('brand') == {'@type': 'Brand', 'name': 'Lab "Brand"'}, p[0].get('brand'))
    ok(k + ' description', p[0].get('description'))
    ok(k + ' condition', o.get('itemCondition') == 'https://schema.org/NewCondition')
    ok(k + ' delivery', s.get('shippingRate', {}).get('value') == fee and s['shippingRate']['currency'] == 'PKR' and s['shippingDestination']['addressCountry'] == 'PK', s)
    ok(k + ' delivery time', (s['deliveryTime']['transitTime']['minValue'], s['deliveryTime']['transitTime']['maxValue']) == (5, 7))
    ok(k + ' returns', r.get('merchantReturnDays') == 14 and r['returnFees'].endswith('ReturnFeesCustomerResponsibility') and r['refundType'].endswith('FullRefund') and r['applicableCountry'] == 'PK', r)
    ok(k + ' validFrom', re.match(r'\d{4}-\d\d-\d\dT', o.get('validFrom', '')), o.get('validFrom'))
ok('all photos', len(products('simple')[0]['image']) == 3, products('simple')[0].get('image')); ok('sale start', products('sale')[0]['offers'][0]['validFrom'].startswith('2026-01-05'))
ok('home data', home_types('home') == ['OnlineStore', 'WebSite'], home_types('home'))
if MODE == 'static': ok('home description from the page', one('home', 'description').startswith('Front page words') and 'lab-unknown' not in one('home', 'description'), one('home', 'description'))
ok('head has no old tags', 'OLD-THEME' not in re.sub(r'<script.*?</script>|<!--.*?-->', '', R['dup'][1] + R['duphome'][1], flags=re.S))
ok('text inside scripts is left alone', R['dup'][1].count('KEEP-IN-SCRIPT') == 1 and 'name="description" content="KEEP-IN-SCRIPT"' in R['dup'][1])
loc = lambda k: re.findall('<loc>(.*?)</loc>', R[k][1])
ok('sitemap products', F['simple'] in loc('smprod') and F['hiddenproduct'] not in loc('smprod'), loc('smprod'))
ok('sitemap pages', F['about'] in loc('smpage') and not {F['cart'], F['checkout'], F['account'], F['copy']} & set(loc('smpage')), loc('smpage'))
ok('sitemap categories', F['cat'] in loc('smcat') and not {F['emptycat'], F['hiddencat']} & set(loc('smcat')), loc('smcat'))
ok('sitemap has no authors', loc('sm') and not [x for x in loc('sm') if 'users' in x], loc('sm'))
ok('robots.txt names the sitemap', 'Sitemap: ' + P['sm'] in R['robotstxt'][1], R['robotstxt'][1])
print(f'{MODE}: {count - len(fails)} of {count} checks passed'); print('\n'.join('FAIL ' + f for f in fails)); sys.exit(bool(fails))
