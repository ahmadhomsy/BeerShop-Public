import http.cookiejar
import re
import urllib.parse
import urllib.request

cj = http.cookiejar.CookieJar()
opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(cj))

# 1. Get login page
resp = opener.open('http://localhost:8080/login')
html = resp.read().decode('utf-8')
m = re.search(r'name="_token" value="([^"]+)"', html)
token = m.group(1) if m else ''

# 2. Login
data = urllib.parse.urlencode({'_token': token, 'email': 'aa@gmail.com', 'password': '0000'}).encode()
resp = opener.open('http://localhost:8080/login', data=data)

# 3. Request /showdash
resp = opener.open('http://localhost:8080/showdash')
content = resp.read().decode('utf-8')
print('ADMIN DASHBOARD HTTP STATUS:', resp.status)
print('ADMIN DASHBOARD LOADED SUCCESSFULLY:', 'Last Orders' in content)
print('COMPLETED ORDERS PRESENT:', 'completed orders' in content)
print('HTML LENGTH:', len(content))

