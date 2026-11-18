import urllib.request, urllib.parse, http.cookiejar, re

cj = http.cookiejar.CookieJar()
opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(cj))

# 1. Get login page for CSRF token
resp = opener.open('http://localhost:8080/login')
html = resp.read().decode('utf-8')
csrf_token = re.search(r'name="_token" value="([^"]+)"', html).group(1)

# 2. Post login
login_data = urllib.parse.urlencode({
    '_token': csrf_token,
    'email': 'aa@gmail.com',
    'password': '0000'
}).encode()

resp = opener.open('http://localhost:8080/login', data=login_data)
print('Post login URL:', resp.geturl())

# 3. Access /showdash
resp = opener.open('http://localhost:8080/showdash')
print('/showdash status:', resp.status, 'URL:', resp.geturl())
dash_html = resp.read().decode('utf-8')

# Search for vite script tags
scripts = re.findall(r'<script[^>]*src="([^"]+)"[^>]*>', dash_html)
print('Script src tags:', scripts)

# Search for inline scripts
inline_scripts = re.findall(r'<script>([\s\S]*?)</script>', dash_html)
print('Found', len(inline_scripts), 'inline script blocks')
for s in inline_scripts:
    if 'admin.orders' in s:
        print('FOUND admin.orders listener script:')
        print(s[:400])

# 4. Check broadcasting auth with session cookies
socket_id = '12345.67890'
auth_data = urllib.parse.urlencode({
    'channel_name': 'private-admin.orders',
    'socket_id': socket_id,
}).encode()
auth_req = urllib.request.Request('http://localhost:8080/broadcasting/auth', data=auth_data)
auth_req.add_header('X-CSRF-TOKEN', csrf_token)

try:
    auth_resp = opener.open(auth_req)
    print('Broadcasting auth status:', auth_resp.status, 'Body:', auth_resp.read().decode('utf-8'))
except urllib.error.HTTPError as e:
    print('Broadcasting auth FAILED:', e.code, e.read().decode('utf-8'))
