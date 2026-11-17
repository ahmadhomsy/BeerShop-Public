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

# 2. Login as Customer
data = urllib.parse.urlencode({'_token': token, 'email': 'cc@gmail.com', 'password': '0000'}).encode()
resp = opener.open('http://localhost:8080/login', data=data)

# 3. Request /showuserorders
resp = opener.open('http://localhost:8080/showuserorders')
content = resp.read().decode('utf-8')
print('CUSTOMER ORDERS HTTP STATUS:', resp.status)
print('CUSTOMER ORDERS LOADED SUCCESSFULLY:', 'My Order History' in content or 'سجل طلباتي' in content)
print('HAS LIVE ECHO LISTENER:', 'Echo.private' in content)

