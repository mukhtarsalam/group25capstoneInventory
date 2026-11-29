"""Exercise the real PHP endpoints with synthetic records in inventory_test only."""
import http.cookiejar
import os
from pathlib import Path
import re
import socket
import subprocess
import tempfile
import time
import urllib.error
import urllib.parse
import urllib.request

ROOT = Path(__file__).resolve().parents[1]
PHP = os.environ.get("PHP_BINARY", "php")
if os.environ.get("INVENTORY_DB_NAME") != "inventory_test":
    raise RuntimeError("Use the disposable inventory_test database only")
subprocess.run([PHP, str(ROOT / "tests/database_test.php")], check=True)

class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        return None

def client():
    return urllib.request.build_opener(
        urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()), NoRedirect()
    )

with socket.socket() as sock:
    sock.bind(("127.0.0.1", 0))
    port = sock.getsockname()[1]
base = f"http://127.0.0.1:{port}"

def request(opener, path, values=None):
    data = urllib.parse.urlencode(values).encode() if values is not None else None
    try:
        response = opener.open(urllib.request.Request(base + path, data=data), timeout=5)
    except urllib.error.HTTPError as response:
        return response.code, response.read().decode()
    return response.status, response.read().decode()

def csrf(body):
    match = re.search(r"name=['\"]csrf_token['\"] value=['\"]([^'\"]+)", body)
    assert match, "The rendered form must contain a CSRF token"
    return match.group(1)

def sql(expression):
    code = "require 'includes/db_cons.php'; $db = new mysqli($servername,$db_user,$db_password,$database); " + expression
    return subprocess.check_output([PHP, "-r", code], cwd=ROOT, text=True)

endpoints = ["delete_menu.php", "delete_order.php", "delete_recipe.php", "delete_stock.php", "approve.php"]
with tempfile.TemporaryDirectory() as sessions, tempfile.TemporaryFile() as log:
    server = subprocess.Popen([PHP, "-d", "session.save_path=" + sessions, "-S", f"127.0.0.1:{port}", "-t", str(ROOT)], stdout=log, stderr=log)
    try:
        anonymous = client()
        for _ in range(100):
            try:
                status, body = request(anonymous, "/index.php")
                break
            except urllib.error.URLError:
                time.sleep(0.05)
        else:
            raise RuntimeError("PHP test server did not start")
        assert status == 200
        assert request(anonymous, "/tests/database_test.php")[0] == 404
        assert request(anonymous, "/includes/mutate.php")[0] == 404
        create_env = os.environ.copy()
        create_env["INVENTORY_NEW_PASSWORD"] = "new-local-test-password"
        created = subprocess.run([PHP, str(ROOT / "scripts/create_user.php"), "second_staff", "Second Test Staff"], env=create_env, capture_output=True, text=True)
        assert created.returncode == 0 and "Local account created." in created.stdout
        duplicate = subprocess.run([PHP, str(ROOT / "scripts/create_user.php"), "second_staff", "Second Test Staff"], env=create_env, capture_output=True, text=True)
        assert duplicate.returncode != 0
        for endpoint in endpoints:
            assert request(anonymous, "/" + endpoint + "?id=1")[0] == 405
            assert request(anonymous, "/" + endpoint, {"id": "1"})[0] == 401
        assert request(anonymous, "/dashboard.php")[0] == 303
        assert request(anonymous, "/create_menu_cat.php", {"create_cat": "", "category_name": "Blocked"})[0] == 401
        assert request(anonymous, "/index.php", {"login_user": "", "username": "staff", "password": "legacy'password\\value"})[0] == 403
        token = csrf(body)
        assert request(anonymous, "/index.php", {"create_cat": "", "category_name": "Blocked", "csrf_token": token})[0] == 401
        signed_in = client()
        _, body = request(signed_in, "/index.php")
        status, _ = request(signed_in, "/index.php", {"login_user": "", "username": "staff", "password": "legacy'password\\value", "csrf_token": csrf(body)})
        assert status == 303
        status, body = request(signed_in, "/dashboard.php")
        assert status == 200 and "Total Purchase Orders: 3 orders" in body
        token = csrf(body)
        for page in ["menu.php", "ingredient_stock.php", "all_recipe.php", "purchase_orders.php", "pending_orders.php", "create_menu.php", "create_menu_cat.php", "create_recipe.php", "create_ingredients.php"]:
            status, body = request(signed_in, "/" + page)
            assert status == 200 and "Fatal error" not in body and "Warning:" not in body, page
            assert not re.search(r"(?:delete_\w+|approve)\.php\?id=", body), page
        _, body = request(signed_in, "/menu.php")
        assert "&lt;script&gt;alert(1)&lt;/script&gt;" in body
        for endpoint in endpoints:
            assert request(signed_in, "/" + endpoint, {"id": "1", "csrf_token": "wrong"})[0] == 403
            assert request(signed_in, "/" + endpoint, {"id": "1 OR 1=1", "csrf_token": token})[0] == 400
            assert request(signed_in, "/" + endpoint, {"id": "999", "csrf_token": token})[0] == 404
        assert request(signed_in, "/approve.php", {"id": "1", "csrf_token": token})[0] == 303
        assert request(signed_in, "/approve.php", {"id": "1", "csrf_token": token})[0] == 404
        assert request(signed_in, "/approve.php", {"id": "2", "csrf_token": token})[0] == 404
        for endpoint, record_id in [("delete_menu.php", "1"), ("delete_recipe.php", "1"), ("delete_stock.php", "1"), ("delete_order.php", "3")]:
            values = {"id": record_id, "csrf_token": token}
            assert request(signed_in, "/" + endpoint, values)[0] == 303
            assert request(signed_in, "/" + endpoint, values)[0] == 404
        assert request(signed_in, "/create_menu_cat.php", {"create_cat": "", "category_name": "Blocked", "csrf_token": "wrong"})[0] == 403
        assert request(signed_in, "/create_menu_cat.php", {"create_cat": "", "category_name": "Chef's choice", "csrf_token": token})[0] == 200
        assert request(signed_in, "/create_ingredients.php", {"ing_stock": "", "ingredient_name": "Invalid", "ing_quantity": "1 OR 1=1", "csrf_token": token})[0] == 400
        assert sql("echo $db->query('SELECT COUNT(*) AS n FROM menu')->fetch_assoc()['n'];") == "1"
        assert sql("echo $db->query('SELECT COUNT(*) AS n FROM ingredient_stock')->fetch_assoc()['n'];") == "1"
        assert sql("echo $db->query('SELECT COUNT(*) AS n FROM orders')->fetch_assoc()['n'];") == "2"
        assert sql("echo $db->query('SELECT order_status FROM orders WHERE id = 1')->fetch_assoc()['order_status'];") == "approved"
        assert sql("echo $db->query('SELECT category_name FROM menu_cat ORDER BY id DESC LIMIT 1')->fetch_assoc()['category_name'];") == "Chef's choice"
        sql("$db->query('DELETE FROM users WHERE id = 1');")
        assert request(signed_in, "/delete_menu.php", {"id": "2", "csrf_token": token})[0] == 401
        assert request(signed_in, "/logout.php", {"csrf_token": token})[0] == 303
        assert request(signed_in, "/delete_menu.php", {"id": "2", "csrf_token": token})[0] == 401
        print("HTTP authentication, CSRF, SQL/input, output-escaping, create, delete and approval tests passed.")
    finally:
        server.terminate()
        server.wait(timeout=5)
