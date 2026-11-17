import http.cookiejar
import re
import urllib.parse
import urllib.request

cj = http.cookiejar.CookieJar()
opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(cj))
page = opener.open("http://localhost:8080/login").read().decode()
token = re.search(r'name="_token" value="([^"]+)"', page).group(1)
opener.open(
    "http://localhost:8080/login",
    data=urllib.parse.urlencode({
        "_token": token,
        "email": "aa@gmail.com",
        "password": "0000",
    }).encode(),
)

html = opener.open("http://localhost:8080/mainorders").read().decode()
print("Rows count:", len(re.findall(r'id="admin-order-row-', html)))
print("Status count:", len(re.findall(r'id="admin-order-status-', html)))
print("Action count:", len(re.findall(r'id="admin-order-action-', html)))
for m in re.finditer(
    r'<tr id="admin-order-row-(\d+)">.*?<td id="admin-order-status-\1">(.*?)</td>.*?<td id="admin-order-action-\1">(.*?)</td>',
    html,
    re.DOTALL,
):
    print("Found Order:", m.group(1))
    print("  Status cell:", m.group(2).strip()[:60])
    print("  Action cell:", m.group(3).strip()[:60])
    break

